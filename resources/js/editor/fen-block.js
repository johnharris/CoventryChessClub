import CodeBlock from '@tiptap/extension-code-block';
import { Chessground } from 'chessground';
import { Chess } from 'chess.js';
import { formatParsedMoves, parsePgnBlock } from './chess-notation';

export const START_FEN = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQK2R w KQkq - 0 1';
export const EMPTY_FEN = '8/8/8/8/8/8/8/8 w - - 0 1';

/**
 * Mirrors App\Support\Markdown::parseBoardBlock() so the visual editor and the
 * public renderer always interpret ```fen blocks the same way.
 */
export function parseFenBlock(rawText) {
    const lines = String(rawText ?? '')
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);

    const fen = lines.shift() ?? '';
    const result = {
        fen,
        caption: '',
        orientation: 'white',
        solution: '',
        valid: false,
        turn: 'w',
        error: '',
    };

    for (const line of lines) {
        const colon = line.indexOf(':');

        if (colon === -1) {
            if (!result.caption) {
                result.caption = line;
            }
            continue;
        }

        const key = line.slice(0, colon).trim().toLowerCase();
        const value = line.slice(colon + 1).trim();

        if (key === 'orientation') {
            result.orientation = value.toLowerCase() === 'black' ? 'black' : 'white';
        } else if (key === 'caption') {
            result.caption = value;
        } else if (key === 'solution') {
            result.solution = value;
        }
    }

    if (!fen) {
        result.error = 'No FEN provided.';
        return result;
    }

    try {
        const chess = new Chess(fen);
        result.valid = true;
        result.turn = chess.turn();
    } catch (error) {
        result.error = error instanceof Error ? error.message : 'Invalid FEN position.';
    }

    return result;
}

/**
 * Serialises board options back into the body of a ```fen fenced block.
 */
export function formatFenBlock({ fen, caption = '', orientation = 'white', solution = '' }) {
    const lines = [String(fen ?? '').trim()];

    if (caption && caption.trim()) {
        lines.push(`Caption: ${caption.trim()}`);
    }

    if (orientation === 'black') {
        lines.push('Orientation: black');
    }

    if (solution && solution.trim()) {
        lines.push(`Solution: ${solution.trim()}`);
    }

    return lines.join('\n');
}

/**
 * Extends TipTap's standard CodeBlock so ```fen and ```pgn blocks round-trip
 * cleanly through @tiptap/markdown while displaying real Chessground preview
 * cards in Visual mode. Other code blocks keep ordinary code editing behaviour.
 */
