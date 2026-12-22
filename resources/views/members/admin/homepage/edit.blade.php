@extends('layouts.members')

@section('members')
    @php
        $heroFen = old('hero_fen', $settings->hero_fen);
        $heroOrientation = old('hero_orientation', $settings->hero_orientation);
        $themeSeason = old('theme_season', $settings->theme_season ?: \App\Support\SeasonalTheme::MODE_AUTO);
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-xs font-semibold tracking-wider text-club-700 uppercase">Homepage</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-stone-900">Header chess position</h1>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-stone-600">
                Choose the position shown beside the welcome message. Paste a FEN or arrange the pieces
                directly on the board, then add a short caption explaining why the position matters.
            </p>
        </div>

        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn-secondary shrink-0">
            View homepage
        </a>
    </div>

    <form method="POST" action="{{ route('members.homepage.update') }}" class="mt-7">
        @csrf
        @method('PUT')

        <div class="card p-5 sm:p-6" data-fen-editor>
            <div class="grid gap-7 lg:grid-cols-[minmax(0,24rem)_minmax(0,1fr)]">
                <div>
                    <h2 class="text-sm font-semibold text-stone-900">Position preview</h2>
                    <p class="mt-1 text-sm text-stone-600">
                        Drag pieces to move them. Drag a piece off the board to remove it.
                    </p>

                    <div class="board-frame mt-4" data-fen-board data-board-pending="true"></div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" data-fen-preset="start" class="btn-secondary !px-3 !py-1.5 text-xs">
                            Starting position
                        </button>
                        <button type="button" data-fen-preset="empty" class="btn-secondary !px-3 !py-1.5 text-xs">
                            Empty board
                        </button>
                        <button type="button" data-fen-flip class="btn-secondary !px-3 !py-1.5 text-xs">
                            Flip preview
                        </button>
                    </div>
                </div>

                <div class="space-y-6">
                    <div>
                        <label for="hero_fen" class="field-label">FEN <span class="text-red-600">*</span></label>
                        <textarea id="hero_fen" name="hero_fen" rows="3" required maxlength="255"
                                  data-fen-input class="field-input font-mono text-sm">{{ $heroFen }}</textarea>
                        <p data-fen-feedback data-state="neutral"
                           class="mt-1.5 text-sm data-[state=error]:font-medium data-[state=error]:text-red-600 data-[state=neutral]:text-stone-500 data-[state=ok]:text-club-700"></p>
                        @error('hero_fen') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <span class="field-label">Side to move</span>
                            <div class="flex gap-2">
                                @foreach (['w' => 'White', 'b' => 'Black'] as $value => $label)
                                    <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border border-stone-300 px-3 py-2 text-sm hover:bg-stone-50">
                                        <input type="radio" data-fen-turn value="{{ $value }}"
                                               @checked(\App\Support\ChessNotation::sideToMove($heroFen) === $value)
                                               class="h-4 w-4 border-stone-300 text-club-700 focus:ring-club-600">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <span class="field-label">Show the board from</span>
                            <div class="flex gap-2">
                                @foreach (['white' => "White's side", 'black' => "Black's side"] as $value => $label)
                                    <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border border-stone-300 px-3 py-2 text-sm hover:bg-stone-50">
                                        <input type="radio" name="hero_orientation" value="{{ $value }}" required
                                               data-orientation-input @checked($heroOrientation === $value)
                                               class="h-4 w-4 border-stone-300 text-club-700 focus:ring-club-600">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            @error('hero_orientation') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="hero_caption" class="field-label">
                            Caption <span class="text-stone-400">(optional)</span>
                        </label>
                        <input id="hero_caption" name="hero_caption" type="text" maxlength="180"
                               placeholder="Winning position from the Summer Cup final"
                               value="{{ old('hero_caption', $settings->hero_caption) }}" class="field-input">
                        <p class="field-hint">
                            This appears directly beneath the board. Include the event, players or result if useful.
                        </p>
                        @error('hero_caption') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-xl bg-club-50 p-4 text-sm text-club-900 ring-1 ring-club-100">
                        <p class="font-semibold">Suggested workflow for a tournament finish</p>
                        <p class="mt-1.5 leading-relaxed text-club-800">
                            Open the game in your chess software, move to the decisive final position, copy its FEN,
                            paste it above, choose the viewpoint, and describe the moment in the caption.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 border-t border-stone-200 pt-5">
                        <button type="submit" class="btn-primary">Save homepage position</button>
                        <a href="{{ route('home') }}" class="btn-secondary">Cancel</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-6 p-5 sm:p-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-stone-900">Site colour scheme</h2>
                    <p class="mt-1 max-w-2xl text-sm text-stone-600">
                        By default, the website switches automatically between four seasonal palettes on the
                        astronomical equinoxes and solstices (UK time). Click any option below to preview it live.
                    </p>
                </div>
                <span class="badge shrink-0 bg-club-100 text-club-800">
                    Active: {{ $palettes[$activeSeason]['label'] }}
                </span>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5" data-season-picker data-auto-season="{{ $autoSeason }}">
                <label class="flex cursor-pointer flex-col justify-between rounded-xl border p-3.5 transition-colors hover:bg-stone-50 {{ $themeSeason === 'auto' ? 'border-club-600 bg-club-50/60 ring-1 ring-club-600' : 'border-stone-200 bg-white' }}">
                    <div>
                        <div class="flex items-center gap-2">
                            <input type="radio" name="theme_season" value="auto"
                                   @checked($themeSeason === 'auto')
                                   data-season-option
                                   class="h-4 w-4 border-stone-300 text-club-700 focus:ring-club-600">
                            <span class="text-sm font-semibold text-stone-900">Automatic</span>
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-stone-600">
                            Follows the astronomical seasons. Currently <strong>{{ $palettes[$autoSeason]['label'] }}</strong>;
                            next change to <strong>{{ $palettes[$nextTransition['season']]['label'] }}</strong> on
                            {{ $nextTransition['at']->format('j M Y') }}.
                        </p>
                    </div>
                    <div class="mt-3 flex gap-1" aria-hidden="true">
                        @foreach ($palettes as $meta)
                            <span class="h-3.5 flex-1 rounded-sm" style="background-color: {{ $meta['swatches'][700] }};"></span>
                        @endforeach
                    </div>
                </label>

                @foreach ($palettes as $key => $meta)
                    <label class="flex cursor-pointer flex-col justify-between rounded-xl border p-3.5 transition-colors hover:bg-stone-50 {{ $themeSeason === $key ? 'border-club-600 bg-club-50/60 ring-1 ring-club-600' : 'border-stone-200 bg-white' }}">
                        <div>
                            <div class="flex items-center gap-2">
                                <input type="radio" name="theme_season" value="{{ $key }}"
                                       @checked($themeSeason === $key)
                                       data-season-option
                                       class="h-4 w-4 border-stone-300 text-club-700 focus:ring-club-600">
                                <span class="text-sm font-semibold text-stone-900">{{ $meta['label'] }}</span>
                            </div>
                            <p class="mt-1 text-xs font-medium text-stone-700">{{ $meta['palette'] }}</p>
                            <p class="mt-1 text-[11px] text-stone-500">
                                Starts {{ $seasonBoundaries[$key]->format('j M') }}
                            </p>
                        </div>
                        <div class="mt-3 flex gap-1" aria-hidden="true">
                            @foreach ([100, 500, 700, 900, 950] as $step)
                                <span class="h-3.5 flex-1 rounded-sm border border-black/5" style="background-color: {{ $meta['swatches'][$step] }};"></span>
                            @endforeach
                        </div>
                    </label>
                @endforeach
            </div>

            @error('theme_season') <p class="field-error mt-2">{{ $message }}</p> @enderror

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-4">
                <p class="text-xs text-stone-500">
                    Astronomical switch dates ({{ $nextTransition['at']->year }}, UK time):
                    Spring {{ $seasonBoundaries['spring']->format('j M') }} &middot;
                    Summer {{ $seasonBoundaries['summer']->format('j M') }} &middot;
                    Autumn {{ $seasonBoundaries['autumn']->format('j M') }} &middot;
                    Winter {{ $seasonBoundaries['winter']->format('j M') }}.
                </p>
                <button type="submit" class="btn-primary !py-2 text-sm">Save colour scheme</button>
            </div>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const picker = document.querySelector('[data-season-picker]');
            if (!picker) return;
            const autoSeason = picker.dataset.autoSeason || 'spring';
            picker.querySelectorAll('[data-season-option]').forEach((input) => {
                input.addEventListener('change', () => {
                    if (!input.checked) return;
                    document.documentElement.dataset.season =
                        input.value === 'auto' ? autoSeason : input.value;
                });
            });
        });
    </script>

    <div class="card mt-6 border-amber-200 bg-amber-50 p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-amber-950">Restore the original position</h2>
                <p class="mt-1 text-sm text-amber-900">
                    This replaces the saved position and caption with the original Italian Game display.
                </p>
            </div>

            <form method="POST" action="{{ route('members.homepage.reset') }}" class="shrink-0"
                  onsubmit="return confirm('Restore the Italian Game position on the homepage?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-secondary border-amber-300 bg-white text-amber-950 hover:bg-amber-100">
                    Restore Italian Game
                </button>
            </form>
        </div>
    </div>
@endsection
