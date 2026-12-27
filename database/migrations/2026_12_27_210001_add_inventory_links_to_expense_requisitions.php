<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_requisitions', function (Blueprint $table) {
            if (! Schema::hasColumn('expense_requisitions', 'received_into_stock_at')) {
                $table->timestamp('received_into_stock_at')->nullable()->after('approved_at');
            }
            if (! Schema::hasColumn('expense_requisitions', 'received_into_stock_by')) {
                $table->foreignId('received_into_stock_by')->nullable()->after('received_into_stock_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('expense_requisition_items', function (Blueprint $table) {
            if (! Schema::hasColumn('expense_requisition_items', 'inventory_item_id')) {
                $table->foreignId('inventory_item_id')->nullable()->after('requisition_id')->constrained('inventory_items')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('expense_requisition_items', function (Blueprint $table) {
            if (Schema::hasColumn('expense_requisition_items', 'inventory_item_id')) {
                $table->dropConstrainedForeignId('inventory_item_id');
            }
        });

        Schema::table('expense_requisitions', function (Blueprint $table) {
            if (Schema::hasColumn('expense_requisitions', 'received_into_stock_by')) {
                $table->dropConstrainedForeignId('received_into_stock_by');
            }
            if (Schema::hasColumn('expense_requisitions', 'received_into_stock_at')) {
                $table->dropColumn('received_into_stock_at');
            }
        });
    }
};
