<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('first_name', 80)->nullable()->after('client_code');
            $table->string('middle_name', 80)->nullable()->after('first_name');
            $table->string('last_name', 80)->nullable()->after('middle_name');
            $table->string('secondary_phone', 40)->nullable()->after('phone');
            $table->string('email', 191)->nullable()->after('secondary_phone');
            $table->unsignedTinyInteger('children_count')->nullable()->after('marital_status');
            $table->string('profession', 120)->nullable()->after('education_level');
            $table->string('physical_disability', 191)->nullable()->after('occupation');
            $table->string('substance_frequency', 120)->nullable()->after('substance_route');
            $table->string('substance_dosage', 120)->nullable()->after('substance_frequency');
            $table->json('prior_treatments')->nullable()->after('prior_rehab_history');
            $table->text('relapse_reason')->nullable()->after('prior_treatments');
            $table->text('motivation_notes')->nullable()->after('relapse_reason');
            $table->boolean('criminal_record_flag')->default(false)->after('legal_status');
            $table->text('criminal_record_notes')->nullable()->after('criminal_record_flag');
            $table->json('medical_conditions_profile')->nullable()->after('chronic_conditions');
        });

        Schema::table('client_guardians', function (Blueprint $table) {
            $table->string('role_type', 32)->default('both')->after('client_id'); // next_of_kin, sponsor, both
            $table->string('street', 120)->nullable()->after('email');
            $table->string('ward', 120)->nullable()->after('street');
            $table->string('district', 120)->nullable()->after('ward');
            $table->string('region', 120)->nullable()->after('district');
        });

        Schema::table('admissions', function (Blueprint $table) {
            $table->date('probation_ends_at')->nullable()->after('admitted_at');
            $table->decimal('caution_money_amount', 12, 2)->default(0)->after('expected_discharge_at');
            $table->string('caution_money_status', 24)->default('unpaid')->after('caution_money_amount');
            $table->boolean('medical_certificate_submitted')->default(false)->after('screening_tests');
            $table->date('contract_signed_at')->nullable()->after('medical_certificate_submitted');
            $table->json('contract_signatures')->nullable()->after('contract_signed_at');
        });

        // Backfill probation_ends_at on existing admissions (90 days from admitted_at)
        DB::table('admissions')->whereNull('probation_ends_at')->get(['id', 'admitted_at'])->each(function ($row) {
            if ($row->admitted_at) {
                $probEnd = \Carbon\Carbon::parse($row->admitted_at)->addDays(90)->toDateString();
                DB::table('admissions')->where('id', $row->id)->update(['probation_ends_at' => $probEnd]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn([
                'probation_ends_at',
                'caution_money_amount',
                'caution_money_status',
                'medical_certificate_submitted',
                'contract_signed_at',
                'contract_signatures',
            ]);
        });

        Schema::table('client_guardians', function (Blueprint $table) {
            $table->dropColumn(['role_type', 'street', 'ward', 'district', 'region']);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'middle_name',
                'last_name',
                'secondary_phone',
                'email',
                'children_count',
                'profession',
                'physical_disability',
                'substance_frequency',
                'substance_dosage',
                'prior_treatments',
                'relapse_reason',
                'motivation_notes',
                'criminal_record_flag',
                'criminal_record_notes',
                'medical_conditions_profile',
            ]);
        });
    }
};
