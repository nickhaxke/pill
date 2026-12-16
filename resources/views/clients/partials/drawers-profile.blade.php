{{-- Slide-Over Drawers for Client Profile, Guardians, Belongings, Incidents & Transfer/Discharge --}}
@if($role->canManageAdmissions())
    <div id="editClientDrawer" data-shms-drawer class="fixed inset-0 z-50 {{ request()->boolean('edit') ? '' : 'hidden' }} no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('editClientDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Hariri Taarifa za Mteja' : 'Edit Client Profile' }}</h2>
                <button type="button" onclick="closeShmsDrawer('editClientDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('clients.update', $client) }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina Kamili *' : 'Full Name *' }}</label>
                        <input type="text" name="full_name" value="{{ old('full_name', $client->full_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.alias_name') }}</label>
                        <input type="text" name="alias_name" value="{{ old('alias_name', $client->alias_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jinsia' : 'Sex' }}</label>
                        <select name="gender" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            <option value="Male" @selected($client->gender === 'Male')>Male</option>
                            <option value="Female" @selected($client->gender === 'Female')>Female</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">DOB</label>
                        <input type="date" name="dob" value="{{ old('dob', $client->dob?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Simu' : 'Mobile' }}</label>
                        <input type="text" name="phone" value="{{ old('phone', $client->phone) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIDA / ID</label>
                        <input type="text" name="national_id" value="{{ old('national_id', $client->national_id) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mkoa' : 'Region' }}</label>
                        <select name="region" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            <option value="">—</option>
                            @foreach($editLookups['regions'] as $r)
                                <option value="{{ $r->label_en }}" @selected($client->region === $r->label_en)>{{ $r->label($locale) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.substance') }} *</label>
                        <input type="text" name="primary_substance" value="{{ old('primary_substance', $client->primary_substance) }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Vilevi Vingine' : 'Secondary' }}</label>
                        <input type="text" name="secondary_substances" value="{{ old('secondary_substances', $client->secondary_substances) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.allergies') }}</label>
                        <input type="text" name="allergies" value="{{ old('allergies', $client->allergies) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Magonjwa Sugu' : 'Chronic' }}</label>
                        <input type="text" name="chronic_conditions" value="{{ old('chronic_conditions', $client->chronic_conditions) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                    <div class="col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Picha Mpya' : 'Update Photo' }}</label>
                        <input type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-slate-50">
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                    <input type="checkbox" name="consent_signed" value="1" @checked($client->consent_signed) class="rounded text-[#0D9488]">
                    <span>{{ $sw ? 'Ridhaa Imesainiwa' : 'Consent Signed' }}</span>
                </label>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('editClientDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ $sw ? 'Hifadhi' : 'Save Changes' }}</button>
                </div>
            </form>
        </div>
    </div>

    <div id="addGuardianDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('addGuardianDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">+ {{ $sw ? 'Ndugu / Mfadhili' : 'Add Kin or Sponsor' }}</h2>
                <button type="button" onclick="closeShmsDrawer('addGuardianDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('clients.guardians.store', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Role Type</label>
                    <select name="role_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white font-semibold">
                        <option value="both">Next of Kin &amp; Sponsor</option>
                        <option value="next_of_kin">Next of Kin Only</option>
                        <option value="sponsor">Financial Sponsor Only</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina Kamili *' : 'Full Name *' }}</label>
                    <input type="text" name="full_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Uhusiano *' : 'Relation *' }}</label>
                        <select name="relationship" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            @foreach($guardianRelationships as $rel)
                                <option value="{{ $rel->label($locale) }}">{{ $rel->label($locale) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Simu *' : 'Phone *' }}</label>
                        <input type="text" name="phone" required placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <input type="text" name="district" placeholder="District / Ward" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input type="text" name="region" placeholder="Region" class="rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="can_receive_reports" value="1" checked class="rounded border-slate-300 text-[#0D9488]">
                    <span>Authorize for Parent Progress Reports</span>
                </label>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('addGuardianDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Save Contact</button>
                </div>
            </form>
        </div>
    </div>

    @if($activeAdmission)
        <div id="addBelongingDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
            <div onclick="closeShmsDrawer('addBelongingDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">+ {{ __('shms.belongings') }}</h2>
                    <button type="button" onclick="closeShmsDrawer('addBelongingDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('belongings.store', $activeAdmission) }}" class="p-5 space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Item Name *</label>
                        <input type="text" name="item_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Quantity *</label>
                        <input type="number" name="quantity" value="1" min="1" max="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Condition Notes</label>
                        <input type="text" name="condition_notes" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('addBelongingDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Save Item</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif

@if($activeAdmission && $role->canWriteDailyOps())
    <div id="logIncidentDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('logIncidentDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">+ {{ __('shms.log_incident') }}</h2>
                <button type="button" onclick="closeShmsDrawer('logIncidentDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('operations.incidents.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                @csrf
                <input type="hidden" name="admission_id" value="{{ $activeAdmission->id }}">
                <div class="grid grid-cols-2 gap-2.5">
                    <select name="category" class="rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($incidentCategories as $ic)
                            <option value="{{ $ic->code }}">{{ $ic->label($locale) }}</option>
                        @endforeach
                    </select>
                    <select name="severity" class="rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="info">Info</option>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="critical">Critical (Alert HQ)</option>
                    </select>
                </div>
                <input type="text" name="title" required placeholder="Headline *" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <textarea name="description" rows="3" required placeholder="Incident details *" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                <input type="text" name="action_taken" placeholder="Immediate action taken" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <input type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 p-1.5 bg-slate-50">
                <div class="flex gap-4">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="share_with_parent" value="1"> Parent Safe</label>
                    <label class="flex items-center gap-1.5 font-bold text-red-700"><input type="checkbox" name="notify_hq" value="1"> Alert HQ</label>
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('logIncidentDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">Save Incident</button>
                </div>
            </form>
        </div>
    </div>
@endif

@if($activeAdmission && $activeAdmission->admission_status === 'active' && $role->canApproveTransfersAndDischarges())
    <div id="transferDischargeDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('transferDischargeDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ __('shms.transfer') }} / {{ __('shms.discharge') }}</h2>
                <button type="button" onclick="closeShmsDrawer('transferDischargeDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-5 text-xs">
                <form method="POST" action="{{ route('admissions.transfer', $activeAdmission) }}" class="space-y-2.5 pb-5 border-b border-slate-200">
                    @csrf
                    <div class="font-bold text-slate-900">1. {{ __('shms.transfer') }}</div>
                    <select name="to_centre_id" onchange="filterTransferBeds(this.value)" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <select id="transferBedSelect" name="to_bed_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($availableBedsByCentre as $cid => $beds)
                            @foreach($beds as $b)
                                <option value="{{ $b->id }}" data-tcentre="{{ $cid }}">{{ $b->centre?->code ?? 'CTR' }} — {{ $b->displayLabel() }}</option>
                            @endforeach
                        @endforeach
                    </select>
                    <input type="text" name="reason" placeholder="Transfer reason *" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <button type="submit" class="w-full py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.transfer') }}</button>
                </form>

                <form method="POST" action="{{ route('admissions.discharge', $activeAdmission) }}" class="space-y-2.5">
                    @csrf
                    <div class="font-bold text-red-700">2. {{ __('shms.discharge') }}</div>
                    <input type="hidden" name="confirm_belongings_checklist" value="1">
                    <select name="discharge_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($dischargeReasons ?? [] as $dr)
                            <option value="{{ $dr->code }}">{{ $dr->label($locale) }}</option>
                        @endforeach
                    </select>
                    @php $heldItems = $activeAdmission->belongings->where('custody_status', 'held_in_safe'); @endphp
                    @if($heldItems->isNotEmpty())
                        <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 space-y-1">
                            <div class="font-bold text-amber-900">Return Safe Belongings:</div>
                            @foreach($heldItems as $hb)
                                <label class="flex items-center gap-2 text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="returned_belonging_ids[]" value="{{ $hb->id }}" class="rounded text-[#0D9488]">
                                    <span>{{ $hb->item_name }} (x{{ $hb->quantity }})</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <input type="text" name="reason" placeholder="Discharge remarks..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <button type="submit" class="w-full py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold cursor-pointer">{{ __('shms.discharge') }}</button>
                </form>
            </div>
        </div>
    </div>
@endif
