<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_roll_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->date('roll_date');
            $table->string('shift', 16)->default('morning'); // morning, evening
            $table->string('status', 24)->default('present'); // present, sick, hospital, authorized_leave, absent_missing
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['admission_id', 'roll_date', 'shift']);
            $table->index(['centre_id', 'roll_date', 'shift']);
        });

        Schema::create('program_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->date('session_date');
            $table->string('start_time', 10)->default('10:00');
            $table->string('end_time', 10)->default('11:30');
            $table->string('session_type', 40)->default('twelve_step');
            // twelve_step, life_skills, vocational, spiritual, fitness, relapse_prevention, group_therapy
            $table->string('topic');
            $table->foreignId('facilitator_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('facilitator_name');
            $table->text('summary_notes')->nullable();
            $table->foreignId('logged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'session_date']);
        });

        Schema::create('session_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_session_id')->constrained('program_sessions')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->boolean('attended')->default(true);
            $table->string('participation_level', 24)->default('active'); // active, quiet, resistant, absent
            $table->string('remark')->nullable();
            $table->timestamps();

            $table->unique(['program_session_id', 'admission_id']);
        });

        Schema::create('behavior_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->timestamp('occurred_at')->useCurrent();
            $table->string('category', 32)->default('milestone');
            // milestone, mood_craving, rule_violation, contraband_alert, emergency
            $table->string('severity', 16)->default('info'); // info, low, medium, critical
            $table->string('title');
            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->boolean('share_with_parent')->default(false);
            $table->string('photo_path')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['centre_id', 'severity', 'occurred_at']);
        });

        Schema::create('daily_centre_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->date('log_date');
            $table->text('summary_notes');
            $table->text('urgent_flags')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['centre_id', 'log_date']);
        });

        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->string('severity', 16)->default('info'); // info, warning, critical
            $table->string('category', 40);
            $table->string('title');
            $table->text('message');
            $table->string('action_url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_notifications');
        Schema::dropIfExists('daily_centre_handovers');
        Schema::dropIfExists('behavior_incidents');
        Schema::dropIfExists('session_attendances');
        Schema::dropIfExists('program_sessions');
        Schema::dropIfExists('daily_roll_calls');
    }
};
