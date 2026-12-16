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
@endphp

@if(! $anyRisk && ! $canClinical)
    {{-- Non-clinical roles: no safety data exposed --}}
@elseif($anyRisk)
    <div class="flex flex-wrap items-center gap-2 mt-2">
        @if($hasSuicideRisk)
            <x-badge tone="danger" size="sm" class="font-bold">
                &#9888; {{ __('shms.suicide_risk_high') }}
            </x-badge>
        @endif
        @if($hasWithdrawalRisk)
            <x-badge tone="{{ $withdrawalLevel === 'severe' ? 'danger' : 'warning' }}" size="sm" class="font-bold">
                &#9888; {{ __('shms.withdrawal_risk_label') }}: {{ strtoupper((string) $withdrawalLevel) }}
            </x-badge>
        @endif
        @if($hasAllergies)
            <x-badge tone="danger" size="sm" class="font-bold">
                &#9888; {{ __('shms.allergy_label') }}: {{ $client->allergies }}
            </x-badge>
        @endif
        @if($hasLegalFlag)
            <x-badge tone="neutral" size="sm" class="font-bold">
                &#128274; {{ __('shms.legal_flag') }}
            </x-badge>
        @endif>
    </div>
@elseif($canClinical)
    <div class="flex items-center gap-2 mt-2 text-xs text-emerald-700 font-semibold bg-emerald-50 border border-emerald-100 rounded-md px-3 py-1.5">
        <span aria-hidden="true">&#10004;</span> {{ __('shms.allergies_none') }}
    </div>
@endif
