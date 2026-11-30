<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * Sales report export: one row per invoice, with its product names and quantity,
 * and a Total row at the bottom made of SUM formulas.
 */
class SalesReportExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison
{
    protected Collection $sales;

    protected $names;               // sale_id => "Product A, Product B"

    protected int $rowNumber = 0;

    // [$$-409] locks the symbol to US dollar, so Excel does not swap in ៛
    protected string $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* "-"??_);_(@_)';

    public function __construct(Collection $sales, $names)
    {
        $this->sales = $sales;
        $this->names = $names;
    }

    public function collection()
    {
        return $this->sales;
    }

    public function headings(): array
    {
        return [
            'NO', 'Date', 'Reference', 'Customer', 'Product Name',
            'Total Qty', 'Total', 'Shipping', 'Discount', 'Grand Total', 'Paid', 'Balance', 'Status',
        ];
    }

    public function map($sale): array
    {
        $total = (float) $sale->total;
        $grand = (float) $sale->grand_total;
        $paid = (float) ($sale->getRawOriginal('paid') ?? 0);

        // discount in dollars: a % discount is worked out on the sale's Total
        $percent = (float) ($sale->discount_percent ?? 0);
        $dollar = (float) ($sale->discount_dollar ?? 0);
        $discount = $percent > 0 ? $total * $percent / 100 : $dollar;

        return [
            ++$this->rowNumber,
            $sale->date ? Carbon::parse($sale->date)->format('d/m/Y H:i') : '',
            $sale->reference_no,
            $sale->customer ? $sale->customer->name : '',
            $this->names[$sale->id] ?? '',
            (float) $sale->qty,
            $total,
            (float) $sale->shipping,
            $discount,
            $grand,
            $paid,
            $grand - $paid,
            $sale->payment_status,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'F' => '0',   // Total Qty
            'G' => $this->usd,   // Total
            'H' => $this->usd,   // Shipping
            'I' => $this->usd,   // Discount
            'J' => $this->usd,   // Grand Total
            'K' => $this->usd,   // Paid
            'L' => $this->usd,   // Balance
        ];
    }

    // the "Total" row under the data: SUM formulas
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $last = $sheet->getHighestRow();   // last data row
                if ($last < 2) {
                    return;                        // no data rows, no total
                }
                $total = $last + 1;

                $sheet->setCellValue("E{$total}", 'Total');
                foreach (['F', 'G', 'H', 'I', 'J', 'K', 'L'] as $col) {
                    $sheet->setCellValue("{$col}{$total}", "=SUM({$col}2:{$col}{$last})");
                    $sheet->getStyle("{$col}{$total}")->getNumberFormat()
                        ->setFormatCode($col === 'F' ? '0' : $this->usd);
                }

                $sheet->getStyle("A{$total}:M{$total}")->getFont()->setBold(true);
                $sheet->getStyle("E{$total}")->getAlignment()->setHorizontal('right');
                $sheet->getStyle("A{$total}:M{$total}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
