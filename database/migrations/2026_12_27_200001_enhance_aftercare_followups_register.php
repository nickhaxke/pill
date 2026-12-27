<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aftercare_followups', function (Blueprint $table) {
            if (! Schema::hasColumn('aftercare_followups', 'milestone_stage')) {
                $table->string('milestone_stage', 24)->nullable()->after('followup_date');
            }
            if (! Schema::hasColumn('aftercare_followups', 'contact_person')) {
                $table->string('contact_person', 32)->default('client')->after('contact_channel');
            }
            if (! Schema::hasColumn('aftercare_followups', 'recovery_indicators')) {
                $table->json('recovery_indicators')->nullable()->after('risk_level');
            }
            if (! Schema::hasColumn('aftercare_followups', 'readmission_referred_at')) {
                $table->timestamp('readmission_referred_at')->nullable()->after('completed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aftercare_followups', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('aftercare_followups', 'readmission_referred_at') ? 'readmission_referred_at' : null,
                Schema::hasColumn('aftercare_followups', 'recovery_indicators') ? 'recovery_indicators' : null,
                Schema::hasColumn('aftercare_followups', 'contact_person') ? 'contact_person' : null,
                Schema::hasColumn('aftercare_followups', 'milestone_stage') ? 'milestone_stage' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
