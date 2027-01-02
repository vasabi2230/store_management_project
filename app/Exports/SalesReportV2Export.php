<?php

namespace App\Exports;

use App\Models\Sale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesReportV2Export implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithColumnFormatting, WithStrictNullComparison, WithEvents
{
    private array $invoiceMerges = [];   // [startRow, endRow]
    private int $lastRow = 1;

    public function __construct(private array $f = []) {}

    public function headings(): array
    {
        return ['No', 'Date', 'Invoice', 'Customer', 'Phone', 'Address',
                'Product', 'Qty', 'Unit Price', 'Subtotal',
                'Shipping', 'Discount','Return Qty', 'Return Money' , 'Grand Total', 'Paid', 'Balance',
                'Payment Status'];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function collection(): Collection
    {
        $f = $this->f;
        $this->invoiceMerges = [];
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

        // returned qty and money per invoice line
        $returned = DB::table('tbl_sale_return_items')
            ->whereIn('sale_item_id', $sales->flatMap->items->pluck('id'))
            ->groupBy('sale_item_id')
            ->selectRaw('sale_item_id, SUM(quantity) as qty, SUM(subtotal) as money')
            ->get()
            ->keyBy('sale_item_id');

        $rows = collect();
        $row = 2;   // row 1 is the heading
        $no = 0;
        $tQty = $tSub = $tShip = $tDisc= $tRetQty = $tRetMoney  = $tGrand = $tPaid = $tBal = 0;

        foreach ($sales as $sale) {
            $items = $sale->items;

            if (!empty($f['product_id'])) {
                $items = $items->where('product_id', (int) $f['product_id']);
            }

            $grand = (float) $sale->grand_total;
            $paid = (float) ($sale->getRawOriginal('paid') ?? 0);
            $bal = round($grand - $paid, 2);
            $ship = (float) ($sale->shipping ?? 0);
            $pct = (float) ($sale->discount_percent ?? 0);
            $disc = round($pct > 0 ? (float) $sale->total * $pct / 100 : (float) ($sale->discount_dollar ?? 0), 2);
            $no++;
            $invoiceStart = $row;

            foreach ($items->values() as $i => $item) {
                $first = $i === 0;
                $ret = $returned->get($item->id);
                $qty = (float) $item->quantity;
                $sub = (float) ($item->subtotal ?? ($qty * (float) $item->unit_price));
                $retQty = (float) ($ret->qty ?? 0);
                $retMoney = (float) ($ret->money ?? 0);

                $rows->push([
                    $first ? $no : '',
                    $first && $sale->date ? Carbon::parse($sale->date)->format('d/m/Y H:i') : '',
                    $first ? $sale->reference_no : '',
                    $first ? ($sale->customer->name ?? 'N/A') : '',
                    $first ? ($sale->customer->phone ?? '') : '',
                    $first ? ($sale->customer->address ?? '') : '',
                    $item->product->name ?? '',
                    $qty,
                    (float) $item->unit_price,
                    round($sub, 2),
                    $first ? $ship : '',
                    $first ? $disc : '',
                    $retQty,
                    $retMoney,
                    $first ? $grand : '',
                    $first ? $paid : '',
                    $first ? $bal : '',
                    $first ? ucfirst($sale->payment_status ?: 'pending') : '',
                  
                ]);

                $tQty += $qty;
                $tSub += $sub;
                $tRetQty += $retQty;
                $tRetMoney += $retMoney;
                if ($first) {
                    $tShip += $ship;
                    $tDisc += $disc;
                    $tGrand += $grand;
                    $tPaid += $paid;
                    $tBal += $bal;
                }

                $row++;
            }

            if ($row - 1 > $invoiceStart) {
                $this->invoiceMerges[] = [$invoiceStart, $row - 1];
            }
        }

        $rows->push([
            '', '', '', 'TOTAL', '', '', '',
            $tQty, '', round($tSub, 2),
            round($tShip, 2), round($tDisc, 2),$tRetQty, round($tRetMoney, 2), round($tGrand, 2), round($tPaid, 2), round($tBal, 2),
            
        ]);

        $this->lastRow = $row;   // the TOTAL row

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // invoice columns merged over the invoice's product rows
                $mergeCols = ['A', 'B', 'C', 'D', 'E', 'F', 'K', 'L', 'O', 'P','Q','R'];

                foreach ($this->invoiceMerges as [$s, $e]) {
                    foreach ($mergeCols as $col) {
                        $sheet->mergeCells("{$col}{$s}:{$col}{$e}");
                    }
                }

                $range = "A1:R{$this->lastRow}";
                $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("A1:A{$this->lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$this->lastRow}:R{$this->lastRow}")->getFont()->setBold(true);
            },
        ];
    }

    public function columnFormats(): array
    {
        $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* 0.00_);_(@_)';

        return [
            'I' => $usd, 'J' => $usd, 'K' => $usd, 'L' => $usd,
            'N' => $usd, 'O' => $usd, 'Q' => $usd, 'R' => $usd,
        ];
    }
}