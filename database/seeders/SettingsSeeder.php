<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\SystemLookup;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $policies = [
            ['key' => 'enforce_opd_payment_gate', 'value' => '1', 'value_type' => 'bool', 'label' => 'Require Consultation Fee Paid or Waived Before Doctor / Next Stage'],
            ['key' => 'default_intake_months', 'value' => '3', 'value_type' => 'int', 'label' => 'Default Rehabilitation Program Duration (Months)'],
            ['key' => 'marejesho_deadline_hours', 'value' => '72', 'value_type' => 'int', 'label' => 'Petty Cash Marejesho Deadline (Hours)'],
            ['key' => 'block_overdue_requisitions', 'value' => '1', 'value_type' => 'bool', 'label' => 'Block New Requisitions When Staff Has Overdue Marejesho'],
            ['key' => 'manager_requisition_limit_tzs', 'value' => '300000', 'value_type' => 'int', 'label' => 'Manager Approval Limit TZS (Above Requires Top Director)'],
            ['key' => 'discharge_requires_zero_balance', 'value' => '1', 'value_type' => 'bool', 'label' => 'Block Client Discharge With Unpaid Balance Unless HQ Credit Approved'],
        ];

        foreach ($policies as $p) {
            AppSetting::updateOrCreate(['key' => $p['key']], $p);
        }

        $lookups = [
            // Regions
            ['group_key' => 'region', 'code' => 'dsm', 'label_en' => 'Dar es Salaam', 'label_sw' => 'Dar es Salaam', 'sort_order' => 1],
            ['group_key' => 'region', 'code' => 'pwani', 'label_en' => 'Pwani (Coast)', 'label_sw' => 'Pwani', 'sort_order' => 2],
            ['group_key' => 'region', 'code' => 'mwanza', 'label_en' => 'Mwanza', 'label_sw' => 'Mwanza', 'sort_order' => 3],
            ['group_key' => 'region', 'code' => 'arusha', 'label_en' => 'Arusha', 'label_sw' => 'Arusha', 'sort_order' => 4],
            ['group_key' => 'region', 'code' => 'dodoma', 'label_en' => 'Dodoma', 'label_sw' => 'Dodoma', 'sort_order' => 5],
            ['group_key' => 'region', 'code' => 'morogoro', 'label_en' => 'Morogoro', 'label_sw' => 'Morogoro', 'sort_order' => 6],
            ['group_key' => 'region', 'code' => 'tanga', 'label_en' => 'Tanga', 'label_sw' => 'Tanga', 'sort_order' => 7],
            ['group_key' => 'region', 'code' => 'kilimanjaro', 'label_en' => 'Kilimanjaro', 'label_sw' => 'Kilimanjaro', 'sort_order' => 8],
            ['group_key' => 'region', 'code' => 'mbeya', 'label_en' => 'Mbeya', 'label_sw' => 'Mbeya', 'sort_order' => 9],
            ['group_key' => 'region', 'code' => 'zanzibar', 'label_en' => 'Zanzibar', 'label_sw' => 'Zanzibar', 'sort_order' => 10],
            ['group_key' => 'region', 'code' => 'other_region', 'label_en' => 'Other Region / Outside TZ', 'label_sw' => 'Mkoa Mwingine', 'sort_order' => 99],

            // Tribes
            ['group_key' => 'tribe', 'code' => 'zaramo', 'label_en' => 'Zaramo', 'label_sw' => 'Mzaramo', 'sort_order' => 1],
            ['group_key' => 'tribe', 'code' => 'sukuma', 'label_en' => 'Sukuma', 'label_sw' => 'Msukuma', 'sort_order' => 2],
            ['group_key' => 'tribe', 'code' => 'chaga', 'label_en' => 'Chaga', 'label_sw' => 'Mchaga', 'sort_order' => 3],
            ['group_key' => 'tribe', 'code' => 'haya', 'label_en' => 'Haya', 'label_sw' => 'Mhaya', 'sort_order' => 4],
            ['group_key' => 'tribe', 'code' => 'nyamwezi', 'label_en' => 'Nyamwezi', 'label_sw' => 'Mnyamwezi', 'sort_order' => 5],
            ['group_key' => 'tribe', 'code' => 'hehe', 'label_en' => 'Hehe', 'label_sw' => 'Mhehe', 'sort_order' => 6],
            ['group_key' => 'tribe', 'code' => 'makonde', 'label_en' => 'Makonde', 'label_sw' => 'Mmakonde', 'sort_order' => 7],
            ['group_key' => 'tribe', 'code' => 'pare', 'label_en' => 'Pare', 'label_sw' => 'Mpare', 'sort_order' => 8],
            ['group_key' => 'tribe', 'code' => 'gogo', 'label_en' => 'Gogo', 'label_sw' => 'Mgogo', 'sort_order' => 9],
            ['group_key' => 'tribe', 'code' => 'ha', 'label_en' => 'Ha', 'label_sw' => 'Mha', 'sort_order' => 10],
            ['group_key' => 'tribe', 'code' => 'other_tribe', 'label_en' => 'Other', 'label_sw' => 'Kabila Jingine', 'sort_order' => 99],

            // Substances
            ['group_key' => 'substance', 'code' => 'alcohol', 'label_en' => 'Alcohol', 'label_sw' => 'Pombe / Kilevi', 'sort_order' => 1],
            ['group_key' => 'substance', 'code' => 'cannabis', 'label_en' => 'Cannabis (Bangi)', 'label_sw' => 'Bangi', 'sort_order' => 2],
            ['group_key' => 'substance', 'code' => 'heroin', 'label_en' => 'Heroin / Opioids', 'label_sw' => 'Heroin / Unga', 'sort_order' => 3],
            ['group_key' => 'substance', 'code' => 'khat', 'label_en' => 'Khat (Mirungi)', 'label_sw' => 'Mirungi', 'sort_order' => 4],
            ['group_key' => 'substance', 'code' => 'cocaine', 'label_en' => 'Cocaine', 'label_sw' => 'Kokaini', 'sort_order' => 5],
            ['group_key' => 'substance', 'code' => 'sedatives', 'label_en' => 'Prescription Pills / Sedatives', 'label_sw' => 'Vidonge vya Kulevya', 'sort_order' => 6],
            ['group_key' => 'substance', 'code' => 'polydrug', 'label_en' => 'Polydrug (Multiple Substances)', 'label_sw' => 'Mchanganyiko wa Vilevi', 'sort_order' => 7],

            // Routes of Substance Use
            ['group_key' => 'substance_route', 'code' => 'smoking', 'label_en' => 'Smoking / Inhaling', 'label_sw' => 'Kuvuta (Moshi)', 'sort_order' => 1],
            ['group_key' => 'substance_route', 'code' => 'oral', 'label_en' => 'Oral / Drinking', 'label_sw' => 'Kumeza / Kunywa', 'sort_order' => 2],
            ['group_key' => 'substance_route', 'code' => 'snorting', 'label_en' => 'Snorting / Nasal', 'label_sw' => 'Kunusa (Puani)', 'sort_order' => 3],
            ['group_key' => 'substance_route', 'code' => 'injecting', 'label_en' => 'Injecting (IV/IM)', 'label_sw' => 'Kujidunga Sindano', 'sort_order' => 4],
            ['group_key' => 'substance_route', 'code' => 'chewing', 'label_en' => 'Chewing (Khat)', 'label_sw' => 'Kutafuna', 'sort_order' => 5],

            // Stay Programs (Months configured centrally)
            ['group_key' => 'stay_program', 'code' => 'prog_1m', 'label_en' => '1 Month (Detox & Stabilization)', 'label_sw' => 'Mwezi 1 (Detox & Uangalizi)', 'meta' => ['months' => 1], 'sort_order' => 1],
            ['group_key' => 'stay_program', 'code' => 'prog_3m', 'label_en' => '3 Months (Standard Recovery)', 'label_sw' => 'Miezi 3 (Programu ya Kawaida)', 'meta' => ['months' => 3], 'sort_order' => 2],
            ['group_key' => 'stay_program', 'code' => 'prog_6m', 'label_en' => '6 Months (Full Rehabilitation)', 'label_sw' => 'Miezi 6 (Urekebishaji Kamili)', 'meta' => ['months' => 6], 'sort_order' => 3],
            ['group_key' => 'stay_program', 'code' => 'prog_7m', 'label_en' => '7 Months (Extended Care)', 'label_sw' => 'Miezi 7 (Uangalizi wa Ziada)', 'meta' => ['months' => 7], 'sort_order' => 4],
            ['group_key' => 'stay_program', 'code' => 'prog_12m', 'label_en' => '12 Months (Long-Term Reintegration)', 'label_sw' => 'Miezi 12 (Mwaka Mzima)', 'meta' => ['months' => 12], 'sort_order' => 5],

            // Intake Screening Tests (Same-Day vs Essential Follow-Up Lab)
            ['group_key' => 'screening_test', 'code' => 'urine_tox', 'label_en' => 'Urine Drug Toxicology (UDS)', 'label_sw' => 'Kipimo cha Mkojo (Dawa za Kulevya)', 'meta' => ['timing' => 'same_day', 'gender' => 'all'], 'sort_order' => 1],
            ['group_key' => 'screening_test', 'code' => 'alcohol_breath', 'label_en' => 'Alcohol Breathalyzer', 'label_sw' => 'Kipimo cha Pombe (Breathalyzer)', 'meta' => ['timing' => 'same_day', 'gender' => 'all'], 'sort_order' => 2],
            ['group_key' => 'screening_test', 'code' => 'hiv_rapid', 'label_en' => 'HIV Rapid Screen', 'label_sw' => 'Kipimo cha VVU (Haraka)', 'meta' => ['timing' => 'same_day', 'gender' => 'all'], 'sort_order' => 3],
            ['group_key' => 'screening_test', 'code' => 'malaria_rdt', 'label_en' => 'Malaria Rapid Test (MRDT)', 'label_sw' => 'Kipimo cha Malaria', 'meta' => ['timing' => 'same_day', 'gender' => 'all'], 'sort_order' => 4],
            ['group_key' => 'screening_test', 'code' => 'rbg_sugar', 'label_en' => 'Blood Glucose (RBG) & Vitals', 'label_sw' => 'Sukari & Vitals za Awali', 'meta' => ['timing' => 'same_day', 'gender' => 'all'], 'sort_order' => 5],
            ['group_key' => 'screening_test', 'code' => 'pregnancy_upt', 'label_en' => 'Pregnancy Test (UPT - Female)', 'label_sw' => 'Kipimo cha Mimba (Wanawake)', 'meta' => ['timing' => 'same_day', 'gender' => 'female'], 'sort_order' => 6],
            ['group_key' => 'screening_test', 'code' => 'hep_b', 'label_en' => 'Hepatitis B (HBsAg)', 'label_sw' => 'Homa ya Ini (Hepatitis B)', 'meta' => ['timing' => 'follow_up', 'gender' => 'all'], 'sort_order' => 7],
            ['group_key' => 'screening_test', 'code' => 'hep_c', 'label_en' => 'Hepatitis C (HCV)', 'label_sw' => 'Homa ya Ini (Hepatitis C)', 'meta' => ['timing' => 'follow_up', 'gender' => 'all'], 'sort_order' => 8],
            ['group_key' => 'screening_test', 'code' => 'tb_screen', 'label_en' => 'Tuberculosis (TB / Chest X-Ray)', 'label_sw' => 'Uchunguzi wa Kifua Kikuu (TB)', 'meta' => ['timing' => 'follow_up', 'gender' => 'all'], 'sort_order' => 9],
            ['group_key' => 'screening_test', 'code' => 'lft', 'label_en' => 'Liver Function Test (LFT)', 'label_sw' => 'Kipimo cha Ini (LFT)', 'meta' => ['timing' => 'follow_up', 'gender' => 'all'], 'sort_order' => 10],
            ['group_key' => 'screening_test', 'code' => 'cbc', 'label_en' => 'Full Blood Count (CBC / FBC)', 'label_sw' => 'Wingi wa Damu (CBC)', 'meta' => ['timing' => 'follow_up', 'gender' => 'all'], 'sort_order' => 11],
            ['group_key' => 'screening_test', 'code' => 'psych_eval', 'label_en' => 'Psychiatric / Dual-Diagnosis Assessment', 'label_sw' => 'Tathmini ya Afya ya Akili', 'meta' => ['timing' => 'follow_up', 'gender' => 'all'], 'sort_order' => 12],

            // Guardian Relationships
            ['group_key' => 'guardian_relationship', 'code' => 'mother', 'label_en' => 'Mother', 'label_sw' => 'Mama', 'sort_order' => 1],
            ['group_key' => 'guardian_relationship', 'code' => 'father', 'label_en' => 'Father', 'label_sw' => 'Baba', 'sort_order' => 2],
            ['group_key' => 'guardian_relationship', 'code' => 'sibling', 'label_en' => 'Brother / Sister', 'label_sw' => 'Kaka / Dada', 'sort_order' => 3],
            ['group_key' => 'guardian_relationship', 'code' => 'spouse', 'label_en' => 'Spouse / Partner', 'label_sw' => 'Mke / Mume', 'sort_order' => 4],
            ['group_key' => 'guardian_relationship', 'code' => 'uncle_aunt', 'label_en' => 'Uncle / Aunt', 'label_sw' => 'Mjomba / Shangazi', 'sort_order' => 5],
            ['group_key' => 'guardian_relationship', 'code' => 'sponsor', 'label_en' => 'Sponsor / Employer / NGO', 'label_sw' => 'Mfadhili / Mwajiri', 'sort_order' => 6],

            // Referral Sources
            ['group_key' => 'referral_source', 'code' => 'family', 'label_en' => 'Family / Walk-In', 'label_sw' => 'Familia / Kufika Moja kwa Moja', 'sort_order' => 1],
            ['group_key' => 'referral_source', 'code' => 'phone', 'label_en' => 'Phone Inquiry', 'label_sw' => 'Simu ya Ushauri', 'sort_order' => 2],
            ['group_key' => 'referral_source', 'code' => 'hospital', 'label_en' => 'Hospital / Doctor Referral', 'label_sw' => 'Rufaa ya Hospitali / Daktari', 'sort_order' => 3],
            ['group_key' => 'referral_source', 'code' => 'court', 'label_en' => 'Police / Court Diversion', 'label_sw' => 'Polisi / Mahakama', 'sort_order' => 4],
            ['group_key' => 'referral_source', 'code' => 'faith', 'label_en' => 'Faith / Community Leader', 'label_sw' => 'Kiongozi wa Dini / Jamii', 'sort_order' => 5],
            ['group_key' => 'referral_source', 'code' => 'alumni', 'label_en' => 'Former Client / Alumni', 'label_sw' => 'Mteja wa Zamani', 'sort_order' => 6],

            // Legal Status
            ['group_key' => 'legal_status', 'code' => 'voluntary', 'label_en' => 'Voluntary', 'label_sw' => 'Kwa Hiari Yake', 'sort_order' => 1],
            ['group_key' => 'legal_status', 'code' => 'family_assisted', 'label_en' => 'Family-Assisted Intake', 'label_sw' => 'Ameletwa na Familia', 'sort_order' => 2],
            ['group_key' => 'legal_status', 'code' => 'court_mandated', 'label_en' => 'Court / Statutory Order', 'label_sw' => 'Amri ya Mahakama / Serikali', 'sort_order' => 3],

            // Marital Status
            ['group_key' => 'marital_status', 'code' => 'single', 'label_en' => 'Single', 'label_sw' => 'Hajaoa / Hajaolewa', 'sort_order' => 1],
            ['group_key' => 'marital_status', 'code' => 'married', 'label_en' => 'Married / Cohabiting', 'label_sw' => 'Ameoa / Ameolewa', 'sort_order' => 2],
            ['group_key' => 'marital_status', 'code' => 'divorced', 'label_en' => 'Separated / Divorced', 'label_sw' => 'Ameachana', 'sort_order' => 3],
            ['group_key' => 'marital_status', 'code' => 'widowed', 'label_en' => 'Widowed', 'label_sw' => 'Mjane', 'sort_order' => 4],

            // Education
            ['group_key' => 'education_level', 'code' => 'primary', 'label_en' => 'Primary School', 'label_sw' => 'Elimu ya Msingi', 'sort_order' => 1],
            ['group_key' => 'education_level', 'code' => 'secondary', 'label_en' => 'Secondary School', 'label_sw' => 'Sekondari', 'sort_order' => 2],
            ['group_key' => 'education_level', 'code' => 'college', 'label_en' => 'Certificate / Diploma', 'label_sw' => 'Chuo / Stashahada', 'sort_order' => 3],
            ['group_key' => 'education_level', 'code' => 'university', 'label_en' => 'University Degree', 'label_sw' => 'Chuo Kikuu (Shahada)', 'sort_order' => 4],
            ['group_key' => 'education_level', 'code' => 'none', 'label_en' => 'No Formal Schooling', 'label_sw' => 'Hajasoma Shule', 'sort_order' => 5],

            // Occupation
            ['group_key' => 'occupation', 'code' => 'business', 'label_en' => 'Self-Employed / Business', 'label_sw' => 'Biashara / Kujiajiri', 'sort_order' => 1],
            ['group_key' => 'occupation', 'code' => 'employed', 'label_en' => 'Employed', 'label_sw' => 'Mwajiriwa', 'sort_order' => 2],
            ['group_key' => 'occupation', 'code' => 'student', 'label_en' => 'Student', 'label_sw' => 'Mwanafunzi', 'sort_order' => 3],
            ['group_key' => 'occupation', 'code' => 'unemployed', 'label_en' => 'Unemployed', 'label_sw' => 'Hana Ajira', 'sort_order' => 4],
            ['group_key' => 'occupation', 'code' => 'artisan', 'label_en' => 'Artisan / Driver', 'label_sw' => 'Fundi / Dereva', 'sort_order' => 5],

            // Religion
            ['group_key' => 'religion', 'code' => 'islam', 'label_en' => 'Islam', 'label_sw' => 'Uislamu', 'sort_order' => 1],
            ['group_key' => 'religion', 'code' => 'christian', 'label_en' => 'Christianity', 'label_sw' => 'Ukristo', 'sort_order' => 2],
            ['group_key' => 'religion', 'code' => 'other_rel', 'label_en' => 'Other / None', 'label_sw' => 'Nyingine', 'sort_order' => 3],

            // Session Types (Replacing hardcoded dropdown)
            ['group_key' => 'session_type', 'code' => 'twelve_step', 'label_en' => '12-Step Recovery Circle', 'label_sw' => 'Mduara wa Hatua 12', 'sort_order' => 1],
            ['group_key' => 'session_type', 'code' => 'life_skills', 'label_en' => 'Life Skills & Discipline', 'label_sw' => 'Stadi za Maisha & Nidhamu', 'sort_order' => 2],
            ['group_key' => 'session_type', 'code' => 'relapse_prevention', 'label_en' => 'Relapse Prevention', 'label_sw' => 'Kuzuia Kurudia Ulevi', 'sort_order' => 3],
            ['group_key' => 'session_type', 'code' => 'spiritual', 'label_en' => 'Spiritual / Moral Grounding', 'label_sw' => 'Kiroho & Maadili', 'sort_order' => 4],
            ['group_key' => 'session_type', 'code' => 'vocational', 'label_en' => 'Vocational Skills', 'label_sw' => 'Ujuzi wa Kazi', 'sort_order' => 5],
            ['group_key' => 'session_type', 'code' => 'fitness', 'label_en' => 'Physical Fitness', 'label_sw' => 'Mazoezi & Michezo', 'sort_order' => 6],
            ['group_key' => 'session_type', 'code' => 'group_therapy', 'label_en' => 'Group Counseling', 'label_sw' => 'Ushauri wa Kikundi', 'sort_order' => 7],

            // Session Topics Bank
            ['group_key' => 'session_topic', 'code' => 'triggers', 'label_en' => 'Trigger Management & Honesty', 'label_sw' => 'Kudhibiti Vichocheo & Ukweli', 'sort_order' => 1],
            ['group_key' => 'session_topic', 'code' => 'step_one', 'label_en' => 'Acceptance & Surrender (Steps 1-3)', 'label_sw' => 'Kukubali Tatizo (Hatua 1-3)', 'sort_order' => 2],
            ['group_key' => 'session_topic', 'code' => 'anger', 'label_en' => 'Anger & Emotional Regulation', 'label_sw' => 'Udhibiti wa Hasira & Hisia', 'sort_order' => 3],
            ['group_key' => 'session_topic', 'code' => 'family_trust', 'label_en' => 'Rebuilding Family Trust', 'label_sw' => 'Kujenga Uaminifu wa Familia', 'sort_order' => 4],

            // Incident Categories
            ['group_key' => 'incident_category', 'code' => 'milestone', 'label_en' => 'Positive Milestone', 'label_sw' => 'Hatua Nzuri / Mafanikio', 'sort_order' => 1],
            ['group_key' => 'incident_category', 'code' => 'mood_craving', 'label_en' => 'Mood / Craving Struggle', 'label_sw' => 'Msongo / Hamu ya Kilevi', 'sort_order' => 2],
            ['group_key' => 'incident_category', 'code' => 'rule_violation', 'label_en' => 'Rule Violation / Damage', 'label_sw' => 'Uvunjaji Sheria / Uharibifu', 'sort_order' => 3],
            ['group_key' => 'incident_category', 'code' => 'contraband_alert', 'label_en' => 'Contraband Alert', 'label_sw' => 'Kukamatwa na Kilevi / Kifaa Haramu', 'sort_order' => 4],
            ['group_key' => 'incident_category', 'code' => 'emergency', 'label_en' => 'Medical Emergency', 'label_sw' => 'Dharura ya Kiafya', 'sort_order' => 5],

            // Daily Meal Slots
            ['group_key' => 'meal_slot', 'code' => 'breakfast', 'label_en' => 'Breakfast', 'label_sw' => 'Chai ya Asubuhi', 'sort_order' => 1],
            ['group_key' => 'meal_slot', 'code' => 'lunch', 'label_en' => 'Lunch', 'label_sw' => 'Chakula cha Mchana', 'sort_order' => 2],
            ['group_key' => 'meal_slot', 'code' => 'dinner', 'label_en' => 'Dinner', 'label_sw' => 'Chakula cha Usiku', 'sort_order' => 3],
            ['group_key' => 'meal_slot', 'code' => 'fruits_special', 'label_en' => 'Fruits & Special Diet', 'label_sw' => 'Matunda & Mlo Maalum', 'sort_order' => 4],

            // Inventory Stock Units
            ['group_key' => 'stock_unit', 'code' => 'kg', 'label_en' => 'kg', 'label_sw' => 'kg', 'sort_order' => 1],
            ['group_key' => 'stock_unit', 'code' => 'liters', 'label_en' => 'liters', 'label_sw' => 'lita', 'sort_order' => 2],
            ['group_key' => 'stock_unit', 'code' => 'pieces', 'label_en' => 'pieces', 'label_sw' => 'vipande', 'sort_order' => 3],
            ['group_key' => 'stock_unit', 'code' => 'tablets', 'label_en' => 'tablets', 'label_sw' => 'vidonge', 'sort_order' => 4],
            ['group_key' => 'stock_unit', 'code' => 'bottles', 'label_en' => 'bottles', 'label_sw' => 'chupa', 'sort_order' => 5],
            ['group_key' => 'stock_unit', 'code' => 'kits', 'label_en' => 'kits', 'label_sw' => 'vipimo (kits)', 'sort_order' => 6],
            ['group_key' => 'stock_unit', 'code' => 'bags', 'label_en' => 'bags', 'label_sw' => 'mifuko', 'sort_order' => 7],

            // Discharge Reasons
            ['group_key' => 'discharge_reason', 'code' => 'graduated', 'label_en' => 'Graduated Program', 'label_sw' => 'Amehitimu Programu', 'sort_order' => 1],
            ['group_key' => 'discharge_reason', 'code' => 'transferred', 'label_en' => 'Transferred to Another Centre', 'label_sw' => 'Amehamishwa Kituo Kingine', 'sort_order' => 2],
            ['group_key' => 'discharge_reason', 'code' => 'left_against_advice', 'label_en' => 'Left Against Advice', 'label_sw' => 'Ameondoka Bila Ushauri wa Daktari', 'sort_order' => 3],
            ['group_key' => 'discharge_reason', 'code' => 'referred', 'label_en' => 'External Medical Referral', 'label_sw' => 'Rufaa ya Hospitali', 'sort_order' => 4],
        ];

        foreach ($lookups as $row) {
            SystemLookup::updateOrCreate(
                ['group_key' => $row['group_key'], 'code' => $row['code']],
                $row
            );
        }
    }
}
