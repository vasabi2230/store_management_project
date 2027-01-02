<?php

namespace App\Exports;

use App\Models\StockMovement;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * ONE ROW PER PRODUCT of every transfer: reference, dates, branches, warehouses,
 * product code (IMEI / serial), name, quantity, who asked, who answered.
 *
 * The product code is written as TEXT, so an IMEI like 358240051111110 is not turned into
 * 3.5824E+14 and a code that starts with 0 keeps its zero.
 */
class StockTransfersExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStyles
{
    /** The column of "Product code" (see headings()) */
    private const CODE_COLUMN = 'I';

    public function __construct(private $transfers)
    {
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getColumn() === self::CODE_COLUMN && $cell->getRow() > 1 && $value !== null && $value !== '') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function headings(): array
    {
        return [
            'Reference',            // A
            'Date requested',       // B
            'Status',               // C
            'Type',                 // D
            'From branch',          // E
            'From warehouse',       // F
            'To branch',            // G
            'To warehouse',         // H
            'Product code (IMEI / serial)', // I  <- CODE_COLUMN
            'Product name',         // J
            'Category',             // K
            'Unit',                 // L
            'Quantity',             // M
            'Requested by',         // N
            'Note',                 // O
            'Answered by',          // P
            'Answered at',          // Q
            'Answer note',          // R
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->freezePane('A2');

        return [1 => ['font' => ['bold' => true]]];
    }

    public function array(): array
    {
        // what really moved (only approved transfers have it): [transfer][product][out|in] => "Warehouse (qty), ..."
        $moves = StockMovement::with('warehouse')
            ->where('ref_type', 'transfer')
            ->whereIn('ref_id', $this->transfers->pluck('id'))
            ->get()
            ->groupBy('ref_id');

        $rows = [];

        foreach ($this->transfers as $t) {
            $status = $t->status === 'pending' ? 'Waiting' : ucfirst($t->status);

            foreach ($t->items as $item) {
                $product = $item->product;
                [$from, $to] = $this->warehousesOf($t, $item->product_id, $moves->get($t->id));

                $rows[] = [
                    $t->reference_no,
                    $t->created_at?->format('d-m-Y H:i'),
                    $status,
                    $t->typeLabel(),
                    $t->fromBranch->name ?? '',
                    $from,
                    $t->toBranch->name ?? '',
                    $to,
                    $product->code ?? '',
                    $product->name ?? '',
                    $product->category->name ?? '',
                    $product->unit->name ?? '',
                    (float) $item->quantity,
                    $t->requester->name ?? '',
                    $t->note,
                    $t->decider->name ?? '',
                    $t->decided_at?->format('d-m-Y H:i'),
                    $t->decision_note,
                ];
            }
        }

        return $rows;
    }

    /** [from warehouses, to warehouses] as text. */
    private function warehousesOf($transfer, $productId, $movements): array
    {
        if ($movements) {
            $mine = $movements->where('product_id', $productId);

            $text = function ($rows) {
                return $rows->groupBy('warehouse_id')
                    ->map(fn ($g) => ($g->first()->warehouse->name ?? '#'.$g->first()->warehouse_id).' ('.rtrim(rtrim(number_format(abs($g->sum('quantity')), 2, '.', ''), '0'), '.').')')
                    ->implode(', ');
            };

            $out = $text($mine->where('quantity', '<', 0));
            $in = $text($mine->where('quantity', '>', 0));

            if ($out !== '' || $in !== '') {
                return [$out, $in];
            }
        }

        // not approved (yet): what was asked
        $from = $transfer->is_internal
            ? ($transfer->fromWarehouse->name ?? '')
            : 'Automatic ('.($transfer->fromBranch->name ?? '').')';

        return [$from, $transfer->toWarehouse->name ?? ''];
    }
}
