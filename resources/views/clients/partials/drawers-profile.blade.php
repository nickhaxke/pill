{{-- Slide-Over Drawers for Client Profile, Guardians, Belongings, Incidents & Transfer/Discharge --}}
@php
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $errorSummary = $errors->any() ? $errors->all() : [];
@endphp

@if($canManageAdm ?? false)
    <div id="editClientDrawer" data-shms-drawer class="fixed inset-0 z-[60] {{ request()->boolean('edit') ? '' : 'hidden' }} no-print" role="dialog" aria-modal="true" aria-labelledby="editClientDrawer-title" aria-hidden="{{ request()->boolean('edit') ? 'false' : 'true' }}">
        <div onclick="closeShmsDrawer('editClientDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <h2 id="editClientDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.edit_client_profile') }}</h2>
                <button type="button" onclick="closeShmsDrawer('editClientDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
            </div>
            <form method="POST" action="{{ route('clients.update', $client) }}" enctype="multipart/form-data" class="flex-1 min-h-0 flex flex-col">
                @csrf
                @method('PUT')
                <div class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                    @if($errorSummary)
                        <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-800" role="alert">
                            <p class="font-bold mb-1">{{ __('shms.validation_errors') }}</p>
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errorSummary as $err)<li>{{ $err }}</li>@endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="sm:col-span-2">
                            <label for="edit_full_name" class="block font-semibold text-slate-700 mb-1">{{ __('shms.full_name') }} *</label>
                            <input id="edit_full_name" type="text" name="full_name" value="{{ old('full_name', $client->full_name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                        </div>
                        <div>
                            <label for="edit_alias" class="block font-semibold text-slate-700 mb-1">{{ __('shms.alias_name') }}</label>
                            <input id="edit_alias" type="text" name="alias_name" value="{{ old('alias_name', $client->alias_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                        </div>
                        <div>
                            <label for="edit_gender" class="block font-semibold text-slate-700 mb-1">{{ __('shms.gender') }}</label>
                            <select id="edit_gender" name="gender" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                                <option value="Male" @selected(old('gender', $client->gender) === 'Male')>{{ __('shms.male') }}</option>
                                <option value="Female" @selected(old('gender', $client->gender) === 'Female')>{{ __('shms.female') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="edit_dob" class="block font-semibold text-slate-700 mb-1">{{ __('shms.dob') }}</label>
                            <input id="edit_dob" type="date" name="dob" value="{{ old('dob', $client->dob?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                        </div>
                        <div>
                            <label for="edit_phone" class="block font-semibold text-slate-700 mb-1">{{ __('shms.phone') }}</label>
                            <input id="edit_phone" type="text" name="phone" value="{{ old('phone', $client->phone) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                        </div>
                        <div>
                            <label for="edit_nida" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nida_id') }}</label>
                            <input id="edit_nida" type="text" name="national_id" value="{{ old('national_id', $client->national_id) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                        </div>
                        <div>
                            <label for="edit_region" class="block font-semibold text-slate-700 mb-1">{{ __('shms.region') }}</label>
                            <select id="edit_region" name="region" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                                <option value="">—</option>
                                @foreach($editLookups['regions'] as $r)
                                    <option value="{{ $r->label_en }}" @selected(old('region', $client->region) === $r->label_en)>{{ $r->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($canClinical ?? false)
                            <div>
                                <label for="edit_substance" class="block font-semibold text-slate-700 mb-1">{{ __('shms.substance') }} *</label>
                                <input id="edit_substance" type="text" name="primary_substance" value="{{ old('primary_substance', $client->primary_substance) }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                            </div>
                            <div>
                                <label for="edit_secondary" class="block font-semibold text-slate-700 mb-1">{{ __('shms.secondary_substances') }}</label>
                                <input id="edit_secondary" type="text" name="secondary_substances" value="{{ old('secondary_substances', $client->secondary_substances) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                            </div>
                            <div>
                                <label for="edit_allergies" class="block font-semibold text-slate-700 mb-1">{{ __('shms.allergies') }}</label>
                                <input id="edit_allergies" type="text" name="allergies" value="{{ old('allergies', $client->allergies) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                            </div>
                            <div>
                                <label for="edit_chronic" class="block font-semibold text-slate-700 mb-1">{{ __('shms.chronic_conditions') }}</label>
                                <input id="edit_chronic" type="text" name="chronic_conditions" value="{{ old('chronic_conditions', $client->chronic_conditions) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <label for="edit_photo" class="block font-semibold text-slate-700 mb-1">{{ __('shms.update_photo') }}</label>
                            <input id="edit_photo" type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-slate-50 text-xs">
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="consent_signed" value="1" @checked(old('consent_signed', $client->consent_signed)) class="rounded border-slate-300 text-[#0D9488]">
                        <span>{{ __('shms.consent_signed') }}</span>
                    </label>
                </div>
                <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('editClientDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer hover:bg-slate-50">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.save_changes') }}</button>
                </div>
            </form>
        </div>
    </div>

    <div id="addGuardianDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="addGuardianDrawer-title" aria-hidden="true">
        <div onclick="closeShmsDrawer('addGuardianDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <h2 id="addGuardianDrawer-title" class="text-sm font-bold text-slate-900">+ {{ __('shms.add_kin_sponsor') }}</h2>
                <button type="button" onclick="closeShmsDrawer('addGuardianDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
            </div>
            <form method="POST" action="{{ route('clients.guardians.store', $client) }}" class="flex-1 min-h-0 flex flex-col">
                @csrf
                <div class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                    @include('clients.partials.form-errors')
                    <div>
                        <label for="guardian_role_type" class="block font-semibold text-slate-700 mb-1">{{ __('shms.role_type') }}</label>
                        <select id="guardian_role_type" name="role_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white font-semibold">
                            <option value="both">{{ __('shms.next_of_kin_sponsor_option') }}</option>
                            <option value="next_of_kin">{{ __('shms.next_of_kin_only') }}</option>
                            <option value="sponsor">{{ __('shms.sponsor_only') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="guardian_full_name" class="block font-semibold text-slate-700 mb-1">{{ __('shms.full_name') }} *</label>
                        <input id="guardian_full_name" type="text" name="full_name" value="{{ old('full_name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]/30">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="guardian_relationship" class="block font-semibold text-slate-700 mb-1">{{ __('shms.relationship') }} *</label>
                            <select id="guardian_relationship" name="relationship" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                @foreach($guardianRelationships as $rel)
                                    <option value="{{ $rel->label($locale) }}">{{ $rel->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="guardian_phone" class="block font-semibold text-slate-700 mb-1">{{ __('shms.phone') }} *</label>
                            <input id="guardian_phone" type="text" name="phone" required placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>
                    <div>
                        <label for="guardian_email" class="block font-semibold text-slate-700 mb-1">{{ __('shms.email') }}</label>
                        <input id="guardian_email" type="email" name="email" value="{{ old('email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <input type="text" name="district" placeholder="{{ __('shms.district') }}" aria-label="{{ __('shms.district') }}" class="rounded-lg border border-slate-300 px-3 py-2">
                        <input type="text" name="region" placeholder="{{ __('shms.region') }}" aria-label="{{ __('shms.region') }}" class="rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <label class="flex items-start gap-2 font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="can_receive_reports" value="1" checked class="mt-0.5 rounded border-slate-300 text-[#0D9488]">
                        <span>{{ __('shms.authorize_reports') }}</span>
                    </label>
                </div>
                <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('addGuardianDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.save_contact') }}</button>
                </div>
            </form>
        </div>
    </div>

    @if($activeAdmission)
        <div id="addBelongingDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="addBelongingDrawer-title" aria-hidden="true">
            <div onclick="closeShmsDrawer('addBelongingDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h2 id="addBelongingDrawer-title" class="text-sm font-bold text-slate-900">+ {{ __('shms.add_item') }}</h2>
                    <button type="button" onclick="closeShmsDrawer('addBelongingDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
                </div>
                <form method="POST" action="{{ route('belongings.store', $activeAdmission) }}" class="flex-1 min-h-0 flex flex-col">
                    @csrf
                    <div class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                        @include('clients.partials.form-errors')
                        <div>
                            <label for="belonging_name" class="block font-semibold text-slate-700 mb-1">{{ __('shms.item_name') }} *</label>
                            <input id="belonging_name" type="text" name="item_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label for="belonging_qty" class="block font-semibold text-slate-700 mb-1">{{ __('shms.quantity') }} *</label>
                            <input id="belonging_qty" type="number" name="quantity" value="1" min="1" max="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label for="belonging_cond" class="block font-semibold text-slate-700 mb-1">{{ __('shms.condition_notes') }}</label>
                            <input id="belonging_cond" type="text" name="condition_notes" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('addBelongingDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.save_item') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif

@if($activeAdmission && ($canWriteOps ?? false))
    <div id="logIncidentDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="logIncidentDrawer-title" aria-hidden="true">
        <div onclick="closeShmsDrawer('logIncidentDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <h2 id="logIncidentDrawer-title" class="text-sm font-bold text-slate-900">+ {{ __('shms.log_incident') }}</h2>
                <button type="button" onclick="closeShmsDrawer('logIncidentDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
            </div>
            <form method="POST" action="{{ route('operations.incidents.store') }}" enctype="multipart/form-data" class="flex-1 min-h-0 flex flex-col">
                @csrf
                <input type="hidden" name="admission_id" value="{{ $activeAdmission->id }}">
                <div class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                    @include('clients.partials.form-errors')
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="incident_category" class="block font-semibold text-slate-700 mb-1">{{ __('shms.category') }}</label>
                            <select id="incident_category" name="category" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                @foreach($incidentCategories as $ic)
                                    <option value="{{ $ic->code }}">{{ $ic->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="incident_severity" class="block font-semibold text-slate-700 mb-1">{{ __('shms.severity') }}</label>
                            <select id="incident_severity" name="severity" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="info">{{ __('shms.severity_info') }}</option>
                                <option value="low">{{ __('shms.severity_low') }}</option>
                                <option value="medium">{{ __('shms.severity_medium') }}</option>
                                <option value="high">{{ __('shms.severity_high') }}</option>
                                <option value="critical">{{ __('shms.severity_critical') }} ({{ __('shms.alert_hq') }})</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="incident_title" class="block font-semibold text-slate-700 mb-1">{{ __('shms.headline') }} *</label>
                        <input id="incident_title" type="text" name="title" required placeholder="{{ __('shms.headline') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label for="incident_desc" class="block font-semibold text-slate-700 mb-1">{{ __('shms.incident_details') }} *</label>
                        <textarea id="incident_desc" name="description" rows="3" required placeholder="{{ __('shms.incident_details') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label for="incident_action" class="block font-semibold text-slate-700 mb-1">{{ __('shms.immediate_action') }}</label>
                        <input id="incident_action" type="text" name="action_taken" placeholder="{{ __('shms.immediate_action') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label for="incident_photo" class="block font-semibold text-slate-700 mb-1">{{ __('shms.photo') }}</label>
                        <input id="incident_photo" type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 p-1.5 bg-slate-50">
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="share_with_parent" value="1"> {{ __('shms.parent_safe') }}</label>
                        <label class="flex items-center gap-1.5 font-bold text-red-700 cursor-pointer"><input type="checkbox" name="notify_hq" value="1"> {{ __('shms.alert_hq') }}</label>
                    </div>
                </div>
                <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('logIncidentDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">{{ __('shms.save_incident') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

@if($activeAdmission && $activeAdmission->admission_status === 'active' && ($canApproveAdm ?? false))
    <div id="transferDischargeDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="transferDischargeDrawer-title" aria-hidden="true">
        <div onclick="closeShmsDrawer('transferDischargeDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <h2 id="transferDischargeDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.transfer') }} / {{ __('shms.discharge') }}</h2>
                <button type="button" onclick="closeShmsDrawer('transferDischargeDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-5 text-xs">
                <form method="POST" action="{{ route('admissions.transfer', $activeAdmission) }}" class="space-y-2.5 pb-5 border-b border-slate-200"
                      data-confirm="{{ __('shms.confirm_transfer_message') }}"
                      data-confirm-title="{{ __('shms.confirm_transfer_title') }}"
                      data-confirm-label="{{ __('shms.transfer') }}"
                      data-confirm-variant="danger">
                    @csrf
                    <div class="font-bold text-slate-900">1. {{ __('shms.transfer') }}</div>
                    <label for="transfer_centre" class="sr-only">{{ __('shms.centre') }}</label>
                    <select id="transfer_centre" name="to_centre_id" onchange="filterTransferBeds(this.value)" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <label for="transferBedSelect" class="sr-only">{{ __('shms.bed') }}</label>
                    <select id="transferBedSelect" name="to_bed_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($availableBedsByCentre as $cid => $beds)
                            @foreach($beds as $b)
                                <option value="{{ $b->id }}" data-tcentre="{{ $cid }}">{{ $b->centre?->code ?? 'CTR' }} — {{ $b->displayLabel() }}</option>
                            @endforeach
                        @endforeach
                    </select>
                    <input type="text" name="reason" placeholder="{{ __('shms.transfer_reason') }} *" aria-label="{{ __('shms.transfer_reason') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <button type="submit" class="w-full py-2 min-h-[38px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">{{ __('shms.transfer') }}</button>
                </form>

                <form method="POST" action="{{ route('admissions.discharge', $activeAdmission) }}" class="space-y-2.5"
                      data-confirm="{{ __('shms.confirm_discharge_message') }}"
                      data-confirm-title="{{ __('shms.confirm_discharge_title') }}"
                      data-confirm-label="{{ __('shms.discharge') }}"
                      data-confirm-variant="danger">
                    @csrf
                    <div class="font-bold text-red-700">2. {{ __('shms.discharge') }}</div>
                    <input type="hidden" name="confirm_belongings_checklist" value="1">
                    <label for="discharge_type" class="sr-only">{{ __('shms.discharge') }}</label>
                    <select id="discharge_type" name="discharge_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($dischargeReasons ?? [] as $dr)
                            <option value="{{ $dr->code }}">{{ $dr->label($locale) }}</option>
                        @endforeach
                    </select>
                    @php $heldItems = $activeAdmission->belongings->where('custody_status', 'held_in_safe'); @endphp
                    @if($heldItems->isNotEmpty())
                        <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 space-y-1">
                            <div class="font-bold text-amber-900">{{ __('shms.return_safe_belongings') }}:</div>
                            @foreach($heldItems as $hb)
                                <label class="flex items-center gap-2 text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="returned_belonging_ids[]" value="{{ $hb->id }}" class="rounded text-[#0D9488]">
                                    <span>{{ $hb->item_name }} (x{{ $hb->quantity }})</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <input type="text" name="reason" placeholder="{{ __('shms.discharge_remarks') }}" aria-label="{{ __('shms.discharge_remarks') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <button type="submit" class="w-full py-2 min-h-[38px] rounded-lg bg-red-600 hover:bg-red-700 text-white font-semibold cursor-pointer">{{ __('shms.discharge') }}</button>
                </form>
            </div>
        </div>
    </div>
@endif
