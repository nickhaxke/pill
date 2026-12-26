{{-- Context-Aware Pending Clinical Action Strips for Doctor (Rendered ONLY when this patient has pending actions!) --}}
@if($canDoctorWorkspace)
    @php
        $pendingIntakeArrival = isset($latestIntake)
            && $latestIntake
            && $latestIntake->doctor_cleared_at === null
            && in_array($latestIntake->intake_stage, [
                \App\Models\AdmissionIntake::STAGE_EMERGENCY_HOLD,
                \App\Models\AdmissionIntake::STAGE_AWAITING_CLINICAL,
                \App\Models\AdmissionIntake::STAGE_PENDING_ASSESSMENT,
            ], true);
        $openDoctorReferrals = ($doctorReferrals ?? collect())->whereIn('status', \App\Models\ClinicalReferral::OPEN_STATUSES)->values();
    @endphp

    @if($pendingIntakeArrival)
        <div class="bg-amber-50/90 border border-amber-300 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="min-w-0 space-y-0.5">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-[#D97706] text-white text-[10px] font-bold uppercase">Day-1 Clearance Pending</span>
                    <span class="font-mono text-[11px] text-amber-900 font-semibold">{{ $latestIntake->intake_ref }}</span>
                </div>
                @if($latestIntake->reason_for_rehab || $latestIntake->administrative_notes)
                    <div class="text-amber-950"><strong class="font-semibold">Reception Handover:</strong> {{ $latestIntake->reason_for_rehab ?: $latestIntake->administrative_notes }}</div>
                @endif
            </div>
            <button type="button" onclick="openShmsDrawer('doctorSectionRDrawer')" class="px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold shrink-0 cursor-pointer">
                Start Day-1 Clearance &rarr;
            </button>
        </div>
    @elseif(isset($latestIntake) && $latestIntake && $latestIntake->doctor_cleared_at !== null && ! $isActiveStay && $latestIntake->intake_stage === \App\Models\AdmissionIntake::STAGE_PENDING_ASSESSMENT)
        <div class="bg-amber-50/70 border border-amber-200 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-950">
            <div>
                <strong class="font-bold">Section R Status: {{ strtoupper(str_replace('_', ' ', (string) $latestIntake->doctor_clearance_status)) }}</strong>
                @if($latestIntake->doctor_clearance_summary) &middot; {{ $latestIntake->doctor_clearance_summary }} @endif
            </div>
            <span class="font-mono text-[11px] text-amber-800">{{ $latestIntake->doctor_cleared_at->format('d M Y H:i') }}</span>
        </div>
    @endif

    @foreach(($doctorFlaggedVitals ?? collect()) as $fv)
        <div class="bg-red-50/80 border border-red-200 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="min-w-0">
                <span class="px-2 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold uppercase">Abnormal Vital</span>
                <span class="ml-2 font-mono font-bold text-red-950">
                    BP {{ $fv->bp_systolic }}/{{ $fv->bp_diastolic }} &middot; Pulse {{ $fv->pulse }} &middot; Temp {{ $fv->temp_c }}&deg;C
                    @if($fv->withdrawal_score !== null) &middot; WD {{ $fv->withdrawal_score }} @endif
                </span>
                <span class="ml-1.5 text-red-800">{{ $fv->recorded_at?->format('d M H:i') }}</span>
            </div>
            <form method="POST" action="{{ route('clinical.doctor.vitals.acknowledge', $fv) }}" class="flex items-center gap-1.5">
                @csrf
                <input type="text" name="doctor_review_note" required placeholder="Clinical action / note..." class="w-48 sm:w-60 rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs focus:border-[#0D9488] outline-none">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#DC2626] hover:bg-red-700 text-white font-semibold cursor-pointer">Acknowledge</button>
            </form>
        </div>
    @endforeach

    @foreach(($doctorPendingLabs ?? collect()) as $plab)
        @php $labTitle = ucwords(str_replace('_', ' ', strtolower((string) $plab->test_type))); @endphp
        <div class="bg-amber-50/70 border border-amber-200 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="min-w-0">
                <span class="px-2 py-0.5 rounded bg-amber-200/90 text-amber-950 text-[10px] font-bold uppercase">Lab To Review</span>
                <span class="ml-2 font-bold text-[#0F172A]">{{ $labTitle }}</span>
                @if($plab->result_summary)
                    <span class="ml-1.5 text-slate-700">&mdash; {{ $plab->result_summary }}</span>
                @endif
                <span class="ml-1.5 font-mono text-[10.5px] text-slate-500">{{ $plab->tested_at?->format('d M Y') }}</span>
            </div>
            <button type="button"
                    onclick="openDoctorLabReview({{ $plab->id }}, @js($labTitle), @js($plab->result_summary ?? ''), @js(route('clinical.doctor.labs.review', $plab)))"
                    class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold shrink-0 cursor-pointer">
                Review &amp; Sign Off
            </button>
        </div>
    @endforeach

    @foreach($openDoctorReferrals as $oref)
        <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="min-w-0">
                <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-800 text-[10px] font-bold uppercase">Open Referral</span>
                <span class="ml-2 font-bold text-[#0F172A]">{{ $oref->destination_hospital }}</span>
                <span class="ml-1.5 text-slate-600">({{ ucwords(str_replace('_', ' ', (string) $oref->status)) }})</span>
            </div>
            <button type="button"
                    onclick="openDoctorReferralStatus(@js($oref->referral_no), @js($oref->destination_hospital), @js($oref->status), @js(route('clinical.doctor.referrals.status', $oref)))"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 font-semibold shrink-0 cursor-pointer">
                Update Referral
            </button>
        </div>
    @endforeach
@endif
