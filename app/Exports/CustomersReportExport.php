<?php

namespace App\Exports;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomersReportExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithColumnFormatting, WithStrictNullComparison
{
      public function __construct(private $customers) {}

    public function headings(): array
    {
        return ['No', 'Customer', 'Invoice', 'Total Qty', 'Total', 'Paid', 'Balance'];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }
    
    public function collection()
    {
        $rows= collect();
        $no = 0;
        foreach($this-> customers as $c){
            $no++;
            $rows->push([
                $no,
                $c->name,
                (int) $c->invoices,
                (int) $c->qty,
                (float) $c->grand_total,
                (float) $c->paid,
                (float) $c->balance,
            ]);
        }
         $rows->push([
            '',
            'TOTAL',
            (int) $this->customers->sum('invoices'),
            (float) $this->customers->sum('qty'),
            (float) $this->customers->sum('grand_total'),
            (float) $this->customers->sum('paid'),
            (float) $this->customers->sum('balance'),
        ]);

        return $rows;
    }  
     public function columnFormats(): array
    {
        $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* 0.00_);_(@_)';

        return ['E' => $usd, 'F' => $usd, 'G' => $usd];
    }
}
