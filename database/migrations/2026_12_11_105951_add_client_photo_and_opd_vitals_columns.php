<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('national_id');
        });

        Schema::table('nursing_vitals', function (Blueprint $table) {
            $table->foreignId('opd_consultation_id')
                ->nullable()
                ->after('admission_id')
                ->constrained('opd_consultations')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nursing_vitals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opd_consultation_id');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('photo_path');
        });
    }
};
