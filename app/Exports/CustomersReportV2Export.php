<?php

namespace App\Exports;

use App\Models\Sale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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

class CustomersReportV2Export implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithColumnFormatting, WithStrictNullComparison, WithEvents
{
    private array $customerMerges = [];   // [startRow, endRow]
    private array $invoiceMerges = [];    // [startRow, endRow]
    private int $lastRow = 1;

    public function __construct(private array $f = []) {}

    public function headings(): array
    {
        return ['No', 'Customer', 'Phone', 'Invoice', 'Date', 'Product', 'Qty',
                'Unit Price', 'Subtotal', 'Grand Total', 'Paid', 'Balance', 'Payment Status'];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function collection(): Collection
    {
        $f = $this->f;
        $this->customerMerges = [];
        $this->invoiceMerges = [];

        $sales = Sale::with(['customer', 'items.product'])
            ->when(!empty($f['search']), fn ($q) => $q->whereHas('customer',
                fn ($c) => $c->where('name', 'ilike', '%'.trim($f['search']).'%')))
            ->when(!empty($f['start_date']), fn ($q) => $q->whereDate('date', '>=', $f['start_date']))
            ->when(!empty($f['end_date']), fn ($q) => $q->whereDate('date', '<=', $f['end_date']))
            ->get()
            ->sortBy(fn ($s) => strtolower($s->customer->name ?? ''))
            ->groupBy('customer_id');

        $rows = collect();
        $row = 2;   // row 1 is the heading
        $no = 0;
        $tQty = $tSub = $tGrand = $tPaid = $tBal = 0;

        foreach ($sales as $customerSales) {
            $no++;
            $customer = $customerSales->first()->customer;
            $customerStart = $row;
            $firstOfCustomer = true;

            foreach ($customerSales->sortBy('date') as $sale) {
                $grand = (float) $sale->grand_total;
                $paid = (float) ($sale->getRawOriginal('paid') ?? 0);
                $bal = round($grand - $paid, 2);
                $invoiceStart = $row;

                foreach ($sale->items->values() as $i => $item) {
                    $first = $i === 0;
                    $qty = (float) $item->quantity;
                    $sub = (float) ($item->subtotal ?? ($qty * (float) $item->unit_price));

                    $rows->push([
                        $firstOfCustomer ? $no : '',
                        $firstOfCustomer ? ($customer->name ?? 'N/A') : '',
                        $firstOfCustomer ? ($customer->phone ?? '') : '',
                        $first ? $sale->reference_no : '',
                        $first && $sale->date ? Carbon::parse($sale->date)->format('d/m/Y H:i') : '',
                        $item->product->name ?? '',
                        $qty,
                        (float) $item->unit_price,
                        round($sub, 2),
                        $first ? $grand : '',
                        $first ? $paid : '',
                        $first ? $bal : '',
                        $first ? ucfirst($sale->payment_status ?: 'pending') : '',
                    ]);

                    $tQty += $qty;
                    $tSub += $sub;
                    if ($first) {
                        $tGrand += $grand;
                        $tPaid += $paid;
                        $tBal += $bal;
                    }

                    $firstOfCustomer = false;
                    $row++;
                }

                if ($row - 1 > $invoiceStart) {
                    $this->invoiceMerges[] = [$invoiceStart, $row - 1];
                }
            }

            if ($row - 1 > $customerStart) {
                $this->customerMerges[] = [$customerStart, $row - 1];
            }
        }

        $rows->push([
            '', 'TOTAL', '', '', '', '',
            $tQty, '', round($tSub, 2), round($tGrand, 2), round($tPaid, 2), round($tBal, 2), '',
        ]);

        $this->lastRow = $row;   // the TOTAL row

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // customer: No, Customer, Phone merged over all of the customer's rows
                foreach ($this->customerMerges as [$s, $e]) {
                    foreach (['A', 'B', 'C'] as $col) {
                        $sheet->mergeCells("{$col}{$s}:{$col}{$e}");
                    }
                }

                // invoice: Invoice, Date, Grand Total, Paid, Balance, Status merged over its product rows
                foreach ($this->invoiceMerges as [$s, $e]) {
                    foreach (['D', 'E', 'J', 'K', 'L', 'M'] as $col) {
                        $sheet->mergeCells("{$col}{$s}:{$col}{$e}");
                    }
                }

                $range = "A1:M{$this->lastRow}";
                $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("A1:A{$this->lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$this->lastRow}:M{$this->lastRow}")->getFont()->setBold(true);
            },
        ];
    }

    public function columnFormats(): array
    {
        $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* 0.00_);_(@_)';

        return ['H' => $usd, 'I' => $usd, 'J' => $usd, 'K' => $usd, 'L' => $usd];
    }
}