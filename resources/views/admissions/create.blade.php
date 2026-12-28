@extends('layouts.app')

@section('title', __('shms.nav_admissions') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $kitPrice = (float) ($centreFees[$selectedCentreId]['kit'] ?? ($tariffs['TRF-KIT01']->default_price ?? 100000));
    $monthlyPrice = (float) ($centreFees[$selectedCentreId]['monthly'] ?? ($tariffs['TRF-STD01']->default_price ?? 500000));
    $stepLabels = [
        1 => __('shms.admission_step_client_kin'),
        2 => __('shms.admission_step_bed'),
        3 => __('shms.admission_step_fees'),
        4 => __('shms.admission_step_belongings'),
    ];
    $screeningOptions = [
        'pending' => __('shms.screening_pending'),
        'done' => __('shms.screening_done'),
        'declined' => __('shms.screening_declined'),
    ];
@endphp

<div class="max-w-4xl mx-auto space-y-4">
    {{-- Compact Header --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_admissions') }}</h1>
        <a href="{{ route('reception.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">&larr; {{ __('shms.nav_reception') }}</a>
    </div>

    @if($errors->any())
        <div role="alert" class="p-4 rounded-xl bg-red-50 border border-red-300 text-xs text-red-800">
            <div class="font-bold mb-1">{{ __('shms.validation_summary') }}</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(isset($residentialIntake) && $residentialIntake)
        {{-- ================================================================= --}}
        {{-- FAST 1-STEP ROOM & BED ALLOCATION (ZERO REPEATED FORMS!)          --}}
        {{-- ================================================================= --}}
        @php
            $centreBeds = ($bedsByCentre[$residentialIntake->centre_id] ?? collect())->where('status', 'available')->values();
            $isPaid = $residentialIntake->hasValidFinancialClearance();
        @endphp
        <form method="POST" action="{{ route('admissions.store') }}" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5 text-xs">
            @csrf
            <input type="hidden" name="admission_intake_id" value="{{ $residentialIntake->id }}">
            <input type="hidden" name="existing_client_id" value="{{ $residentialIntake->client_id }}">
            <input type="hidden" name="centre_id" value="{{ $residentialIntake->centre_id }}">
            <input type="hidden" name="generate_initial_bill" value="{{ $residentialIntake->billingAgreement ? '0' : '1' }}">

            {{-- Client Summary Strip --}}
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <div class="text-lg font-bold text-[#0F172A]">{{ $residentialIntake->client?->displayName() }}</div>
                    <div class="font-mono text-[11px] text-slate-500 mt-0.5">
                        {{ $residentialIntake->client?->client_code }} &middot; {{ $residentialIntake->intake_ref }} &middot; {{ $residentialIntake->centre?->name }}
                    </div>
                    @if($residentialIntake->client?->primaryGuardian)
                        <div class="text-[11px] text-slate-500 mt-1">
                            Guardian: <strong>{{ $residentialIntake->client->primaryGuardian->full_name }}</strong> ({{ $residentialIntake->client->primaryGuardian->phone }})
                        </div>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">Doctor Cleared ✓</span>
                    @if($isPaid)
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold">Paid ✓</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-[#D97706] font-semibold">Unpaid (Cashier Tracks)</span>
                    @endif
                </div>
            </div>

            {{-- Step 1: Pick Room & Available Bed --}}
            <div class="space-y-2.5">
                <label class="block text-sm font-bold text-[#0F172A]">Select Room &amp; Bed ({{ $centreBeds->count() }} available in {{ $residentialIntake->centre?->code }}) *</label>
                @if($centreBeds->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5">
                        @foreach($centreBeds as $bed)
                            <label class="relative cursor-pointer">
                                <input type="radio" name="bed_id" value="{{ $bed->id }}" @checked((string) old('bed_id') === (string) $bed->id || ($loop->first && !old('bed_id'))) required class="peer sr-only">
                                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/50 peer-checked:border-[#0D9488] peer-checked:bg-teal-50/70 peer-checked:ring-2 peer-checked:ring-[#0D9488]/30 transition flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#0F172A] truncate">{{ $bed->displayLabel() }}</div>
                                        <div class="text-[10.5px] text-emerald-700 font-semibold mt-0.5 inline-flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Available
                                        </div>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 font-semibold">
                        No available beds in {{ $residentialIntake->centre?->name }}. Free or activate a bed in Settings first.
                    </div>
                @endif
            </div>

            {{-- Admission Date & Stay Length --}}
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Admission Date *</label>
                    <input type="date" name="admitted_at" value="{{ old('admitted_at', today()->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Planned Stay (Months) *</label>
                    <select name="planned_months" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                        @foreach([1 => '1 Month', 3 => '3 Months (Standard)', 6 => '6 Months', 9 => '9 Months', 12 => '12 Months'] as $mVal => $mLabel)
                            <option value="{{ $mVal }}" @selected((int) old('planned_months', $defaultMonths) === $mVal)>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Optional Belongings & Notes Tucked Away --}}
            <details class="rounded-xl border border-slate-200 px-4 py-3">
                <summary class="cursor-pointer font-semibold text-slate-600">Optional: Client Belongings &amp; Admission Notes</summary>
                <div class="grid sm:grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Belongings (one item per line)</label>
                        <textarea name="belongings_items" rows="2" placeholder="Phone, Watch, Wallet..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('belongings_items') }}</textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Admission Notes</label>
                        <textarea name="intake_notes" rows="2" placeholder="Optional house note..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('intake_notes') }}</textarea>
                    </div>
                </div>
            </details>

            {{-- Clean 2-Button Action Footer --}}
            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                <a href="{{ route('admissions.create') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50">&larr; Back to Queue</a>
                <button type="submit" @disabled($centreBeds->isEmpty()) class="px-6 py-2.5 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] disabled:opacity-50 text-white font-bold cursor-pointer">
                    Confirm Room &amp; Complete Admission &rarr;
                </button>
            </div>
        </form>
    @else
    @if(isset($readyForBedIntakes) && $readyForBedIntakes->isNotEmpty() && !$opdVisit)
        <div class="bg-white border border-teal-200 rounded-2xl p-5 space-y-3 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#0F172A]">Doctor-Cleared Clients Ready for Room &amp; Bed ({{ $readyForBedIntakes->count() }})</h2>
                    <p class="text-[11px] text-slate-500">Pick a client below to assign a Room &amp; Bed in 1 step. Unpaid balances stay tracked by Cashier.</p>
                </div>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($readyForBedIntakes as $rfb)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-sm text-[#0F172A]">{{ $rfb->client?->displayName() }}</div>
                            <div class="font-mono text-[11px] text-slate-500 mt-0.5">
                                {{ $rfb->intake_ref }} &middot; {{ $rfb->centre?->code }}
                                <span class="ml-1.5 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 font-sans font-semibold">Doctor ✓</span>
                                @if($rfb->hasValidFinancialClearance())
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 font-sans font-semibold">Paid ✓</span>
                                @else
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-50 text-[#D97706] font-sans font-semibold">Unpaid (Cashier Tracks)</span>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('admissions.create', ['intake_id' => $rfb->id]) }}" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold">
                            Assign Room &amp; Bed &rarr;
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif($opdVisit)
        <div class="px-4 py-2.5 rounded-xl bg-teal-50 border border-teal-200 text-xs text-teal-900 flex flex-wrap items-center justify-between gap-2">
            <span><strong class="font-mono">{{ $opdVisit->visit_no }}</strong> &bull; <strong>{{ $opdVisit->client->displayName() }}</strong> ({{ $opdVisit->client->substancesSummary() }})</span>
            @if($opdVisit->doctor_clearance_notes)
                <span class="font-semibold text-emerald-800">{{ __('shms.cleared') }}: {{ $opdVisit->doctor_clearance_notes }}</span>
            @endif
        </div>
    @endif

    {{-- Draft restored banner --}}
    <div id="admDraftBanner" class="hidden p-3 rounded-xl bg-teal-50 border border-teal-200 text-xs text-teal-900 flex flex-wrap items-center justify-between gap-2">
        <span class="font-semibold">{{ __('shms.admission_draft_restored') }}</span>
        <div class="flex gap-2">
            <button type="button" onclick="restoreAdmissionDraft()" class="px-2.5 py-1 min-h-[32px] rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.restore') }}</button>
            <button type="button" onclick="discardAdmissionDraft()" class="px-2.5 py-1 min-h-[32px] rounded-lg border border-teal-300 bg-white font-semibold cursor-pointer">{{ __('shms.discard_draft') }}</button>
        </div>
    </div>

    {{-- 4-Step Wizard Indicator --}}
    <div class="bg-white border border-slate-200 rounded-xl p-2 space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-[11px] font-semibold text-slate-500">
            <span id="admStepCounter">{{ __('shms.step_of', ['step' => 1, 'total' => 4]) }}</span>
            <span id="admDraftStatus" class="text-teal-700"></span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1 text-xs font-semibold">
            @foreach($stepLabels as $sNum => $sLabel)
                <button type="button" onclick="goToAdmStep({{ $sNum }})" id="adm-step-btn-{{ $sNum }}"
                        aria-current="{{ $sNum === 1 ? 'step' : 'false' }}"
                        class="py-2 px-2 min-h-[36px] rounded-lg text-center truncate transition cursor-pointer {{ $sNum === 1 ? 'bg-[#0F172A] text-white' : 'text-slate-500 hover:bg-slate-100' }}">
                    {{ $sLabel }}
                </button>
            @endforeach
        </div>
    </div>

    <form id="admissionForm" method="POST" action="{{ route('admissions.store') }}" enctype="multipart/form-data" class="bg-white border border-slate-200 rounded-xl shadow-2xs p-5 text-xs" novalidate>
        @csrf
        @if(isset($residentialIntake) && $residentialIntake)
            <input type="hidden" name="admission_intake_id" value="{{ $residentialIntake->id }}">
            <input type="hidden" name="existing_client_id" value="{{ $residentialIntake->client_id }}">
        @elseif($opdVisit)
            <input type="hidden" name="opd_consultation_id" value="{{ $opdVisit->id }}">
            <input type="hidden" name="existing_client_id" value="{{ $opdVisit->client_id }}">
        @endif

        {{-- STEP 1: CLIENT, KIN & SPONSOR --}}
        <div data-adm-step="1" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.client_kin_sponsor') }}</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ __('shms.client_kin_sponsor_sub') }}</p>
                </div>
                @if(!$opdVisit && !$residentialIntake && $existingClients->isNotEmpty())
                    <div>
                        <label for="admExistingClient" class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.choose_existing_client') }}</label>
                        <select id="admExistingClient" name="existing_client_id" onchange="toggleNewClientSection(this)"
                                class="rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] text-xs bg-slate-50 font-medium">
                            <option value="">{{ __('shms.new_client') }}</option>
                            @foreach($existingClients as $ec)
                                <option value="{{ $ec->id }}" @selected((string) old('existing_client_id') === (string) $ec->id)>
                                    {{ $ec->client_code }} — {{ $ec->displayName() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div id="admStepError1" role="alert" class="hidden p-3 rounded-lg bg-red-50 border border-red-200 text-red-800 font-semibold"></div>

            @if($residentialIntake || $opdVisit)
                @php $linkedClient = $residentialIntake?->client ?? $opdVisit?->client; @endphp
                <div class="grid sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <div class="text-[11px] text-slate-500">{{ __('shms.client') }}</div>
                        <div class="font-bold text-slate-900">{{ $linkedClient?->displayName() }}</div>
                        <div class="font-mono text-[11px] text-slate-500">{{ $linkedClient?->client_code }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-500">{{ __('shms.guardian') }}</div>
                        <div class="font-semibold text-slate-800">{{ $linkedClient?->primaryGuardian?->full_name ?? 'Self-Referral' }}</div>
                        <div class="font-mono text-[11px] text-slate-500">{{ $linkedClient?->primaryGuardian?->phone }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-500">{{ __('shms.substance') }}</div>
                        <div class="font-semibold text-teal-700">{{ $linkedClient?->substancesSummary() }}</div>
                    </div>
                </div>
            @else
                <div id="newClientFields" class="space-y-3 {{ old('existing_client_id') ? 'hidden' : '' }}">
                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label for="admFirstName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.first_name') }} *</label>
                            <input type="text" id="admFirstName" name="first_name" value="{{ old('first_name') }}" data-adm-required="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                        </div>
                        <div>
                            <label for="admMiddleName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.middle_name') }}</label>
                            <input type="text" id="admMiddleName" name="middle_name" value="{{ old('middle_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                        </div>
                        <div>
                            <label for="admLastName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.last_name') }} *</label>
                            <input type="text" id="admLastName" name="last_name" value="{{ old('last_name') }}" data-adm-required="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                        </div>
                        <div>
                            <label for="admAliasName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.alias_name') }}</label>
                            <input type="text" id="admAliasName" name="alias_name" value="{{ old('alias_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label for="admGender" class="block font-semibold text-slate-700 mb-1">{{ __('shms.sex') }}</label>
                            <select id="admGender" name="gender" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                                <option value="Male" @selected(old('gender') === 'Male')>{{ __('shms.male') }}</option>
                                <option value="Female" @selected(old('gender') === 'Female')>{{ __('shms.female') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="admSubstance" class="block font-semibold text-slate-700 mb-1">{{ __('shms.substance') }} *</label>
                            <select id="admSubstance" name="primary_substance" data-adm-required="1" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                                @foreach($lookups['substances'] as $sub)
                                    <option value="{{ $sub->label_en }}" @selected(old('primary_substance') === $sub->label_en)>{{ $sub->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="admNationalId" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nida_id') }}</label>
                            <input type="text" id="admNationalId" name="national_id" value="{{ old('national_id') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                        </div>
                        <div>
                            <label for="admPhone" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mobile') }}</label>
                            <input type="text" id="admPhone" name="phone" value="{{ old('phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                        <div>
                            <label for="admGuardianName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.guardian') }} *</label>
                            <input type="text" id="admGuardianName" name="guardian_name" value="{{ old('guardian_name') }}" data-adm-required="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                        </div>
                        <div>
                            <label for="admGuardianPhone" class="block font-semibold text-slate-700 mb-1">{{ __('shms.guardian_mobile') }} *</label>
                            <input type="text" id="admGuardianPhone" name="guardian_phone" value="{{ old('guardian_phone') }}" data-adm-required="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                        </div>
                        <div>
                            <label for="admGuardianRelationship" class="block font-semibold text-slate-700 mb-1">{{ __('shms.relationship') }}</label>
                            <select id="admGuardianRelationship" name="guardian_relationship" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                                @foreach($lookups['relationships'] as $gr)
                                    <option value="{{ $gr->label_en }}" @selected(old('guardian_relationship') === $gr->label_en)>{{ $gr->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label for="admSponsorName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.sponsor_name') }}</label>
                            <input type="text" id="admSponsorName" name="sponsor_full_name" value="{{ old('sponsor_full_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                        </div>
                        <div>
                            <label for="admSponsorPhone" class="block font-semibold text-slate-700 mb-1">{{ __('shms.sponsor_mobile') }}</label>
                            <input type="text" id="admSponsorPhone" name="sponsor_phone" value="{{ old('sponsor_phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                        </div>
                        <div>
                            <label for="admAllergies" class="block font-semibold text-slate-700 mb-1">{{ __('shms.allergies') }}</label>
                            <input type="text" id="admAllergies" name="allergies" value="{{ old('allergies') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                        </div>
                    </div>
                </div>
            @endif

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="validateAndNext(1, 2)" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">
                    {{ __('shms.proceed_to_bed') }} &rarr;
                </button>
            </div>
        </div>

        {{-- STEP 2: BED & 90-DAY PROBATION --}}
        <div data-adm-step="2" class="hidden space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold text-slate-900">{{ __('shms.bed_90_title') }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ __('shms.bed_90_sub') }}</p>
            </div>

            <div id="admStepError2" role="alert" class="hidden p-3 rounded-lg bg-red-50 border border-red-200 text-red-800 font-semibold"></div>

            <div class="grid sm:grid-cols-4 gap-3">
                <div>
                    <label for="admCentreSelect" class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                    <select id="admCentreSelect" name="centre_id" onchange="filterCentreBeds(this.value)" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}" @selected($selectedCentreId === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="admBedSelect" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bed') }} *</label>
                    <select id="admBedSelect" name="bed_id" required data-adm-required="1" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                        @foreach($bedsByCentre as $cid => $beds)
                            @foreach($beds as $b)
                                @if($b->status === 'available')
                                    <option value="{{ $b->id }}" data-centre="{{ $cid }}" @selected((int) old('bed_id') === (int) $b->id)>
                                        {{ $b->room_name }} — {{ $b->bed_label }}
                                    </option>
                                @endif
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="admDateInput" class="block font-semibold text-slate-700 mb-1">{{ __('shms.admission_date') }} *</label>
                    <input type="date" id="admDateInput" name="admitted_at" value="{{ old('admitted_at', today()->toDateString()) }}" onchange="updateProbationBadge(this.value)" required data-adm-required="1" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px]">
                </div>
                <div>
                    <label for="admPlannedMonths" class="block font-semibold text-slate-700 mb-1">{{ __('shms.residency_months') }} *</label>
                    <input type="number" id="admPlannedMonths" name="planned_months" min="1" max="24" value="{{ old('planned_months', $defaultMonths) }}" required data-adm-required="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                </div>
            </div>

            <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 flex flex-wrap items-center justify-between gap-2">
                <div class="font-semibold text-amber-900">
                    {{ __('shms.probation_window') }}: <span id="probationEndBadge" class="font-mono font-bold">{{ today()->addDays(90)->format('d M Y') }}</span>
                </div>
                <span class="text-[11px] text-amber-800">{{ __('shms.probation_hint') }}</span>
            </div>

            <div class="grid sm:grid-cols-4 gap-3">
                <div>
                    <label for="admHiv" class="block font-semibold text-slate-700 mb-1">{{ __('shms.hiv_screening') }}</label>
                    <select id="admHiv" name="screening_hiv" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                        @foreach($screeningOptions as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('screening_hiv') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="admHepB" class="block font-semibold text-slate-700 mb-1">{{ __('shms.hep_b') }}</label>
                    <select id="admHepB" name="screening_hep_b" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                        @foreach($screeningOptions as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('screening_hep_b') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="admTb" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tb_general') }}</label>
                    <select id="admTb" name="screening_tb_general" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                        @foreach($screeningOptions as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('screening_tb_general') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="medical_certificate_submitted" value="1" @checked(old('medical_certificate_submitted')) class="rounded border-slate-300 text-[#0D9488]">
                        <span>{{ __('shms.medical_certificate') }}</span>
                    </label>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-between">
                <button type="button" onclick="goToAdmStep(1)" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ __('shms.back') }}</button>
                <button type="button" onclick="validateAndNext(2, 3)" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.next_caution') }} &rarr;</button>
            </div>
        </div>

        {{-- STEP 3: CAUTION MONEY & RESIDENCY FEES (Regulation 4e) --}}
        <div data-adm-step="3" class="hidden space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.caution_fees') }}</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ __('shms.caution_fees_sub') }}</p>
                </div>
                <label class="inline-flex items-center gap-2 font-semibold text-teal-800 cursor-pointer">
                    <input type="checkbox" id="admGenerateInvoice" name="generate_initial_bill" value="1" @checked(old('generate_initial_bill', true)) class="rounded border-slate-300 text-[#0D9488]">
                    <span>{{ __('shms.post_initial_invoice') }}</span>
                </label>
            </div>

            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label for="admCaution" class="block font-semibold text-slate-700 mb-1">{{ __('shms.caution_money_refundable') }}</label>
                    <input type="number" id="admCaution" name="caution_money_amount" min="0" step="5000" value="{{ old('caution_money_amount', 100000) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                </div>
                <div>
                    <label for="admMonthlyFee" class="block font-semibold text-slate-700 mb-1">{{ __('shms.monthly_residency_fee') }}</label>
                    <input type="number" id="admMonthlyFee" name="monthly_agreed_fee" min="0" step="10000" value="{{ old('monthly_agreed_fee', $monthlyPrice) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                </div>
                <div>
                    <label for="admPayerMode" class="block font-semibold text-slate-700 mb-1">{{ __('shms.payer_mode') }}</label>
                    <select id="admPayerMode" name="payer_mode" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                        <option value="family" @selected(old('payer_mode') === 'family')>{{ __('shms.payer_family') }}</option>
                        <option value="partial_sponsor" @selected(old('payer_mode') === 'partial_sponsor')>{{ __('shms.payer_split') }}</option>
                        <option value="full_sponsor" @selected(old('payer_mode') === 'full_sponsor')>{{ __('shms.payer_full_sponsor') }}</option>
                    </select>
                </div>
            </div>

            <div class="grid sm:grid-cols-4 gap-3">
                <div>
                    <label for="admSponsorShare" class="block font-semibold text-slate-700 mb-1">{{ __('shms.sponsor_monthly_share') }}</label>
                    <input type="number" id="admSponsorShare" name="sponsor_monthly_share" min="0" value="{{ old('sponsor_monthly_share', 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                </div>
                <div>
                    <label for="admInitialPayment" class="block font-semibold text-slate-700 mb-1">{{ __('shms.upfront_payment') }}</label>
                    <input type="number" id="admInitialPayment" name="initial_payment_amount" min="0" value="{{ old('initial_payment_amount', 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                </div>
                <div>
                    <label for="admPayMethod" class="block font-semibold text-slate-700 mb-1">{{ __('shms.method') }}</label>
                    <select id="admPayMethod" name="payment_method" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                        <option value="cash">{{ __('shms.pay_cash') }}</option>
                        <option value="mpesa">{{ __('shms.pay_mpesa') }}</option>
                        <option value="mixx">{{ __('shms.pay_mixx') }}</option>
                        <option value="airtel">{{ __('shms.pay_airtel') }}</option>
                        <option value="bank">{{ __('shms.pay_bank') }}</option>
                    </select>
                </div>
                <div>
                    <label for="admPayRef" class="block font-semibold text-slate-700 mb-1">{{ __('shms.reference') }}</label>
                    <input type="text" id="admPayRef" name="payment_reference" value="{{ old('payment_reference') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="text-xs font-bold text-slate-700 uppercase tracking-wide">{{ __('shms.fee_preview') }}</div>
                <dl class="grid sm:grid-cols-3 gap-2 font-mono text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('shms.intake_kit') }} ({{ __('shms.one_time') }})</dt>
                        <dd class="font-bold text-slate-900">TZS <span id="admPreviewKit">{{ number_format($kitPrice) }}</span></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('shms.monthly_residency_fee') }}</dt>
                        <dd class="font-bold text-slate-900">TZS <span id="admPreviewMonthly">{{ number_format($monthlyPrice) }}</span></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('shms.total_due_at_admission') }}</dt>
                        <dd class="font-bold text-[#0F766E]">TZS <span id="admPreviewTotal">0</span></dd>
                    </div>
                </dl>
                <p class="text-[11px] text-slate-500">{{ __('shms.fee_preview_note') }}</p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-between">
                <button type="button" onclick="goToAdmStep(2)" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ __('shms.back') }}</button>
                <button type="button" onclick="goToAdmStep(4)" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.next_belongings') }} &rarr;</button>
            </div>
        </div>

        {{-- STEP 4: BELONGINGS & 4-PARTY RESIDENCY CONTRACT --}}
        <div data-adm-step="4" class="hidden space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold text-slate-900">{{ __('shms.belongings_contract') }}</h2>
            </div>

            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs flex flex-wrap items-center justify-between gap-2">
                <span class="font-semibold text-slate-700">{{ __('shms.admission_summary') }}</span>
                <span id="admFinalSummary" class="font-mono text-slate-700"></span>
            </div>

            <div>
                <label for="admBelongings" class="block font-semibold text-slate-700 mb-1">{{ __('shms.belongings') }} <span class="font-normal text-slate-500">— {{ __('shms.belongings_hint') }}</span></label>
                <textarea id="admBelongings" name="belongings_items" rows="3" placeholder="{{ __('shms.belongings_placeholder') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('belongings_items') }}</textarea>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <label class="inline-flex items-center gap-2 font-bold text-slate-900 cursor-pointer">
                    <input type="checkbox" name="contract_signed" value="1" @checked(old('contract_signed', true)) class="rounded border-slate-300 text-[#0D9488]">
                    <span>{{ __('shms.residency_agreement_signed') }}</span>
                </label>

                <div class="grid sm:grid-cols-4 gap-2.5">
                    <div>
                        <label for="admHouseManager" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('shms.house_manager') }}</label>
                        <input type="text" id="admHouseManager" name="contract_house_manager" value="{{ old('contract_house_manager', auth()->user()->name) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white">
                    </div>
                    <div>
                        <label for="admWitness" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('shms.witness') }}</label>
                        <input type="text" id="admWitness" name="contract_witness" value="{{ old('contract_witness') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white">
                    </div>
                    <div>
                        <label for="admResident" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('shms.resident') }}</label>
                        <input type="text" id="admResident" name="contract_resident" value="{{ old('contract_resident', $opdVisit?->client?->full_name) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white">
                    </div>
                    <div>
                        <label for="admContractGuardian" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('shms.guardian') }}</label>
                        <input type="text" id="admContractGuardian" name="contract_guardian" value="{{ old('contract_guardian', $opdVisit?->client?->primaryGuardian?->full_name) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white">
                    </div>
                </div>
            </div>

            <div>
                <label for="admNotes" class="block font-semibold text-slate-700 mb-1">{{ __('shms.admission_notes') }}</label>
                <input type="text" id="admNotes" name="intake_notes" value="{{ old('intake_notes') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
            </div>

            <div class="pt-3 border-t border-slate-100 flex flex-wrap justify-between gap-2">
                <button type="button" onclick="goToAdmStep(3)" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ __('shms.back') }}</button>
                <button type="submit" class="px-5 py-2 min-h-[40px] inline-flex items-center gap-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    {{ __('shms.complete_admission') }}
                </button>
            </div>
        </div>
    </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
