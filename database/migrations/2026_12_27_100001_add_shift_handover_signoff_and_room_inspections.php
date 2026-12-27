<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_centre_handovers', function (Blueprint $table) {
            if (! Schema::hasColumn('daily_centre_handovers', 'shift_type')) {
                $table->string('shift_type', 16)->default('day')->after('log_date');
            }
            if (! Schema::hasColumn('daily_centre_handovers', 'acknowledged_by')) {
                $table->foreignId('acknowledged_by')->nullable()->after('verified_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('daily_centre_handovers', 'acknowledged_at')) {
                $table->timestamp('acknowledged_at')->nullable()->after('verified_at');
            }
            if (! Schema::hasColumn('daily_centre_handovers', 'acknowledgment_notes')) {
                $table->string('acknowledgment_notes', 500)->nullable()->after('acknowledged_at');
            }
        });

        // Add the new composite unique (centre_id, log_date, shift_type) FIRST so MySQL keeps an index for centre_id FK
        Schema::table('daily_centre_handovers', function (Blueprint $table) {
            $table->unique(['centre_id', 'log_date', 'shift_type'], 'handovers_centre_date_shift_unique');
        });

        Schema::table('daily_centre_handovers', function (Blueprint $table) {
            $table->dropUnique(['centre_id', 'log_date']);
        });

        if (! Schema::hasTable('house_room_inspections')) {
            Schema::create('house_room_inspections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
                $table->string('room_label', 80);
                $table->date('inspection_date');
                $table->string('cleanliness_status', 24)->default('pass'); // pass, needs_attention
                $table->string('contraband_status', 24)->default('clear'); // clear, found
                $table->string('safety_status', 24)->default('ok');        // ok, repair_needed
                $table->text('notes')->nullable();
                $table->foreignId('incident_id')->nullable()->constrained('behavior_incidents')->nullOnDelete();
                $table->foreignId('maintenance_ticket_id')->nullable()->constrained('maintenance_tickets')->nullOnDelete();
                $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['centre_id', 'inspection_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('house_room_inspections');

        Schema::table('daily_centre_handovers', function (Blueprint $table) {
            $table->unique(['centre_id', 'log_date']);
        });

        Schema::table('daily_centre_handovers', function (Blueprint $table) {
            $table->dropUnique('handovers_centre_date_shift_unique');
            if (Schema::hasColumn('daily_centre_handovers', 'acknowledgment_notes')) {
                $table->dropColumn('acknowledgment_notes');
            }
            if (Schema::hasColumn('daily_centre_handovers', 'acknowledged_at')) {
                $table->dropColumn('acknowledged_at');
            }
            if (Schema::hasColumn('daily_centre_handovers', 'acknowledged_by')) {
                $table->dropConstrainedForeignId('acknowledged_by');
            }
            if (Schema::hasColumn('daily_centre_handovers', 'shift_type')) {
                $table->dropColumn('shift_type');
            }
        });
    }
};
