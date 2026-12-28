{{-- Personal unread alerts (scoped to the signed-in user only) --}}
@if($notifications->isNotEmpty())
    <section id="alerts-feed" class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5 flex flex-col gap-3">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-red-50 text-[#DC2626] flex items-center justify-center">
                    @include('dashboard.partials.icon', ['name' => 'bell', 'class' => 'w-4 h-4'])
                </span>
                <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.dash_alerts_title') }}</h2>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-red-50 text-[#DC2626] text-[11px] font-bold tabular-nums">{{ $notifications->count() }}</span>
        </div>
        <div class="space-y-2">
            @foreach($notifications as $notif)
                @php $critical = $notif->severity === 'critical'; @endphp
                <div class="p-3 rounded-xl border {{ $critical ? 'border-red-200 bg-red-50/50' : 'border-amber-200 bg-amber-50/40' }} flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2 min-w-0">
                        <span class="mt-1 w-2 h-2 rounded-full shrink-0 {{ $critical ? 'bg-[#DC2626]' : 'bg-[#D97706]' }}" aria-hidden="true"></span>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold {{ $critical ? 'text-[#DC2626]' : 'text-amber-900' }}">{{ $notif->title }}</div>
                            @if($notif->message)
                                <p class="text-[11px] text-slate-600 mt-0.5 line-clamp-2">{{ $notif->message }}</p>
                            @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('notifications.read', $notif) }}"
                          data-confirm="{{ __('shms.dismiss_alert_message') }}"
                          data-confirm-title="{{ __('shms.dismiss_alert_title') }}"
                          data-confirm-label="{{ __('shms.dismiss') }}"
                          data-confirm-variant="primary">
                        @csrf
                        <button type="submit" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-900 hover:bg-white cursor-pointer flex items-center justify-center shrink-0" aria-label="{{ __('shms.dismiss_alert_label') }}">
                            @include('dashboard.partials.icon', ['name' => 'x', 'class' => 'w-3.5 h-3.5'])
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>
@endif