const centreFeesMap = @json($centreFees);
@php
    $admMessages = [
        'step' => __('shms.step_of', ['step' => ':step', 'total' => 4]),
        'required' => __('shms.step_required_message'),
        'draftSaved' => __('shms.admission_draft_saved'),
        'kit' => __('shms.intake_kit'),
        'monthly' => __('shms.monthly_residency_fee'),
        'due' => __('shms.total_due_at_admission'),
    ];
@endphp
const admMessages = @json($admMessages);
const ADM_DRAFT_KEY = 'admission-wizard-draft';
let admDraftTimer = null;
let admSavedDraft = null;
let admCurrentStep = 1;

function goToAdmStep(step) {
    admCurrentStep = step;
    document.querySelectorAll('[data-adm-step]').forEach(el => {
        el.classList.toggle('hidden', Number(el.dataset.admStep) !== step);
    });
    for (let i = 1; i <= 4; i++) {
        const btn = document.getElementById('adm-step-btn-' + i);
        if (!btn) continue;
        btn.className = i === step
            ? 'py-2 px-2 min-h-[36px] rounded-lg text-center truncate transition cursor-pointer bg-[#0F172A] text-white'
            : 'py-2 px-2 min-h-[36px] rounded-lg text-center truncate transition cursor-pointer text-slate-500 hover:bg-slate-100';
        btn.setAttribute('aria-current', i === step ? 'step' : 'false');
    }
    const counter = document.getElementById('admStepCounter');
    if (counter) counter.textContent = admMessages.step.replace(':step', String(step));
    if (step === 3) updateFeePreview();
    if (step === 4) updateFinalSummary();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function showAdmStepError(step, message) {
    const box = document.getElementById('admStepError' + step);
    if (!box) return;
    box.textContent = message;
    box.classList.toggle('hidden', !message);
    if (message) {
        const first = document.querySelector('[data-adm-step="' + step + '"] [data-adm-required]:not(:disabled)');
        if (first) first.focus();
    }
}

function validateAndNext(fromStep, toStep) {
    const scope = document.querySelector('[data-adm-step="' + fromStep + '"]');
    if (scope) {
        const existingSel = document.getElementById('admExistingClient');
        const skipNewClient = fromStep === 1 && existingSel && existingSel.value;
        const missing = [];
        scope.querySelectorAll('[data-adm-required]').forEach(field => {
            if (skipNewClient && field.closest('#newClientFields')) return;
            const hiddenOption = field.tagName === 'SELECT' && field.selectedOptions.length && field.selectedOptions[0].disabled;
            if ((!field.value || field.value.trim() === '' || hiddenOption)) {
                missing.push(field);
                field.classList.add('border-red-400', 'ring-1', 'ring-red-300');
            } else {
                field.classList.remove('border-red-400', 'ring-1', 'ring-red-300');
            }
        });
        if (missing.length) {
            showAdmStepError(fromStep, admMessages.required);
            missing[0].focus();
            return;
        }
        showAdmStepError(fromStep, '');
    }
    goToAdmStep(toStep);
}

function filterCentreBeds(centreId) {
    const sel = document.getElementById('admBedSelect');
    if (sel) {
        let firstValid = null;
        Array.from(sel.options).forEach(opt => {
            const match = String(opt.dataset.centre) === String(centreId);
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && !firstValid) firstValid = opt.value;
        });
        if (firstValid) sel.value = firstValid;
    }
    const feeInp = document.getElementById('admMonthlyFee');
    if (feeInp && centreFeesMap[centreId]) {
        feeInp.value = centreFeesMap[centreId].monthly;
    }
    updateFeePreview();
}

