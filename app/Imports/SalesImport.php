<?php

namespace App\Imports;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;

class SalesImport implements ToModel
{
    /**
     * @return Model|null
     */
    public function model(array $row)
    {
        return new Sale([
            //
        ]);
    }
}
