<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centre_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->foreignId('service_tariff_id')->constrained('service_tariffs')->cascadeOnDelete();
            $table->decimal('price', 14, 2);
            $table->timestamps();

            $table->unique(['centre_id', 'service_tariff_id'], 'centre_tariff_unique');
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('inventory_item_id')->nullable()->after('doctor_id')->constrained('inventory_items')->nullOnDelete();
            $table->decimal('qty_per_dose', 8, 2)->default(1)->after('dosage');
        });

        Schema::table('medication_administrations', function (Blueprint $table) {
            $table->boolean('stock_deducted')->default(false)->after('status');
        });

        Schema::table('behavior_incidents', function (Blueprint $table) {
            $table->foreignId('maintenance_ticket_id')->nullable()->after('action_taken')->constrained('maintenance_tickets')->nullOnDelete();
            $table->decimal('damage_fee_amount', 14, 2)->nullable()->after('maintenance_ticket_id');
        });
    }

    public function down(): void
    {
        Schema::table('behavior_incidents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('maintenance_ticket_id');
            $table->dropColumn('damage_fee_amount');
        });

        Schema::table('medication_administrations', function (Blueprint $table) {
            $table->dropColumn('stock_deducted');
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_item_id');
            $table->dropColumn('qty_per_dose');
        });

        Schema::dropIfExists('centre_tariffs');
    }
};
