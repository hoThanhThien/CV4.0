<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            if (!Schema::hasColumn('certificates', 'visibility')) {
                $table->string('visibility', 20)->default('public')->after('category')->index();
            }
            if (!Schema::hasColumn('certificates', 'storage_disk')) {
                $table->string('storage_disk', 20)->default('public')->after('file_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            if (Schema::hasColumn('certificates', 'visibility')) {
                $table->dropIndex(['visibility']);
                $table->dropColumn('visibility');
            }
            if (Schema::hasColumn('certificates', 'storage_disk')) {
                $table->dropColumn('storage_disk');
            }
        });
    }
};
