{{-- Focused Single-Task Slide-Over Drawer for Nurse on the Unified Patient Page --}}
@if($canNurseWorkspace)
    @php
        $nurseAdmission = $isActiveStay ? $activeAdmission : null;
        $nurseIntake = (! $nurseAdmission && isset($latestIntake) && $latestIntake) ? $latestIntake : null;
        $canRecordPatientVitals = $nurseAdmission !== null || $nurseIntake !== null;
    @endphp
    @if($canRecordPatientVitals)
        <div id="nursePatientVitalsDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="nursePatientVitalsDrawer-title">
            <div onclick="closeShmsDrawer('nursePatientVitalsDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 id="nursePatientVitalsDrawer-title" class="text-sm font-bold text-[#0F172A]">{{ __('shms.nurse_record_vitals_detox_score') }}</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $client->displayName() }} &middot; {{ $nurseAdmission ? $nurseAdmission->admission_code : $nurseIntake->intake_ref }}</p>
                    </div>
                    <button type="button" onclick="closeShmsDrawer('nursePatientVitalsDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('clinical.nurse.vitals.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    @if($nurseAdmission)<input type="hidden" name="admission_id" value="{{ $nurseAdmission->id }}">@endif
                    @if($nurseIntake)<input type="hidden" name="admission_intake_id" value="{{ $nurseIntake->id }}">@endif

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_bp_systolic') }}</label>
                            <input type="number" name="bp_systolic" min="60" max="260" placeholder="120" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_bp_diastolic') }}</label>
                            <input type="number" name="bp_diastolic" min="30" max="160" placeholder="80" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_pulse_bpm') }}</label>
                            <input type="number" name="pulse" min="30" max="220" placeholder="76" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_temp_c') }}</label>
                            <input type="number" step="0.1" name="temp_c" min="33" max="43" placeholder="36.8" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_weight_kg') }}</label>
                            <input type="number" step="0.1" name="weight_kg" min="20" max="250" placeholder="68.5" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_ciwa_detox') }}</label>
                            <input type="number" name="withdrawal_score" min="0" max="40" placeholder="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.observation_note') }}</label>
                        <textarea name="nursing_note" rows="3" placeholder="Nursing observation, tremor, sleep, hydration..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('nursePatientVitalsDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Save Vitals</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif
