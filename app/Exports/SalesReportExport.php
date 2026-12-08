<?php

namespace App\Exports;

use App\Models\Sale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesReportExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithColumnFormatting, WithStrictNullComparison
{
    public function __construct(private array $f = []) {}

    public function headings(): array
    {
        return ['No', 'Date', 'Invoice', 'Customer', 'Phone', 'Address', 'Product', 'Qty',
                'Total', 'Shipping', 'Discount', 'Grand Total', 'Paid', 'Balance',
                'Payment Status', 'Return Qty', 'Return Money'];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function collection(): Collection
    {
        $f = $this->f;
        $status = array_filter((array) ($f['payment_status'] ?? []));

        $sales = Sale::with(['customer', 'items.product'])
            ->when(!empty($f['customer_id']), fn ($q) => $q->where('customer_id', $f['customer_id']))
            ->when(!empty($f['reference_no']), fn ($q) => $q->where('reference_no', 'ILIKE', '%'.$f['reference_no'].'%'))
            ->when($status, fn ($q) => $q->whereIn('payment_status', $status))
            ->when(!empty($f['product_id']), fn ($q) => $q->whereHas('items', fn ($i) => $i->where('product_id', $f['product_id'])))
            ->when(!empty($f['start_date']), fn ($q) => $q->where('date', '>=', $f['start_date']))
            ->when(!empty($f['end_date']), fn ($q) => $q->where('date', '<=', $f['end_date']))
            ->orderByDesc('date')
            ->get();

        $returned = DB::table('tbl_sale_return_items')
            ->whereIn('sale_item_id', $sales->flatMap->items->pluck('id'))
            ->groupBy('sale_item_id')
            ->selectRaw('sale_item_id, SUM(quantity) as qty, SUM(subtotal) as money')
            ->get()
            ->keyBy('sale_item_id');

        $rows = collect();
        $no = 0;

        foreach ($sales as $sale) {
            $items = $sale->items;

            if (!empty($f['product_id'])) {
                $items = $items->where('product_id', (int) $f['product_id']);
            }

            $grand = (float) $sale->grand_total;
            $paid = (float) ($sale->getRawOriginal('paid') ?? 0);
            $pct = (float) ($sale->discount_percent ?? 0);
            $disc = $pct > 0 ? (float) $sale->total * $pct / 100 : (float) ($sale->discount_dollar ?? 0);
            $no++;

            foreach ($items->values() as $i => $item) {
                $first = $i === 0;
                $ret = $returned->get($item->id);
                $lineTotal = (float) ($item->subtotal ?? ($item->quantity * $item->unit_price));

                $rows->push([
                    $first ? $no : '',
                    $first && $sale->date ? Carbon::parse($sale->date)->format('d/m/Y H:i') : '',
                    $first ? $sale->reference_no : '',
                    $first ? ($sale->customer->name ?? 'N/A') : '',
                    $first ? ($sale->customer->phone ?? '') : '',
                    $first ? ($sale->customer->address ?? '') : '',
                    $item->product->name ?? '',
                    (float) $item->quantity,
                    round($lineTotal, 2),                                          // I Total
                    $first ? (float) ($sale->shipping ?? 0) : 0,                   // J Shipping
                    $first ? round($disc, 2) : 0,                                  // K Discount
                    $first ? $grand : 0,                                           // L Grand Total
                    $first ? $paid : 0,                                            // M Paid
                    $first ? round($grand - $paid, 2) : 0,                         // N Balance
                    $first ? ucfirst($sale->payment_status ?: 'pending') : '',     // O Payment Status  <-- was missing
                    (float) ($ret->qty ?? 0),                                      // P Return Qty
                    (float) ($ret->money ?? 0),                                    // Q Return Money
                ]);
            }
        }

        return $rows;
    }

    public function columnFormats(): array
    {
        $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* 0.00_);_(@_)';

        return [
            'I' => $usd,
            'J' => $usd,
            'K' => $usd,
            'L' => $usd,
            'M' => $usd,
            'N' => $usd,
            'Q' => $usd,
        ];
    }
}