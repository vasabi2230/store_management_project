<?php

namespace App\Imports;

use App\Models\Warehouse;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class WarehousesImport implements SkipsEmptyRows, ToModel, WithHeadingRow
{
    /**
     * Expected heading row: branch_id, name
     */
    public function model(array $row)
    {
        if (empty($row['name'])) {
            return null;
        }

        return new Warehouse([
            'branch_id' => $row['branch_id'] ?: null,
            'name' => trim($row['name']),
        ]);
    }
}
