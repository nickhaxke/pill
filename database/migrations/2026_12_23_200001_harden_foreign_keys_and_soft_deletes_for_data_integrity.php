<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables receiving SoftDeletes to protect historical medical, financial,
     * facility, guardian, and inventory attribution from accidental hard deletion.
     *
     * @var array<int, string>
     */
    private array $softDeleteTables = [
        'centres',
        'client_guardians',
        'inventory_items',
        'client_billing_agreements',
        'bill_adjustments',
        'cashier_shifts',
        'expense_disbursements',
        'expense_retirements',
        'clinical_lab_records',
        'medication_administrations',
        'nursing_vitals',
        'client_assessments',
        'treatment_plans',
    ];

    /**
     * Foreign keys upgraded from ON DELETE CASCADE to ON DELETE RESTRICT on MySQL/MariaDB.
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    private array $restrictedForeignKeys = [
        ['medical_consultations', 'doctor_id', 'users'],
        ['prescriptions', 'doctor_id', 'users'],
        ['medication_administrations', 'nurse_id', 'users'],
        ['nursing_vitals', 'nurse_id', 'users'],
        ['therapy_sessions', 'psychologist_id', 'users'],
        ['report_dispatch_logs', 'dispatched_by', 'users'],
        ['bill_adjustments', 'requested_by', 'users'],
        ['cashier_shifts', 'cashier_user_id', 'users'],
        ['client_payments', 'received_by', 'users'],
        ['daily_meal_logs', 'logged_by', 'users'],
        ['maintenance_tickets', 'reported_by', 'users'],
        ['expense_requisitions', 'requested_by', 'users'],
        ['expense_disbursements', 'custodian_user_id', 'users'],
        ['expense_disbursements', 'disbursed_by', 'users'],
        ['expense_retirements', 'submitted_by', 'users'],
        ['inventory_movements', 'recorded_by', 'users'],
        ['stock_transfers', 'dispatched_by', 'users'],
        ['stock_takes', 'conducted_by', 'users'],
        ['admissions', 'centre_id', 'centres'],
        ['client_invoices', 'centre_id', 'centres'],
        ['client_payments', 'centre_id', 'centres'],
    ];

    public function up(): void
    {
        foreach ($this->softDeleteTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            foreach ($this->restrictedForeignKeys as [$tableName, $column, $refTable]) {
                Schema::table($tableName, function (Blueprint $table) use ($column, $refTable) {
                    $table->dropForeign([$column]);
                    $table->foreign($column)->references('id')->on($refTable)->restrictOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            foreach (array_reverse($this->restrictedForeignKeys) as [$tableName, $column, $refTable]) {
                Schema::table($tableName, function (Blueprint $table) use ($column, $refTable) {
                    $table->dropForeign([$column]);
                    $table->foreign($column)->references('id')->on($refTable)->cascadeOnDelete();
                });
            }
        }

        foreach (array_reverse($this->softDeleteTables) as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
