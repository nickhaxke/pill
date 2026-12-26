{{-- Focused Single-Task Slide-Over Drawer for Psychologist / Counsellor on the Unified Patient Page --}}
@if($canPsychWorkspace && $isActiveStay)
    @php
        $psychLockIcon = '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>';
    @endphp
    <div id="psychPatientSessionDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="psychPatientSessionDrawer-title">
        <div onclick="closeShmsDrawer('psychPatientSessionDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 id="psychPatientSessionDrawer-title" class="text-sm font-bold text-[#0F172A]">+ {{ __('shms.log_session') }}</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $client->displayName() }} &middot; {{ $activeAdmission->admission_code }}</p>
                </div>
                <button type="button" onclick="closeShmsDrawer('psychPatientSessionDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('clinical.psychologist.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <input type="hidden" name="admission_id" value="{{ $activeAdmission->id }}">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.date') }} *</label>
                        <input type="date" name="session_date" value="{{ old('session_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_mode') }} *</label>
                        <select name="mode" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                            <option value="individual">{{ __('shms.mode_individual') }}</option>
                            <option value="group">{{ __('shms.mode_group') }}</option>
                            <option value="family">{{ __('shms.mode_family') }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.mood_state') }} *</label>
                        <input type="text" name="mood_state" value="{{ old('mood_state', 'Calm') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.relapse_risk') }} *</label>
                        <select name="relapse_risk" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                            <option value="low">{{ __('shms.risk_low') }}</option>
                            <option value="medium">{{ __('shms.risk_medium') }}</option>
                            <option value="high">{{ __('shms.risk_high') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.psych_score_1_5') }}</label>
                        <select name="progress_score" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                            <option value="5">5 - {{ __('shms.psych_strong') }}</option>
                            <option value="4">4 - {{ __('shms.psych_good') }}</option>
                            <option value="3" selected>3 - {{ __('shms.psych_steady') }}</option>
                            <option value="2">2 - {{ __('shms.psych_at_risk') }}</option>
                            <option value="1">1 - {{ __('shms.psych_critical') }}</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.triggers_noted') }}</label>
                    <input type="text" name="triggers_noted" placeholder="Triggers or emotional stressors..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                </div>

                @if($canConfidentialPsych)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-300 space-y-1.5">
                        <label class="flex items-center gap-1.5 font-bold text-slate-800">{!! $psychLockIcon !!} {{ __('shms.confidential_note') }} *</label>
                        <textarea name="confidential_clinical_notes" rows="3" required placeholder="Strict Psychologist-only confidential notes..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                        <p class="text-[10.5px] text-slate-500">{{ __('shms.access_note') }}</p>
                    </div>
                @endif

                <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-1.5">
                    <label class="block font-bold text-emerald-800">{{ __('shms.parent_safe_summary') }} *</label>
                    <textarea name="parent_safe_summary" rows="2" required placeholder="Non-confidential recovery progress summary..." class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.next_goal') }}</label>
                    <input type="text" name="next_goal" placeholder="Next session objective..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                </div>

                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('psychPatientSessionDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Save Session</button>
                </div>
            </form>
        </div>
    </div>
@endif
