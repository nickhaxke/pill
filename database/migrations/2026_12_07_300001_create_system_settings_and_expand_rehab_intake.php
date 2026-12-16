<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_lookups', function (Blueprint $table) {
            $table->id();
            $table->string('group_key', 40);
            $table->string('code', 60)->nullable();
            $table->string('label_en', 150);
            $table->string('label_sw', 150)->nullable();
            $table->json('meta')->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['group_key', 'is_active', 'sort_order'], 'lookups_group_active_idx');
            $table->unique(['group_key', 'code'], 'lookups_group_code_unique');
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->string('value_type', 24)->default('string');
            $table->string('label', 191);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->string('tribe', 80)->nullable()->after('home_address');
            $table->string('region', 80)->nullable()->after('tribe');
            $table->string('district_ward', 120)->nullable()->after('region');
            $table->string('marital_status', 40)->nullable()->after('district_ward');
            $table->string('education_level', 80)->nullable()->after('marital_status');
            $table->string('occupation', 120)->nullable()->after('education_level');
            $table->string('religion', 60)->nullable()->after('occupation');
            $table->string('referral_source', 80)->nullable()->after('religion');
            $table->string('legal_status', 80)->nullable()->after('referral_source');
            $table->string('secondary_substances', 191)->nullable()->after('primary_substance');
            $table->string('substance_duration', 80)->nullable()->after('secondary_substances');
            $table->string('substance_route', 60)->nullable()->after('substance_duration');
            $table->date('last_use_date')->nullable()->after('substance_route');
            $table->text('prior_rehab_history')->nullable()->after('last_use_date');
            $table->string('chronic_conditions', 255)->nullable()->after('allergies');
        });

        Schema::table('opd_consultations', function (Blueprint $table) {
            $table->unsignedTinyInteger('recommended_program_months')->nullable()->after('consultation_fee_amount');
            $table->string('referral_source', 80)->nullable()->after('recommended_program_months');
            $table->boolean('requires_doctor_review')->default(false)->after('referral_source');
            $table->timestamp('pushed_to_doctor_at')->nullable()->after('requires_doctor_review');
            $table->string('doctor_push_reason', 255)->nullable()->after('pushed_to_doctor_at');
            $table->timestamp('doctor_reviewed_at')->nullable()->after('doctor_push_reason');
            $table->foreignId('doctor_reviewed_by')->nullable()->after('doctor_reviewed_at')->constrained('users')->nullOnDelete();
            $table->text('doctor_clearance_notes')->nullable()->after('doctor_reviewed_by');
            $table->json('same_day_tests')->nullable()->after('triage_notes');
            $table->json('followup_tests_ordered')->nullable()->after('same_day_tests');
        });

        Schema::table('admissions', function (Blueprint $table) {
            $table->json('screening_tests')->nullable()->after('screening_tb_general');
        });
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn('screening_tests');
        });

        Schema::table('opd_consultations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('doctor_reviewed_by');
            $table->dropColumn([
                'recommended_program_months',
                'referral_source',
                'requires_doctor_review',
                'pushed_to_doctor_at',
                'doctor_push_reason',
                'doctor_reviewed_at',
                'doctor_clearance_notes',
                'same_day_tests',
                'followup_tests_ordered',
            ]);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'tribe',
                'region',
                'district_ward',
                'marital_status',
                'education_level',
                'occupation',
                'religion',
                'referral_source',
                'legal_status',
                'secondary_substances',
                'substance_duration',
                'substance_route',
                'last_use_date',
                'prior_rehab_history',
                'chronic_conditions',
            ]);
        });

        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('system_lookups');
    }
};
