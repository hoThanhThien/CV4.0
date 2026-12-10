<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 32)->default('user')->after('password')->index();
            });
        }

        // Safely promote ONLY the explicitly configured ADMIN_EMAIL account (never mass-promote all users)
        $adminEmail = trim((string) env('ADMIN_EMAIL', ''));
        if ($adminEmail !== '') {
            DB::table('users')
                ->where('email', $adminEmail)
                ->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['role']);
                $table->dropColumn('role');
            });
        }
    }
};
