@extends('layouts.app')

@section('title', __('dashboard.title'))

@section('content')
<h1 class="h3 mb-4">{{ __('dashboard.title') }}</h1>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card p-3"><div class="text-muted">{{ __('dashboard.accounts') }}</div><div class="stat">{{ $ownerCount }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card p-3"><div class="text-muted">{{ __('dashboard.leads') }}</div><div class="stat">{{ $leadCount }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card p-3"><div class="text-muted">{{ __('dashboard.contracts') }}</div><div class="stat">{{ $saleCount }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card p-3"><div class="text-muted">{{ __('dashboard.claims') }}</div><div class="stat">{{ $claimCount }}</div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card p-3"><div class="text-muted">{{ __('dashboard.active_contracts') }}</div><div class="stat">{{ $activeCount }}</div></div></div>
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <div class="text-muted">{{ __('dashboard.expiring_count') }}</div>
            <div class="stat">{{ $expiringCount }}</div>
            <a href="{{ route('reports.expiring') }}" class="small">{{ __('dashboard.view_report') }}</a>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <div class="text-muted">{{ __('dashboard.unpaid_contracts') }}</div>
            <div class="stat">{{ $unpaidCount }}</div>
            <a href="{{ route('reports.balances') }}" class="small">{{ __('dashboard.view_balances') }}</a>
        </div>
    </div>
    <div class="col-6 col-md-3"><div class="card p-3"><div class="text-muted">{{ __('dashboard.open_remainder') }}</div><div class="stat">{{ number_format((float) $unpaidTotal, 2) }}</div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong>{{ __('dashboard.by_year') }}</strong>
                <a href="{{ route('reports.production') }}" class="btn btn-sm btn-outline-secondary">{{ __('dashboard.view_production') }}</a>
            </div>
            @include('dashboard.chart-columns', ['rows' => $byYear])
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card p-3 h-100">
            <strong class="d-block mb-3">{{ __('dashboard.by_status') }}</strong>
            @include('dashboard.chart-bars', ['rows' => $byStatus])
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <strong class="d-block mb-3">{{ __('dashboard.by_type') }}</strong>
            @include('dashboard.chart-bars', ['rows' => $byType])
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <strong class="d-block mb-3">{{ __('dashboard.by_company') }}</strong>
            @include('dashboard.chart-bars', ['rows' => $byCompany])
        </div>
    </div>
</div>

<div class="card p-3 mb-4">
    <strong class="d-block mb-3">{{ __('dashboard.by_month', ['year' => $chartYear]) }}</strong>
    @include('dashboard.chart-columns', ['rows' => $byMonth])
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>{{ __('dashboard.expiring', ['days' => 30]) }}</strong>
        <a href="{{ route('reports.expiring') }}" class="btn btn-sm btn-outline-secondary">{{ __('dashboard.view_report') }}</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
            <tr>
                <th>{{ __('common.contract') }}</th>
                <th>{{ __('common.owner') }}</th>
                <th>{{ __('common.company') }}</th>
                <th>{{ __('common.type') }}</th>
                <th>{{ __('common.end_date') }}</th>
            </tr>
            </thead>
            <tbody>
            @forelse($expiring as $sale)
                <tr>
                    <td><a href="{{ route('sales.show', $sale) }}">{{ $sale->saleId }}</a></td>
                    <td>{{ $sale->owner?->fullName() }}</td>
                    <td>{{ $sale->company ?: '—' }}</td>
                    <td>{{ \App\Enums\InsuranceType::labelFor($sale->insuranceType) }}</td>
                    <td>{{ optional($sale->endDate)->format('Y-m-d') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted">{{ __('dashboard.none_expiring') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
