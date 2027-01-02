<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Exports\StockTransfersExport;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

/**
 * A request moves the stock of ONE OR MANY products:
 *   - between branches : a branch that has no stock asks another branch (always FOR HIS OWN branch).
 *                        The goods are taken from the giving branch's warehouses, first warehouse first.
 *   - inside a branch  : ("internal") from a chosen warehouse to another warehouse of the SAME branch.
 * The admin, or a person of the giving branch, approves or rejects. The stock moves on approval.
 */
class StockTransferController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    /** A staff member only sees the requests that come from or go to his branch. */
    private function scoped($query)
    {
        $user = auth()->user();

        if (! $user->isAdmin()) {
            $branch = (int) $user->branch_id;
            $query->where(fn ($q) => $q->where('from_branch_id', $branch)->orWhere('to_branch_id', $branch));
        }

        return $query;
    }

    private function authorizeView(StockTransfer $transfer): void
    {
        $user = auth()->user();

        abort_unless(
            $user->isAdmin() || ((int) $user->branch_id > 0 && in_array((int) $user->branch_id, [(int) $transfer->from_branch_id, (int) $transfer->to_branch_id], true)),
            403,
            'This request does not belong to your branch.'
        );
    }

    /** The list with its filters - used by the screen AND by the Excel export (all pages). */
    private function filtered(Request $request)
    {
        $query = $this->scoped(StockTransfer::query());

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('type')) {
            $query->where('is_internal', $request->type === 'internal');
        }
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
        if ($s = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($s) {
                $q->where('reference_no', 'ILIKE', "%{$s}%")
                    ->orWhereHas('items.product', fn ($p) => $p->where('name', 'ILIKE', "%{$s}%")->orWhere('code', 'ILIKE', "%{$s}%"));
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $transfers = $this->filtered($request)
            ->with(['items.product', 'fromBranch', 'fromWarehouse', 'toBranch', 'toWarehouse', 'requester'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $waiting = StockTransfer::waitingFor($request->user());

        return view('transfers.index', compact('transfers', 'waiting'));
    }

    /** Excel with ONE ROW PER PRODUCT of every transfer (same filters as the screen, all pages). */
    public function export(Request $request)
    {
        $transfers = $this->filtered($request)
            ->with(['items.product.category', 'items.product.unit', 'fromBranch', 'fromWarehouse', 'toBranch', 'toWarehouse', 'requester', 'decider'])
            ->orderBy('id')
            ->get();

        return Excel::download(
            new StockTransfersExport($transfers),
            'stock-transfers-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function create(Request $request)
    {
        $user = $request->user();

        if (! $user->isAdmin() && ! $user->branch_id) {
            return redirect()->route('transfers.index')
                ->with('error', 'Your account has no branch yet. Ask the admin to set your branch.');
        }

        $products = Product::orderBy('name')->get(['id', 'code', 'name']);
        $productMap = $products->mapWithKeys(fn ($p) => [$p->id => ['code' => $p->code, 'name' => $p->name]]);
        $branches = Branch::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('name')->get(['id', 'name', 'branch_id']);
        $stockMap = $this->stock->branchStockMap();
        $warehouseStock = $this->stock->warehouseStockMap();
        $myBranchId = $user->isAdmin() ? null : (int) $user->branch_id;

        // coming from the "request transfer" button of the sale form: one product is already chosen
        $prefill = [
            'product_id' => $request->input('product_id'),
            'quantity' => $request->input('quantity'),
            'from_branch_id' => $request->input('from_branch_id'),
            'to_branch_id' => $request->input('to_branch_id'),
        ];

        return view('transfers.create', compact('products', 'productMap', 'branches', 'warehouses', 'stockMap', 'warehouseStock', 'myBranchId', 'prefill'));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $internal = $request->boolean('internal');

        // the stock always arrives in the branch of the person who asks
        $toBranch = (int) ($user->isAdmin() ? $request->input('to_branch_id') : $user->branch_id);

        if (! $toBranch) {
            return back()->withInput()->with('error', 'Choose the branch that receives the stock.');
        }

        $rules = [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|distinct|exists:tbl_products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'to_warehouse_id' => ['required', Rule::exists('tbl_warehouses', 'id')->where('branch_id', $toBranch)],
            'note' => 'nullable|string|max:500',
        ];

        if ($internal) {
            // inside ONE branch: both warehouses belong to it and they must be different
            $rules['from_warehouse_id'] = ['required', 'different:to_warehouse_id', Rule::exists('tbl_warehouses', 'id')->where('branch_id', $toBranch)];
        } else {
            $rules['from_branch_id'] = ['required', 'exists:tbl_branches,id', Rule::notIn([$toBranch])];
        }

        $data = $request->validate($rules, [
            'items.required' => 'Add at least one product.',
            'items.min' => 'Add at least one product.',
            'from_branch_id.not_in' => 'Choose ANOTHER branch, or tick "Internal transfer" to move stock between warehouses of the same branch.',
            'from_warehouse_id.required' => 'Choose the warehouse that gives the stock.',
            'from_warehouse_id.different' => 'The source and the destination warehouse must be different.',
            'from_warehouse_id.exists' => 'This warehouse does not belong to the branch.',
            'to_warehouse_id.required' => 'Choose the warehouse that receives the stock.',
            'to_warehouse_id.exists' => 'This warehouse does not belong to the receiving branch.',
        ]);

        $fromBranch = $internal ? $toBranch : (int) $data['from_branch_id'];

        // one line per product (the same product twice is added together)
        $lines = collect($data['items'])
            ->groupBy('product_id')
            ->map(fn ($rows) => round((float) $rows->sum('quantity'), 2));

        // the giving side must have the goods now (it is checked again when the request is approved)
        $problems = [];
        $names = Product::whereIn('id', $lines->keys())->pluck('name', 'id');
        $fromName = $internal
            ? 'the warehouse "'.(Warehouse::find($data['from_warehouse_id'])->name ?? '?').'"'
            : (Branch::find($fromBranch)->name ?? 'That branch');

        foreach ($lines as $productId => $qty) {
            $have = $internal
                ? $this->stock->availableInWarehouse((int) $productId, (int) $data['from_warehouse_id'])
                : $this->stock->available((int) $productId, $fromBranch);

            if ($have + 0.0001 < $qty) {
                $problems[] = '"'.($names[$productId] ?? '#'.$productId).'": you ask '.$this->fmt($qty).' but '.$fromName.' has only '.$this->fmt($have).'.';
            }
        }

        if ($problems) {
            throw ValidationException::withMessages(['items' => $problems]);
        }

        $transfer = DB::transaction(function () use ($data, $lines, $user, $internal, $fromBranch, $toBranch) {
            $transfer = StockTransfer::create([
                'reference_no' => StockTransfer::nextReferenceNo(),
                'from_branch_id' => $fromBranch,
                'from_warehouse_id' => $internal ? $data['from_warehouse_id'] : null,
                'to_branch_id' => $toBranch,
                'to_warehouse_id' => $data['to_warehouse_id'],
                'is_internal' => $internal,
                'status' => StockTransfer::PENDING,
                'requested_by' => $user->id,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($lines as $productId => $qty) {
                StockTransferItem::create([
                    'transfer_id' => $transfer->id,
                    'product_id' => $productId,
                    'quantity' => $qty,
                ]);
            }

            return $transfer;
        });

        return redirect()->route('transfers.show', $transfer->id)
            ->with('success', 'Request '.$transfer->reference_no.' sent ('.$lines->count().' product(s)). '
                .($internal ? 'The admin or a person of the branch has to approve it.' : 'The giving branch (or the admin) has to approve it.'));
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
    }

    public function show(StockTransfer $transfer)
    {
        $this->authorizeView($transfer);

        $transfer->load(['items.product.unit', 'fromBranch', 'fromWarehouse', 'toBranch', 'toWarehouse', 'requester', 'decider']);

        // what the giving side has NOW for every product (helps the person who answers)
        $availability = [];
        foreach ($transfer->items as $item) {
            $availability[$item->id] = $transfer->is_internal
                ? $this->stock->availableInWarehouse((int) $item->product_id, (int) $transfer->from_warehouse_id)
                : $this->stock->available((int) $item->product_id, (int) $transfer->from_branch_id);
        }

        // which warehouses really gave / received the goods (written when it was approved)
        $movements = StockMovement::with(['warehouse', 'product'])
            ->where('ref_type', 'transfer')->where('ref_id', $transfer->id)
            ->orderBy('id')->get();

        return view('transfers.show', compact('transfer', 'movements', 'availability'));
    }

    public function approve(Request $request, StockTransfer $transfer)
    {
        $user = $request->user();
        $this->authorizeView($transfer);

        if (! $transfer->canBeDecidedBy($user)) {
            return back()->with('error', $transfer->isPending()
                ? 'Only the admin or a person of '.($transfer->fromBranch->name ?? 'the giving branch').' can answer this request.'
                : 'This request was already answered.');
        }

        try {
            DB::transaction(function () use ($transfer, $user, $request) {
                $locked = StockTransfer::lockForUpdate()->findOrFail($transfer->id);

                if (! $locked->isPending()) {
                    throw new \RuntimeException('This request was already answered.');
                }

                $toWarehouse = $locked->to_warehouse_id ?: $this->stock->defaultWarehouse((int) $locked->to_branch_id);
                if (! $toWarehouse) {
                    throw new \RuntimeException('The receiving branch has no warehouse.');
                }
                if ($locked->is_internal && ! $locked->from_warehouse_id) {
                    throw new \RuntimeException('This internal transfer has no source warehouse.');
                }

                // ALL products move, or none (one shortage cancels the whole approval)
                foreach ($locked->items as $item) {
                    if ($locked->is_internal) {
                        $this->stock->moveBetweenWarehouses(
                            (int) $item->product_id, (int) $locked->from_warehouse_id, (int) $toWarehouse,
                            (float) $item->quantity, $locked->id, $locked->reference_no
                        );
                    } else {
                        $this->stock->transfer(
                            (int) $item->product_id, (int) $locked->from_branch_id, (int) $toWarehouse,
                            (float) $item->quantity, $locked->id, $locked->reference_no
                        );
                    }
                }

                $locked->update([
                    'status' => StockTransfer::COMPLETED,
                    'to_warehouse_id' => $toWarehouse,
                    'decided_by' => $user->id,
                    'decided_at' => now(),
                    'decision_note' => $request->input('decision_note'),
                ]);
            });
        } catch (InsufficientStockException $e) {
            return back()->with('error', 'Cannot approve: '.$e->getMessage());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('transfers.show', $transfer->id)
            ->with('success', $transfer->is_internal
                ? 'Approved: the stock moved between the warehouses of '.($transfer->toBranch->name ?? 'the branch').'.'
                : 'Approved: the stock moved from '.($transfer->fromBranch->name ?? 'the giving branch').' to '.($transfer->toBranch->name ?? 'the receiving branch').'.');
    }

    public function reject(Request $request, StockTransfer $transfer)
    {
        $this->authorizeView($transfer);

        if (! $transfer->canBeDecidedBy($request->user())) {
            return back()->with('error', 'You cannot answer this request.');
        }

        $transfer->update([
            'status' => StockTransfer::REJECTED,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_note' => $request->input('decision_note'),
        ]);

        return redirect()->route('transfers.show', $transfer->id)->with('success', 'Request rejected.');
    }

    public function cancel(Request $request, StockTransfer $transfer)
    {
        $this->authorizeView($transfer);

        if (! $transfer->canBeCancelledBy($request->user())) {
            return back()->with('error', 'Only the person who asked (or the admin) can cancel a waiting request.');
        }

        $transfer->update(['status' => StockTransfer::CANCELLED]);

        return redirect()->route('transfers.index')->with('success', 'Request cancelled.');
    }
}
