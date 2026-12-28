@extends('layouts.app')

@section('title', __('shms.nav_hr') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $currency = \App\Models\AppSetting::getVal('default_currency', 'TZS') ?: 'TZS';
    $presentPct = $totalStaff > 0 ? (int) round(($presentCount / $totalStaff) * 100) : 0;
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-16 lg:pb-6">
    {{-- Compact ERP Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 flex-wrap">
            <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">{{ __('shms.nav_hr') }}</h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">{{ $totalStaff }} {{ $sw ? 'Watumishi' : 'Staff' }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('organization.structure') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-semibold transition">
                <svg class="w-4 h-4 text-[#0D9488]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v4.5m0 0H7.5m4.5 0h4.5M7.5 9v4.5m9-4.5v4.5M4.5 13.5h6v6h-6v-6zm9 0h6v6h-6v-6zM9 2.25h6v3h-6v-3z"/></svg>
                {{ $sw ? 'Muundo wa Taasisi' : 'Live Org Chart' }}
            </a>
            <a href="{{ route('hr.payroll.pdf', ['payroll_month' => now()->format('Y-m')]) }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                {{ $sw ? 'PDF Mishahara' : 'Payroll PDF' }}
            </a>
            <button type="button" onclick="openHrLeaveModal()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer transition">
                + {{ $sw ? 'Omba Likizo' : 'Request Leave' }}
            </button>
        </div>
    </div>

    {{-- 4 Actionable HR KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('hr.index', ['tab' => 'employees']) }}"
           class="bg-white border {{ $tab === 'employees' ? 'border-[#0F172A] ring-1 ring-[#0F172A]/10' : 'border-slate-200 hover:border-slate-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $sw ? 'Jumla ya Watumishi' : 'Total Staff' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $totalStaff }}</span>
                <span class="text-[11px] text-slate-500">{{ $sw ? 'Hai' : 'Active' }}</span>
            </div>
        </a>

        <a href="{{ route('hr.index', ['tab' => 'attendance', 'date' => $workDate]) }}"
           class="bg-white border {{ $tab === 'attendance' ? 'border-[#0D9488] ring-1 ring-[#0D9488]/20' : 'border-slate-200 hover:border-teal-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#0D9488]">{{ $sw ? 'Waliofika Leo' : 'Present Today' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0D9488]">{{ $presentCount }}</span>
                <span class="text-[11px] font-mono text-slate-500">{{ $presentPct }}%</span>
            </div>
        </a>

        <a href="{{ route('hr.index', ['tab' => 'leave']) }}"
           class="bg-white border {{ $tab === 'leave' ? 'border-[#D97706] ring-1 ring-[#D97706]/20' : 'border-slate-200 hover:border-amber-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide {{ $pendingLeaveCount > 0 ? 'text-[#D97706]' : 'text-slate-500' }}">{{ $sw ? 'Likizo Zinazosubiri' : 'Pending Leave' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $pendingLeaveCount > 0 ? 'text-[#D97706]' : 'text-[#0F172A]' }}">{{ $pendingLeaveCount }}</span>
                <span class="text-[11px] text-slate-500">{{ $leaveRequests->count() }} {{ $sw ? 'jumla' : 'total' }}</span>
            </div>
        </a>

        <a href="{{ route('hr.index', ['tab' => 'payroll']) }}"
           class="bg-white border {{ $tab === 'payroll' ? 'border-[#0F172A] ring-1 ring-[#0F172A]/10' : 'border-slate-200 hover:border-slate-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $sw ? 'Mishahara ya Mwezi' : 'Monthly Payroll' }}</div>
            <div class="mt-1 text-lg sm:text-xl font-extrabold font-mono text-[#0F172A] truncate">{{ $currency }} {{ number_format($monthlyPayrollTotal, 0) }}</div>
        </a>
    </div>

    {{-- Chart #8: Staff Attendance Split Bar (Pure SVG/CSS) --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4">
        <div class="flex items-center justify-between gap-2 mb-2.5">
            <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ $sw ? 'Mgawanyo wa Mahudhurio ya Watumishi' : 'Staff Attendance Split' }}</h2>
            <span class="font-mono text-[11px] text-slate-400">{{ \Carbon\Carbon::parse($workDate)->format('d M Y') }}</span>
        </div>
        <x-charts.bar-group :items="$attendanceSplit" mode="horizontal" />
    </div>

    {{-- Clean 4-Tab Workspace --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1">
                @foreach([
                    'employees' => $sw ? 'Watumishi & Muundo' : 'Employees & Org',
                    'attendance' => __('shms.nav_sub_hr_attendance'),
                    'leave' => __('shms.nav_sub_hr_leave'),
                    'payroll' => __('shms.nav_sub_hr_payroll'),
                ] as $tKey => $tLabel)
                    <a href="{{ route('hr.index', array_filter(['tab' => $tKey, 'date' => $tKey === 'attendance' ? $workDate : null])) }}"
                       class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $tab === $tKey ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                        {{ $tLabel }}
                        @if($tKey === 'leave' && $pendingLeaveCount > 0)
                            <span class="ml-1 px-1.5 py-0.5 rounded-full bg-amber-100 text-[#D97706] font-mono text-[10px]">{{ $pendingLeaveCount }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            @if($tab === 'employees')
                <div class="pb-2">
                    <label for="hrEmployeeSearch" class="sr-only">{{ $sw ? 'Tafuta mtumishi' : 'Search staff' }}</label>
                    <input id="hrEmployeeSearch" type="search" placeholder="{{ $sw ? 'Tafuta jina, idara au cheo...' : 'Search name, dept, or role...' }}"
                           class="w-56 sm:w-64 rounded-lg border border-slate-300 bg-slate-50 focus:bg-white px-3 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                </div>
            @endif
        </div>

        @if($tab === 'employees')
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">Staff Directory and Organizational Hierarchy</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ $sw ? 'Mtumishi' : 'Staff Member' }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Idara & Nafasi' : 'Department & Position' }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Msimamizi' : 'Reports To' }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Majukumu' : 'Assigned Roles' }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.centre') }}</th>
                            @if($canManageHr)
                                <th scope="col" class="px-3 py-2.5 text-right">{{ $sw ? 'Mshahara' : 'Base Salary' }} ({{ $currency }})</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="hrEmployeesTbody">
                        @forelse($employees as $emp)
                            <tr class="hover:bg-slate-50/60" data-hr-search="{{ strtolower($emp->name . ' ' . $emp->email . ' ' . ($emp->department?->name ?? '') . ' ' . ($emp->position?->title ?? $emp->roleLabel())) }}">
                                <td class="px-4 py-2.5">
                                    <div class="font-bold text-[#0F172A]">{{ $emp->name }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ $emp->email }}</div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="font-semibold text-slate-800">{{ $emp->department?->name ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $emp->position?->title ?? $emp->roleLabel() }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-slate-700">{{ $emp->manager?->name ?? 'Executive' }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($emp->roles as $r)
                                            <span class="px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] font-semibold text-[10.5px]">{{ $r->name }}</span>
                                        @empty
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10.5px]">{{ $emp->roleLabel() }}</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-slate-600">
                                    @if($emp->isGlobalRole())
                                        <span class="px-2 py-0.5 rounded bg-[#0F172A] text-white text-[10px] font-bold">HQ GLOBAL</span>
                                    @else
                                        {{ $emp->centres->pluck('code')->implode(', ') ?: '—' }}
                                    @endif
                                </td>
                                @if($canManageHr)
                                    <td class="px-3 py-2.5 text-right font-mono font-semibold text-[#0F172A]">{{ number_format((float) $emp->base_salary) }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManageHr ? 6 : 5 }}" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif($tab === 'attendance')
            <div class="px-4 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70">
                <form method="GET" action="{{ route('hr.index') }}" class="flex items-center gap-2 text-xs">
                    <input type="hidden" name="tab" value="attendance">
                    <label for="hrWorkDateFilter" class="font-bold text-slate-700">{{ __('shms.date') }}:</label>
                    <input id="hrWorkDateFilter" type="date" name="date" value="{{ $workDate }}" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-mono">
                </form>
                @if($canManageHr)
                    <button type="submit" form="hrAttendanceForm" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">
                        {{ $sw ? 'Hifadhi' : 'Save Attendance' }}
                    </button>
                @endif
            </div>
            <form id="hrAttendanceForm" method="POST" action="{{ route('hr.attendance.store') }}">
                @csrf
                <input type="hidden" name="work_date" value="{{ $workDate }}">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <caption class="sr-only">Daily Staff Attendance</caption>
                        <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                            <tr>
                                <th scope="col" class="px-4 py-2.5">{{ $sw ? 'Mtumishi' : 'Employee' }}</th>
                                <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Idara' : 'Department' }}</th>
                                <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Zamu' : 'Shift' }}</th>
                                <th scope="col" class="px-3 py-2.5">{{ __('shms.col_status') }}</th>
                                <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Maelezo' : 'Notes' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($employees as $emp)
                                @php $att = $attendances->get($emp->id); @endphp
                                <tr class="hover:bg-slate-50/50">
                                    <td class="px-4 py-2 font-semibold text-[#0F172A]">{{ $emp->name }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $emp->department?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        <input type="text" name="shifts[{{ $emp->id }}]" value="{{ $att?->shift_name ?? 'Day Shift' }}" class="rounded border border-slate-300 px-2 py-1 text-xs w-28" @disabled(! $canManageHr)>
                                    </td>
                                    <td class="px-3 py-2">
                                        <select name="statuses[{{ $emp->id }}]" class="rounded border border-slate-300 px-2 py-1 text-xs bg-white" @disabled(! $canManageHr)>
                                            @foreach(['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'on_leave' => 'On Leave', 'off_duty' => 'Off Duty'] as $k => $lbl)
                                                <option value="{{ $k }}" @selected(($att?->status ?? 'present') === $k)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="text" name="notes[{{ $emp->id }}]" value="{{ $att?->notes ?? '' }}" placeholder="Optional note..." class="rounded border border-slate-300 px-2 py-1 text-xs w-full" @disabled(! $canManageHr)>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        @elseif($tab === 'leave')
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">Staff Leave Requests</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ $sw ? 'Mtumishi' : 'Staff' }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Aina & Tarehe' : 'Type & Dates' }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.reason') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.col_status') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('shms.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($leaveRequests as $lr)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-2.5 font-semibold text-[#0F172A]">{{ $lr->user?->name }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="font-semibold uppercase text-[11px]">{{ $lr->leave_type }} ({{ $lr->days_count }}d)</div>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ $lr->start_date?->format('d M') }} &ndash; {{ $lr->end_date?->format('d M Y') }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-slate-600 max-w-xs truncate" title="{{ $lr->reason }}">{{ $lr->reason }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[10.5px] font-bold uppercase {{ $lr->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($lr->status === 'rejected' ? 'bg-red-50 text-[#DC2626]' : 'bg-amber-50 text-[#D97706]') }}">{{ $lr->status }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    @if($canManageHr && $lr->status === 'pending' && (int) $lr->user_id !== (int) auth()->id())
                                        <div class="inline-flex gap-1.5">
                                            <form method="POST" action="{{ route('hr.leave.decide', $lr) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="approved">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-[11px] font-bold cursor-pointer">{{ __('shms.approve') }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('hr.leave.decide', $lr) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="rejected">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#DC2626] hover:bg-red-700 text-white text-[11px] font-bold cursor-pointer">{{ __('shms.reject') }}</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            @if($canManageHr)
                <form method="POST" action="{{ route('hr.payroll.generate') }}" class="px-4 py-3 border-b border-slate-200 bg-slate-50/70 flex flex-wrap items-end gap-3 text-xs">
                    @csrf
                    <div>
                        <label for="hrPayMonth" class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mwezi (YYYY-MM)' : 'Payroll Month' }}</label>
                        <input id="hrPayMonth" type="month" name="payroll_month" value="{{ now()->format('Y-m') }}" required class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono">
                    </div>
                    <div>
                        <label for="hrPayCentre" class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }}</label>
                        <select id="hrPayCentre" name="centre_id" class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
                            <option value="">{{ __('shms.all_centres') }}</option>
                            @foreach($accessibleCentres as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                        + {{ $sw ? 'Andaa Mishahara' : 'Generate Run' }}
                    </button>
                </form>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">Monthly Payroll Runs</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Run Code</th>
                            <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Mwezi / Kituo' : 'Month / Scope' }}</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Gross ({{ $currency }})</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Deductions</th>
                            <th scope="col" class="px-3 py-2.5 text-right">Net Pay ({{ $currency }})</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.col_status') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('shms.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payrollRuns as $run)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-2.5 font-mono font-bold text-[#0F172A]">{{ $run->run_code }}</td>
                                <td class="px-3 py-2.5">{{ $run->payroll_month }} &bull; {{ $run->centre?->code ?? 'ALL' }} ({{ $run->items->count() }})</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ number_format((float) $run->total_gross) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-[#D97706]">{{ number_format((float) $run->total_deductions) }}</td>
                                <td class="px-3 py-2.5 text-right font-mono font-bold text-emerald-700">{{ number_format((float) $run->total_net) }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[10.5px] font-bold uppercase {{ $run->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-[#D97706]' }}">{{ $run->status }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('hr.payroll.pdf', ['run_id' => $run->id]) }}"
                                           class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold">PDF</a>
                                        @if($canManageHr && $run->status === 'draft' && (int) $run->created_by !== (int) auth()->id())
                                            <form method="POST" action="{{ route('hr.payroll.approve', $run) }}">
                                                @csrf
                                                <button type="submit" class="px-3 py-1 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-[11px] font-bold cursor-pointer">{{ __('shms.approve') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Centered Pop-Up Modal: Leave Request (replaces cramped left-column form) --}}
<div id="hrLeaveModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="hrLeaveModalTitle">
    <div onclick="closeHrLeaveModal()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
    <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between gap-3">
            <h2 id="hrLeaveModalTitle" class="text-sm font-extrabold">{{ $sw ? 'Ombi la Likizo' : 'Submit Leave Request' }}</h2>
            <button type="button" onclick="closeHrLeaveModal()" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">&times;</button>
        </div>
        <form method="POST" action="{{ route('hr.leave.store') }}" class="p-5 space-y-3.5 text-xs">
            @csrf
            @if($canManageHr)
                <div>
                    <label for="leaveUser" class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mtumishi' : 'Employee' }}</label>
                    <select id="leaveUser" name="user_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected($emp->id === auth()->id())>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="leaveType" class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Aina ya Likizo' : 'Leave Type' }}</label>
                <select id="leaveType" name="leave_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value="annual">Annual Leave</option>
                    <option value="sick">Sick Leave</option>
                    <option value="compassionate">Compassionate Leave</option>
                    <option value="maternity">Maternity Leave</option>
                    <option value="paternity">Paternity Leave</option>
                    <option value="unpaid">Unpaid Leave</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="leaveStart" class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Tarehe ya Kuanza' : 'Start Date' }}</label>
                    <input id="leaveStart" type="date" name="start_date" required value="{{ today()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label for="leaveEnd" class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Tarehe ya Mwisho' : 'End Date' }}</label>
                    <input id="leaveEnd" type="date" name="end_date" required value="{{ today()->addDays(2)->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>
            <div>
                <label for="leaveReason" class="block font-semibold text-slate-700 mb-1">{{ __('shms.reason') }}</label>
                <textarea id="leaveReason" name="reason" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeHrLeaveModal()" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openHrLeaveModal() {
    document.getElementById('hrLeaveModal')?.classList.remove('hidden');
}
function closeHrLeaveModal() {
    document.getElementById('hrLeaveModal')?.classList.add('hidden');
}
(function () {
    const input = document.getElementById('hrEmployeeSearch');
    const tbody = document.getElementById('hrEmployeesTbody');
    if (input && tbody) {
        input.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            tbody.querySelectorAll('tr[data-hr-search]').forEach(tr => {
                tr.classList.toggle('hidden', q !== '' && !(tr.dataset.hrSearch || '').includes(q));
            });
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeHrLeaveModal();
    });
})();
</script>
@endpush
