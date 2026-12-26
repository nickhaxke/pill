{{-- Smart "Needs Your Attention" queue + personal Rule 7.3 notice (self-only) --}}
@php
    $attentionIcons = [
        'req_approve' => 'document', 'ret_verify' => 'document', 'req_endorse' => 'document',
        'bill_adj' => 'scale', 'shift_verify' => 'banknotes', 'stock_take' => 'cube',
        'hr_leave' => 'clock', 'hr_payroll' => 'briefcase', 'inc_review' => 'alert',
        'clin_risk' => 'heart', 'doc_opd' => 'heart', 'low_stock' => 'cube', 'aftercare_due' => 'refresh',
    ];
    $attentionTotal = array_sum(array_column($attentionItems, 'count'));
@endphp
<section id="management-attention" class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
    <div class="px-5 py-4 flex items-center justify-between gap-2 border-b border-slate-100">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-[#D97706] ring-1 ring-amber-100 flex items-center justify-center">
                @include('dashboard.partials.icon', ['name' => 'bolt', 'class' => 'w-5 h-5'])
            </span>
            <div>
                @php $isClinicalAttn = ($clinical['show_any'] ?? false) && !($finance['show_billing'] ?? false); @endphp
                <h2 class="text-sm font-bold text-[#0F172A]">{{ $isClinicalAttn ? 'Clinical Attention' : __('shms.dash_mgmt_attention') }}</h2>
                <p class="text-[11px] text-slate-500">{{ $isClinicalAttn ? 'Pending clinical arrivals, lab sign-offs, and patient alerts.' : __('shms.dash_mgmt_attention_sub') }}</p>
            </div>
        </div>
        @if($attentionTotal > 0)
            <span class="min-w-[28px] h-7 px-2 rounded-full bg-[#D97706] text-white text-xs font-bold flex items-center justify-center tabular-nums">{{ $attentionTotal }}</span>
        @endif
    </div>

    <div class="p-3 sm:p-4 space-y-2">
        {{-- F6: Personal Rule 7.3 overdue advance lock (strictly self-only) --}}
        @if($personalOverdueAdvances->isNotEmpty())
            <div role="alert" class="p-3.5 rounded-xl border border-red-200 bg-gradient-to-r from-red-50 to-white flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-lg bg-red-100 text-[#DC2626] flex items-center justify-center shrink-0">
                        @include('dashboard.partials.icon', ['name' => 'lock', 'class' => 'w-4.5 h-4.5'])
                    </span>
                    <div class="text-xs min-w-0">
                        <div class="font-bold text-[#DC2626]">{{ __('shms.dash_personal_advance_lock') }} ({{ $personalOverdueAdvances->count() }})</div>
                        <p class="text-[11.5px] text-red-800/90 mt-0.5">{{ __('shms.dash_personal_advance_msg') }}</p>
                    </div>
                </div>
                <a href="{{ route('requisitions.index') }}" class="px-3 py-2 rounded-lg bg-[#DC2626] hover:bg-red-700 text-white text-[11px] font-bold shrink-0 transition">
                    {{ __('shms.dash_open_module') }} &rarr;
                </a>
            </div>
        @endif

        @if(count($attentionItems) > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach($attentionItems as $item)
                    @php
                        [$accent, $tile, $pill] = match ($item['severity']) {
                            'red' => ['before:bg-[#DC2626]', 'bg-red-50 text-[#DC2626]', 'bg-[#DC2626] text-white'],
                            'amber' => ['before:bg-[#D97706]', 'bg-amber-50 text-[#D97706]', 'bg-amber-100 text-amber-800'],
                            default => ['before:bg-[#0D9488]', 'bg-teal-50 text-[#0D9488]', 'bg-teal-100 text-teal-800'],
                        };
                    @endphp
                    <a href="{{ $item['url'] }}"
                       class="group relative pl-4 pr-3 py-3 rounded-xl border border-slate-200/80 bg-white hover:bg-slate-50 hover:border-slate-300 flex items-center justify-between gap-3 transition overflow-hidden before:absolute before:left-0 before:top-0 before:bottom-0 before:w-1 {{ $accent }}">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-8 h-8 rounded-lg {{ $tile }} flex items-center justify-center shrink-0">
                                @include('dashboard.partials.icon', ['name' => $attentionIcons[$item['key']] ?? 'bolt', 'class' => 'w-4 h-4'])
                            </span>
                            <span class="text-xs font-semibold text-slate-800 leading-snug line-clamp-2">{{ $item['label'] }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="min-w-[26px] h-6 px-1.5 rounded-full {{ $pill }} text-[11px] font-bold flex items-center justify-center tabular-nums">{{ $item['count'] }}</span>
                            <span class="text-slate-300 group-hover:text-[#0D9488] group-hover:translate-x-0.5 transition" aria-hidden="true">
                                @include('dashboard.partials.icon', ['name' => 'arrow-right', 'class' => 'w-3.5 h-3.5'])
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @elseif($personalOverdueAdvances->isEmpty())
            <div class="py-8 flex flex-col items-center justify-center text-center gap-2">
                <span class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/50 flex items-center justify-center">
                    @include('dashboard.partials.icon', ['name' => 'check', 'class' => 'w-6 h-6'])
                </span>
                <p class="text-sm font-semibold text-slate-700">{{ __('shms.dash_all_clear') }}</p>
                <p class="text-xs text-slate-500 max-w-xs">{{ __('shms.dash_attention_clear') }}</p>
            </div>
        @endif
    </div>
</section>