export const FenCodeBlock = CodeBlock.extend({
    addOptions() {
        return {
            ...this.parent?.(),
            onEditFen: null,
            onEditPgn: null,
        };
    },

    addNodeView() {
        return ({ node, editor, getPos }) => {
            const initialLang = (node.attrs.language || '').toLowerCase();

            if (initialLang !== 'fen' && initialLang !== 'pgn') {
                const pre = document.createElement('pre');
                const code = document.createElement('code');
                if (node.attrs.language) {
                    code.className = `language-${node.attrs.language}`;
                }
                pre.appendChild(code);

                return {
                    dom: pre,
                    contentDOM: code,
                    update(updatedNode) {
                        if (updatedNode.type !== node.type) return false;
                        const nextLang = (updatedNode.attrs.language || '').toLowerCase();
                        if (nextLang === 'fen' || nextLang === 'pgn') {
                            return false;
                        }
                        return true;
                    },
                };
            }

            let currentNode = node;
            let boardInstance = null;

            const dom = document.createElement('div');
            dom.className = 'rich-editor-fen-card';
            dom.contentEditable = 'false';

            const renderCard = () => {
                if (boardInstance) {
                    boardInstance.destroy();
                    boardInstance = null;
                }

                dom.replaceChildren();
                const isPgn = (currentNode.attrs.language || '').toLowerCase() === 'pgn';

                const boardWrap = document.createElement('div');
                boardWrap.className = 'rich-editor-fen-card__board board-frame';

                const details = document.createElement('div');
                details.className = 'rich-editor-fen-card__details';

                const header = document.createElement('div');
                header.className = 'rich-editor-fen-card__header';

                const badge = document.createElement('span');
                badge.className = 'badge bg-club-100 text-club-800';
                badge.textContent = isPgn ? 'Playable game' : 'Chess board';

                const meta = document.createElement('span');
                meta.className = 'text-xs text-stone-500';

                let previewFen = START_FEN;
                let previewOrientation = 'white';

                if (isPgn) {
                    const parsed = parsePgnBlock(currentNode.textContent);
                    previewOrientation = parsed.orientation;

                    if (parsed.valid) {
                        const moves = parsed.game.moves;
                        const lastMove = moves[moves.length - 1];
                        previewFen = lastMove?.fen || parsed.game.startFen || START_FEN;
                        const fullMoves = Math.ceil(moves.length / 2);
                        const result = parsed.game.headers?.Result;
                        meta.textContent =
                            `${fullMoves} ${fullMoves === 1 ? 'move' : 'moves'}` +
                            (result && result !== '*' ? ` · ${result}` : '') +
                            ` · ${parsed.orientation === 'black' ? "Black's side" : "White's side"}`;
                    } else {
                        meta.textContent = 'Needs a valid PGN';
                    }

                    header.append(badge, meta);
                    details.appendChild(header);

                    const white = parsed.game?.headers?.White;
                    const black = parsed.game?.headers?.Black;
                    if (white || black) {
                        const playersEl = document.createElement('p');
                        playersEl.className = 'mt-2 text-sm font-semibold text-stone-900';
                        playersEl.textContent = `${white || 'White'} vs ${black || 'Black'}`;
                        details.appendChild(playersEl);
                    }

                    if (parsed.caption) {
                        const captionEl = document.createElement('p');
                        captionEl.className = 'mt-1 text-sm text-stone-700';
                        captionEl.textContent = parsed.caption;
                        details.appendChild(captionEl);
                    }

                    if (parsed.valid) {
                        const movesEl = document.createElement('p');
                        movesEl.className = 'mt-1.5 font-mono text-xs text-stone-600';
                        movesEl.textContent = formatParsedMoves(parsed.game, { maxPlies: 10 });
                        details.appendChild(movesEl);
                    } else if (parsed.error) {
                        const errEl = document.createElement('p');
                        errEl.className = 'mt-2 text-xs font-medium text-amber-700';
                        errEl.textContent = `Check PGN: ${parsed.error}`;
                        details.appendChild(errEl);
                    }
                } else {
                    const parsed = parseFenBlock(currentNode.textContent);
                    previewOrientation = parsed.orientation;
                    previewFen = parsed.valid
                        ? parsed.fen
                        : (parsed.fen || START_FEN).split(/\s+/)[0] || START_FEN;

                    meta.textContent = parsed.valid
                        ? `${parsed.turn === 'b' ? 'Black' : 'White'} to move · ${
                              parsed.orientation === 'black' ? "Black's side" : "White's side"
                          }`
                        : 'Needs a valid FEN';

                    header.append(badge, meta);
                    details.appendChild(header);

                    if (parsed.caption) {
                        const captionEl = document.createElement('p');
                        captionEl.className = 'mt-2 text-sm font-medium text-stone-800';
                        captionEl.textContent = parsed.caption;
                        details.appendChild(captionEl);
                    }

                    if (parsed.solution) {
                        const solEl = document.createElement('p');
                        solEl.className = 'mt-1 text-xs text-stone-600';
                        solEl.textContent = `Answer: ${parsed.solution}`;
                        details.appendChild(solEl);
                    }

                    if (!parsed.valid && parsed.error) {
                        const errEl = document.createElement('p');
                        errEl.className = 'mt-2 text-xs font-medium text-amber-700';
                        errEl.textContent = `Check FEN: ${parsed.error}`;
                        details.appendChild(errEl);
                    }
                }

                const actions = document.createElement('div');
                actions.className = 'mt-3 flex flex-wrap gap-2';

                const editBtn = document.createElement('button');
                editBtn.type = 'button';
                editBtn.className = 'btn-secondary !px-3 !py-1.5 text-xs';
                editBtn.textContent = isPgn ? 'Edit PGN' : 'Edit board';
                editBtn.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    if (isPgn && typeof this.options.onEditPgn === 'function') {
                        this.options.onEditPgn(currentNode, getPos);
                    } else if (!isPgn && typeof this.options.onEditFen === 'function') {
                        this.options.onEditFen(currentNode, getPos);
                    }
                });

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'btn-ghost !px-3 !py-1.5 text-xs text-red-700 hover:bg-red-50 hover:text-red-800';
                removeBtn.textContent = 'Remove';
                removeBtn.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    const pos = typeof getPos === 'function' ? getPos() : null;
                    if (typeof pos === 'number') {
                        editor
                            .chain()
                            .focus()
                            .deleteRange({ from: pos, to: pos + currentNode.nodeSize })
                            .run();
                    }
                });

                actions.append(editBtn, removeBtn);
                details.appendChild(actions);

                dom.append(boardWrap, details);

                boardInstance = Chessground(boardWrap, {
                    fen: previewFen,
                    orientation: previewOrientation === 'black' ? 'black' : 'white',
                    viewOnly: true,
                    coordinates: false,
                    animation: { enabled: false },
                    drawable: { enabled: false, visible: false },
                });
            };

            renderCard();

            return {
                dom,
                stopEvent: (event) =>
                    event.target instanceof HTMLElement && Boolean(event.target.closest('button')),
                ignoreMutation: () => true,
                update(updatedNode) {
                    if (updatedNode.type !== currentNode.type) return false;
                    const prevLang = (currentNode.attrs.language || '').toLowerCase();
                    const nextLang = (updatedNode.attrs.language || '').toLowerCase();
                    if (nextLang !== prevLang) {
                        return false;
                    }
                    if (updatedNode.textContent !== currentNode.textContent) {
                        currentNode = updatedNode;
                        renderCard();
                    } else {
                        currentNode = updatedNode;
                    }
                    return true;
                },
                destroy() {
                    if (boardInstance) {
                        boardInstance.destroy();
                        boardInstance = null;
                    }
                },
            };
        };
    },
});
