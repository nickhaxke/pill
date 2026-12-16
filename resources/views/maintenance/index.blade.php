@extends('layouts.app')

@section('title', __('shms.nav_maintenance') . ' — SHMS')

@section('content')
@php $sw = app()->getLocale() === 'sw'; @endphp
<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#0B1F3A]">{{ __('shms.nav_maintenance') }}</h1>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('requisitions.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                {{ $sw ? 'Maombi ya Fedha & Marejesho' : 'Requisitions & Marejesho' }} &rarr;
            </a>
            <button type="button" onclick="openShmsDrawer('newTicketDrawer')" class="px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                + {{ $sw ? 'Ripoti Uharibifu' : 'Report Damage' }}
            </button>
        </div>
    </div>

    <div class="space-y-5">
        {{-- Maintenance Tickets List --}}
        <div class="space-y-4">
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-3">
                <h2 class="font-bold text-[#0B1F3A] text-sm uppercase tracking-wide border-b border-slate-100 pb-2">
                    {{ $sw ? 'Tiketi za Matengenezo (Picha za Kabla & Baada)' : 'Maintenance Tickets & Evidence Trail' }}
                </h2>
                <div class="space-y-3">
                    @forelse($tickets as $t)
                        <div class="p-4 rounded-xl border {{ $t->urgency === 'critical' && $t->status !== 'verified_closed' ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-[#0B1F3A]">{{ $t->ticket_no }}</span>
                                    <span class="px-2 py-0.5 rounded font-bold uppercase {{ $t->urgency === 'critical' ? 'bg-red-600 text-white' : ($t->urgency === 'medium' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">{{ $t->urgency }}</span>
                                    <span class="px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] border border-teal-200 font-bold uppercase">{{ str_replace('_', ' ', $t->status) }}</span>
                                </div>
                                <span class="text-slate-500">{{ $t->centre?->name }} &bull; {{ $t->reporter?->name }}</span>
                            </div>
                            <div class="font-bold text-sm text-[#0B1F3A]">{{ $t->title }}</div>
                            <div class="text-slate-600">{{ $t->description }}</div>
                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                @if($t->before_photo_path)
                                    <a href="{{ asset('storage/' . $t->before_photo_path) }}" target="_blank" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-[#0B1F3A] font-semibold">
                                        &#128247; Before Photo
                                    </a>
                                @endif
                                @if($t->after_photo_path)
                                    <a href="{{ asset('storage/' . $t->after_photo_path) }}" target="_blank" class="px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-semibold">
                                        &#10003; After Repair Photo
                                    </a>
                                @endif
                                @foreach($t->requisitions as $req)
                                    <a href="{{ route('requisitions.index') }}" class="px-2.5 py-1 rounded bg-teal-50 text-[#0F766E] border border-teal-200 font-mono font-bold">
                                        Req: {{ $req->req_no }} ({{ strtoupper($req->status) }})
                                    </a>
                                @endforeach
                                @if($t->status !== 'verified_closed')
                                    <a href="{{ route('requisitions.index', ['centre_id' => $t->centre_id, 'category' => 'maintenance', 'maintenance_ticket_id' => $t->id, 'title' => 'Repair: ' . $t->title, 'item_name' => $t->title]) }}"
                                       class="px-2.5 py-1 rounded bg-[#0D9488] text-white font-bold">
                                        + {{ $sw ? 'Omba Fedha ya Ukarabati' : 'Request Funds' }}
                                    </a>
                                    @if(auth()->user()->roleEnum()->canOverrideDailyLock())
                                        <form method="POST" action="{{ route('maintenance.tickets.resolve', $t) }}" enctype="multipart/form-data" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            <input type="file" name="after_photo" accept=".jpg,.jpeg,.png" title="Optional after-repair photo" class="w-36 text-[10px] bg-white rounded border border-slate-300 p-0.5">
                                            <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                                                &#10003; {{ $sw ? 'Funga Tiketi' : 'Mark Fixed' }}
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 text-center py-6">{{ $sw ? 'Hakuna tiketi za matengenezo bado.' : 'No maintenance tickets reported yet.' }}</p>
                    @endforelse
                </div>
            </div>

            {{-- Assets Register --}}
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-3">
                <h3 class="font-bold text-[#0B1F3A] text-xs uppercase tracking-wide">{{ $sw ? 'Daftari la Mali za Kituo (Facility Assets)' : 'Registered Facility Assets' }}</h3>
                @if(auth()->user()->roleEnum()->canManageAdmissions())
                <form method="POST" action="{{ route('maintenance.assets.store') }}" class="grid sm:grid-cols-5 gap-2 p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                    @csrf
                    <select name="centre_id" required class="rounded border border-slate-300 px-2 py-1.5 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->code }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="name" required placeholder="{{ $sw ? 'Jina la Mali *' : 'Asset Name *' }}" class="sm:col-span-2 rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                    <select name="category" class="rounded border border-slate-300 px-2 py-1.5 bg-white">
                        <option value="gate_security">Gate / Security</option>
                        <option value="plumbing">Plumbing</option>
                        <option value="electrical">Electrical</option>
                        <option value="furniture">Furniture / Beds</option>
                        <option value="kitchen_equip">Kitchen Equip</option>
                        <option value="medical">Medical</option>
                        <option value="vehicle">Vehicle</option>
                    </select>
                    <input type="hidden" name="condition_status" value="good">
                    <button type="submit" class="py-1.5 px-3 rounded bg-[#0B1F3A] text-white font-bold cursor-pointer">+ {{ $sw ? 'Sajili' : 'Add Asset' }}</button>
                </form>
                @endif
                <div class="grid sm:grid-cols-2 gap-2 text-xs">
                    @foreach($assets as $a)
                        <div class="p-2.5 rounded-lg border border-slate-100 bg-slate-50 flex justify-between items-center">
                            <div>
                                <div class="font-bold text-[#0B1F3A]">{{ $a->name }}</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ $a->asset_code }} &bull; {{ $a->centre?->name }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $a->condition_status === 'good' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                {{ str_replace('_', ' ', $a->condition_status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Log Facility Damage / New Maintenance Ticket --}}
<div id="newTicketDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('newTicketDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#0B1F3A]">{{ $sw ? 'Ripoti Kitu Kilichoharibika (Tiketi Mpya)' : 'Log Facility Damage / Maintenance Ticket' }}</h2>
            <button type="button" onclick="closeShmsDrawer('newTicketDrawer')" class="w-7 h-7 rounded-lg text-slate-500 hover:bg-slate-100 text-sm font-semibold cursor-pointer" aria-label="Close">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('maintenance.tickets.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.centre') }} *</label>
                <select name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ $sw ? 'Kifaa / Mali ya Kituo (Hiari)' : 'Facility Asset (Optional)' }}</label>
                <select name="asset_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">{{ $sw ? '-- Mali Nyingine / Jengo --' : '-- General Building / Unlisted --' }}</option>
                    @foreach($assets as $asset)
                        <option value="{{ $asset->id }}">[{{ $asset->asset_code }}] {{ $asset->name }} ({{ $asset->centre?->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ $sw ? 'Kichwa cha Tatizo *' : 'Issue Title *' }}</label>
                <input type="text" name="title" required placeholder="{{ $sw ? 'Mf. Bawaba ya Geti Kuu Imevunjika' : 'e.g. Main Gate Hinge Broken' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ $sw ? 'Maelezo Kamili *' : 'Detailed Description *' }}</label>
                <textarea name="description" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ $sw ? 'Uharaka *' : 'Urgency *' }}</label>
                    <select name="urgency" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="critical">CRITICAL (Security/Safety)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ $sw ? 'Kadirio la Gharama (TZS)' : 'Est. Cost (Auto-Req)' }}</label>
                    <input type="number" name="estimated_cost" min="0" step="1000" placeholder="85000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ $sw ? 'Picha ya Kabla ya Matengenezo (Before Photo)' : 'Before-Repair Photo (Proof of Damage)' }}</label>
                <input type="file" name="before_photo" accept=".jpg,.jpeg,.png" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-[#0B1F3A] hover:bg-[#132D52] text-white text-sm font-semibold cursor-pointer">
                {{ $sw ? 'Tuma Ripoti ya Uharibifu' : 'Submit Maintenance Ticket' }}
            </button>
        </form>
    </div>
</div>
@endsection
