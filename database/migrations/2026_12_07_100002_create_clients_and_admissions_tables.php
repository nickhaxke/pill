<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('ref_code', 40)->unique();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->string('caller_name');
            $table->string('caller_phone', 40);
            $table->string('relationship', 80)->default('Parent / Guardian');
            $table->string('client_alias')->nullable();
            $table->string('substance_concern', 120)->default('Alcohol');
            $table->string('status', 32)->default('new'); // new, consulted, admitted, closed
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'status']);
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_code', 40)->unique();
            $table->string('full_name');
            $table->string('alias_name')->nullable();
            $table->string('gender', 16)->default('Male'); // Male, Female
            $table->date('dob')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('national_id', 64)->nullable();
            $table->string('home_address')->nullable();
            $table->string('primary_substance', 120)->default('Alcohol');
            $table->string('allergies')->nullable();
            $table->string('status', 24)->default('prospect'); // prospect, active, discharged, aftercare
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'full_name']);
        });

        Schema::create('opd_consultations', function (Blueprint $table) {
            $table->id();
            $table->string('visit_no', 40)->unique();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained('inquiries')->nullOnDelete();
            $table->date('visit_date');
            $table->string('consultation_status', 32)->default('waiting_payment');
            // waiting_payment, triage_ready, in_consultation, completed, converted_to_admission
            $table->string('billing_clearance_status', 24)->default('unpaid'); // unpaid, paid, waived, folio
            $table->decimal('consultation_fee_amount', 12, 2)->default(50000);
            $table->text('triage_notes')->nullable();
            $table->foreignId('attending_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'visit_date', 'consultation_status'], 'opd_centre_date_status_idx');
        });

        Schema::create('client_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('full_name');
            $table->string('relationship', 80);
            $table->string('phone', 40);
            $table->string('alt_phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_primary')->default(true);
            $table->boolean('can_receive_reports')->default(true);
            $table->boolean('can_authorize_discharge')->default(true);
            $table->timestamps();

            $table->index(['client_id', 'is_primary']);
        });

        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->string('admission_code', 40)->unique();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('bed_id')->nullable()->constrained('rooms_beds')->nullOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained('inquiries')->nullOnDelete();
            $table->foreignId('opd_consultation_id')->nullable()->constrained('opd_consultations')->nullOnDelete();
            $table->date('admitted_at');
            $table->unsignedTinyInteger('planned_months')->default(3);
            $table->date('expected_discharge_at')->nullable();
            $table->date('actual_discharge_at')->nullable();
            $table->string('discharge_type', 32)->nullable(); // graduated, transferred, left_against_advice, referred
            $table->string('admission_status', 24)->default('active'); // active, on_leave, discharged
            $table->text('intake_notes')->nullable();
            $table->string('screening_hiv', 24)->default('pending'); // pending, done, declined
            $table->string('screening_hep_b', 24)->default('pending');
            $table->string('screening_tb_general', 24)->default('pending');
            $table->foreignId('admitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'admission_status']);
            $table->index(['client_id', 'admission_status']);
        });

        Schema::create('client_belongings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->string('item_name');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('condition_notes')->nullable();
            $table->string('custody_status', 32)->default('held_in_safe'); // held_in_safe, with_client, returned_at_discharge
            $table->foreignId('logged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('centre_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('from_centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('to_centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('from_bed_id')->nullable()->constrained('rooms_beds')->nullOnDelete();
            $table->foreignId('to_bed_id')->nullable()->constrained('rooms_beds')->nullOnDelete();
            $table->text('reason');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transferred_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('centre_transfers');
        Schema::dropIfExists('client_belongings');
        Schema::dropIfExists('admissions');
        Schema::dropIfExists('client_guardians');
        Schema::dropIfExists('opd_consultations');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('inquiries');
    }
};
