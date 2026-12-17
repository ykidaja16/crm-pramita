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
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'sidebar_theme')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('sidebar_theme', 50)->nullable()->default('default')->after('role_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'sidebar_theme')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('sidebar_theme');
            });
        }
    }
};
