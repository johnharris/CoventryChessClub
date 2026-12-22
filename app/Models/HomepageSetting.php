<?php

namespace App\Models;

use App\Support\SeasonalTheme;
use Illuminate\Database\Eloquent\Model;

class HomepageSetting extends Model
{
    public const ITALIAN_GAME_FEN = 'r1bqk2r/pppp1ppp/2n2n2/2b1p3/2B1P3/2NP1N2/PPP2PPP/R1BQK2R w KQkq - 4 6';

    public const ITALIAN_GAME_ORIENTATION = 'white';

    public const ITALIAN_GAME_CAPTION = 'The Italian Game — one of the openings you will meet on a club night';

    public const CHRISTMAS_TREE_FEN = '8/8/4Q3/4b3/4R3/3pKp2/8/1N1rkr1N w - - 0 1';

    public const CHRISTMAS_TREE_ORIENTATION = 'white';

    public const CHRISTMAS_TREE_CAPTION = '“Christmas tree” (Leon Fontaine, 1969) — White to mate in two';

    public const DEFAULT_FEN = self::CHRISTMAS_TREE_FEN;

    public const DEFAULT_ORIENTATION = self::CHRISTMAS_TREE_ORIENTATION;

    public const DEFAULT_CAPTION = self::CHRISTMAS_TREE_CAPTION;

    protected $fillable = [
        'hero_fen',
        'hero_orientation',
        'hero_caption',
        'theme_season',
    ];

    /**
     * Return the club's saved homepage position, or the built-in default
     * without writing to the database during a public page request.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self(self::defaults());
    }

    /** @return array{hero_fen: string, hero_orientation: string, hero_caption: string, theme_season: string} */
    public static function defaults(): array
    {
        return [
            'hero_fen' => self::DEFAULT_FEN,
            'hero_orientation' => self::DEFAULT_ORIENTATION,
            'hero_caption' => self::DEFAULT_CAPTION,
            'theme_season' => SeasonalTheme::MODE_AUTO,
        ];
    }

    /** @return array{hero_fen: string, hero_orientation: string, hero_caption: string} */
    public static function italianGame(): array
    {
        return [
            'hero_fen' => self::ITALIAN_GAME_FEN,
            'hero_orientation' => self::ITALIAN_GAME_ORIENTATION,
            'hero_caption' => self::ITALIAN_GAME_CAPTION,
        ];
    }

    public function isChristmasTree(): bool
    {
        return $this->hero_fen === self::CHRISTMAS_TREE_FEN;
    }
}
