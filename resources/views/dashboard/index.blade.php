@extends('layouts.app')

@section('title', __('shms.nav_dashboard') . ' — SHMS')

@section('content')
<div class="space-y-4 max-w-[1440px] mx-auto">
    {{-- Compact 1-row ERP header bar --}}
    @include('dashboard.partials.header')

    {{-- Primary KPI cards --}}
    @include('dashboard.partials.kpi-grid')

    {{-- Main workspace (8) + side rail (4) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        <div class="lg:col-span-8 space-y-4 min-w-0">
            @include('dashboard.partials.analytics-charts')
            @include('dashboard.partials.management-attention')
            @include('dashboard.partials.centre-performance')
            @include('dashboard.partials.clinical-panels')
            @include('dashboard.partials.finance-panels')
        </div>

        <aside class="lg:col-span-4 space-y-4 min-w-0">
            @include('dashboard.partials.quick-actions')
            @include('dashboard.partials.alerts')
            @include('dashboard.partials.pulse')
            @include('dashboard.partials.domain-panels')
        </aside>
    </div>
</div>
@endsection
