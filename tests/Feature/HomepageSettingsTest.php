<?php

use App\Models\HomepageSetting;
use App\Models\User;
use App\Support\ChessNotation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function homepageAdmin(): User
{
    return User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'is_active' => true,
    ]);
}

function homepageMember(): User
{
    return User::factory()->create([
        'role' => User::ROLE_MEMBER,
        'is_active' => true,
    ]);
}

it('shows the Christmas tree composition on a fresh installation without creating a setting row', function () {
    expect(ChessNotation::fenError(HomepageSetting::CHRISTMAS_TREE_FEN))->toBeNull();

    $this->get('/')
        ->assertOk()
        ->assertSee(HomepageSetting::CHRISTMAS_TREE_FEN, false)
        ->assertSee('data-highlight-occupied="true"', false)
        ->assertSee(HomepageSetting::CHRISTMAS_TREE_CAPTION);

    $this->assertDatabaseCount('homepage_settings', 0);
});

it('keeps the homepage position screen for administrators only', function () {
    $this->get('/members/homepage')->assertRedirect('/login');

    $this->actingAs(homepageMember())
        ->get('/members/homepage')
        ->assertForbidden();

    $this->actingAs(homepageAdmin())
        ->get('/members/homepage')
        ->assertOk()
        ->assertSee('Header chess position')
        ->assertSee('Save homepage position');
});

it('lets an administrator change the homepage position, viewpoint and caption', function () {
    $fen = '8/8/8/8/1k6/1p6/1K1R4/8 w - - 0 1';
    $caption = 'Winning position from the Summer Cup final';

    $this->actingAs(homepageAdmin())
        ->put('/members/homepage', [
            'hero_fen' => $fen,
            'hero_orientation' => 'black',
            'hero_caption' => $caption,
        ])
        ->assertRedirect(route('members.homepage.edit'))
        ->assertSessionHas('status', 'Homepage position saved.');

    $this->assertDatabaseHas('homepage_settings', [
        'id' => 1,
        'hero_fen' => $fen,
        'hero_orientation' => 'black',
        'hero_caption' => $caption,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('data-fen="'.$fen.'"', false)
        ->assertSee('data-orientation="black"', false)
        ->assertDontSee('data-highlight-occupied="true"', false)
        ->assertSee($caption);
});

it('rejects an invalid homepage position', function () {
    $this->actingAs(homepageAdmin())
        ->from('/members/homepage')
        ->put('/members/homepage', [
            'hero_fen' => 'not a chess position',
            'hero_orientation' => 'white',
            'hero_caption' => 'Broken board',
        ])
        ->assertRedirect('/members/homepage')
        ->assertSessionHasErrors('hero_fen');

    $this->assertDatabaseCount('homepage_settings', 0);
});

it('rejects an unsupported board viewpoint', function () {
    $this->actingAs(homepageAdmin())
        ->from('/members/homepage')
        ->put('/members/homepage', [
            'hero_fen' => HomepageSetting::DEFAULT_FEN,
            'hero_orientation' => 'sideways',
            'hero_caption' => null,
        ])
        ->assertRedirect('/members/homepage')
        ->assertSessionHasErrors('hero_orientation');
});

it('lets an administrator restore the Italian Game default', function () {
    HomepageSetting::query()->create([
        'hero_fen' => HomepageSetting::CHRISTMAS_TREE_FEN,
        'hero_orientation' => HomepageSetting::CHRISTMAS_TREE_ORIENTATION,
        'hero_caption' => HomepageSetting::CHRISTMAS_TREE_CAPTION,
    ]);

    $this->actingAs(homepageAdmin())
        ->delete('/members/homepage')
        ->assertRedirect(route('members.homepage.edit'))
        ->assertSessionHas('status', 'Homepage position restored to the Italian Game.');

    $this->assertDatabaseHas('homepage_settings', [
        'id' => 1,
        'hero_fen' => HomepageSetting::ITALIAN_GAME_FEN,
        'hero_orientation' => HomepageSetting::ITALIAN_GAME_ORIENTATION,
        'hero_caption' => HomepageSetting::ITALIAN_GAME_CAPTION,
    ]);
});

it('migrates a saved Italian Game homepage row to the Christmas tree without overwriting custom positions', function () {
    $migration = require database_path('migrations/2026_12_22_140000_set_christmas_homepage_position.php');

    HomepageSetting::query()->updateOrCreate(['id' => 1], HomepageSetting::italianGame());

    $migration->up();

    $this->assertDatabaseHas('homepage_settings', [
        'id' => 1,
        'hero_fen' => HomepageSetting::CHRISTMAS_TREE_FEN,
        'hero_orientation' => HomepageSetting::CHRISTMAS_TREE_ORIENTATION,
        'hero_caption' => HomepageSetting::CHRISTMAS_TREE_CAPTION,
    ]);

    $customFen = '8/8/8/8/1k6/1p6/1K1R4/8 w - - 0 1';
    HomepageSetting::query()->updateOrCreate(['id' => 1], [
        'hero_fen' => $customFen,
        'hero_orientation' => 'black',
        'hero_caption' => 'Summer Cup finish',
    ]);

    $migration->up();

    $this->assertDatabaseHas('homepage_settings', [
        'id' => 1,
        'hero_fen' => $customFen,
        'hero_orientation' => 'black',
        'hero_caption' => 'Summer Cup finish',
    ]);
});
