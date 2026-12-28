<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** One row per product, one column per warehouse (the branch is in the heading), and the total. */
class StockExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function __construct(
        private $products,
        private $warehouses,
        private array $cells
    ) {
    }

    public function headings(): array
    {
        $heads = ['Code', 'Name', 'Category', 'Unit'];

        foreach ($this->warehouses as $warehouse) {
            $heads[] = ($warehouse->branch->name ?? 'No branch').' - '.$warehouse->name;
        }

        $heads[] = 'Total';

        return $heads;
    }

    public function array(): array
    {
        $rows = [];
        $sums = array_fill_keys($this->warehouses->pluck('id')->all(), 0.0);
        $grand = 0.0;

        foreach ($this->products as $product) {
            $row = [$product->code, $product->name, $product->category->name ?? 'N/A', $product->unit->name ?? 'N/A'];
            $total = 0.0;

            foreach ($this->warehouses as $warehouse) {
                $qty = (float) ($this->cells[$product->id][$warehouse->id] ?? 0);
                $row[] = $qty;
                $total += $qty;
                $sums[$warehouse->id] += $qty;
            }

            $row[] = $total;
            $grand += $total;
            $rows[] = $row;
        }

        // the last line: the total of every column
        $footer = ['', 'TOTAL', '', ''];
        foreach ($this->warehouses as $warehouse) {
            $footer[] = $sums[$warehouse->id];
        }
        $footer[] = $grand;
        $rows[] = $footer;

        return $rows;
    }
}
