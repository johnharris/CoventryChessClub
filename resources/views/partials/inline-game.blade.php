@props([
    'pgn',
    'caption' => null,
    'orientation' => 'white',
    'moveText' => null,
    'headers' => [],
    'viewerId' => 'inline-0',
])

@php
    $white = $headers['White'] ?? null;
    $black = $headers['Black'] ?? null;
    $result = ($headers['Result'] ?? null) && ($headers['Result'] ?? null) !== '*' ? $headers['Result'] : null;
    $event = $headers['Event'] ?? null;
    $hasPlayers = filled($white) || filled($black);
@endphp

{{-- An interactive game dropped into the middle of a post or page via a ```pgn block. --}}
<figure class="not-prose my-7">
    @if ($hasPlayers || filled($caption))
        <div class="mb-2.5 flex flex-wrap items-baseline justify-between gap-2 px-1">
            <div>
                @if ($hasPlayers)
                    <p class="text-sm font-semibold text-stone-900">
                        {{ $white ?: 'White' }} <span class="font-normal text-stone-400">vs</span> {{ $black ?: 'Black' }}
                        @if ($result)
                            <span class="ml-1.5 rounded bg-club-100 px-1.5 py-0.5 text-xs font-semibold text-club-800">{{ $result }}</span>
                        @endif
                    </p>
                @endif
                @if (filled($caption))
                    <p class="text-sm text-stone-600">{{ $caption }}</p>
                @endif
            </div>
            @if (filled($event) && ! filled($caption))
                <p class="text-xs text-stone-500">{{ $event }}</p>
            @endif
        </div>
    @endif

    @include('partials.game-viewer', [
        'pgn' => $pgn,
        'orientation' => $orientation,
        'moveText' => $moveText,
        'viewerId' => $viewerId,
    ])
</figure>
