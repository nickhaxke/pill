<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Episode-scoped pre-admission linking & clinical review fields on medical_consultations
        Schema::table('medical_consultations', function (Blueprint $table) {
            if (! Schema::hasColumn('medical_consultations', 'admission_intake_id')) {
                $table->foreignId('admission_intake_id')->nullable()->after('admission_id')
                    ->constrained('admission_intakes')->nullOnDelete();
            }
            if (! Schema::hasColumn('medical_consultations', 'review_type')) {
                $table->string('review_type', 40)->default('routine_review')->after('consulted_at');
            }
            if (! Schema::hasColumn('medical_consultations', 'review_status')) {
                $table->string('review_status', 24)->default('finalized')->after('review_type');
            }
            if (! Schema::hasColumn('medical_consultations', 'follow_up_date')) {
                $table->date('follow_up_date')->nullable()->after('parent_safe_note');
            }
            if (! Schema::hasColumn('medical_consultations', 'finalized_by')) {
                $table->foreignId('finalized_by')->nullable()->after('follow_up_date')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('medical_consultations', 'finalized_at')) {
                $table->timestamp('finalized_at')->nullable()->after('finalized_by');
            }
        });

        // 2. Investigation order, result status & explicit Doctor review on clinical_lab_records
        Schema::table('clinical_lab_records', function (Blueprint $table) {
            if (! Schema::hasColumn('clinical_lab_records', 'admission_intake_id')) {
                $table->foreignId('admission_intake_id')->nullable()->after('admission_id')
                    ->constrained('admission_intakes')->nullOnDelete();
            }
            if (! Schema::hasColumn('clinical_lab_records', 'ordered_by')) {
                $table->foreignId('ordered_by')->nullable()->after('consultation_id')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('clinical_lab_records', 'ordered_at')) {
                $table->timestamp('ordered_at')->nullable()->after('ordered_by');
            }
            if (! Schema::hasColumn('clinical_lab_records', 'clinical_indication')) {
                $table->string('clinical_indication', 500)->nullable()->after('test_type');
            }
            if (! Schema::hasColumn('clinical_lab_records', 'collection_status')) {
                $table->string('collection_status', 32)->default('result_received')->after('clinical_indication');
            }
            if (! Schema::hasColumn('clinical_lab_records', 'result_status')) {
                $table->string('result_status', 32)->default('pending')->after('collection_status');
            }
            if (! Schema::hasColumn('clinical_lab_records', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('uploaded_by')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('clinical_lab_records', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('clinical_lab_records', 'review_interpretation')) {
                $table->text('review_interpretation')->nullable()->after('reviewed_at');
            }
            if (! Schema::hasColumn('clinical_lab_records', 'follow_up_action')) {
                $table->string('follow_up_action', 500)->nullable()->after('review_interpretation');
            }
        });

        // 3. Flexible prescription frequencies, pre-admission linking & reasoned cancellation
        Schema::table('prescriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('prescriptions', 'admission_intake_id')) {
                $table->foreignId('admission_intake_id')->nullable()->after('admission_id')
                    ->constrained('admission_intakes')->nullOnDelete();
            }
            if (! Schema::hasColumn('prescriptions', 'strength')) {
                $table->string('strength', 80)->nullable()->after('drug_name');
            }
            if (! Schema::hasColumn('prescriptions', 'frequency_text')) {
                $table->string('frequency_text', 120)->nullable()->after('route');
            }
            if (! Schema::hasColumn('prescriptions', 'duration_days')) {
                $table->unsignedSmallInteger('duration_days')->nullable()->after('frequency_text');
            }
            if (! Schema::hasColumn('prescriptions', 'discontinued_by')) {
                $table->foreignId('discontinued_by')->nullable()->after('status')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('prescriptions', 'discontinued_at')) {
                $table->timestamp('discontinued_at')->nullable()->after('discontinued_by');
            }
            if (! Schema::hasColumn('prescriptions', 'discontinue_reason')) {
                $table->string('discontinue_reason', 500)->nullable()->after('discontinued_at');
            }
        });

        // 4. Pre-admission nursing vitals & Doctor abnormal-vital review acknowledgement
        Schema::table('nursing_vitals', function (Blueprint $table) {
            if (! Schema::hasColumn('nursing_vitals', 'admission_intake_id')) {
                $table->foreignId('admission_intake_id')->nullable()->after('admission_id')
                    ->constrained('admission_intakes')->nullOnDelete();
            }
            if (! Schema::hasColumn('nursing_vitals', 'is_abnormal_flagged')) {
                $table->boolean('is_abnormal_flagged')->default(false)->after('nursing_note');
            }
            if (! Schema::hasColumn('nursing_vitals', 'doctor_reviewed_by')) {
                $table->foreignId('doctor_reviewed_by')->nullable()->after('is_abnormal_flagged')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('nursing_vitals', 'doctor_reviewed_at')) {
                $table->timestamp('doctor_reviewed_at')->nullable()->after('doctor_reviewed_by');
            }
            if (! Schema::hasColumn('nursing_vitals', 'doctor_review_note')) {
                $table->string('doctor_review_note', 500)->nullable()->after('doctor_reviewed_at');
            }
        });

        // 5. Episode-scoped Section R finalization & observation status on client_assessments
        Schema::table('client_assessments', function (Blueprint $table) {
            if (! Schema::hasColumn('client_assessments', 'admission_intake_id')) {
                $table->foreignId('admission_intake_id')->nullable()->after('admission_id')
                    ->constrained('admission_intakes')->nullOnDelete();
            }
            if (! Schema::hasColumn('client_assessments', 'observation_status')) {
                $table->string('observation_status', 32)->default('routine')->after('medical_clearance_decision');
            }
            if (! Schema::hasColumn('client_assessments', 'is_finalized')) {
                $table->boolean('is_finalized')->default(false)->after('cleared_at');
            }
            if (! Schema::hasColumn('client_assessments', 'finalized_by')) {
                $table->foreignId('finalized_by')->nullable()->after('is_finalized')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('client_assessments', 'finalized_at')) {
                $table->timestamp('finalized_at')->nullable()->after('finalized_by');
            }
        });

        // 6. Traceable External Hospital Referrals (no destructive cascade)
        if (! Schema::hasTable('clinical_referrals')) {
            Schema::create('clinical_referrals', function (Blueprint $table) {
                $table->id();
                $table->string('referral_no', 40)->unique();
                $table->foreignId('centre_id')->constrained('centres')->restrictOnDelete();
                $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
                $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
                $table->foreignId('admission_intake_id')->nullable()->constrained('admission_intakes')->nullOnDelete();
                $table->foreignId('referred_by')->constrained('users')->restrictOnDelete();
                $table->string('destination_hospital', 191);
                $table->string('referral_reason', 500);
                $table->text('clinical_indication');
                $table->date('referral_date');
                $table->string('accompanying_staff', 191)->nullable();
                $table->string('status', 32)->default('requested');
                $table->date('return_date')->nullable();
                $table->string('return_status', 120)->nullable();
                $table->text('return_assessment')->nullable();
                $table->foreignId('reassessed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reassessed_at')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('closed_at')->nullable();
                $table->string('cancellation_reason', 500)->nullable();
                $table->timestamps();

                $table->index(['centre_id', 'status']);
                $table->index(['client_id', 'admission_id']);
            });
        }

        // 7. Medical Discharge, AMA & Absconded Clinical Closure (separated from Admin/Financial Discharge)
        if (! Schema::hasTable('clinical_medical_closures')) {
            Schema::create('clinical_medical_closures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('centre_id')->constrained('centres')->restrictOnDelete();
                $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
                $table->foreignId('admission_id')->constrained('admissions')->restrictOnDelete();
                $table->string('closure_type', 32); // medical_discharge, ama, absconded
                $table->string('condition_at_closure', 255);
                $table->text('clinical_assessment');
                $table->text('medication_instructions')->nullable();
                $table->timestamp('mar_closed_at')->nullable();
                $table->text('follow_up_recommendations')->nullable();
                $table->text('referral_notes')->nullable();
                $table->boolean('guardian_notified')->default(false);
                $table->string('guardian_notification_notes', 500)->nullable();
                $table->string('incident_reference', 120)->nullable();
                $table->string('financial_handover_status', 40)->default('pending_cashier');
                $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
                $table->timestamp('closed_at');
                $table->timestamps();

                $table->index(['centre_id', 'closure_type']);
                $table->index(['admission_id', 'closure_type']);
            });
        }

        // 8. Governed, Time-Limited Break-Glass Access Foundation
        if (! Schema::hasTable('clinical_break_glass_grants')) {
            Schema::create('clinical_break_glass_grants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('centre_id')->constrained('centres')->restrictOnDelete();
                $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->string('scope', 64)->default('confidential_psych_notes');
                $table->string('reason', 500);
                $table->timestamp('activated_at');
                $table->timestamp('expires_at');
                $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('revoked_at')->nullable();
                $table->string('revocation_reason', 500)->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['requested_by', 'client_id', 'expires_at'], 'cbg_req_client_exp_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_break_glass_grants');
        Schema::dropIfExists('clinical_medical_closures');
        Schema::dropIfExists('clinical_referrals');

        Schema::table('client_assessments', function (Blueprint $table) {
            foreach (['finalized_by', 'admission_intake_id'] as $fkCol) {
                if (Schema::hasColumn('client_assessments', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }
            $drop = array_values(array_filter(['observation_status', 'is_finalized', 'finalized_at'], fn ($c) => Schema::hasColumn('client_assessments', $c)));
            if ($drop) {
                $table->dropColumn($drop);
            }
        });

        Schema::table('nursing_vitals', function (Blueprint $table) {
            foreach (['doctor_reviewed_by', 'admission_intake_id'] as $fkCol) {
                if (Schema::hasColumn('nursing_vitals', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }
            $drop = array_values(array_filter(['is_abnormal_flagged', 'doctor_reviewed_at', 'doctor_review_note'], fn ($c) => Schema::hasColumn('nursing_vitals', $c)));
            if ($drop) {
                $table->dropColumn($drop);
            }
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            foreach (['discontinued_by', 'admission_intake_id'] as $fkCol) {
                if (Schema::hasColumn('prescriptions', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }
            $drop = array_values(array_filter(['strength', 'frequency_text', 'duration_days', 'discontinued_at', 'discontinue_reason'], fn ($c) => Schema::hasColumn('prescriptions', $c)));
            if ($drop) {
                $table->dropColumn($drop);
            }
        });

        Schema::table('clinical_lab_records', function (Blueprint $table) {
            foreach (['reviewed_by', 'ordered_by', 'admission_intake_id'] as $fkCol) {
                if (Schema::hasColumn('clinical_lab_records', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }
            $drop = array_values(array_filter(['ordered_at', 'clinical_indication', 'collection_status', 'result_status', 'reviewed_at', 'review_interpretation', 'follow_up_action'], fn ($c) => Schema::hasColumn('clinical_lab_records', $c)));
            if ($drop) {
                $table->dropColumn($drop);
            }
        });

        Schema::table('medical_consultations', function (Blueprint $table) {
            foreach (['finalized_by', 'admission_intake_id'] as $fkCol) {
                if (Schema::hasColumn('medical_consultations', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }
            $drop = array_values(array_filter(['review_type', 'review_status', 'follow_up_date', 'finalized_at'], fn ($c) => Schema::hasColumn('medical_consultations', $c)));
            if ($drop) {
                $table->dropColumn($drop);
            }
        });
    }
};
