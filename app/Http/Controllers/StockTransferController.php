<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A branch that has no stock asks another branch for some:
 *   1. the person asks  (always FOR HIS OWN branch - a staff member cannot ask for another branch)
 *   2. the admin, or a person of the branch that gives the stock, approves or rejects
 *   3. on approval the stock leaves the giving branch's warehouses and arrives in the chosen warehouse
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

    public function index(Request $request)
    {
        $user = $request->user();

        $query = $this->scoped(StockTransfer::with(['product', 'fromBranch', 'toBranch', 'requester']));

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($s = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($s) {
                $q->where('reference_no', 'ILIKE', "%{$s}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'ILIKE', "%{$s}%")->orWhere('code', 'ILIKE', "%{$s}%"));
            });
        }

        $transfers = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $waiting = StockTransfer::waitingFor($user);

        return view('transfers.index', compact('transfers', 'waiting'));
    }

    public function create(Request $request)
    {
        $user = $request->user();

        if (! $user->isAdmin() && ! $user->branch_id) {
            return redirect()->route('transfers.index')
                ->with('error', 'Your account has no branch yet. Ask the admin to set your branch.');
        }

        $products = Product::orderBy('name')->get(['id', 'code', 'name']);
        $branches = Branch::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('name')->get(['id', 'name', 'branch_id']);
        $stockMap = $this->stock->branchStockMap();
        $myBranchId = $user->isAdmin() ? null : (int) $user->branch_id;

        $prefill = [
            'product_id' => $request->input('product_id'),
            'quantity' => $request->input('quantity'),
            'from_branch_id' => $request->input('from_branch_id'),
            'to_branch_id' => $request->input('to_branch_id'),
        ];

        return view('transfers.create', compact('products', 'branches', 'warehouses', 'stockMap', 'myBranchId', 'prefill'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        // the stock always comes INTO the branch of the person who asks
        $toBranch = (int) ($user->isAdmin() ? $request->input('to_branch_id') : $user->branch_id);

        if (! $toBranch) {
            return back()->withInput()->with('error', 'Choose the branch that receives the stock.');
        }

        $data = $request->validate([
            'product_id' => 'required|exists:tbl_products,id',
            'quantity' => 'required|numeric|min:0.01',
            'from_branch_id' => ['required', 'exists:tbl_branches,id', Rule::notIn([$toBranch])],
            'to_warehouse_id' => ['required', Rule::exists('tbl_warehouses', 'id')->where('branch_id', $toBranch)],
            'note' => 'nullable|string|max:500',
        ], [
            'from_branch_id.not_in' => 'Choose ANOTHER branch: the stock cannot come from the branch that receives it.',
            'to_warehouse_id.required' => 'Choose the warehouse that receives the stock.',
            'to_warehouse_id.exists' => 'This warehouse does not belong to the receiving branch.',
        ]);

        // the giving branch must have the goods now (it is checked again when it approves)
        $have = $this->stock->available((int) $data['product_id'], (int) $data['from_branch_id']);
        if ($have + 0.0001 < (float) $data['quantity']) {
            $branch = Branch::find($data['from_branch_id']);
            throw ValidationException::withMessages([
                'quantity' => ($branch->name ?? 'That branch').' has only '.rtrim(rtrim(number_format($have, 2, '.', ''), '0'), '.').' of this product.',
            ]);
        }

        $transfer = StockTransfer::create([
            'reference_no' => StockTransfer::nextReferenceNo(),
            'product_id' => $data['product_id'],
            'quantity' => $data['quantity'],
            'from_branch_id' => $data['from_branch_id'],
            'to_branch_id' => $toBranch,
            'to_warehouse_id' => $data['to_warehouse_id'],
            'status' => StockTransfer::PENDING,
            'requested_by' => $user->id,
            'note' => $data['note'] ?? null,
        ]);

        return redirect()->route('transfers.show', $transfer->id)
            ->with('success', 'Request '.$transfer->reference_no.' sent. The giving branch (or the admin) has to approve it.');
    }

    public function show(StockTransfer $transfer)
    {
        $this->authorizeView($transfer);

        $transfer->load(['product.unit', 'fromBranch', 'toBranch', 'toWarehouse', 'requester', 'decider']);

        // which warehouses really gave / received the goods (written when it was approved)
        $movements = StockMovement::with('warehouse')
            ->where('ref_type', 'transfer')->where('ref_id', $transfer->id)
            ->orderBy('id')->get();

        return view('transfers.show', compact('transfer', 'movements'));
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

                $this->stock->transfer(
                    (int) $locked->product_id,
                    (int) $locked->from_branch_id,
                    (int) $toWarehouse,
                    (float) $locked->quantity,
                    $locked->id,
                    $locked->reference_no
                );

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
            ->with('success', 'Approved: the stock moved from '.($transfer->fromBranch->name ?? 'the giving branch').' to '.($transfer->toBranch->name ?? 'the receiving branch').'.');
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
