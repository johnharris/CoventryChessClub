<?php

use App\Models\HomepageSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('homepage_settings')) {
            return;
        }

        DB::table('homepage_settings')
            ->where('id', 1)
            ->where('hero_fen', HomepageSetting::ITALIAN_GAME_FEN)
            ->update([
                'hero_fen' => HomepageSetting::CHRISTMAS_TREE_FEN,
                'hero_orientation' => HomepageSetting::CHRISTMAS_TREE_ORIENTATION,
                'hero_caption' => HomepageSetting::CHRISTMAS_TREE_CAPTION,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('homepage_settings')) {
            return;
        }

        DB::table('homepage_settings')
            ->where('id', 1)
            ->where('hero_fen', HomepageSetting::CHRISTMAS_TREE_FEN)
            ->update([
                'hero_fen' => HomepageSetting::ITALIAN_GAME_FEN,
                'hero_orientation' => HomepageSetting::ITALIAN_GAME_ORIENTATION,
                'hero_caption' => HomepageSetting::ITALIAN_GAME_CAPTION,
                'updated_at' => now(),
            ]);
    }
};
