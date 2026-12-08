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

class StaffExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithColumnFormatting, WithStrictNullComparison
{
    public function __construct(private $rows, private array $totals) {}

    /** 3725 seconds -> "1h 02m" (same as the screen) */
    private function dur($s): string
    {
        $s = (int) $s;

        return floor($s / 3600).'h '.str_pad((string) floor(($s % 3600) / 60), 2, '0', STR_PAD_LEFT).'m';
    }

    public function headings(): array
    {
        return ['No', 'User', 'Role', 'Logins', 'Active Time', 'Last Login',
                'Invoices', 'Sales', 'Returns', 'Net Sales', 'Paid', 'Balance'];
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function collection(): Collection
    {
        $out = collect();
        $no = 0;

        foreach ($this->rows as $row) {
            $no++;
            $user = $row->user;

            $out->push([
                $no,
                $user ? $user->name : 'Old sales (made before the login system)',
                $user ? ucfirst($user->role) : '',
                (int) $row->logins,
                $user ? $this->dur($row->seconds) : '-',
                $user && $user->last_login_at ? $user->last_login_at->format('d/m/Y H:i') : '-',
                (int) $row->invoices,
                (float) $row->gross,
                -1 * abs((float) $row->returns),   // shown as a minus, like the screen
                (float) $row->net,
                (float) $row->paid,
                (float) $row->balance,
            ]);
        }

        $out->push([
            '', 'TOTAL', '',
            (int) ($this->totals['logins'] ?? 0),
            $this->dur($this->totals['seconds'] ?? 0),
            '',
            (int) ($this->totals['invoices'] ?? 0),
            (float) ($this->totals['gross'] ?? 0),
            -1 * abs((float) ($this->totals['returns'] ?? 0)),
            (float) ($this->totals['net'] ?? 0),
            (float) ($this->totals['paid'] ?? 0),
            (float) ($this->totals['balance'] ?? 0),
        ]);

        return $out;
    }

    public function columnFormats(): array
    {
        $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* 0.00_);_(@_)';

        return ['H' => $usd, 'I' => $usd, 'J' => $usd, 'K' => $usd, 'L' => $usd];
    }
}