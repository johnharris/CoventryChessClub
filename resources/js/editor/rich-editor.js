import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';
import { TableKit } from '@tiptap/extension-table';
import { Markdown } from '@tiptap/markdown';
import { Chessground } from 'chessground';
import { Chess } from 'chess.js';
import { uploadImage } from '../media/uploader';
import {
    EMPTY_FEN,
    FenCodeBlock,
    START_FEN,
    formatFenBlock,
    parseFenBlock,
} from './fen-block';

function describeFile(file) {
    return file.name
        .replace(/\.[^.]+$/, '')
        .replace(/[-_]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

function onlyImages(files) {
    return Array.from(files ?? []).filter((file) => file.type?.startsWith('image/'));
}

function insertTextAtCursor(textarea, text) {
    textarea.focus();
    const start = textarea.selectionStart ?? textarea.value.length;
    const end = textarea.selectionEnd ?? start;

    let inserted = false;
    try {
        inserted = document.execCommand('insertText', false, text);
    } catch {
        inserted = false;
    }

    if (!inserted) {
        textarea.value = textarea.value.slice(0, start) + text + textarea.value.slice(end);
        textarea.selectionStart = textarea.selectionEnd = start + text.length;
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    }
}

function asMarkdownBlock(textarea, markdown) {
    const start = textarea.selectionStart ?? textarea.value.length;
    const before = textarea.value.slice(0, start);
    const after = textarea.value.slice(textarea.selectionEnd ?? start);

    const prefix =
        before === '' || before.endsWith('\n\n') ? '' : before.endsWith('\n') ? '\n' : '\n\n';
    const suffix =
        after === '' || after.startsWith('\n\n') ? '\n' : after.startsWith('\n') ? '\n' : '\n\n';

    return prefix + markdown + suffix;
}

function normaliseUrl(raw) {
    const trimmed = String(raw ?? '').trim();
    if (!trimmed) return '';
    if (/^(https?:\/\/|mailto:|tel:|\/)/i.test(trimmed)) {
        return trimmed;
    }
    return `https://${trimmed}`;
}

/**
 * @tiptap/markdown represents empty paragraphs as standalone `&nbsp;` lines.
 * Strip those artefacts when syncing so stored Markdown stays clean and human-readable.
 */
function cleanMarkdown(raw) {
    return String(raw ?? '')
        .replace(/^(?:&nbsp;|\u00a0)[ \t]*$/gm, '')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}

function deriveCastling(placement) {
    const ranks = placement.split('/');
    const expand = (rank) =>
        rank
            .split('')
            .flatMap((c) => (/\d/.test(c) ? Array(Number(c)).fill('') : [c]));

    const first = expand(ranks[7] ?? '');
    const eighth = expand(ranks[0] ?? '');

    let rights = '';
    if (first[4] === 'K') {
        if (first[7] === 'R') rights += 'K';
        if (first[0] === 'R') rights += 'Q';
    }
    if (eighth[4] === 'k') {
        if (eighth[7] === 'r') rights += 'k';
        if (eighth[0] === 'r') rights += 'q';
    }

    return rights || '-';
}

/**
 * Progressive-enhancement rich editor for posts and club pages.
 *
 * The server renders a plain <textarea name="body"> containing Markdown. When
 * JavaScript boots, this module mounts a Word-style visual TipTap editor in
 * front of it and keeps the hidden textarea synchronised as clean Markdown.
 * Power users can toggle back to raw Markdown at any time.
 */
function mountSingleEditor(root) {
    const textarea = root.querySelector('[data-body-input]');
    const visualHost = root.querySelector('[data-editor-surface]');
    const visualPane = root.querySelector('[data-editor-visual-pane]');
    const markdownPane = root.querySelector('[data-editor-markdown-pane]');
    const toolbar = root.querySelector('[data-editor-toolbar]');
    const formatControls = root.querySelector('[data-editor-format-controls]');
    const statusEl = root.querySelector('[data-editor-status]');
    const visualHint = root.querySelector('[data-editor-visual-hint]');
    const markdownHint = root.querySelector('[data-editor-markdown-hint]');
    const imageFileInput = root.querySelector('[data-editor-image-file]');
    const tableBar = root.querySelector('[data-editor-table-bar]');

    // Inline link popover elements
    const linkBar = root.querySelector('[data-editor-link-bar]');
    const linkUrlInput = root.querySelector('[data-editor-link-url]');
    const linkTextWrap = root.querySelector('[data-editor-link-text-wrap]');
    const linkTextInput = root.querySelector('[data-editor-link-text]');
    const linkApplyBtn = root.querySelector('[data-editor-link-apply]');
    const linkRemoveBtn = root.querySelector('[data-editor-link-remove]');
    const linkCancelBtn = root.querySelector('[data-editor-link-cancel]');

    // Chess board modal elements
    const fenModal = root.querySelector('[data-editor-fen-modal]');
    const fenBoardEl = fenModal?.querySelector('[data-modal-fen-board]');
    const fenInput = fenModal?.querySelector('[data-modal-fen-input]');
    const fenFeedback = fenModal?.querySelector('[data-modal-fen-feedback]');
    const fenCaptionInput = fenModal?.querySelector('[data-modal-fen-caption]');
    const fenSolutionInput = fenModal?.querySelector('[data-modal-fen-solution]');
    const fenTurnInputs = fenModal?.querySelectorAll('[data-modal-fen-turn]') ?? [];
    const fenOrientationInputs = fenModal?.querySelectorAll('[data-modal-fen-orientation]') ?? [];
    const fenSaveBtn = fenModal?.querySelector('[data-modal-fen-save]');
    const fenCancelBtns = fenModal?.querySelectorAll('[data-modal-fen-cancel]') ?? [];

    if (!textarea || !visualHost || !visualPane || !markdownPane) {
        return;
    }

    let mode = 'visual';
    let fenEditTarget = null; // { pos, nodeSize } when editing an existing ```fen block
    let modalBoard = null;
    const modalChess = new Chess();

    const setStatus = (text, isError = false) => {
        if (!statusEl) return;
        statusEl.textContent = text;
        statusEl.classList.toggle('text-red-600', isError);
        statusEl.classList.toggle('text-stone-500', !isError);
    };

    const syncToTextarea = () => {
        if (!editor) return;
        textarea.value = cleanMarkdown(editor.getMarkdown());
    };

    /* -------------------------------------------------------------------- */
    /* Chess board modal                                                    */
    /* -------------------------------------------------------------------- */

    const reportModalFen = (fen) => {
        if (!fenFeedback) return;
        if (!fen) {
            fenFeedback.textContent = 'Paste a FEN or drag pieces on the board.';
            fenFeedback.dataset.state = 'neutral';
            if (fenSaveBtn) fenSaveBtn.disabled = true;
            return;
        }
        try {
            modalChess.load(fen);
            const turn = modalChess.turn() === 'b' ? 'Black' : 'White';
            fenFeedback.textContent = `Valid position — ${turn} to move.`;
            fenFeedback.dataset.state = 'ok';
            if (fenSaveBtn) fenSaveBtn.disabled = false;
        } catch (error) {
            fenFeedback.textContent =
                error instanceof Error ? `Check FEN: ${error.message}` : 'Invalid FEN.';
            fenFeedback.dataset.state = 'error';
            if (fenSaveBtn) fenSaveBtn.disabled = true;
        }
    };

    const ensureModalBoard = () => {
        if (modalBoard || !fenBoardEl) return;
        modalBoard = Chessground(fenBoardEl, {
            fen: START_FEN,
            orientation: 'white',
            coordinates: true,
            movable: { free: true, color: 'both', showDests: false },
            draggable: { enabled: true, deleteOnDropOff: true },
            selectable: { enabled: true },
            highlight: { lastMove: false },
            animation: { enabled: false },
            drawable: { enabled: false, visible: false },
            events: {
                change: () => {
                    if (!fenInput || !modalBoard) return;
                    const placement = modalBoard.getFen();
                    const turn =
                        fenModal.querySelector('[data-modal-fen-turn]:checked')?.value || 'w';
                    const castling = deriveCastling(placement);
                    fenInput.value = `${placement} ${turn} ${castling} - 0 1`;
                    reportModalFen(fenInput.value);
                },
            },
        });
    };

    const syncModalBoardFromInput = () => {
        if (!fenInput) return;
        const val = fenInput.value.trim();
        if (modalBoard && val) {
            modalBoard.set({ fen: val.split(/\s+/)[0] });
            const turn = val.split(/\s+/)[1];
            if (turn === 'w' || turn === 'b') {
                fenTurnInputs.forEach((input) => {
                    input.checked = input.value === turn;
                });
            }
        }
        reportModalFen(val);
    };

    const openFenModal = (existingNode = null, getPos = null) => {
        if (!fenModal) return;

        if (existingNode && typeof getPos === 'function') {
            const pos = getPos();
            fenEditTarget = typeof pos === 'number' ? { pos, nodeSize: existingNode.nodeSize } : null;
        } else {
            fenEditTarget = null;
        }

        const parsed = existingNode
            ? parseFenBlock(existingNode.textContent)
            : { fen: START_FEN, caption: '', orientation: 'white', solution: '' };

        if (fenInput) fenInput.value = parsed.fen || START_FEN;
        if (fenCaptionInput) fenCaptionInput.value = parsed.caption || '';
        if (fenSolutionInput) fenSolutionInput.value = parsed.solution || '';

        const turn = (parsed.fen || START_FEN).split(/\s+/)[1] === 'b' ? 'b' : 'w';
        fenTurnInputs.forEach((input) => {
            input.checked = input.value === turn;
        });

        const orientation = parsed.orientation === 'black' ? 'black' : 'white';
        fenOrientationInputs.forEach((input) => {
            input.checked = input.value === orientation;
        });

        const modalTitle = fenModal.querySelector('[data-modal-fen-title]');
        if (modalTitle) {
            modalTitle.textContent = fenEditTarget ? 'Edit chess board' : 'Insert chess board';
        }
        if (fenSaveBtn) {
            fenSaveBtn.textContent = fenEditTarget ? 'Update board' : 'Insert board';
        }

        fenModal.classList.remove('hidden');
        ensureModalBoard();
        if (modalBoard) {
            modalBoard.set({
                fen: (parsed.fen || START_FEN).split(/\s+/)[0],
                orientation,
            });
        }
        reportModalFen(fenInput?.value.trim() ?? '');
        fenInput?.focus();
    };

    const closeFenModal = () => {
        fenModal?.classList.add('hidden');
        fenEditTarget = null;
    };

    if (fenModal) {
        fenInput?.addEventListener('input', syncModalBoardFromInput);

        fenTurnInputs.forEach((input) =>
            input.addEventListener('change', () => {
                if (!fenInput || !modalBoard) return;
                const placement = modalBoard.getFen();
                const turn =
                    fenModal.querySelector('[data-modal-fen-turn]:checked')?.value || 'w';
                fenInput.value = `${placement} ${turn} ${deriveCastling(placement)} - 0 1`;
                reportModalFen(fenInput.value);
            })
        );

        fenOrientationInputs.forEach((input) =>
            input.addEventListener('change', () => {
                if (!input.checked || !modalBoard) return;
                modalBoard.set({ orientation: input.value === 'black' ? 'black' : 'white' });
            })
        );

        fenModal.querySelectorAll('[data-modal-fen-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!fenInput) return;
                fenInput.value = btn.dataset.modalFenPreset === 'empty' ? EMPTY_FEN : START_FEN;
                syncModalBoardFromInput();
            });
        });

        fenModal.querySelector('[data-modal-fen-flip]')?.addEventListener('click', () => {
            if (!modalBoard) return;
            modalBoard.toggleOrientation();
        });

        fenCancelBtns.forEach((btn) => btn.addEventListener('click', closeFenModal));

        fenModal.addEventListener('click', (event) => {
            if (event.target === fenModal) closeFenModal();
        });

        fenSaveBtn?.addEventListener('click', () => {
            const fen = fenInput?.value.trim() ?? '';
            if (!fen) return;

            const blockBody = formatFenBlock({
                fen,
                caption: fenCaptionInput?.value ?? '',
                orientation:
                    fenModal.querySelector('[data-modal-fen-orientation]:checked')?.value ||
                    'white',
                solution: fenSolutionInput?.value ?? '',
            });

            if (mode === 'markdown') {
                insertTextAtCursor(textarea, asMarkdownBlock(textarea, `\`\`\`fen\n${blockBody}\n\`\`\``));
                closeFenModal();
                return;
            }

            const nodeSpec = {
                type: 'codeBlock',
                attrs: { language: 'fen' },
                content: [{ type: 'text', text: blockBody }],
            };

            if (fenEditTarget) {
                editor
                    .chain()
                    .focus()
                    .insertContentAt(
                        {
                            from: fenEditTarget.pos,
                            to: fenEditTarget.pos + fenEditTarget.nodeSize,
                        },
                        nodeSpec
                    )
                    .run();
            } else {
                editor
                    .chain()
                    .focus()
                    .insertContent([nodeSpec, { type: 'paragraph' }])
                    .run();
            }

            syncToTextarea();
            closeFenModal();
        });
    }

    /* -------------------------------------------------------------------- */
    /* Photo uploads (toolbar, drag-and-drop, clipboard paste)              */
    /* -------------------------------------------------------------------- */

    const uploadAndInsert = async (files) => {
        const images = onlyImages(files);
        if (images.length === 0) return;

        let done = 0;

        for (const image of images) {
            setStatus(
                images.length > 1
                    ? `Uploading ${done + 1} of ${images.length}…`
                    : 'Uploading photograph…'
            );

            try {
                const media = await uploadImage(image, describeFile(image));

                if (mode === 'visual') {
                    editor
                        .chain()
                        .focus()
                        .setImage({
                            src: media.url,
                            alt: media.alt_text ?? describeFile(image),
                        })
                        .run();
                    syncToTextarea();
                } else {
                    insertTextAtCursor(textarea, asMarkdownBlock(textarea, media.markdown));
                }

                done += 1;
            } catch (error) {
                setStatus(error instanceof Error ? error.message : 'Upload failed.', true);
                return;
            }
        }

        setStatus(done === 1 ? 'Photograph added.' : `${done} photographs added.`);
    };

    /* -------------------------------------------------------------------- */
    /* TipTap Editor initialisation                                         */
    /* -------------------------------------------------------------------- */

    const placeholder =
        root.dataset.editorPlaceholder || 'Start writing here…';

    const editor = new Editor({
        element: visualHost,
        extensions: [
            StarterKit.configure({
                codeBlock: false,
                heading: { levels: [2, 3, 4] },
                link: {
                    openOnClick: false,
                    autolink: true,
                    defaultProtocol: 'https',
                    HTMLAttributes: {
                        rel: 'noopener noreferrer',
                    },
                },
            }),
            FenCodeBlock.configure({
                onEditFen: (node, getPos) => openFenModal(node, getPos),
            }),
            Image.configure({
                inline: false,
                allowBase64: false,
            }),
            TableKit.configure({
                table: {
                    resizable: false,
                },
            }),
            Placeholder.configure({
                placeholder,
            }),
            Markdown.configure({
                markedOptions: {
                    gfm: true,
                    breaks: false,
                },
            }),
        ],
        content: textarea.value,
        contentType: 'markdown',
        editorProps: {
            attributes: {
                class: 'rich-editor__prose prose-club focus:outline-none',
                'aria-label': root.dataset.editorLabel || 'Post content',
            },
            handleDrop: (_view, event) => {
                const images = onlyImages(event.dataTransfer?.files);
                if (images.length === 0) return false;
                event.preventDefault();
                uploadAndInsert(images);
                return true;
            },
            handlePaste: (_view, event) => {
                const items = Array.from(event.clipboardData?.items ?? []);
                const images = items
                    .filter((item) => item.kind === 'file' && item.type.startsWith('image/'))
                    .map((item) => item.getAsFile())
                    .filter(Boolean);

                if (images.length === 0) return false;
                event.preventDefault();
                uploadAndInsert(images);
                return true;
            },
        },
        onUpdate: () => {
            syncToTextarea();
            refreshToolbar();
        },
        onSelectionUpdate: () => {
            refreshToolbar();
        },
        onTransaction: () => {
            refreshToolbar();
        },
    });

    /* -------------------------------------------------------------------- */
    /* Inline link popover                                                  */
    /* -------------------------------------------------------------------- */

    const closeLinkBar = () => {
        linkBar?.classList.add('hidden');
    };

    const openLinkBar = () => {
        if (!linkBar || !linkUrlInput) return;

        const isLink = editor.isActive('link');
        const currentHref = isLink ? editor.getAttributes('link').href ?? '' : '';
        const { from, to } = editor.state.selection;
        const hasSelection = to > from;

        linkUrlInput.value = currentHref;
        if (linkTextInput) linkTextInput.value = '';
        linkTextWrap?.classList.toggle('hidden', hasSelection || isLink);
        linkRemoveBtn?.classList.toggle('hidden', !isLink);

        linkBar.classList.remove('hidden');
        linkUrlInput.focus();
        linkUrlInput.select();
    };

    const applyLink = () => {
        const href = normaliseUrl(linkUrlInput?.value ?? '');
        if (!href) {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            closeLinkBar();
            return;
        }

        const { from, to } = editor.state.selection;
        const hasSelection = to > from;
        const isLink = editor.isActive('link');

        if (!hasSelection && !isLink) {
            const label = (linkTextInput?.value ?? '').trim() || href;
            editor
                .chain()
                .focus()
                .insertContent({
                    type: 'text',
                    text: label,
                    marks: [{ type: 'link', attrs: { href } }],
                })
                .run();
        } else {
            editor.chain().focus().extendMarkRange('link').setLink({ href }).run();
        }

        syncToTextarea();
        closeLinkBar();
    };

    linkApplyBtn?.addEventListener('click', applyLink);
    linkCancelBtn?.addEventListener('click', () => {
        closeLinkBar();
        editor.commands.focus();
    });
    linkRemoveBtn?.addEventListener('click', () => {
        editor.chain().focus().extendMarkRange('link').unsetLink().run();
        syncToTextarea();
        closeLinkBar();
    });

    [linkUrlInput, linkTextInput].forEach((input) => {
        input?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                applyLink();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                closeLinkBar();
                editor.commands.focus();
            }
        });
    });

    /* -------------------------------------------------------------------- */
    /* Toolbar commands & active states                                     */
    /* -------------------------------------------------------------------- */

    const actions = {
        h2: () => editor.chain().focus().toggleHeading({ level: 2 }).run(),
        h3: () => editor.chain().focus().toggleHeading({ level: 3 }).run(),
        bold: () => editor.chain().focus().toggleBold().run(),
        italic: () => editor.chain().focus().toggleItalic().run(),
        bulletList: () => editor.chain().focus().toggleBulletList().run(),
        orderedList: () => editor.chain().focus().toggleOrderedList().run(),
        blockquote: () => editor.chain().focus().toggleBlockquote().run(),
        hr: () => editor.chain().focus().setHorizontalRule().run(),
        link: () => {
            if (linkBar && !linkBar.classList.contains('hidden')) {
                closeLinkBar();
            } else {
                openLinkBar();
            }
        },
        board: () => openFenModal(),
        table: () =>
            editor
                .chain()
                .focus()
                .insertTable({ rows: 3, cols: 2, withHeaderRow: true })
                .run(),
        addRowAfter: () => editor.chain().focus().addRowAfter().run(),
        deleteRow: () => editor.chain().focus().deleteRow().run(),
        addColumnAfter: () => editor.chain().focus().addColumnAfter().run(),
        deleteColumn: () => editor.chain().focus().deleteColumn().run(),
        deleteTable: () => editor.chain().focus().deleteTable().run(),
        undo: () => editor.chain().focus().undo().run(),
        redo: () => editor.chain().focus().redo().run(),
    };

    const activeChecks = {
        h2: () => editor.isActive('heading', { level: 2 }),
        h3: () => editor.isActive('heading', { level: 3 }),
        bold: () => editor.isActive('bold'),
        italic: () => editor.isActive('italic'),
        bulletList: () => editor.isActive('bulletList'),
        orderedList: () => editor.isActive('orderedList'),
        blockquote: () => editor.isActive('blockquote'),
        link: () => editor.isActive('link'),
        table: () => editor.isActive('table'),
    };

    function refreshToolbar() {
        root.querySelectorAll('[data-editor-cmd]').forEach((btn) => {
            const cmd = btn.dataset.editorCmd;
            if (cmd in activeChecks) {
                const active = activeChecks[cmd]();
                btn.dataset.active = active ? 'true' : 'false';
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            }
            if (cmd === 'undo') {
                btn.disabled = !editor.can().undo();
            }
            if (cmd === 'redo') {
                btn.disabled = !editor.can().redo();
            }
        });

        if (tableBar) {
            tableBar.classList.toggle('hidden', mode !== 'visual' || !editor.isActive('table'));
        }
    }

    root.querySelectorAll('[data-editor-cmd]').forEach((btn) => {
        // Keep ProseMirror's focus and selection intact when clicking toolbar buttons.
        btn.addEventListener('mousedown', (event) => {
            event.preventDefault();
        });

        btn.addEventListener('click', () => {
            const cmd = btn.dataset.editorCmd;
            if (cmd && actions[cmd]) {
                actions[cmd]();
                refreshToolbar();
            }
        });
    });

    /* -------------------------------------------------------------------- */
    /* Visual <-> Markdown mode switch                                      */
    /* -------------------------------------------------------------------- */

    const setMode = (nextMode) => {
        if (nextMode === mode) return;

        closeLinkBar();

        if (nextMode === 'markdown') {
            syncToTextarea();
            mode = 'markdown';
            visualPane.classList.add('hidden');
            markdownPane.classList.remove('hidden');
            formatControls?.classList.add('hidden');
            tableBar?.classList.add('hidden');
            visualHint?.classList.add('hidden');
            markdownHint?.classList.remove('hidden');
            textarea.focus();
        } else {
            editor.commands.setContent(textarea.value, { contentType: 'markdown' });
            mode = 'visual';
            markdownPane.classList.add('hidden');
            visualPane.classList.remove('hidden');
            formatControls?.classList.remove('hidden');
            visualHint?.classList.remove('hidden');
            markdownHint?.classList.add('hidden');
            refreshToolbar();
            editor.commands.focus();
        }

        root.querySelectorAll('[data-editor-mode]').forEach((btn) => {
            const active = btn.dataset.editorMode === mode;
            btn.dataset.active = active ? 'true' : 'false';
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    root.querySelectorAll('[data-editor-mode]').forEach((btn) => {
        btn.addEventListener('click', () => {
            setMode(btn.dataset.editorMode === 'markdown' ? 'markdown' : 'visual');
        });
    });

    /* -------------------------------------------------------------------- */
    /* File input + Markdown-mode drag/drop & paste                         */
    /* -------------------------------------------------------------------- */

    imageFileInput?.addEventListener('change', async () => {
        await uploadAndInsert(imageFileInput.files);
        imageFileInput.value = '';
    });

    ['dragenter', 'dragover'].forEach((eventName) => {
        textarea.addEventListener(eventName, (event) => {
            if (!Array.from(event.dataTransfer?.types ?? []).includes('Files')) return;
            event.preventDefault();
            textarea.classList.add('ring-2', 'ring-club-500');
        });
    });

    ['dragleave', 'dragend', 'drop'].forEach((eventName) => {
        textarea.addEventListener(eventName, () => {
            textarea.classList.remove('ring-2', 'ring-club-500');
        });
    });

    textarea.addEventListener('drop', async (event) => {
        const images = onlyImages(event.dataTransfer?.files);
        if (images.length === 0) return;
        event.preventDefault();
        await uploadAndInsert(images);
    });

    textarea.addEventListener('paste', async (event) => {
        const images = Array.from(event.clipboardData?.items ?? [])
            .filter((item) => item.kind === 'file' && item.type.startsWith('image/'))
            .map((item) => item.getAsFile())
            .filter(Boolean);
        if (images.length === 0) return;
        event.preventDefault();
        await uploadAndInsert(images);
    });

    /* -------------------------------------------------------------------- */
    /* Form submit guarantee + initial UI activation                        */
    /* -------------------------------------------------------------------- */

    const form = root.closest('form');
    form?.addEventListener('submit', () => {
        if (mode === 'visual') {
            syncToTextarea();
        }
    });

    // Activate visual mode progressively once TipTap has mounted cleanly.
    toolbar?.classList.remove('hidden');
    visualPane.classList.remove('hidden');
    markdownPane.classList.add('hidden');
    visualHint?.classList.remove('hidden');
    markdownHint?.classList.add('hidden');
    refreshToolbar();
}

export function mountRichEditors(scope = document) {
    scope.querySelectorAll('[data-rich-editor]').forEach((root) => {
        if (root.dataset.richEditorMounted === 'true') return;
        root.dataset.richEditorMounted = 'true';
        mountSingleEditor(root);
    });
}
