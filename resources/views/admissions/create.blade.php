@extends('layouts.app')

@section('title', __('shms.nav_admissions') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $locale = app()->getLocale();
    $kitPrice = (float) ($centreFees[$selectedCentreId]['kit'] ?? ($tariffs['TRF-KIT01']->default_price ?? 100000));
    $monthlyPrice = (float) ($centreFees[$selectedCentreId]['monthly'] ?? ($tariffs['TRF-STD01']->default_price ?? 500000));
@endphp

<div class="max-w-4xl mx-auto space-y-4">
    {{-- Compact Header --}}
    <div class="flex items-center justify-between">
        <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_admissions') }}</h1>
        <a href="{{ route('reception.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">&larr; {{ __('shms.nav_reception') }}</a>
    </div>

    @if($opdVisit)
        <div class="px-4 py-2.5 rounded-xl bg-teal-50 border border-teal-200 text-xs text-teal-900 flex flex-wrap items-center justify-between gap-2">
            <span><strong class="font-mono">{{ $opdVisit->visit_no }}</strong> &bull; <strong>{{ $opdVisit->client->displayName() }}</strong> ({{ $opdVisit->client->substancesSummary() }})</span>
            @if($opdVisit->doctor_clearance_notes)
                <span class="font-semibold text-emerald-800">Cleared: {{ $opdVisit->doctor_clearance_notes }}</span>
            @endif
        </div>
    @endif

    {{-- 4-Step Wizard Indicator --}}
    <div class="bg-white border border-slate-200 rounded-xl p-2 grid grid-cols-4 gap-1 text-xs font-semibold">
        @foreach([
            1 => $sw ? '1. Mteja & Ndugu' : '1. Client & Kin',
            2 => $sw ? '2. Kitanda & Siku 90' : '2. Bed & 90-Day',
            3 => $sw ? '3. Caution & Ada' : '3. Caution & Fees',
            4 => $sw ? '4. Vitu & Mkataba' : '4. Belongings & Contract',
        ] as $sNum => $sLabel)
            <button type="button" onclick="goToAdmStep({{ $sNum }})" id="adm-step-btn-{{ $sNum }}"
                    class="py-2 px-2 rounded-lg text-center truncate transition cursor-pointer {{ $sNum === 1 ? 'bg-[#0F172A] text-white' : 'text-slate-500 hover:bg-slate-100' }}">
                {{ $sLabel }}
            </button>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admissions.store') }}" enctype="multipart/form-data" class="bg-white border border-slate-200 rounded-xl shadow-2xs p-5 text-xs">
        @csrf
        @if($opdVisit)
            <input type="hidden" name="opd_consultation_id" value="{{ $opdVisit->id }}">
            <input type="hidden" name="existing_client_id" value="{{ $opdVisit->client_id }}">
        @endif

        {{-- STEP 1: CLIENT, KIN & SPONSOR --}}
        <div data-adm-step="1" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Mteja & Ndugu / Mfadhili' : 'Client, Next of Kin & Sponsor' }}</h2>
                @if(!$opdVisit && $existingClients->isNotEmpty())
                    <select id="admExistingClient" name="existing_client_id" onchange="toggleNewClientSection(this)"
                            class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-slate-50 font-medium">
                        <option value="">{{ $sw ? '+ Mteja Mpya' : '+ New Client' }}</option>
                        @foreach($existingClients as $ec)
                            <option value="{{ $ec->id }}" @selected((string) old('existing_client_id') === (string) $ec->id)>
                                {{ $ec->client_code }} — {{ $ec->displayName() }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            @if($opdVisit)
                <div class="grid sm:grid-cols-3 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <div class="text-[11px] text-slate-500">{{ $sw ? 'Mteja' : 'Client' }}</div>
                        <div class="font-bold text-slate-900">{{ $opdVisit->client->displayName() }}</div>
                        <div class="font-mono text-[11px] text-slate-500">{{ $opdVisit->client->client_code }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-500">{{ __('shms.guardian') }}</div>
                        <div class="font-semibold text-slate-800">{{ $opdVisit->client->primaryGuardian?->full_name ?? '—' }}</div>
                        <div class="font-mono text-[11px] text-slate-500">{{ $opdVisit->client->primaryGuardian?->phone }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-500">{{ __('shms.substance') }}</div>
                        <div class="font-semibold text-teal-700">{{ $opdVisit->client->substancesSummary() }}</div>
                    </div>
                </div>
            @else
                <div id="newClientFields" class="space-y-3">
                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina la Kwanza *' : 'First Name *' }}</label>
                            <input type="text" id="admFirstName" name="first_name" value="{{ old('first_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina la Kati' : 'Middle Name' }}</label>
                            <input type="text" name="middle_name" value="{{ old('middle_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina la Ukoo *' : 'Last Name *' }}</label>
                            <input type="text" id="admLastName" name="last_name" value="{{ old('last_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.alias_name') }}</label>
                            <input type="text" name="alias_name" value="{{ old('alias_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jinsia' : 'Sex' }}</label>
                            <select name="gender" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                                <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.substance') }}</label>
                            <select name="primary_substance" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                @foreach($lookups['substances'] as $sub)
                                    <option value="{{ $sub->label_en }}" @selected(old('primary_substance') === $sub->label_en)>{{ $sub->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">NIDA / ID</label>
                            <input type="text" name="national_id" value="{{ old('national_id') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Simu' : 'Mobile' }}</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.guardian') }} *</label>
                            <input type="text" id="admGuardianName" name="guardian_name" value="{{ old('guardian_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Simu ya Ndugu *' : 'Kin Mobile *' }}</label>
                            <input type="text" id="admGuardianPhone" name="guardian_phone" value="{{ old('guardian_phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Uhusiano' : 'Relation' }}</label>
                            <select name="guardian_relationship" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                @foreach($lookups['relationships'] as $gr)
                                    <option value="{{ $gr->label_en }}" @selected(old('guardian_relationship') === $gr->label_en)>{{ $gr->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mfadhili (Kama Tofauti)' : 'Sponsor Name (If Different)' }}</label>
                            <input type="text" name="sponsor_full_name" value="{{ old('sponsor_full_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Simu ya Mfadhili' : 'Sponsor Mobile' }}</label>
                            <input type="text" name="sponsor_phone" value="{{ old('sponsor_phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.allergies') }}</label>
                            <input type="text" name="allergies" value="{{ old('allergies') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                </div>
            @endif

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="goToAdmStep(2)" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">
                    {{ $sw ? 'Endelea' : 'Next: Bed & 90-Day' }} &rarr;
                </button>
            </div>
        </div>

        {{-- STEP 2: BED & 90-DAY PROBATION --}}
        <div data-adm-step="2" class="hidden space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Kitanda & Kipindi cha Siku 90' : 'Bed Placement & 90-Day Probation' }}</h2>
            </div>

            <div class="grid sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                    <select id="admCentreSelect" name="centre_id" onchange="filterCentreBeds(this.value)" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}" @selected($selectedCentreId === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.bed') }} *</label>
                    <select id="admBedSelect" name="bed_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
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
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Tarehe ya Kuingia *' : 'Admission Date *' }}</label>
                    <input type="date" id="admDateInput" name="admitted_at" value="{{ old('admitted_at', today()->toDateString()) }}" onchange="updateProbationBadge(this.value)" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Miezi ya Kukaa *' : 'Residency Months *' }}</label>
                    <input type="number" name="planned_months" min="1" max="24" value="{{ old('planned_months', $defaultMonths) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>

            <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200 flex flex-wrap items-center justify-between gap-2">
                <div class="font-semibold text-amber-900">
                    90-Day Probation Window: <span id="probationEndBadge" class="font-mono font-bold">{{ today()->addDays(90)->format('d M Y') }}</span>
                </div>
                <span class="text-[11px] text-amber-800">Target: 90 AA/NA Meetings &bull; Restricted Phone &amp; Visits</span>
            </div>

            <div class="grid sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">HIV Screening</label>
                    <select name="screening_hiv" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="pending">Pending</option>
                        <option value="done">Done</option>
                        <option value="declined">Declined</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Hepatitis B</label>
                    <select name="screening_hep_b" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="pending">Pending</option>
                        <option value="done">Done</option>
                        <option value="declined">Declined</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">TB / General</label>
                    <select name="screening_tb_general" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="pending">Pending</option>
                        <option value="done">Done</option>
                        <option value="declined">Declined</option>
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="medical_certificate_submitted" value="1" @checked(old('medical_certificate_submitted')) class="rounded border-slate-300 text-[#0D9488]">
                        <span>{{ $sw ? 'Cheti cha Daktari Kimewasilishwa' : 'Medical Exam Certificate' }}</span>
                    </label>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-between">
                <button type="button" onclick="goToAdmStep(1)" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ $sw ? 'Rudi' : 'Back' }}</button>
                <button type="button" onclick="goToAdmStep(3)" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ $sw ? 'Endelea' : 'Next: Caution & Fees' }} &rarr;</button>
            </div>
        </div>

        {{-- STEP 3: CAUTION MONEY & RESIDENCY FEES (Regulation 4e) --}}
        <div data-adm-step="3" class="hidden space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Caution Money & Ada ya Mwezi' : 'Caution Money & Residency Fees' }}</h2>
                <label class="inline-flex items-center gap-2 font-semibold text-teal-800 cursor-pointer">
                    <input type="checkbox" name="generate_initial_bill" value="1" @checked(old('generate_initial_bill', true)) class="rounded border-slate-300 text-[#0D9488]">
                    <span>{{ $sw ? 'Tengeneza Ankara ya Kwanza' : 'Post Initial Invoice' }}</span>
                </label>
            </div>

            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Caution Money (Inarejeshwa - TZS)' : 'Caution Money (Refundable TZS)' }}</label>
                    <input type="number" name="caution_money_amount" min="0" step="5000" value="{{ old('caution_money_amount', 100000) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Ada ya Mwezi (TZS)' : 'Monthly Residency Fee (TZS)' }}</label>
                    <input type="number" id="admMonthlyFee" name="monthly_agreed_fee" min="0" step="10000" value="{{ old('monthly_agreed_fee', $monthlyPrice) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mlipaji' : 'Payer Mode' }}</label>
                    <select name="payer_mode" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="family">Family / Next of Kin</option>
                        <option value="partial_sponsor">Split (Family + Sponsor)</option>
                        <option value="full_sponsor">Full Sponsor</option>
                    </select>
                </div>
            </div>

            <div class="grid sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mchango wa Mfadhili' : 'Sponsor Monthly Share' }}</label>
                    <input type="number" name="sponsor_monthly_share" min="0" value="{{ old('sponsor_monthly_share', 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Malipo Yaliyopokelewa Sasa' : 'Upfront Payment Received' }}</label>
                    <input type="number" name="initial_payment_amount" min="0" value="{{ old('initial_payment_amount', 0) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Njia' : 'Method' }}</label>
                    <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="cash">Cash</option>
                        <option value="mpesa">M-Pesa</option>
                        <option value="mixx">Mixx</option>
                        <option value="airtel">Airtel</option>
                        <option value="bank">Bank</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Reference</label>
                    <input type="text" name="payment_reference" value="{{ old('payment_reference') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-between">
                <button type="button" onclick="goToAdmStep(2)" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ $sw ? 'Rudi' : 'Back' }}</button>
                <button type="button" onclick="goToAdmStep(4)" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ $sw ? 'Endelea' : 'Next: Belongings & Contract' }} &rarr;</button>
            </div>
        </div>

        {{-- STEP 4: BELONGINGS & 4-PARTY RESIDENCY CONTRACT --}}
        <div data-adm-step="4" class="hidden space-y-4">
            <div class="border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Vitu Binafsi & Mkataba wa Pande 4' : 'Belongings Custody & 4-Party Contract' }}</h2>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.belongings') }} ({{ $sw ? 'Kila kitu kwenye mstari wake' : 'One item per line — phones held during 90-day probation' }})</label>
                <textarea name="belongings_items" rows="3" placeholder="Smartphone (Held in Safe)&#10;National ID Card&#10;Suitcase & Clothes" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('belongings_items') }}</textarea>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <label class="inline-flex items-center gap-2 font-bold text-slate-900 cursor-pointer">
                    <input type="checkbox" name="contract_signed" value="1" @checked(old('contract_signed', true)) class="rounded border-slate-300 text-[#0D9488]">
                    <span>{{ $sw ? 'Mkataba wa Sober House (Sheria za Siku 90) Umesainiwa' : 'Client Residency Agreement Contract (90-Day Rules) Signed' }}</span>
                </label>

                <div class="grid sm:grid-cols-4 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">House Manager</label>
                        <input type="text" name="contract_house_manager" value="{{ old('contract_house_manager', auth()->user()->name) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ $sw ? 'Shahidi' : 'Witness' }}</label>
                        <input type="text" name="contract_witness" value="{{ old('contract_witness') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ $sw ? 'Mteja' : 'Resident' }}</label>
                        <input type="text" name="contract_resident" value="{{ old('contract_resident', $opdVisit?->client?->full_name) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('shms.guardian') }}</label>
                        <input type="text" name="contract_guardian" value="{{ old('contract_guardian', $opdVisit?->client?->primaryGuardian?->full_name) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maelezo ya Mapokezi' : 'Admission Notes' }}</label>
                <input type="text" name="intake_notes" value="{{ old('intake_notes') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-between">
                <button type="button" onclick="goToAdmStep(3)" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ $sw ? 'Rudi' : 'Back' }}</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                    &#10003; {{ $sw ? 'Kamilisha Ulazaji' : 'Complete Admission' }}
                </button>
            </div>
        </div>
    </form>
