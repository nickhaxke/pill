{{-- Focused Single-Task Slide-Over Drawers for Doctor (ZERO Stacked Forms on Main Page!) --}}
@if($canDoctorWorkspace)
    @php
        $intakeForDoctor = isset($latestIntake) && $latestIntake ? $latestIntake : null;
        $admissionForDoctor = $isActiveStay ? $activeAdmission : null;
        $canOrderForEpisode = $admissionForDoctor !== null || $intakeForDoctor !== null;
        $intakeAssessment = $intakeForDoctor?->assessment ?? $client->latestAssessment;
        $canSubmitSectionR = $intakeForDoctor !== null && $intakeForDoctor->doctor_cleared_at === null && ! (bool) ($intakeAssessment?->is_finalized);
    @endphp

    {{-- DRAWER 1: DAY-1 ASSESSMENT & SECTION R CLEARANCE --}}
    @if($canSubmitSectionR)
        <div id="doctorSectionRDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="doctorSectionRDrawer-title">
            <div onclick="closeShmsDrawer('doctorSectionRDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 id="doctorSectionRDrawer-title" class="text-sm font-bold text-[#0F172A]">Day-1 Medical Assessment &amp; Section R</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $client->displayName() }} &middot; {{ $intakeForDoctor->intake_ref }}</p>
                    </div>
                    <button type="button" onclick="closeShmsDrawer('doctorSectionRDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('clinical.intakes.doctor-clearance', $intakeForDoctor) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                    @csrf
                    @if($intakeForDoctor->reason_for_rehab || $intakeForDoctor->administrative_notes)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-700">
                            <div class="text-[10px] font-bold uppercase text-slate-500 mb-0.5">Reception Handover</div>
                            {{ $intakeForDoctor->reason_for_rehab ?: $intakeForDoctor->administrative_notes }}
                        </div>
                    @endif

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Presenting Complaint &amp; Initial Assessment *</label>
                        <textarea name="chief_complaint" rows="3" required placeholder="Brief presenting complaint, withdrawal signs, and clinical assessment..."
                                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-[#0D9488] outline-none">{{ old('chief_complaint', $intakeAssessment?->presenting_problem) }}</textarea>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Section R Medical Decision *</label>
                            <select name="clearance_status" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-[#0D9488] outline-none">
                                <option value="cleared">Cleared — Ready for Room &amp; Bed</option>
                                <option value="special_observation">Special Observation ({{ ($doctorSpecialObsAllowsBed ?? false) ? 'Admittable High-Watch' : 'Clinical Hold' }})</option>
                                <option value="not_cleared">Not Cleared — Hospital Referral / Hold</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Withdrawal Risk Level</label>
                            <select name="withdrawal_risk_level" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-[#0D9488] outline-none">
                                @foreach(['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High', 'severe' => 'Severe'] as $rk => $rl)
                                    <option value="{{ $rk }}" @selected(old('withdrawal_risk_level', $intakeAssessment?->withdrawal_risk_level ?? 'low') === $rk)>{{ $rl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Clearance Summary / Recommendation *</label>
                        <input type="text" name="clearance_summary" required value="{{ old('clearance_summary') }}" placeholder="e.g. Medically stable for residential admission"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-[#0D9488] outline-none">
                    </div>

                    <details class="rounded-xl border border-slate-200 bg-slate-50/50 p-3">
                        <summary class="font-semibold text-slate-700 cursor-pointer select-none">Optional: Quick Vitals &amp; Detailed Exam</summary>
                        <div class="mt-3 space-y-3">
                            <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                                <div><label class="block text-[10.5px] text-slate-500">BP Sys</label><input type="number" name="bp_systolic" placeholder="120" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5"></div>
                                <div><label class="block text-[10.5px] text-slate-500">BP Dia</label><input type="number" name="bp_diastolic" placeholder="80" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5"></div>
                                <div><label class="block text-[10.5px] text-slate-500">Pulse</label><input type="number" name="pulse" placeholder="76" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5"></div>
                                <div><label class="block text-[10.5px] text-slate-500">Temp &deg;C</label><input type="number" step="0.1" name="temp_c" placeholder="36.6" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5"></div>
                                <div><label class="block text-[10.5px] text-slate-500">Weight kg</label><input type="number" step="0.1" name="weight_kg" placeholder="68" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5"></div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <div><label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Working Diagnosis</label><input type="text" name="diagnosis" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5"></div>
                                <div><label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Follow-Up Review Date</label><input type="date" name="follow_up_date" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5"></div>
                            </div>
                            <div><label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Examination Findings</label><textarea name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5"></textarea></div>
                            <div><label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Initial Treatment Plan</label><textarea name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5"></textarea></div>
                        </div>
                    </details>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between gap-2">
                        <button type="submit" name="submit_mode" value="draft" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                            Save Draft
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="closeShmsDrawer('doctorSectionRDrawer')" class="px-3 py-2 rounded-xl text-slate-500 hover:bg-slate-100 font-semibold cursor-pointer">Cancel</button>
                            <button type="submit" name="submit_mode" value="finalize" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                Finalize Section R
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($canOrderForEpisode)
        {{-- DRAWER 2: MEDICAL REVIEW --}}
        <div id="doctorReviewDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="doctorReviewDrawer-title">
            <div onclick="closeShmsDrawer('doctorReviewDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 id="doctorReviewDrawer-title" class="text-sm font-bold text-[#0F172A]">New Medical Review</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $client->displayName() }}</p>
                    </div>
                    <button type="button" onclick="closeShmsDrawer('doctorReviewDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('clinical.doctor.consultations.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    @if($admissionForDoctor)<input type="hidden" name="admission_id" value="{{ $admissionForDoctor->id }}">@endif
                    @if(! $admissionForDoctor && $intakeForDoctor)<input type="hidden" name="admission_intake_id" value="{{ $intakeForDoctor->id }}">@endif

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Complaint / Review Focus *</label>
                        <input type="text" name="chief_complaint" required placeholder="e.g. Weekly progress check & sleep review" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Working Diagnosis</label>
                        <input type="text" name="diagnosis" placeholder="Diagnosis or clinical impression" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Clinical Findings</label>
                        <textarea name="clinical_findings" rows="3" placeholder="Examination findings and progress notes..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Medical Plan</label>
                        <textarea name="treatment_plan" rows="3" placeholder="Updated clinical plan & instructions..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Next Review Date</label>
                            <input type="date" name="follow_up_date" value="{{ now()->addDays(7)->toDateString() }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Observation Level</label>
                            <select name="observation_status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                                <option value="routine">Routine</option>
                                <option value="detox_supervision">Detox Supervision</option>
                                <option value="special_observation">Special Observation</option>
                                <option value="high_watch">High Watch</option>
                            </select>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('doctorReviewDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Save Review</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- DRAWER 3: PRESCRIPTION --}}
        <div id="doctorRxDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="doctorRxDrawer-title">
            <div onclick="closeShmsDrawer('doctorRxDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 id="doctorRxDrawer-title" class="text-sm font-bold text-[#0F172A]">New Prescription</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $client->displayName() }} &middot; Sends straight to Nurse MAR</p>
                    </div>
                    <button type="button" onclick="closeShmsDrawer('doctorRxDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('clinical.doctor.prescriptions.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    @if($admissionForDoctor)<input type="hidden" name="admission_id" value="{{ $admissionForDoctor->id }}">@endif
                    @if(! $admissionForDoctor && $intakeForDoctor)<input type="hidden" name="admission_intake_id" value="{{ $intakeForDoctor->id }}">@endif

                    @if(($doctorPharmacyItems ?? collect())->isNotEmpty())
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Pharmacy Stock Item (Optional)</label>
                            <select name="inventory_item_id" onchange="if(this.selectedIndex>0){ document.getElementById('docRxDrugName').value = this.options[this.selectedIndex].dataset.name; }"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                                <option value="">— Select from Pharmacy or type below —</option>
                                @foreach($doctorPharmacyItems as $item)
                                    <option value="{{ $item->id }}" data-name="{{ $item->item_name }}">{{ $item->item_name }} ({{ $item->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Medication Name *</label>
                            <input id="docRxDrugName" type="text" name="drug_name" required placeholder="e.g. Thiamine (Vitamin B1)" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Strength</label>
                            <input type="text" name="strength" placeholder="e.g. 100mg" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Dosage *</label>
                            <input type="text" name="dosage" required placeholder="e.g. 1 tablet" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Route *</label>
                            <select name="route" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                                <option value="PO">Oral (PO)</option>
                                <option value="IM">Intramuscular (IM)</option>
                                <option value="IV">Intravenous (IV)</option>
                                <option value="SL">Sublingual (SL)</option>
                                <option value="Topical">Topical</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Frequency / Schedule</label>
                        <input type="text" name="frequency_text" placeholder="e.g. BD (Twice daily), PRN, q6h..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        <div class="mt-2 flex flex-wrap gap-3 text-[11px] text-slate-600">
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="freq_morning" value="1" checked class="rounded border-slate-300"> Morning</label>
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="freq_noon" value="1" class="rounded border-slate-300"> Noon</label>
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="freq_evening" value="1" checked class="rounded border-slate-300"> Evening</label>
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="freq_night" value="1" class="rounded border-slate-300"> Night</label>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Start Date *</label>
                            <input type="date" name="start_date" required value="{{ today()->toDateString() }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">End Date *</label>
                            <input type="date" name="end_date" required value="{{ today()->addDays(7)->toDateString() }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Instructions</label>
                        <input type="text" name="instructions" placeholder="Take after meals..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('doctorRxDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Prescribe</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- DRAWER 4: ORDER / RECORD LAB --}}
        <div id="doctorLabDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="doctorLabDrawer-title">
            <div onclick="closeShmsDrawer('doctorLabDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 id="doctorLabDrawer-title" class="text-sm font-bold text-[#0F172A]">Order / Record Lab Investigation</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $client->displayName() }}</p>
                    </div>
                    <button type="button" onclick="closeShmsDrawer('doctorLabDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('clinical.doctor.labs.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    @if($admissionForDoctor)<input type="hidden" name="admission_id" value="{{ $admissionForDoctor->id }}">@endif
                    @if(! $admissionForDoctor && $intakeForDoctor)<input type="hidden" name="admission_intake_id" value="{{ $intakeForDoctor->id }}">@endif

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Test / Investigation Type *</label>
                        <select name="test_type" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                            @foreach(($doctorLabTests ?? collect()) as $lt)
                                <option value="{{ $lt->code }}">{{ $lt->label_en }}</option>
                            @endforeach
                            @if(($doctorLabTests ?? collect())->isEmpty())
                                <option value="urine_drug_screen">Urine Drug Screen</option>
                                <option value="fbc">Full Blood Count (FBC)</option>
                                <option value="lft">Liver Function Tests (LFT)</option>
                                <option value="rft">Renal Function Tests (RFT)</option>
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Clinical Indication</label>
                        <input type="text" name="clinical_indication" placeholder="Reason for ordering test..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Facility / Lab</label>
                            <input type="text" name="facility_name" value="Partner Diagnostic Lab" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Status</label>
                            <select name="collection_status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                                <option value="ordered">Ordered (Pending Sample)</option>
                                <option value="collected">Sample Collected</option>
                                <option value="result_received">Result Received</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Result Summary (If already available)</label>
                        <textarea name="result_summary" rows="2" placeholder="Leave blank if pending external lab result..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Lab Report Attachment (PDF / Image)</label>
                        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('doctorLabDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Save Lab Order</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- DRAWER 5: EXTERNAL REFERRAL --}}
        <div id="doctorReferralDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="doctorReferralDrawer-title">
            <div onclick="closeShmsDrawer('doctorReferralDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 id="doctorReferralDrawer-title" class="text-sm font-bold text-[#0F172A]">External Hospital Referral</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $client->displayName() }}</p>
                    </div>
                    <button type="button" onclick="closeShmsDrawer('doctorReferralDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('clinical.doctor.referrals.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    @if($admissionForDoctor)<input type="hidden" name="admission_id" value="{{ $admissionForDoctor->id }}">@endif
                    @if(! $admissionForDoctor && $intakeForDoctor)<input type="hidden" name="admission_intake_id" value="{{ $intakeForDoctor->id }}">@endif

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Destination Hospital *</label>
                            <input type="text" name="destination_hospital" required placeholder="e.g. Muhimbili National Hospital" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Referral Date *</label>
                            <input type="date" name="referral_date" required value="{{ today()->toDateString() }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Referral Reason *</label>
                        <input type="text" name="referral_reason" required placeholder="e.g. Acute psychiatric / medical stabilization" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Clinical Indication &amp; Summary *</label>
                        <textarea name="clinical_indication" rows="3" required placeholder="Relevant clinical findings and urgency..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Accompanying Staff</label>
                        <input type="text" name="accompanying_staff" placeholder="Name of escorting nurse/supervisor" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('doctorReferralDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">Create Referral</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- DRAWER 6: MEDICAL DISCHARGE / AMA / ABSCONDED (Active Stays Only) --}}
    @if($admissionForDoctor)
        <div id="doctorDischargeDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="doctorDischargeDrawer-title">
            <div onclick="closeShmsDrawer('doctorDischargeDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 id="doctorDischargeDrawer-title" class="text-sm font-bold text-[#0F172A]">Medical Discharge / Closure</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $client->displayName() }} &middot; Closes active prescriptions &amp; MAR</p>
                    </div>
                    <button type="button" onclick="closeShmsDrawer('doctorDischargeDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('clinical.doctor.medical-closure.store', $admissionForDoctor) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Closure Type *</label>
                        <select name="closure_type" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                            <option value="medical_discharge">Planned Medical Discharge</option>
                            <option value="ama">Against Medical Advice (AMA)</option>
                            <option value="absconded">Absconded</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Condition at Departure *</label>
                        <input type="text" name="condition_at_closure" required placeholder="e.g. Medically stable, oriented, afebrile" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Clinical Summary / Risks Explained *</label>
                        <textarea name="clinical_assessment" rows="3" required placeholder="Clinical status at closure and medical guidance provided..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Discharge Medication Instructions</label>
                        <textarea name="medication_instructions" rows="2" placeholder="Take-home medications or taper plan..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Follow-Up / Aftercare Recommendations</label>
                        <textarea name="follow_up_recommendations" rows="2" placeholder="Outpatient clinic follow-up..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    </div>
                    <label class="inline-flex items-center gap-2 text-slate-700 font-medium">
                        <input type="checkbox" name="guardian_notified" value="1" class="rounded border-slate-300"> Guardian / Next of Kin notified
                    </label>

                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('doctorDischargeDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#DC2626] hover:bg-red-700 text-white font-bold cursor-pointer">Record Medical Closure</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- DRAWER 7: LAB RESULT REVIEW & SIGN-OFF --}}
    <div id="doctorLabReviewDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="doctorLabReviewDrawer-title">
        <div onclick="closeShmsDrawer('doctorLabReviewDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 id="doctorLabReviewDrawer-title" class="text-sm font-bold text-[#0F172A]">Review &amp; Sign Off Lab Result</h2>
                    <p id="docLabRevSubtitle" class="text-[11px] text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeShmsDrawer('doctorLabReviewDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>
            <form id="docLabRevForm" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Result Classification *</label>
                    <select name="result_status" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                        <option value="normal">Normal</option>
                        <option value="abnormal">Abnormal</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Result Summary</label>
                    <textarea id="docLabRevSummary" name="result_summary" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Doctor Clinical Interpretation *</label>
                    <textarea name="review_interpretation" rows="3" required placeholder="Clinical interpretation of this result..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Follow-Up Action</label>
                    <input type="text" name="follow_up_action" placeholder="e.g. Repeat in 2 weeks / No action needed" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                </div>
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('doctorLabReviewDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Sign Off Result</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 8: UPDATE REFERRAL STATUS --}}
    <div id="doctorReferralStatusDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="doctorReferralStatusDrawer-title">
        <div onclick="closeShmsDrawer('doctorReferralStatusDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/45"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 id="doctorReferralStatusDrawer-title" class="text-sm font-bold text-[#0F172A]">Update Referral Status</h2>
                    <p id="docRefStatusSubtitle" class="text-[11px] text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeShmsDrawer('doctorReferralStatusDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>
            <form id="docRefStatusForm" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">New Status *</label>
                    <select id="docRefStatusSelect" name="status" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                        <option value="approved_arranged">Approved &amp; Arranged</option>
                        <option value="sent_to_hospital">Sent to Hospital</option>
                        <option value="admitted_elsewhere">Admitted Elsewhere</option>
                        <option value="returned_to_centre">Returned to Centre</option>
                        <option value="reassessed">Reassessed at Centre</option>
                        <option value="closed">Closed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Return Assessment / Notes</label>
                    <textarea name="return_assessment" rows="3" placeholder="Outcome or reassessment notes..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                </div>
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('doctorReferralStatusDrawer')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">Update Status</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openDoctorLabReview(labId, title, summary, actionUrl) {
            document.getElementById('docLabRevSubtitle').textContent = title;
            document.getElementById('docLabRevSummary').value = summary || '';
            document.getElementById('docLabRevForm').action = actionUrl;
            openShmsDrawer('doctorLabReviewDrawer');
        }
        function openDoctorReferralStatus(refNo, hospital, currentStatus, actionUrl) {
            document.getElementById('docRefStatusSubtitle').textContent = refNo + ' — ' + hospital;
            document.getElementById('docRefStatusSelect').value = currentStatus;
            document.getElementById('docRefStatusForm').action = actionUrl;
            openShmsDrawer('doctorReferralStatusDrawer');
        }
        document.addEventListener('DOMContentLoaded', function () {
            const params = new URLSearchParams(window.location.search);
            if (params.get('action') === 'clearance' && document.getElementById('doctorSectionRDrawer')) {
                openShmsDrawer('doctorSectionRDrawer');
            }
        });
    </script>
@endif
