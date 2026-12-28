@extends('layouts.app')

@section('title', $transfer->reference_no.' - Stock transfer')

@section('content')
    @php
        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.') ?: '0';
        $badge = ['pending' => 'bg-warning text-dark', 'completed' => 'bg-success', 'rejected' => 'bg-danger', 'cancelled' => 'bg-secondary'];
        $me = auth()->user();
        $branchStock = $transfer->product_id ? app(\App\Services\StockService::class)->available($transfer->product_id, $transfer->from_branch_id) : 0;
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-0">
                {{ $transfer->reference_no }}
                <span class="badge {{ $badge[$transfer->status] ?? 'bg-secondary' }} fs-6 align-middle">{{ $transfer->status === 'pending' ? 'Waiting' : ucfirst($transfer->status) }}</span>
            </h3>
            <span class="text-muted small">Asked {{ $transfer->created_at?->format('d-m-Y H:i') }} by {{ $transfer->requester->name ?? 'System' }}</span>
        </div>
        <a href="{{ route('transfers.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to transfers
        </a>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <span class="text-muted small d-block">Product</span>
                            <strong class="fs-5">{{ $transfer->product->name ?? 'N/A' }}</strong>
                            <span class="badge bg-light text-dark border ms-1">{{ $transfer->product->code ?? '' }}</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Quantity</span>
                            <strong class="fs-5 text-primary">{{ $fmt($transfer->quantity) }}</strong>
                            <small class="text-muted">{{ $transfer->product->unit->name ?? '' }}</small>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small d-block">From (gives)</span>
                            <strong>{{ $transfer->fromBranch->name ?? '-' }}</strong>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small d-block">To (receives)</span>
                            <strong>{{ $transfer->toBranch->name ?? '-' }}</strong>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted small d-block">Into warehouse</span>
                            <strong>{{ $transfer->toWarehouse->name ?? '-' }}</strong>
                        </div>
                        @if ($transfer->note)
                            <div class="col-12">
                                <span class="text-muted small d-block">Note of the person who asked</span>
                                <div class="bg-light rounded p-2">{{ $transfer->note }}</div>
                            </div>
                        @endif
                        @if ($transfer->decided_at)
                            <div class="col-12">
                                <span class="text-muted small d-block">Answered by {{ $transfer->decider->name ?? '-' }} on {{ $transfer->decided_at->format('d-m-Y H:i') }}</span>
                                @if ($transfer->decision_note)
                                    <div class="bg-light rounded p-2">{{ $transfer->decision_note }}</div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            {{-- answer --}}
            @if ($transfer->canBeDecidedBy($me))
                @can('transfers.edit')
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <h5 class="fw-bold">Your answer</h5>
                            <p class="small text-muted mb-2">
                                {{ $transfer->fromBranch->name ?? 'This branch' }} has
                                <strong class="{{ $branchStock + 0.0001 < $transfer->quantity ? 'text-danger' : 'text-success' }}">{{ $fmt($branchStock) }}</strong>
                                of this product now.
                            </p>
                            <form method="POST" id="answerForm" action="{{ route('transfers.approve', $transfer->id) }}">
                                @csrf
                                <textarea name="decision_note" class="form-control mb-2" rows="2" placeholder="Note (optional)"></textarea>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-success flex-fill"
                                            onclick="return confirm('Approve? The stock will move now.');">
                                        <i class="fa-solid fa-check me-1"></i> Approve
                                    </button>
                                    <button type="submit" class="btn btn-outline-danger flex-fill"
                                            formaction="{{ route('transfers.reject', $transfer->id) }}"
                                            onclick="return confirm('Reject this request?');">
                                        <i class="fa-solid fa-xmark me-1"></i> Reject
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endcan
            @elseif ($transfer->isPending())
                <div class="alert alert-warning">
                    <i class="fa-solid fa-hourglass-half me-2"></i>
                    Waiting for the admin or a person of <strong>{{ $transfer->fromBranch->name ?? 'the giving branch' }}</strong>.
                </div>
            @endif

            {{-- cancel --}}
            @if ($transfer->canBeCancelledBy($me))
                <form method="POST" action="{{ route('transfers.cancel', $transfer->id) }}" class="mb-3">
                    @csrf
                    <button class="btn btn-outline-secondary w-100" onclick="return confirm('Cancel this request?');">
                        <i class="fa-solid fa-ban me-1"></i> Cancel my request
                    </button>
                </form>
            @endif

            {{-- what really moved --}}
            @if ($movements->isNotEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="fw-bold">Stock that moved</h5>
                        <table class="table table-sm mb-0">
                            <thead class="table-light"><tr><th>Warehouse</th><th class="text-end">Quantity</th></tr></thead>
                            <tbody>
                                @foreach ($movements as $m)
                                    <tr>
                                        <td>{{ $m->warehouse->name ?? '#'.$m->warehouse_id }}</td>
                                        <td class="text-end fw-bold {{ $m->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $fmt($m->quantity) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
