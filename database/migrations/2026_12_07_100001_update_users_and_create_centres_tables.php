<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 40)->nullable()->after('email');
            $table->string('role_key', 40)->default('assistant_supervisor')->after('password');
            $table->string('scope_mode', 20)->default('single')->after('role_key');
            $table->string('preferred_lang', 5)->default('sw')->after('scope_mode');
            $table->boolean('is_active')->default(true)->after('preferred_lang');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();

            $table->index(['role_key', 'is_active']);
        });

        Schema::create('centres', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('tier', 40)->default('standard_men'); // vip, standard_men, standard_women, mixed
            $table->string('region', 120);
            $table->string('address');
            $table->string('phone', 40)->nullable();
            $table->unsignedInteger('bed_capacity')->default(20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('rooms_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->string('room_name', 80);
            $table->string('bed_label', 40);
            $table->string('status', 24)->default('available'); // available, occupied, maintenance
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['centre_id', 'room_name', 'bed_label']);
            $table->index(['centre_id', 'status']);
        });

        Schema::create('centre_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('centre_id')->constrained('centres')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'centre_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role_key', 40)->nullable();
            $table->foreignId('centre_id')->nullable()->constrained('centres')->nullOnDelete();
            $table->string('action', 80);
            $table->string('auditable_type', 120);
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['centre_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('centre_user');
        Schema::dropIfExists('rooms_beds');
        Schema::dropIfExists('centres');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role_key', 'is_active']);
            $table->dropSoftDeletes();
            $table->dropColumn(['phone', 'role_key', 'scope_mode', 'preferred_lang', 'is_active', 'last_login_at']);
        });
    }
};
