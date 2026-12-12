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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'bidang_kepakaran')) {
                $table->string('bidang_kepakaran', 120)->nullable()->after('program_studi');
            }
            if (! Schema::hasColumn('users', 'angkatan')) {
                $table->string('angkatan', 10)->nullable()->after('bidang_kepakaran');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bidang_kepakaran', 'angkatan']);
        });
    }
};
