@props([
    'client' => null,
    'assessment' => null,
    'canClinical' => false,
])

@php
    $locale = app()->getLocale();
    $hasSuicideRisk = $canClinical && $assessment?->isHighSuicideRisk();
    $hasWithdrawalRisk = $canClinical && $assessment?->isHighWithdrawalRisk();
    $withdrawalLevel = $assessment?->withdrawal_risk_level ?? null;
    $hasAllergies = $canClinical && ! empty($client?->allergies);
    $hasLegalFlag = $canClinical && ! empty($client?->criminal_record_flag);
    $anyRisk = $hasSuicideRisk || $hasWithdrawalRisk || $hasAllergies || $hasLegalFlag;
    $warnIcon = '<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>';
    $lockIcon = '<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>';
    $checkIcon = '<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
@endphp

@if(! $anyRisk && ! $canClinical)
    {{-- Non-clinical roles: no safety data exposed --}}
@elseif($anyRisk)
    <div class="flex flex-wrap items-center gap-1.5" role="alert" aria-label="{{ __('shms.allergy_alert') }}">
        @if($hasSuicideRisk)
            <x-badge tone="danger" size="sm" class="font-bold inline-flex items-center gap-1">
                {!! $warnIcon !!} {{ __('shms.suicide_risk_high') }}
            </x-badge>
        @endif
        @if($hasWithdrawalRisk)
            <x-badge tone="{{ $withdrawalLevel === 'severe' ? 'danger' : 'warning' }}" size="sm" class="font-bold inline-flex items-center gap-1">
                {!! $warnIcon !!} {{ __('shms.withdrawal_risk_label') }}: {{ strtoupper((string) $withdrawalLevel) }}
            </x-badge>
        @endif
        @if($hasAllergies)
            <x-badge tone="danger" size="sm" class="font-bold inline-flex items-center gap-1">
                {!! $warnIcon !!} {{ __('shms.allergy_label') }}: {{ $client->allergies }}
            </x-badge>
        @endif
        @if($hasLegalFlag)
            <x-badge tone="neutral" size="sm" class="font-bold inline-flex items-center gap-1">
                {!! $lockIcon !!} {{ __('shms.legal_flag') }}
            </x-badge>
        @endif
    </div>
@elseif($canClinical)
    <div class="inline-flex items-center gap-1.5 text-xs text-emerald-700 font-semibold bg-emerald-50 border border-emerald-100 rounded-md px-3 py-1.5">
        {!! $checkIcon !!} {{ __('shms.allergies_none') }}
    </div>
@endif
