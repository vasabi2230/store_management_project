@extends('layouts.app')

@section('title', $user->name . ' - Staff Report')

@section('content')
@php
    $dur = function ($s) {
        $s = max((int) $s, 0);
        return floor($s / 3600) . 'h ' . str_pad((string) floor(($s % 3600) / 60), 2, '0', STR_PAD_LEFT) . 'm';
    };
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-user me-1"></i> {{ $user->name }}</h3>
        <span class="text-muted small">
            {{ $user->email }}
            @if(request('start_date') || request('end_date'))
                &middot; {{ request('start_date') ?: 'start' }} to {{ request('end_date') ?: 'today' }}
            @endif
        </span>
    </div>
    <a href="{{ route('reports.staff', request()->only('start_date', 'end_date')) }}" class="btn btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Staff Report
    </a>
</div>

<div class="row g-3">

    {{-- logins --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body border-bottom"><h5 class="fw-bold mb-0">Logins</h5></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Login</th>
                            <th>Logout</th>
                            <th class="text-end pe-3">Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logins as $l)
                            @php $end = $l->logout_at ?? $l->last_seen_at; @endphp
                            <tr>
                                <td class="ps-3">
                                    {{ $l->login_at->format('d-m-Y H:i') }}
                                    <div class="text-muted small">{{ $l->ip_address }}</div>
                                </td>
                                <td>{{ $l->logout_at ? $l->logout_at->format('d-m-Y H:i') : 'no logout' }}</td>
                                <td class="text-end pe-3 fw-bold">{{ $dur($end->getTimestamp() - $l->login_at->getTimestamp()) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-muted">No logins.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- invoices --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body border-bottom"><h5 class="fw-bold mb-0">Invoices <span class="text-muted fw-normal small">(latest 100)</span></h5></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Invoice</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th class="text-end">Net total</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end pe-3">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $s)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $s->reference_no }}</td>
                                <td>{{ $s->date ? \Carbon\Carbon::parse($s->date)->format('d-m-Y H:i') : '' }}</td>
                                <td>{{ $s->customer->name ?? 'N/A' }}</td>
                                <td class="text-end fw-bold">${{ number_format($s->grand_total, 2) }}</td>
                                <td class="text-end text-success">${{ number_format($s->getRawOriginal('paid') ?? 0, 2) }}</td>
                                <td class="text-end text-danger pe-3">${{ number_format($s->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">No invoices.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection