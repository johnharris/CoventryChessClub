<?php

use App\Models\HomepageSetting;
use App\Models\User;
use App\Support\SeasonalTheme;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('switches automatically at the exact UK astronomical equinoxes and solstices', function () {
    // 2026 UK astronomical boundaries:
    // Spring: 2026-03-20 14:45 GMT | Summer: 2026-06-21 09:24 BST
    // Autumn: 2026-09-23 01:05 BST | Winter: 2026-12-21 20:50 GMT
    $boundaries = SeasonalTheme::boundariesForYear(2026);

    expect($boundaries['spring']->format('Y-m-d'))->toBe('2026-03-20');
    expect($boundaries['summer']->format('Y-m-d'))->toBe('2026-06-21');
    expect($boundaries['autumn']->format('Y-m-d'))->toBe('2026-09-23');
    expect($boundaries['winter']->format('Y-m-d'))->toBe('2026-12-21');

    // One minute before and after each 2026 boundary
    expect(SeasonalTheme::forDate($boundaries['spring']->subMinute()))->toBe('winter');
    expect(SeasonalTheme::forDate($boundaries['spring']->addMinute()))->toBe('spring');

    expect(SeasonalTheme::forDate($boundaries['summer']->subMinute()))->toBe('spring');
    expect(SeasonalTheme::forDate($boundaries['summer']->addMinute()))->toBe('summer');

    expect(SeasonalTheme::forDate($boundaries['autumn']->subMinute()))->toBe('summer');
    expect(SeasonalTheme::forDate($boundaries['autumn']->addMinute()))->toBe('autumn');

    expect(SeasonalTheme::forDate($boundaries['winter']->subMinute()))->toBe('autumn');
    expect(SeasonalTheme::forDate($boundaries['winter']->addMinute()))->toBe('winter');

    // Mid-season checks across years
    expect(SeasonalTheme::forDate(CarbonImmutable::parse('2027-01-15 12:00:00', 'Europe/London')))->toBe('winter');
    expect(SeasonalTheme::forDate(CarbonImmutable::parse('2027-05-01 12:00:00', 'Europe/London')))->toBe('spring');
    expect(SeasonalTheme::forDate(CarbonImmutable::parse('2027-08-01 12:00:00', 'Europe/London')))->toBe('summer');
    expect(SeasonalTheme::forDate(CarbonImmutable::parse('2027-11-01 12:00:00', 'Europe/London')))->toBe('autumn');
});

it('renders the automatic astronomical season on both public and guest layouts', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-15 12:00:00', 'Europe/London'));

    try {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-season="autumn"', false)
            ->assertSee('<meta name="theme-color" content="#46221c">', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-season="autumn"', false)
            ->assertSee('<meta name="theme-color" content="#46221c">', false);
    } finally {
        CarbonImmutable::setTestNow();
    }
});

it('lets an administrator override the seasonal colour scheme and preserves it when restoring the Italian Game', function () {
    $admin = User::create([
        'name' => 'Season Admin',
        'email' => 'season-admin@test.local',
        'password' => Hash::make('secret1234'),
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('members.homepage.edit'))
        ->assertOk()
        ->assertSee('Site colour scheme', false)
        ->assertSee('data-season-picker', false);

    $this->actingAs($admin)
        ->put(route('members.homepage.update'), [
            'hero_fen' => HomepageSetting::DEFAULT_FEN,
            'hero_orientation' => 'white',
            'hero_caption' => 'Festive puzzle',
            'theme_season' => 'summer',
        ])
        ->assertRedirect(route('members.homepage.edit'));

    expect(HomepageSetting::current()->theme_season)->toBe('summer');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-season="summer"', false)
        ->assertSee('<meta name="theme-color" content="#1a3544">', false);

    // Restoring the Italian Game board position keeps the chosen colour scheme intact
    $this->actingAs($admin)
        ->delete(route('members.homepage.reset'))
        ->assertRedirect(route('members.homepage.edit'));

    expect(HomepageSetting::current()->theme_season)->toBe('summer');

    // Switching back to automatic resumes date-based astronomical selection
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-22 12:00:00', 'Europe/London'));

    try {
        $this->actingAs($admin)
            ->put(route('members.homepage.update'), [
                'hero_fen' => HomepageSetting::ITALIAN_GAME_FEN,
                'hero_orientation' => 'white',
                'hero_caption' => 'Italian Game',
                'theme_season' => 'auto',
            ])
            ->assertRedirect(route('members.homepage.edit'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-season="winter"', false);
    } finally {
        CarbonImmutable::setTestNow();
    }
});