</div>

<script>
const centreFeesMap = @json($centreFees);

function goToAdmStep(step) {
    document.querySelectorAll('[data-adm-step]').forEach(el => {
        el.classList.toggle('hidden', Number(el.dataset.admStep) !== step);
    });
    for (let i = 1; i <= 4; i++) {
        const btn = document.getElementById('adm-step-btn-' + i);
        if (btn) {
            btn.className = i === step
                ? 'py-2 px-2 rounded-lg text-center truncate transition cursor-pointer bg-[#0F172A] text-white'
                : 'py-2 px-2 rounded-lg text-center truncate transition cursor-pointer text-slate-500 hover:bg-slate-100';
        }
    }
}

function filterCentreBeds(centreId) {
    const sel = document.getElementById('admBedSelect');
    if (!sel) return;
    let firstValid = null;
    Array.from(sel.options).forEach(opt => {
        const match = String(opt.dataset.centre) === String(centreId);
        opt.hidden = !match;
        opt.disabled = !match;
        if (match && !firstValid) firstValid = opt.value;
    });
    if (firstValid) sel.value = firstValid;

    const feeInp = document.getElementById('admMonthlyFee');
    if (feeInp && centreFeesMap[centreId]) {
        feeInp.value = centreFeesMap[centreId].monthly;
    }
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
}

document.addEventListener('DOMContentLoaded', () => {
    const cSel = document.getElementById('admCentreSelect');
    if (cSel) filterCentreBeds(cSel.value);
});
</script>
@endsection
