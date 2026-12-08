<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductsReportExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithColumnFormatting, WithStrictNullComparison
{
    public function __construct(
        private $products,
        private array $move,
        private array $totals
    ) {}

    public function headings(): array
    {
        return ['No', 'Code', 'Product', 'Category', 'Cost',
                'Old Stock', 'Product IN', 'Product OUT (Sold)', 'Balance (Qty)', 'Balance Value'];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function collection(): Collection
    {
        $rows = collect();
        $no = 0;

        foreach ($this->products as $p) {
            $m = $this->move[$p->id] ?? ['old' => 0, 'in' => 0, 'out' => 0, 'balance' => 0];
            $cost = (float) $p->cost;
            $no++;

            $rows->push([
                $no,
                $p->code,
                $p->name,
                $p->category->name ?? '-',
                $cost,
                (float) $m['old'],
                (float) $m['in'],
                (float) $m['out'],
                (float) $m['balance'],
                round($m['balance'] * $cost, 2),
            ]);
        }

        $rows->push([
            '', '', '', 'TOTAL', '',
            (float) ($this->totals['old'] ?? 0),
            (float) ($this->totals['in'] ?? 0),
            (float) ($this->totals['out'] ?? 0),
            (float) ($this->totals['balance'] ?? 0),
            (float) ($this->totals['value'] ?? 0),
        ]);

        return $rows;
    }

    public function columnFormats(): array
    {
        $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* 0.00_);_(@_)';

        return ['E' => $usd, 'J' => $usd];
    }
}