@extends('layouts.app')

@section('title', 'No permission - Store Manager')

@section('content')
    <div class="text-center py-5">
        <i class="fa-solid fa-lock text-danger" style="font-size: 3rem;"></i>
        <h3 class="fw-bold mt-3">No permission</h3>
        <p class="text-muted mb-4">{{ $exception->getMessage() ?: 'You are not allowed to open this page.' }}</p>
        <a href="{{ url('dashboard') }}" class="btn btn-primary">
            <i class="fa-solid fa-house me-1"></i> Back to the dashboard
        </a>
    </div>
@endsection
