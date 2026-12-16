<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_meal_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->date('meal_date');
            $table->string('meal_slot', 24); // breakfast, lunch, dinner, fruits_special
            $table->string('menu_description');
            $table->unsignedInteger('active_headcount')->default(0);
            $table->unsignedInteger('portions_served')->default(0);
            $table->string('special_diet_notes')->nullable();
            $table->foreignId('logged_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['centre_id', 'meal_date', 'meal_slot'], 'meal_unique_slot');
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->string('store_category', 32); // kitchen_food, pharmacy_medical, housekeeping_supplies, maintenance_spares
            $table->string('item_name');
            $table->string('unit', 24)->default('kg');
            $table->decimal('current_stock', 12, 2)->default(0);
            $table->decimal('reorder_level', 12, 2)->default(5);
            $table->decimal('unit_avg_cost', 14, 2)->default(0);
            $table->boolean('tracks_expiry')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['centre_id', 'store_category']);
        });

        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->string('batch_no', 64);
            $table->date('expiry_date')->nullable();
            $table->decimal('qty_remaining', 12, 2)->default(0);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->string('source_type', 24)->default('purchase'); // purchase, donation, hq_transfer
            $table->boolean('is_expired_locked')->default(false);
            $table->timestamps();

            $table->index(['inventory_item_id', 'expiry_date']);
        });

        Schema::create('facility_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->string('asset_code', 40)->unique();
            $table->string('name');
            $table->string('category', 32); // gate_security, plumbing, electrical, furniture, kitchen_equip, medical, vehicle
            $table->string('condition_status', 24)->default('good'); // good, needs_repair, out_of_service
            $table->timestamps();
        });

        Schema::create('maintenance_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 40)->unique();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('facility_assets')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('urgency', 16)->default('medium'); // low, medium, critical
            $table->string('before_photo_path')->nullable();
            $table->string('after_photo_path')->nullable();
            $table->string('status', 24)->default('reported'); // reported, assessed, in_progress, fixed, verified_closed
            $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'status', 'urgency']);
        });

        Schema::create('expense_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('req_no', 40)->unique();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->string('category', 32); // maintenance, kitchen_food, medical_pharmacy, utilities, operations
            $table->foreignId('maintenance_ticket_id')->nullable()->constrained('maintenance_tickets')->nullOnDelete();
            $table->string('title');
            $table->text('justification');
            $table->decimal('estimated_total', 14, 2)->default(0);
            $table->decimal('approved_total', 14, 2)->nullable();
            $table->string('quote_photo_path')->nullable();
            $table->string('status', 32)->default('submitted');
            // draft, submitted, endorsed_centre, approved_hq, rejected, disbursed, retired_pending_verify, closed
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('endorsed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('endorsed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'status']);
        });

        Schema::create('expense_requisition_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisition_id')->constrained('expense_requisitions')->cascadeOnDelete();
            $table->string('item_name');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('expense_disbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requisition_id')->constrained('expense_requisitions')->cascadeOnDelete();
            $table->foreignId('custodian_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('disbursed_amount', 14, 2);
            $table->string('channel', 24)->default('mpesa'); // cash, mpesa, bank
            $table->string('transaction_ref', 80)->nullable();
            $table->timestamp('disbursed_at')->useCurrent();
            $table->timestamp('retirement_due_at');
            $table->foreignId('disbursed_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['custodian_user_id', 'retirement_due_at'], 'disb_custodian_due_idx');
        });

        Schema::create('expense_retirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disbursement_id')->constrained('expense_disbursements')->cascadeOnDelete();
            $table->decimal('actual_spent', 14, 2);
            $table->decimal('change_returned', 14, 2)->default(0);
            $table->decimal('excess_reimbursed', 14, 2)->default(0);
            $table->json('receipt_photo_paths')->nullable();
            $table->string('after_work_photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('submitted_at')->useCurrent();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('status', 24)->default('submitted'); // submitted, verified, disputed
            $table->timestamps();
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('inventory_batches')->nullOnDelete();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->string('movement_type', 32);
            // purchase_in, donation_in, hq_transfer_in, hq_transfer_out, meal_issue_out, clinical_issue_out, housekeeping_out, expired_writeoff, stock_take_adjustment
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->foreignId('reference_requisition_id')->nullable()->constrained('expense_requisitions')->nullOnDelete();
            $table->string('donor_name')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moved_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_no', 40)->unique();
            $table->foreignId('from_centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->foreignId('to_centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->string('status', 24)->default('dispatched'); // dispatched, received_verified, disputed
            $table->foreignId('dispatched_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dispatched_at')->useCurrent();
            $table->timestamp('received_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_takes', function (Blueprint $table) {
            $table->id();
            $table->string('audit_no', 40)->unique();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->string('store_category', 32);
            $table->date('audit_date');
            $table->foreignId('inventory_item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->decimal('system_qty', 12, 2);
            $table->decimal('physical_qty', 12, 2);
            $table->decimal('variance_qty', 12, 2);
            $table->decimal('variance_value', 14, 2)->default(0);
            $table->string('reason');
            $table->string('status', 24)->default('submitted'); // submitted, approved_hq
            $table->foreignId('conducted_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_takes');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('expense_retirements');
        Schema::dropIfExists('expense_disbursements');
        Schema::dropIfExists('expense_requisition_items');
        Schema::dropIfExists('expense_requisitions');
        Schema::dropIfExists('maintenance_tickets');
        Schema::dropIfExists('facility_assets');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('daily_meal_logs');
    }
};
