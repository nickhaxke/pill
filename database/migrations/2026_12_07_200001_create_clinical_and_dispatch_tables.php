<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->foreignId('opd_consultation_id')->nullable()->constrained('opd_consultations')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('consulted_at')->useCurrent();
            $table->text('chief_complaint');
            $table->text('clinical_findings')->nullable();
            $table->string('diagnosis')->nullable();
            $table->text('treatment_plan')->nullable();
            $table->string('hospital_referral_name')->nullable();
            $table->text('parent_safe_note')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'client_id', 'consulted_at'], 'med_consult_idx');
        });

        Schema::create('clinical_lab_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained('medical_consultations')->nullOnDelete();
            $table->string('test_type', 40); // hiv, hep_b, tb, urinalysis_tox, general, other
            $table->string('facility_name')->nullable();
            $table->date('tested_at');
            $table->string('result_summary');
            $table->string('attachment_path')->nullable();
            $table->boolean('is_confidential')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['client_id', 'tested_at']);
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained('medical_consultations')->nullOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->string('drug_name');
            $table->string('dosage', 80);
            $table->string('route', 40)->default('Oral');
            $table->boolean('freq_morning')->default(true);
            $table->boolean('freq_noon')->default(false);
            $table->boolean('freq_evening')->default(true);
            $table->boolean('freq_night')->default(false);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('instructions')->nullable();
            $table->string('status', 24)->default('active'); // active, completed, discontinued
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'status', 'start_date', 'end_date'], 'rx_active_mar_idx');
        });

        Schema::create('medication_administrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained('prescriptions')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->date('scheduled_date');
            $table->string('slot', 16); // morning, noon, evening, night
            $table->string('status', 16); // given, refused, held, missed
            $table->timestamp('administered_at')->useCurrent();
            $table->foreignId('nurse_id')->constrained('users')->cascadeOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['prescription_id', 'scheduled_date', 'slot'], 'mar_unique_dose_slot');
            $table->index(['centre_id', 'scheduled_date', 'slot'], 'mar_queue_idx');
        });

        Schema::create('nursing_vitals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('nurse_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('recorded_at')->useCurrent();
            $table->unsignedSmallInteger('bp_systolic')->nullable();
            $table->unsignedSmallInteger('bp_diastolic')->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->decimal('temp_c', 4, 1)->nullable();
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->unsignedTinyInteger('withdrawal_score')->nullable();
            $table->text('nursing_note')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'recorded_at']);
        });

        Schema::create('therapy_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('psychologist_id')->constrained('users')->cascadeOnDelete();
            $table->date('session_date');
            $table->string('mode', 24)->default('individual'); // individual, group, family
            $table->string('mood_state', 60)->default('Calm / Reflective');
            $table->string('relapse_risk', 16)->default('low'); // low, medium, high
            $table->unsignedTinyInteger('progress_score')->default(3); // 1-5
            $table->string('triggers_noted')->nullable();
            $table->text('confidential_clinical_notes');
            $table->text('parent_safe_summary');
            $table->string('next_goal')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'client_id', 'session_date'], 'therapy_client_idx');
        });

        Schema::create('report_dispatch_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->foreignId('guardian_id')->constrained('client_guardians')->cascadeOnDelete();
            $table->string('report_type', 40); // parent_progress_pdf, fee_statement, official_invoice, official_receipt
            $table->string('channel', 32); // pdf_download, print, email, whatsapp_share
            $table->string('recipient_contact');
            $table->text('summary_snapshot')->nullable();
            $table->foreignId('dispatched_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dispatched_at')->useCurrent();
            $table->timestamps();

            $table->index(['client_id', 'dispatched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_dispatch_logs');
        Schema::dropIfExists('therapy_sessions');
        Schema::dropIfExists('nursing_vitals');
        Schema::dropIfExists('medication_administrations');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('clinical_lab_records');
        Schema::dropIfExists('medical_consultations');
    }
};
