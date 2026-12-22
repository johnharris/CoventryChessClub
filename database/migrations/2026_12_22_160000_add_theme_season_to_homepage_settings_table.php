<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('homepage_settings') || Schema::hasColumn('homepage_settings', 'theme_season')) {
            return;
        }

        Schema::table('homepage_settings', function (Blueprint $table) {
            $table->string('theme_season', 16)->default('auto')->after('hero_caption');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('homepage_settings') || ! Schema::hasColumn('homepage_settings', 'theme_season')) {
            return;
        }

        Schema::table('homepage_settings', function (Blueprint $table) {
            $table->dropColumn('theme_season');
        });
    }
};