function updateProbationBadge(dateVal) {
    const badge = document.getElementById('probationEndBadge');
    if (!badge || !dateVal) return;
    const d = new Date(dateVal);
    d.setDate(d.getDate() + 90);
    badge.textContent = d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function toggleNewClientSection(select) {
    const box = document.getElementById('newClientFields');
    if (!box) return;
    const isExisting = !!select.value;
    box.classList.toggle('hidden', isExisting);
    showAdmStepError(1, '');
}

function updateFeePreview() {
    const centreId = document.getElementById('admCentreSelect')?.value || @json((string) $selectedCentreId);
    const fee = centreFeesMap[centreId] || { kit: @json($kitPrice), monthly: @json($monthlyPrice) };
    const monthlyVal = Number(document.getElementById('admMonthlyFee')?.value || 0);
    const cautionVal = Number(document.getElementById('admCaution')?.value || 0);
    const initialVal = Number(document.getElementById('admInitialPayment')?.value || 0);
    const kitEl = document.getElementById('admPreviewKit');
    const monthlyEl = document.getElementById('admPreviewMonthly');
    const totalEl = document.getElementById('admPreviewTotal');
    if (kitEl) kitEl.textContent = Number(fee.kit).toLocaleString('en-US');
    if (monthlyEl) monthlyEl.textContent = monthlyVal.toLocaleString('en-US');
    if (totalEl) totalEl.textContent = Math.max(0, Number(fee.kit) + monthlyVal + cautionVal - initialVal).toLocaleString('en-US');
}

function updateFinalSummary() {
    const el = document.getElementById('admFinalSummary');
    if (!el) return;
    const centre = document.getElementById('admCentreSelect');
    const centreName = centre && centre.options[centre.selectedIndex] ? centre.options[centre.selectedIndex].textContent : '';
    const monthlyVal = Number(document.getElementById('admMonthlyFee')?.value || 0);
    el.textContent = centreName + ' • ' + admMessages.monthly + ': TZS ' + monthlyVal.toLocaleString('en-US');
}

// Confidentiality shield: never persist clinical screening, allergy, or substance PHI in browser storage
const ADM_PHI_EXCLUDED_FIELDS = new Set([
    'screening_hiv',
    'screening_hep_b',
    'screening_tb_general',
    'medical_certificate_submitted',
    'allergies',
    'chronic_conditions',
    'primary_substance',
    'secondary_substances',
    'substance_duration',
    'substance_route',
    'substance_frequency',
    'substance_dosage',
    'prior_rehab_history',
    'relapse_reason',
    'motivation_notes',
]);

function collectAdmissionDraft() {
    const form = document.getElementById('admissionForm');
    if (!form) return {};
    const data = {};
    Array.from(form.elements).forEach(el => {
        if (!el.name || el.name === '_token' || el.type === 'file' || el.disabled) return;
        if (ADM_PHI_EXCLUDED_FIELDS.has(el.name)) return;
        if (el.type === 'checkbox') {
            data[el.name] = el.checked ? (el.value || '1') : '';
        } else if (el.type !== 'submit' && el.type !== 'button') {
            data[el.name] = el.value;
        }
    });
    data.__step = admCurrentStep;
    return data;
}

function saveAdmissionDraftNow() {
    try {
        const draft = collectAdmissionDraft();
        sessionStorage.setItem(ADM_DRAFT_KEY, JSON.stringify(draft));
        localStorage.removeItem(ADM_DRAFT_KEY);
        const status = document.getElementById('admDraftStatus');
        if (status) {
            status.textContent = admMessages.draftSaved;
            clearTimeout(status.__timer);
            status.__timer = setTimeout(() => { status.textContent = ''; }, 2500);
        }
    } catch (e) {}
}

function scheduleAdmissionDraft() {
    clearTimeout(admDraftTimer);
    admDraftTimer = setTimeout(saveAdmissionDraftNow, 500);
}

function restoreAdmissionDraft() {
    if (!admSavedDraft) return;
    const form = document.getElementById('admissionForm');
    if (!form) return;
    Object.keys(admSavedDraft).forEach(name => {
        if (name === '__step') return;
        const value = admSavedDraft[name];
        const fields = form.querySelectorAll('[name="' + name + '"]');
        fields.forEach(el => {
            if (el.type === 'radio') {
                el.checked = String(el.value) === String(value);
            } else if (el.type === 'checkbox') {
                el.checked = value !== '' && value !== null && value !== undefined;
            } else if (el.type === 'file') {
                return;
            } else {
                el.value = value ?? '';
            }
        });
    });
    const sel = document.getElementById('admExistingClient');
    if (sel) toggleNewClientSection(sel);
    const cSel = document.getElementById('admCentreSelect');
    if (cSel) filterCentreBeds(cSel.value);
    const dateInput = document.getElementById('admDateInput');
    if (dateInput) updateProbationBadge(dateInput.value);
    const banner = document.getElementById('admDraftBanner');
    if (banner) banner.classList.add('hidden');
    admSavedDraft = null;
    goToAdmStep(Number(JSON.parse(sessionStorage.getItem(ADM_DRAFT_KEY) || '{}').__step) || 1);
}

function discardAdmissionDraft() {
    try { sessionStorage.removeItem(ADM_DRAFT_KEY); localStorage.removeItem(ADM_DRAFT_KEY); } catch (e) {}
    admSavedDraft = null;
    const banner = document.getElementById('admDraftBanner');
    if (banner) banner.classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', () => {
    const cSel = document.getElementById('admCentreSelect');
    if (cSel) filterCentreBeds(cSel.value);
    const dateInput = document.getElementById('admDateInput');
    if (dateInput) updateProbationBadge(dateInput.value);
    updateFeePreview();
    updateFinalSummary();

    const hasServerOldInput = @json(old() !== []);
    try {
        localStorage.removeItem(ADM_DRAFT_KEY);
        const raw = sessionStorage.getItem(ADM_DRAFT_KEY);
        if (raw && !hasServerOldInput) {
            const draft = JSON.parse(raw);
            if (draft && typeof draft === 'object' && Object.keys(draft).length > 2) {
                admSavedDraft = draft;
                const banner = document.getElementById('admDraftBanner');
                if (banner) banner.classList.remove('hidden');
            }
        }
    } catch (e) {}

    const form = document.getElementById('admissionForm');
    if (form) {
        form.addEventListener('input', scheduleAdmissionDraft);
        form.addEventListener('change', e => {
            if (e.target && (e.target.id === 'admMonthlyFee' || e.target.id === 'admCaution' || e.target.id === 'admInitialPayment')) updateFeePreview();
            scheduleAdmissionDraft();
        });
        form.addEventListener('submit', () => {
            try { sessionStorage.removeItem(ADM_DRAFT_KEY); localStorage.removeItem(ADM_DRAFT_KEY); } catch (e) {}
        });
    }

    @if($errors->any())
        const firstStep = @json(old('first_name') || old('last_name') || old('guardian_name') ? 1 : (old('screening_hiv') || old('admitted_at') ? 2 : (old('caution_money_amount') || old('monthly_agreed_fee') ? 3 : (old('belongings_items') || old('intake_notes') ? 4 : 1))));
        goToAdmStep(Number(firstStep));
    @endif
});
</script>
@endpush
