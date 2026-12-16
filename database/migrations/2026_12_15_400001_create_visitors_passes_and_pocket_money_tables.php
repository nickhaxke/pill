<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resident_visits_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('entry_type', 24)->default('visitor'); // visitor, home_pass
            $table->string('visitor_or_escort_name', 191);
            $table->string('relationship', 80);
            $table->string('phone', 40)->nullable();
            $table->string('items_brought', 255)->nullable();
            $table->boolean('contraband_cleared')->default(true);
            $table->boolean('is_overnight')->default(false);
            $table->boolean('probation_override_approved')->default(false);
            $table->string('override_reason', 255)->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('expected_return_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('status', 24)->default('active'); // active, completed
            $table->string('notes', 255)->nullable();
            $table->foreignId('logged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['centre_id', 'status']);
            $table->index(['client_id', 'entry_type']);
        });

        Schema::create('client_pocket_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('admission_id')->nullable()->constrained('admissions')->nullOnDelete();
            $table->string('txn_type', 16); // deposit, spend
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('description', 191);
            $table->string('reference_no', 80)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['client_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_pocket_transactions');
        Schema::dropIfExists('resident_visits_passes');
    }
};
