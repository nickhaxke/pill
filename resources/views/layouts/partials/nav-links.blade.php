{{-- Centralized Enterprise Permission-Driven Sidebar Navigation --}}
@php
    $prefix = $navPrefix ?? 'desktop';
    $nav = $navTree ?? app(\App\Support\NavigationRegistry::class)->forUser(auth()->user(), request());
    $dash = $nav['dashboard'];
    $domains = $nav['domains'];
    $governance = $nav['governance'];

    $multiItemDomainCount = count(array_filter($domains, static fn ($d) => count($d['items']) > 1));

    $directLinkClass = static fn (bool $active): string =>
        'relative flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] transition '
        . ($active
            ? 'bg-teal-500/15 text-white font-semibold before:content-[""] before:absolute before:left-0 before:top-1.5 before:bottom-1.5 before:w-[3px] before:rounded-r-full before:bg-[#0D9488]'
            : 'text-slate-300 hover:bg-white/[0.06] hover:text-white font-medium');

    $domainBtnClass = static fn (bool $active): string =>
        'w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-[12.5px] transition cursor-pointer text-left '
        . ($active
            ? 'bg-white/[0.08] text-white font-semibold'
            : 'text-slate-300 hover:bg-white/[0.06] hover:text-white font-medium');

    $subLinkClass = static fn (bool $active): string =>
        'relative flex items-center gap-2 pl-9 pr-3 py-1.5 rounded-lg text-[12.5px] transition min-h-[32px] '
        . ($active
            ? 'bg-teal-500/15 text-teal-300 font-semibold before:content-[""] before:absolute before:left-4 before:top-1.5 before:bottom-1.5 before:w-[2px] before:rounded-full before:bg-[#0D9488]'
            : 'text-slate-400 hover:bg-white/[0.05] hover:text-slate-100 font-medium');
@endphp

{{-- Overview / Dashboard Entry --}}
<a href="{{ $dash['url'] }}"
   data-shms-nav-link
   class="{{ $directLinkClass($dash['active']) }}"
   @if($dash['active']) aria-current="page" @endif>
    {!! \App\Support\NavigationRegistry::iconSvg($dash['icon']) !!}
    <span class="truncate">{{ $dash['label'] }}</span>
</a>

{{-- Permission-Filtered Operational Navigation --}}
@if(count($domains) > 0)
    <div class="pt-3 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-500">
        {{ __('shms.nav_section_operations') }}
    </div>

    <div class="space-y-1" data-shms-nav-group-list="{{ $prefix }}">
        @foreach($domains as $domain)
            @php
                $itemCount = count($domain['items']);
                $panelId = "nav-panel-{$prefix}-{$domain['key']}";
                $isOpen = $domain['expanded'] || $multiItemDomainCount === 1;
            @endphp

            @if($itemCount === 1)
                {{-- Single-Item Domain: Render directly as a clean 1-click top-level item (no redundant folder/chevron!) --}}
                @php $single = $domain['items'][0]; @endphp
                <div data-nav-domain-wrapper="{{ $domain['key'] }}" data-nav-domain-active="{{ $single['active'] ? '1' : '0' }}">
                    <a href="{{ $single['url'] }}"
                       data-shms-nav-link
                       title="{{ $domain['label'] }}"
                       class="{{ $directLinkClass($single['active']) }}"
                       @if($single['active']) aria-current="page" @endif>
                        {!! \App\Support\NavigationRegistry::iconSvg($domain['icon']) !!}
                        <span class="truncate">{{ $single['label'] }}</span>
                        <span class="sr-only">{{ $domain['label'] }}</span>
                    </a>
                </div>
            @else
                {{-- Multi-Item Domain: Crisp collapsible group --}}
                <div class="space-y-0.5" data-nav-domain-wrapper="{{ $domain['key'] }}" data-nav-domain-active="{{ $domain['active'] ? '1' : '0' }}">
                    <button type="button"
                            onclick="toggleShmsNavDomain(this)"
                            data-nav-domain-key="{{ $domain['key'] }}"
                            aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                            aria-controls="{{ $panelId }}"
                            class="{{ $domainBtnClass($domain['active']) }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            {!! \App\Support\NavigationRegistry::iconSvg($domain['icon']) !!}
                            <span class="truncate">{{ $domain['label'] }}</span>
                        </span>
                        <svg data-nav-chevron class="w-3.5 h-3.5 shrink-0 text-slate-500 transition-transform duration-150 {{ $isOpen ? 'rotate-180 text-teal-400' : '' }}"
                             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="{{ $panelId }}"
                         data-nav-domain-panel="{{ $domain['key'] }}"
                         class="space-y-0.5 {{ $isOpen ? '' : 'hidden' }}">
                        @foreach($domain['items'] as $item)
                            <a href="{{ $item['url'] }}"
                               data-shms-nav-link
                               class="{{ $subLinkClass($item['active']) }}"
                               @if($item['active']) aria-current="page" @endif>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endif

{{-- Separate Settings & Governance Section --}}
@if($governance !== null)
    @php
        $govPanelId = "nav-panel-{$prefix}-{$governance['key']}";
        $govOpen = $governance['expanded'];
    @endphp
    <div class="pt-3 mt-3 border-t border-white/10 space-y-1">
        <div class="pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-teal-400/80">
            {{ $governance['label'] }}
        </div>

        <div class="space-y-0.5" data-nav-domain-wrapper="{{ $governance['key'] }}" data-nav-domain-active="{{ $governance['active'] ? '1' : '0' }}">
            <button type="button"
                    onclick="toggleShmsNavDomain(this)"
                    data-nav-domain-key="{{ $governance['key'] }}"
                    aria-expanded="{{ $govOpen ? 'true' : 'false' }}"
                    aria-controls="{{ $govPanelId }}"
                    class="{{ $domainBtnClass($governance['active']) }}">
                <span class="flex items-center gap-2.5 min-w-0">
                    {!! \App\Support\NavigationRegistry::iconSvg($governance['icon']) !!}
                    <span class="truncate">{{ $governance['label'] }}</span>
                </span>
                <svg data-nav-chevron class="w-3.5 h-3.5 shrink-0 text-slate-500 transition-transform duration-150 {{ $govOpen ? 'rotate-180 text-teal-400' : '' }}"
                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div id="{{ $govPanelId }}"
                 data-nav-domain-panel="{{ $governance['key'] }}"
                 class="space-y-0.5 {{ $govOpen ? '' : 'hidden' }}">
                @foreach($governance['items'] as $item)
                    <a href="{{ $item['url'] }}"
                       data-shms-nav-link
                       class="{{ $subLinkClass($item['active']) }}"
                       @if($item['active']) aria-current="page" @endif>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif
