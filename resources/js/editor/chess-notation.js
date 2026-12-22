import { parsePgn } from '../chess/pgn';

const PIECE_FIGURINES = {
    K: '♔',
    Q: '♕',
    R: '♖',
    B: '♗',
    N: '♘',
};

/**
 * Convert leading piece letters (and promotion letters like =Q) inside a single
 * SAN move token to Unicode figurines (e.g. Nf3 -> ♘f3, exd8=Q+ -> exd8=♕+).
 */
export function sanToFigurine(token) {
    return String(token ?? '')
        .replace(/^([KQRBN])(?=[a-h1-8x])/, (_m, p) => PIECE_FIGURINES[p] ?? p)
        .replace(/=([QRBN])/g, (_m, p) => `=${PIECE_FIGURINES[p] ?? p}`);
}

/**
 * Format a parsed PGN's main line into clean, readable chess notation.
 */
export function formatParsedMoves(game, { figurines = false, maxPlies = null } = {}) {
    if (!game?.ok || !game.moves?.length) return '';

    const parts = [];
    const limit = maxPlies ? Math.min(game.moves.length, maxPlies) : game.moves.length;

    for (let i = 0; i < limit; i += 1) {
        const move = game.moves[i];
        const san = figurines ? sanToFigurine(move.san) : move.san;
        const suffix = `${move.glyph || ''}${(move.nags || []).join('')}`;

        if (move.colour === 'w') {
            parts.push(`${move.moveNumber}. ${san}${suffix}`);
        } else if (i === 0) {
            parts.push(`${move.moveNumber}… ${san}${suffix}`);
        } else {
            parts.push(`${san}${suffix}`);
        }
    }

    if (maxPlies && game.moves.length > maxPlies) {
        parts.push('…');
    } else if (game.headers?.Result && game.headers.Result !== '*') {
        parts.push(
            game.headers.Result === '1/2-1/2'
                ? '½–½'
                : game.headers.Result.replace('-', '–')
        );
    }

    return parts.join(' ');
}

/**
 * Tidy a pasted move sequence or PGN excerpt into clean readable chess notation.
 *
 * When the input parses as a valid PGN from the starting position (or a FEN
 * header), uses chess.js's canonical SAN formatting. Otherwise normalises
 * mid-game snippets (like "14...Nxf2! 15.Kxf2 Qh4+") cleanly without breaking
 * comments or move numbers.
 */
export function formatNotation(raw, { figurines = false } = {}) {
    const input = String(raw ?? '').trim();
    if (!input) return '';

    const normalised = input
        .replace(/\b0-0-0\b/g, 'O-O-O')
        .replace(/\b0-0\b/g, 'O-O');

    const parsed = parsePgn(normalised);
    if (parsed.ok && parsed.moves.length > 0) {
        return formatParsedMoves(parsed, { figurines });
    }

    // Fallback for mid-game fragments or single moves (e.g. "14...Nxf2! 15.Kxf2 Qh4+")
    let text = normalised
        .replace(/\s+/g, ' ')
        .replace(/(\d+)\s*\.{3}\s*/g, '$1… ')
        .replace(/(\d+)\s*\.\s*/g, '$1. ')
        .replace(/\b1\/2-1\/2\b/g, '½–½');

    if (figurines) {
        // Only transform SAN tokens outside {comments}
        text = text
            .split(/(\{[^}]*\})/)
            .map((segment) => {
                if (segment.startsWith('{')) return segment;
                return segment.replace(
                    /\b([KQRBN][a-h]?[1-8]?x?[a-h][1-8](?:=[QRBN])?[+#!?]*|[a-h](?:x[a-h])?[18]=[QRBN][+#!?]*)\b/g,
                    (match) => sanToFigurine(match)
                );
            })
            .join('');
    }

    return text.trim();
}

/**
 * Mirrors App\Support\Markdown::parseGameBlock() for ```pgn fenced blocks.
 */
export function parsePgnBlock(rawText) {
    const lines = String(rawText ?? '').split(/\r?\n/);
    let caption = '';
    let orientation = 'white';

    while (lines.length > 0) {
        const trimmed = lines[0].trim();
        if (!trimmed) {
            lines.shift();
            continue;
        }
        const match = /^(caption|orientation)\s*:\s*(.*)$/i.exec(trimmed);
        if (match) {
            lines.shift();
            const key = match[1].toLowerCase();
            const value = match[2].trim();
            if (key === 'caption') caption = value;
            if (key === 'orientation') {
                orientation = value.toLowerCase() === 'black' ? 'black' : 'white';
            }
            continue;
        }
        break;
    }

    const pgn = lines.join('\n').trim();
    const parsed = pgn ? parsePgn(pgn) : { ok: false, error: 'No PGN provided.', headers: {}, moves: [] };

    return {
        pgn,
        caption,
        orientation,
        valid: Boolean(parsed.ok && parsed.moves.length > 0),
        error: parsed.ok
            ? parsed.moves.length === 0
                ? 'That PGN contains no moves.'
                : ''
            : parsed.error || 'This PGN could not be read.',
        game: parsed,
    };
}

/**
 * Serialises options + PGN back into the body of a ```pgn fenced block.
 */
export function formatPgnBlock({ pgn, caption = '', orientation = 'white' }) {
    const lines = [];

    if (caption && caption.trim()) {
        lines.push(`Caption: ${caption.trim()}`);
    }

    if (orientation === 'black') {
        lines.push('Orientation: black');
    }

    lines.push(String(pgn ?? '').trim());

    return lines.join('\n');
}
