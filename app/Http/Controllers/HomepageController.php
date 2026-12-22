<?php

namespace App\Http\Controllers;

use App\Models\HomepageSetting;
use App\Support\ChessNotation;
use App\Support\SeasonalTheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HomepageController extends Controller
{
    public function edit(): View
    {
        $settings = HomepageSetting::current();
        $autoSeason = SeasonalTheme::forDate();
        $activeSeason = SeasonalTheme::active($settings);
        $nextTransition = SeasonalTheme::nextTransition();

        return view('members.admin.homepage.edit', [
            'settings' => $settings,
            'autoSeason' => $autoSeason,
            'activeSeason' => $activeSeason,
            'nextTransition' => $nextTransition,
            'palettes' => SeasonalTheme::palettes(),
            'seasonBoundaries' => SeasonalTheme::boundariesForYear($nextTransition['at']->year),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero_fen' => ['required', 'string', 'max:255'],
            'hero_orientation' => ['required', Rule::in(['white', 'black'])],
            'hero_caption' => ['nullable', 'string', 'max:180'],
            'theme_season' => ['sometimes', Rule::in(SeasonalTheme::MODES)],
        ]);

        if ($error = ChessNotation::fenError($data['hero_fen'])) {
            throw ValidationException::withMessages(['hero_fen' => $error]);
        }

        $data['hero_fen'] = ChessNotation::normaliseFen($data['hero_fen']);
        $data['hero_caption'] = trim($data['hero_caption'] ?? '') ?: null;

        $previousSeason = HomepageSetting::current()->theme_season ?? SeasonalTheme::MODE_AUTO;

        HomepageSetting::query()->updateOrCreate(['id' => 1], $data);

        $status = isset($data['theme_season']) && $data['theme_season'] !== $previousSeason
            ? 'Homepage settings and colour scheme saved.'
            : 'Homepage position saved.';

        return redirect()->route('members.homepage.edit')
            ->with('status', $status);
    }

    public function reset(): RedirectResponse
    {
        HomepageSetting::query()->updateOrCreate(['id' => 1], HomepageSetting::italianGame());

        return redirect()->route('members.homepage.edit')
            ->with('status', 'Homepage position restored to the Italian Game.');
    }
}
