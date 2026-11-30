<?php

namespace App\Exports;

use App\Models\Sale;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Border;

class SalesExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison
{
    protected array $selectedIds;

    protected int $rowNumber = 0;

    // [$$-409] locks the symbol to US dollar, so Excel does not swap in ៛
    protected string $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* "-"??_);_(@_)';

    public function __construct(array $selectedIds = [])
    {
        $this->selectedIds = $selectedIds;
    }

    public function collection()
    {
        $query = Sale::with('customer')->orderBy('id');

        if (! empty($this->selectedIds)) {
            $query->whereIn('id', $this->selectedIds);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'NO', 'Date', 'Reference No', 'Customer',
            'Grand Total', 'Paid', 'Balance', 'Payment Status',
        ];
    }

    public function map($sale): array
    {
        $grandTotal = (float) $sale->grand_total;
        $paid = (float) ($sale->getRawOriginal('paid') ?? 0);
        $balance = $grandTotal - $paid;

        return [
            ++$this->rowNumber,
            $sale->date ? Carbon::parse($sale->date)->format('d/m/Y H:i') : '',
            $sale->reference_no,
            $sale->customer ? $sale->customer->name : $sale->customer_id,
            $grandTotal,
            $paid,
            $balance,
            $sale->payment_status,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'E' => $this->usd,   // Grand Total
            'F' => $this->usd,   // Paid
            'G' => $this->usd,   // Balance
        ];
    }

    // the "Total" row under the data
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

                $sheet->setCellValue("D{$total}", 'Total');
                foreach (['E', 'F', 'G'] as $col) {
                    $sheet->setCellValue("{$col}{$total}", "=SUM({$col}2:{$col}{$last})");
                    $sheet->getStyle("{$col}{$total}")->getNumberFormat()->setFormatCode($this->usd);
                }
                $sheet->getStyle("A{$total}:H{$total}")->getFont()->setBold(true);
                $sheet->getStyle("D{$total}")->getAlignment()->setHorizontal('right');
                $sheet->getStyle("A{$total}:H{$total}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
