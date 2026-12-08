<?php

namespace App\Exports;

use App\Http\Controllers\SalePaymentController;
use App\Models\SalePayment;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

class SalePaymentsExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping, WithStrictNullComparison
{
    protected array $selectedIds;

    protected int $rowNumber = 0;

    public function __construct(array $selectedIds = [])
    {
        $this->selectedIds = $selectedIds;
    }

    public function collection()
    {
        $query = SalePayment::with('sale.customer')
            ->where('transaction', 'sale')
            ->orderByDesc('date')
            ->orderByDesc('id');

        if (! empty($this->selectedIds)) {
            $query->whereIn('id', $this->selectedIds);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return ['NO', 'Date', 'Receipt No', 'Sale Reference', 'Customer', 'Method', 'Note', 'Paid'];
    }

    public function map($payment): array
    {
        return [
            ++$this->rowNumber,
            $payment->date ? Carbon::parse($payment->date)->format('d/m/Y H:i') : '',
            $payment->reference_no,
            $payment->sale->reference_no ?? 'N/A',
            $payment->sale->customer->name ?? 'N/A',
            SalePaymentController::METHODS[$payment->paid_by] ?? ucfirst((string) $payment->paid_by),
            $payment->note ?? '',
            (float) $payment->amount,
        ];
    }

    // WithColumnFormatting REQUIRES this method (your class was missing it)
    public function columnFormats(): array
    {
        $usd = '_([$$-409]* #,##0.00_);_([$$-409]* \(#,##0.00\);_([$$-409]* "-"??_);_(@_)';

        return [
            'H' => $usd,
        ];
    }
}
