<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();

            // Sections B & P: Referral, Insight & Readiness
            $table->string('referred_by', 60)->nullable();
            $table->text('presenting_problem')->nullable();
            $table->string('insight_level', 24)->nullable(); // yes, partial, no
            $table->string('accepts_treatment', 24)->nullable(); // yes, no, unsure
            $table->text('treatment_expectations')->nullable();
            $table->string('readiness_stage', 40)->nullable();

            // Section D: Behavioural Addictions
            $table->json('behavioural_addictions')->nullable();
            $table->text('behavioural_notes')->nullable();

            // Section E: Dependence & Withdrawal Risk
            $table->json('withdrawal_symptoms')->nullable();
            $table->boolean('severe_withdrawal_history')->default(false);
            $table->boolean('overdose_history')->default(false);
            $table->string('withdrawal_risk_level', 24)->default('low'); // low, moderate, high, severe

            // Sections F & R: Physical Health, Baseline Anthropometrics & Medical Clearance
            $table->boolean('needle_sharing_history')->default(false);
            $table->decimal('height_cm', 5, 1)->nullable();
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->decimal('bmi', 4, 1)->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->unsignedTinyInteger('respiratory_rate')->nullable();
            $table->string('medical_clearance_decision', 40)->default('pending');
            $table->text('medical_officer_comments')->nullable();
            $table->foreignId('cleared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cleared_at')->nullable();

            // Sections G & H: Mental Health & MSE
            $table->json('mental_health_flags')->nullable();
            $table->json('mse_profile')->nullable();
            $table->text('mse_clinician_notes')->nullable();

            // Section I: Suicide & Safety Risk + Safety Plan
            $table->string('suicide_risk_level', 24)->default('none'); // none, monitor, high_urgent, incomplete
            $table->boolean('suicide_ideation_now')->default(false);
            $table->boolean('suicide_plan_now')->default(false);
            $table->boolean('past_suicide_attempt')->default(false);
            $table->json('safety_plan')->nullable();

            // Sections J, K, L, M: Trauma, Family, Social/Financial & Triggers
            $table->json('trauma_flags')->nullable();
            $table->string('family_therapy_contact', 191)->nullable();
            $table->string('family_support_level', 80)->nullable();
            $table->json('social_needs')->nullable();
            $table->json('relapse_triggers')->nullable();
            $table->text('coping_and_prevention_notes')->nullable();

            // Sections Q & V: Clinical Summary, Referral & Consent
            $table->text('clinical_impression')->nullable();
            $table->string('specialist_referral', 60)->nullable();
            $table->boolean('consent_confirmed')->default(false);
            $table->date('consent_confirmed_at')->nullable();

            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['client_id', 'suicide_risk_level']);
            $table->index(['client_id', 'medical_clearance_decision']);
        });

        Schema::create('client_screening_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->string('tool_code', 32); // AUDIT, ASSIST, DAST-10, PHQ-9, GAD-7, PCL-5, C-SSRS, CIWA-Ar, COWS
            $table->date('screened_at');
            $table->string('score', 40);
            $table->string('interpretation', 191)->nullable();
            $table->string('action_plan', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['client_id', 'tool_code']);
        });

        Schema::create('treatment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();

            // Section S: Individual Treatment Plan (6 Domains & Services)
            $table->json('domain_goals')->nullable();
            $table->json('services_selected')->nullable();
            $table->string('recommended_duration', 60)->nullable();
            $table->date('start_date')->nullable();
            $table->date('review_date')->nullable();
            $table->foreignId('lead_clinician_id')->nullable()->constrained('users')->nullOnDelete();

            // Section T: Progress & Outcome Measurement (Baseline -> Review -> Discharge)
            $table->json('outcome_measurements')->nullable();
            $table->text('outcome_clinician_notes')->nullable();

            // Section U: Discharge & Aftercare Plan
            $table->json('discharge_plan')->nullable();

            // Section W: 5-Role Multi-Disciplinary Approvals
            $table->json('approvals')->nullable();
            $table->timestamp('final_approved_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['client_id', 'review_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_plans');
        Schema::dropIfExists('client_screening_scores');
        Schema::dropIfExists('client_assessments');
    }
};
