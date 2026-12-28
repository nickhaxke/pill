{{-- Compact domain summaries for the side rail (HR, Kitchen & Stock, Aftercare — each independently gated) --}}
@php
    $domainCards = [];
    if ($hr['show']) {
        $rows = [
            ['label' => __('shms.dash_hr_team'), 'value' => $hr['active_staff_count'], 'tone' => 'slate'],
            ['label' => __('shms.dash_pending_leave'), 'value' => $hr['pending_leave_count'], 'tone' => $hr['pending_leave_count'] > 0 ? 'amber' : 'emerald'],
        ];
        if ($hr['can_manage']) {
            $rows[] = ['label' => __('shms.dash_draft_payroll'), 'value' => $hr['draft_payroll_count'], 'tone' => $hr['draft_payroll_count'] > 0 ? 'amber' : 'slate'];
        }
        $domainCards[] = ['title' => __('shms.dash_domain_hr'), 'icon' => 'briefcase', 'tile' => 'bg-indigo-50 text-indigo-600', 'url' => route('hr.index'), 'rows' => $rows];
    }
    if ($kitchen['show'] || $inventory['show']) {
        $rows = [];
        if ($kitchen['show']) {
            $rows[] = ['label' => __('shms.meals_logged'), 'value' => $kitchen['meals_served_today'] . ' / 4', 'tone' => $kitchen['meals_served_today'] >= 4 ? 'emerald' : 'slate'];
        }
        if ($inventory['show']) {
            $rows[] = ['label' => __('shms.low_stock'), 'value' => $inventory['low_stock_count'], 'tone' => $inventory['low_stock_count'] > 0 ? 'amber' : 'emerald'];
            $rows[] = ['label' => __('shms.dash_kpi_expiring') . ' (' . __('shms.dash_next_60_days') . ')', 'value' => $inventory['expiring_batches_count'], 'tone' => $inventory['expiring_batches_count'] > 0 ? 'amber' : 'slate'];
        }
        $domainCards[] = [
            'title' => __('shms.dash_domain_kitchen_stock'),
            'icon' => 'cube',
            'tile' => 'bg-orange-50 text-orange-600',
            'url' => $inventory['show'] ? route('inventory.index', $inventory['category_lock'] ? ['category' => $inventory['category_lock']] : []) : route('kitchen.meals'),
            'rows' => $rows,
        ];
    }
    if ($aftercare['show']) {
        $domainCards[] = [
            'title' => __('shms.dash_domain_aftercare'),
            'icon' => 'refresh',
            'tile' => 'bg-sky-50 text-sky-600',
            'url' => route('aftercare.index'),
            'rows' => [
                ['label' => __('shms.dash_aftercare_due'), 'value' => $aftercare['due_7d_count'], 'tone' => $aftercare['due_7d_count'] > 0 ? 'teal' : 'slate'],
                ['label' => __('shms.dash_at_risk_alumni'), 'value' => $aftercare['at_risk_count'], 'tone' => $aftercare['at_risk_count'] > 0 ? 'red' : 'emerald'],
            ],
        ];
    }
@endphp

@foreach($domainCards as $dc)
    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5 flex flex-col gap-3">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg {{ $dc['tile'] }} flex items-center justify-center">
                    @include('dashboard.partials.icon', ['name' => $dc['icon'], 'class' => 'w-4 h-4'])
                </span>
                <h2 class="text-sm font-bold text-[#0F172A]">{{ $dc['title'] }}</h2>
            </div>
            <a href="{{ $dc['url'] }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#0D9488] hover:underline">
                {{ __('shms.dash_open_module') }}
                @include('dashboard.partials.icon', ['name' => 'arrow-right', 'class' => 'w-3 h-3'])
            </a>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach($dc['rows'] as $r)
                @php
                    $valTone = match ($r['tone']) {
                        'amber' => 'text-[#D97706]',
                        'red' => 'text-[#DC2626]',
                        'emerald' => 'text-emerald-600',
                        'teal' => 'text-[#0F766E]',
                        default => 'text-[#0F172A]',
                    };
                @endphp
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <span class="text-xs text-slate-600">{{ $r['label'] }}</span>
                    <span class="text-sm font-bold tabular-nums {{ $valTone }}">{{ $r['value'] }}</span>
                </div>
            @endforeach
        </div>
    </section>
@endforeach
