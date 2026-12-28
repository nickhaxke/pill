<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_intakes', function (Blueprint $table) {
            if (! Schema::hasColumn('admission_intakes', 'emergency_doctor_confirmed_by')) {
                $table->foreignId('emergency_doctor_confirmed_by')->nullable()->after('emergency_action_status')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('admission_intakes', 'emergency_doctor_confirmed_at')) {
                $table->timestamp('emergency_doctor_confirmed_at')->nullable()->after('emergency_doctor_confirmed_by');
            }
            if (! Schema::hasColumn('admission_intakes', 'emergency_bypass_approved')) {
                $table->boolean('emergency_bypass_approved')->default(false)->after('emergency_doctor_confirmed_at');
            }
            if (! Schema::hasColumn('admission_intakes', 'emergency_bypass_reason')) {
                $table->text('emergency_bypass_reason')->nullable()->after('emergency_bypass_approved');
            }
            if (! Schema::hasColumn('admission_intakes', 'emergency_bypass_by')) {
                $table->foreignId('emergency_bypass_by')->nullable()->after('emergency_bypass_reason')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('admission_intakes', 'emergency_bypass_at')) {
                $table->timestamp('emergency_bypass_at')->nullable()->after('emergency_bypass_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('admission_intakes', function (Blueprint $table) {
            foreach (['emergency_bypass_by', 'emergency_doctor_confirmed_by'] as $fk) {
                if (Schema::hasColumn('admission_intakes', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            foreach (['emergency_bypass_at', 'emergency_bypass_reason', 'emergency_bypass_approved', 'emergency_doctor_confirmed_at'] as $col) {
                if (Schema::hasColumn('admission_intakes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
