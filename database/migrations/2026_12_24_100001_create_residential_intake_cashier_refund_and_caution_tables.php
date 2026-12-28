<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'home_phone')) {
                $table->string('home_phone', 40)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('clients', 'ward')) {
                $table->string('ward', 120)->nullable()->after('district_ward');
            }
        });

        Schema::table('inquiries', function (Blueprint $table) {
            if (! Schema::hasColumn('inquiries', 'channel')) {
                $table->string('channel', 32)->default('phone')->after('relationship');
            }
            if (! Schema::hasColumn('inquiries', 'referral_source')) {
                $table->string('referral_source', 80)->nullable()->after('substance_concern');
            }
            if (! Schema::hasColumn('inquiries', 'follow_up_at')) {
                $table->date('follow_up_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('inquiries', 'closed_reason')) {
                $table->string('closed_reason', 255)->nullable()->after('notes');
            }
            if (! Schema::hasColumn('inquiries', 'converted_intake_id')) {
                $table->unsignedBigInteger('converted_intake_id')->nullable()->after('closed_reason');
            }
        });

        Schema::create('admission_intakes', function (Blueprint $table) {
            $table->id();
            $table->string('intake_ref', 40)->unique();
            $table->foreignId('centre_id')->constrained('centres')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained('inquiries')->nullOnDelete();
            $table->timestamp('arrival_at')->useCurrent();
            $table->string('arrival_mode', 32)->default('with_guardian'); // with_guardian, institutional_referral, adult_self_referral
            $table->string('referring_institution', 191)->nullable();
            $table->text('reason_for_rehab')->nullable();
            $table->string('intake_stage', 40)->default('draft');
            // draft, awaiting_clinical, emergency_hold, clinical_completed, awaiting_recommendation,
            // awaiting_gm_decision, pending_assessment, pending_documentation, approved_awaiting_finance,
            // ready_for_bed, admitted, external_medical_referral, not_approved, withdrawn
            $table->text('administrative_notes')->nullable();
            $table->json('supporting_documents')->nullable();

            // Immediate Emergency Clinical Alert (Stage 2/3 — bypasses payment, never creates Admission)
            $table->boolean('emergency_flag')->default(false);
            $table->text('emergency_notes')->nullable();
            $table->foreignId('emergency_triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('emergency_triggered_at')->nullable();
            $table->foreignId('emergency_acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('emergency_acknowledged_at')->nullable();
            $table->foreignId('emergency_responder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('emergency_action_status', 40)->nullable(); // stabilized, external_referral, escalated

            // Stage 3 Handover to Clinical Team
            $table->foreignId('handed_over_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handed_over_at')->nullable();

            // Stage 4A Clinical Assessment & Stage 4B Sole Doctor Section R Clearance
            $table->foreignId('client_assessment_id')->nullable()->constrained('client_assessments')->nullOnDelete();
            $table->string('clinical_recommendation', 64)->nullable();
            $table->foreignId('clinical_assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('clinical_assessed_at')->nullable();
            $table->string('doctor_clearance_status', 40)->nullable(); // cleared, detox_supervision, special_observation, hospital_referral, further_assessment
            $table->text('doctor_clearance_summary')->nullable();
            $table->foreignId('doctor_cleared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('doctor_cleared_at')->nullable();

            // Stage 5A Centre Operational Recommendation & Stage 5B General Manager Final Decision
            $table->foreignId('recommended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recommended_at')->nullable();
            $table->text('recommendation_notes')->nullable();
            $table->string('decision_status', 40)->nullable(); // approved, pending_assessment, pending_documentation, external_medical_referral, not_approved
            $table->text('decision_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();

            // Stage 6 Financial Clearance (6 strictly separated statuses)
            $table->foreignId('billing_agreement_id')->nullable()->constrained('client_billing_agreements')->nullOnDelete();
            $table->string('financial_clearance_status', 32)->default('unpaid');
            // unpaid, partially_paid, fully_paid, approved_payment_plan, fully_sponsored, formally_waived

            // Stage 7 Admission Link
            $table->foreignId('admission_id')->nullable()->unique()->constrained('admissions')->nullOnDelete();

            // Withdrawal / Cancellation (retained permanently for audit)
            $table->text('withdrawn_reason')->nullable();
            $table->foreignId('withdrawn_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('withdrawn_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'intake_stage']);
            $table->index(['centre_id', 'arrival_at']);
            $table->index(['client_id', 'intake_stage']);
        });

        Schema::table('admissions', function (Blueprint $table) {
            if (! Schema::hasColumn('admissions', 'admission_intake_id')) {
                $table->foreignId('admission_intake_id')->nullable()->after('opd_consultation_id')->constrained('admission_intakes')->nullOnDelete();
            }
            if (! Schema::hasColumn('admissions', 'onboarded_at')) {
                $table->timestamp('onboarded_at')->nullable()->after('admitted_by');
            }
            if (! Schema::hasColumn('admissions', 'onboarded_by')) {
                $table->foreignId('onboarded_by')->nullable()->after('onboarded_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('client_billing_agreements', function (Blueprint $table) {
            if (! Schema::hasColumn('client_billing_agreements', 'admission_intake_id')) {
                $table->foreignId('admission_intake_id')->nullable()->after('opd_consultation_id')->constrained('admission_intakes')->nullOnDelete();
            }
            if (! Schema::hasColumn('client_billing_agreements', 'sponsor_verified_by')) {
                $table->foreignId('sponsor_verified_by')->nullable()->after('credit_due_date')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('client_billing_agreements', 'sponsor_verified_at')) {
                $table->timestamp('sponsor_verified_at')->nullable()->after('sponsor_verified_by');
            }
            if (! Schema::hasColumn('client_billing_agreements', 'sponsor_document_path')) {
                $table->string('sponsor_document_path')->nullable()->after('sponsor_verified_at');
            }
            if (! Schema::hasColumn('client_billing_agreements', 'agreement_notes')) {
                $table->text('agreement_notes')->nullable()->after('sponsor_document_path');
            }
        });

        Schema::table('cashier_shifts', function (Blueprint $table) {
            if (! Schema::hasColumn('cashier_shifts', 'cash_refunds')) {
                $table->decimal('cash_refunds', 14, 2)->default(0)->after('bank_collected');
            }
            if (! Schema::hasColumn('cashier_shifts', 'opening_notes')) {
                $table->text('opening_notes')->nullable()->after('opening_cash');
            }
            if (! Schema::hasColumn('cashier_shifts', 'closing_notes')) {
                $table->text('closing_notes')->nullable()->after('variance_amount');
            }
            if (! Schema::hasColumn('cashier_shifts', 'handover_notes')) {
                $table->text('handover_notes')->nullable()->after('closing_notes');
            }
            if (! Schema::hasColumn('cashier_shifts', 'rejected_by')) {
                $table->foreignId('rejected_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('cashier_shifts', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            }
            if (! Schema::hasColumn('cashier_shifts', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('rejected_at');
            }
        });

        Schema::table('client_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('client_payments', 'payer_relationship')) {
                $table->string('payer_relationship', 80)->nullable()->after('payer_name');
            }
            if (! Schema::hasColumn('client_payments', 'notes')) {
                $table->text('notes')->nullable()->after('payer_relationship');
            }
            if (! Schema::hasColumn('client_payments', 'reprint_count')) {
                $table->unsignedInteger('reprint_count')->default(0)->after('verification_status');
            }
            if (! Schema::hasColumn('client_payments', 'last_reprinted_at')) {
                $table->timestamp('last_reprinted_at')->nullable()->after('reprint_count');
            }
            if (! Schema::hasColumn('client_payments', 'last_reprinted_by')) {
                $table->foreignId('last_reprinted_by')->nullable()->after('last_reprinted_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('client_payments', 'reversed_payment_id')) {
                $table->unsignedBigInteger('reversed_payment_id')->nullable()->after('last_reprinted_by');
            }
            if (! Schema::hasColumn('client_payments', 'reversal_reason')) {
                $table->string('reversal_reason', 255)->nullable()->after('reversed_payment_id');
            }
        });

        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->id();
            $table->string('refund_ref', 40)->unique();
            $table->foreignId('centre_id')->constrained('centres')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('original_payment_id')->constrained('client_payments')->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('client_invoices')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 24)->default('cash');
            $table->text('reason');
            $table->string('status', 24)->default('pending'); // pending, approved, rejected, executed
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at')->nullable();
            $table->foreignId('cashier_shift_id')->nullable()->constrained('cashier_shifts')->nullOnDelete();
            $table->string('reference_no', 80)->nullable();
            $table->timestamps();

            $table->index(['centre_id', 'status']);
            $table->index(['original_payment_id', 'status']);
        });

        Schema::create('client_caution_deposits', function (Blueprint $table) {
            $table->id();
            $table->string('deposit_ref', 40)->unique();
            $table->foreignId('centre_id')->constrained('centres')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignId('admission_intake_id')->nullable()->constrained('admission_intakes')->nullOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->decimal('required_amount', 14, 2)->default(0);
            $table->decimal('held_amount', 14, 2)->default(0);
            $table->decimal('refunded_amount', 14, 2)->default(0);
            $table->decimal('forfeited_amount', 14, 2)->default(0);
            $table->string('status', 32)->default('pending');
            // pending, held, refund_requested, refund_approved, refunded, forfeiture_requested, forfeited
            $table->string('receipt_no', 40)->nullable()->unique();
            $table->string('payment_method', 24)->nullable();
            $table->string('reference_no', 80)->nullable();
            $table->string('payer_name')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->foreignId('cashier_shift_id')->nullable()->constrained('cashier_shifts')->nullOnDelete();
            $table->text('action_reason')->nullable();
            $table->decimal('requested_action_amount', 14, 2)->default(0);
            $table->foreignId('action_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('action_requested_at')->nullable();
            $table->foreignId('action_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('action_approved_at')->nullable();
            $table->text('action_decision_reason')->nullable();
            $table->foreignId('action_executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('action_executed_at')->nullable();
            $table->timestamps();

            $table->index(['centre_id', 'status']);
            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_caution_deposits');
        Schema::dropIfExists('payment_refunds');

        Schema::table('admissions', function (Blueprint $table) {
            if (Schema::hasColumn('admissions', 'onboarded_by')) {
                $table->dropConstrainedForeignId('onboarded_by');
            }
            if (Schema::hasColumn('admissions', 'onboarded_at')) {
                $table->dropColumn('onboarded_at');
            }
            if (Schema::hasColumn('admissions', 'admission_intake_id')) {
                $table->dropConstrainedForeignId('admission_intake_id');
            }
        });

        Schema::table('client_billing_agreements', function (Blueprint $table) {
            if (Schema::hasColumn('client_billing_agreements', 'admission_intake_id')) {
                $table->dropConstrainedForeignId('admission_intake_id');
            }
            if (Schema::hasColumn('client_billing_agreements', 'sponsor_verified_by')) {
                $table->dropConstrainedForeignId('sponsor_verified_by');
            }
            foreach (['sponsor_verified_at', 'sponsor_document_path', 'agreement_notes'] as $col) {
                if (Schema::hasColumn('client_billing_agreements', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('admission_intakes');

        Schema::table('cashier_shifts', function (Blueprint $table) {
            if (Schema::hasColumn('cashier_shifts', 'rejected_by')) {
                $table->dropConstrainedForeignId('rejected_by');
            }
            foreach (['cash_refunds', 'opening_notes', 'closing_notes', 'handover_notes', 'rejected_at', 'rejection_reason'] as $col) {
                if (Schema::hasColumn('cashier_shifts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('client_payments', function (Blueprint $table) {
            if (Schema::hasColumn('client_payments', 'last_reprinted_by')) {
                $table->dropConstrainedForeignId('last_reprinted_by');
            }
            foreach (['payer_relationship', 'notes', 'reprint_count', 'last_reprinted_at', 'reversed_payment_id', 'reversal_reason'] as $col) {
                if (Schema::hasColumn('client_payments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('inquiries', function (Blueprint $table) {
            foreach (['channel', 'referral_source', 'follow_up_at', 'closed_reason', 'converted_intake_id'] as $col) {
                if (Schema::hasColumn('inquiries', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('clients', function (Blueprint $table) {
            foreach (['home_phone', 'ward'] as $col) {
                if (Schema::hasColumn('clients', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
