<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->json('substance_profile')->nullable()->after('secondary_substances');
            $table->string('emergency_contact_name', 191)->nullable()->after('legal_status');
            $table->string('emergency_contact_phone', 40)->nullable()->after('emergency_contact_name');
            $table->string('emergency_contact_relation', 80)->nullable()->after('emergency_contact_phone');
            $table->boolean('consent_signed')->default(false)->after('chronic_conditions');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'substance_profile',
                'emergency_contact_name',
                'emergency_contact_phone',
                'emergency_contact_relation',
                'consent_signed',
            ]);
        });
    }
};
