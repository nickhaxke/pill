<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_lang', 5)->default('en')->change();
        });

        DB::table('users')->whereNull('preferred_lang')->update(['preferred_lang' => 'en']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('preferred_lang', 5)->default('sw')->change();
        });
    }
};
