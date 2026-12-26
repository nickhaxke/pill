<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prescriptions') && Schema::hasColumn('prescriptions', 'admission_id')) {
            Schema::table('prescriptions', function (Blueprint $table) {
                $table->dropForeign(['admission_id']);
            });

            Schema::table('prescriptions', function (Blueprint $table) {
                $table->unsignedBigInteger('admission_id')->nullable()->change();
                $table->foreign('admission_id')->references('id')->on('admissions')->nullOnDelete();
            });
        }

        if (Schema::hasTable('medication_administrations') && Schema::hasColumn('medication_administrations', 'admission_id')) {
            Schema::table('medication_administrations', function (Blueprint $table) {
                $table->dropForeign(['admission_id']);
            });

            Schema::table('medication_administrations', function (Blueprint $table) {
                $table->unsignedBigInteger('admission_id')->nullable()->change();
                $table->foreign('admission_id')->references('id')->on('admissions')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive rollback: keep nullable columns to protect pre-admission prescriptions and MAR logs.
    }
};
