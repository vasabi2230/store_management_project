<?php

namespace App\Exports;

use App\Models\Product;
use App\Models\Warehouse;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** The selected products, with the stock of EVERY warehouse (branch - warehouse) and the total. */
class ProductsExport implements FromCollection, WithHeadings, WithMapping
{
    protected $selectedIds;

    protected $warehouses;

    public function __construct($selectedIds = [])
    {
        $this->selectedIds = $selectedIds;
        $this->warehouses = Warehouse::with('branch')->orderBy('branch_id')->orderBy('id')->get();
    }

    public function collection()
    {
        $query = Product::with(['category', 'unit', 'stocks']);

        if (! empty($this->selectedIds)) {
            $query->whereIn('id', $this->selectedIds);
        }

        return $query->get();
    }

    public function headings(): array
    {
        $heads = ['Code', 'Name', 'Category', 'Unit', 'Cost Price', 'Selling Price'];

        foreach ($this->warehouses as $warehouse) {
            $heads[] = ($warehouse->branch->name ?? 'No branch').' - '.$warehouse->name;
        }

        $heads[] = 'Total quantity';

        return $heads;
    }

    public function map($product): array
    {
        $byWarehouse = $product->stocks->pluck('quantity', 'warehouse_id');

        $row = [
            $product->code,
            $product->name,
            $product->category->name ?? 'N/A',
            $product->unit->name ?? 'N/A',
            $product->cost,
            $product->price,
        ];

        foreach ($this->warehouses as $warehouse) {
            $row[] = (float) ($byWarehouse[$warehouse->id] ?? 0);
        }

        $row[] = (float) $product->stocks->sum('quantity');

        return $row;
    }
}
