<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->string('tier_scope', 24)->default('all'); // all, standard, vip
            $table->string('category', 32); // consultation, intake_kit, monthly_stay, lab_screening, medication, therapy, damage_fee, deposit
            $table->string('name');
            $table->decimal('default_price', 14, 2)->default(0);
            $table->string('currency', 8)->default('TZS');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });

        Schema::create('client_billing_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->foreignId('opd_consultation_id')->nullable()->constrained('opd_consultations')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('payer_mode', 24)->default('family'); // family, partial_sponsor, full_sponsor
            $table->string('sponsor_name')->nullable();
            $table->decimal('monthly_agreed_fee', 14, 2)->default(500000);
            $table->decimal('sponsor_monthly_share', 14, 2)->default(0);
            $table->decimal('family_monthly_share', 14, 2)->default(500000);
            $table->unsignedTinyInteger('billing_cycle_day')->default(1);
            $table->string('financial_clearance_status', 24)->default('open'); // open, cleared, credit_approved
            $table->foreignId('credit_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('credit_due_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('client_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 40)->unique();
            $table->foreignId('agreement_id')->nullable()->constrained('client_billing_agreements')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->string('payer_type', 16)->default('family'); // family, sponsor
            $table->string('billing_period', 32)->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('net_total', 14, 2)->default(0);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->string('status', 24)->default('issued'); // draft, issued, partial, paid, voided, waived
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'status', 'due_date'], 'inv_centre_status_idx');
            $table->index(['client_id', 'status']);
        });

        Schema::create('client_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('client_invoices')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('tariff_id')->nullable()->constrained('service_tariffs')->nullOnDelete();
            $table->string('source_type', 32)->default('manual'); // manual, opd_consultation, admission_cycle, lab_order, prescription, damage_incident
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bill_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('client_invoices')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('adjustment_type', 24); // discount, waiver, credit_note, void_reversal
            $table->decimal('amount', 14, 2);
            $table->text('reason');
            $table->string('status', 24)->default('pending'); // pending, approved, rejected
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('cashier_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('shift_no', 40)->unique();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->foreignId('cashier_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->decimal('opening_cash', 14, 2)->default(0);
            $table->decimal('cash_collected', 14, 2)->default(0);
            $table->decimal('mobile_collected', 14, 2)->default(0);
            $table->decimal('bank_collected', 14, 2)->default(0);
            $table->decimal('counted_cash', 14, 2)->default(0);
            $table->decimal('variance_amount', 14, 2)->default(0);
            $table->string('status', 32)->default('open'); // open, closed_pending_verify, verified
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('client_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 40)->unique();
            $table->foreignId('invoice_id')->nullable()->constrained('client_invoices')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('cashier_shift_id')->nullable()->constrained('cashier_shifts')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 24); // cash, mpesa, mixx, airtel, bank
            $table->string('reference_no', 80)->nullable();
            $table->string('payer_name');
            $table->timestamp('paid_at')->useCurrent();
            $table->foreignId('received_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_status', 24)->default('verified'); // verified, pending_hq
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_payments');
        Schema::dropIfExists('cashier_shifts');
        Schema::dropIfExists('bill_adjustments');
        Schema::dropIfExists('client_bill_items');
        Schema::dropIfExists('client_invoices');
        Schema::dropIfExists('client_billing_agreements');
        Schema::dropIfExists('service_tariffs');
    }
};
