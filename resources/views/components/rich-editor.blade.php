@props([
    'name' => 'body',
    'id' => 'body',
    'value' => '',
    'rows' => 16,
    'placeholder' => 'Start writing here…',
    'label' => 'Post content',
    'showImageLibrary' => true,
])

<div
    data-rich-editor
    data-editor-placeholder="{{ $placeholder }}"
    data-editor-label="{{ $label }}"
    class="rich-editor overflow-hidden rounded-lg border border-stone-300 bg-white transition-shadow focus-within:border-club-600 focus-within:ring-2 focus-within:ring-club-600/20"
>
    {{-- Toolbar (revealed once JS mounts TipTap; plain textarea stays usable without JS) --}}
    <div data-editor-toolbar class="hidden border-b border-stone-200 bg-stone-50/90 px-2.5 py-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            {{-- Visual formatting controls --}}
            <div data-editor-format-controls class="flex flex-wrap items-center gap-1">
                <div class="flex items-center gap-0.5" role="group" aria-label="Headings">
                    <button type="button" data-editor-cmd="h2" data-active="false"
                            title="Section heading" class="rich-editor__btn">
                        H2
                    </button>
                    <button type="button" data-editor-cmd="h3" data-active="false"
                            title="Sub-heading" class="rich-editor__btn">
                        H3
                    </button>
                </div>

                <span class="rich-editor__divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5" role="group" aria-label="Text style">
                    <button type="button" data-editor-cmd="bold" data-active="false"
                            title="Bold (Ctrl+B)" class="rich-editor__btn font-bold">
                        B
                    </button>
                    <button type="button" data-editor-cmd="italic" data-active="false"
                            title="Italic (Ctrl+I)" class="rich-editor__btn italic">
                        I
                    </button>
                </div>

                <span class="rich-editor__divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5" role="group" aria-label="Lists and quotes">
                    <button type="button" data-editor-cmd="bulletList" data-active="false"
                            title="Bullet list" class="rich-editor__btn">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <circle cx="4" cy="5.5" r="1.5" />
                            <circle cx="4" cy="10" r="1.5" />
                            <circle cx="4" cy="14.5" r="1.5" />
                            <rect x="7.5" y="4.75" width="9.5" height="1.5" rx="0.75" />
                            <rect x="7.5" y="9.25" width="9.5" height="1.5" rx="0.75" />
                            <rect x="7.5" y="13.75" width="9.5" height="1.5" rx="0.75" />
                        </svg>
                        <span class="hidden sm:inline">List</span>
                    </button>
                    <button type="button" data-editor-cmd="orderedList" data-active="false"
                            title="Numbered list" class="rich-editor__btn">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <text x="2" y="7" font-size="6" font-weight="700">1.</text>
                            <text x="2" y="11.8" font-size="6" font-weight="700">2.</text>
                            <text x="2" y="16.6" font-size="6" font-weight="700">3.</text>
                            <rect x="8.5" y="4.75" width="8.5" height="1.5" rx="0.75" />
                            <rect x="8.5" y="9.25" width="8.5" height="1.5" rx="0.75" />
                            <rect x="8.5" y="13.75" width="8.5" height="1.5" rx="0.75" />
                        </svg>
                        <span class="hidden md:inline">1, 2, 3</span>
                    </button>
                    <button type="button" data-editor-cmd="blockquote" data-active="false"
                            title="Quote" class="rich-editor__btn">
                        Quote
                    </button>
                    <button type="button" data-editor-cmd="hr"
                            title="Horizontal divider line" class="rich-editor__btn">
                        Divider
                    </button>
                </div>

                <span class="rich-editor__divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5" role="group" aria-label="Insert">
                    <button type="button" data-editor-cmd="link" data-active="false"
                            title="Add or edit a web link" class="rich-editor__btn">
                        Link
                    </button>
                    <label title="Upload and insert a photograph" class="rich-editor__btn cursor-pointer">
                        <span>Photo</span>
                        <input type="file" multiple accept="image/jpeg,image/png,image/webp,image/gif"
                               class="hidden" data-editor-image-file>
                    </label>
                    <button type="button" data-editor-cmd="board"
                            title="Insert a chess position diagram" class="rich-editor__btn">
                        Chess board
                    </button>
                    <button type="button" data-editor-cmd="table" data-active="false"
                            title="Insert a table" class="rich-editor__btn">
                        Table
                    </button>
                </div>

                <span class="rich-editor__divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5" role="group" aria-label="History">
                    <button type="button" data-editor-cmd="undo"
                            title="Undo (Ctrl+Z)" class="rich-editor__btn">
                        Undo
                    </button>
                    <button type="button" data-editor-cmd="redo"
                            title="Redo (Ctrl+Y)" class="rich-editor__btn">
                        Redo
                    </button>
                </div>
            </div>

            {{-- Visual / Markdown mode switcher --}}
            <div class="inline-flex rounded-md bg-stone-200/80 p-0.5 text-xs font-medium" role="group" aria-label="Editor mode">
                <button type="button" data-editor-mode="visual" data-active="true" aria-pressed="true"
                        class="rich-editor__mode-btn">
                    Visual
                </button>
                <button type="button" data-editor-mode="markdown" data-active="false" aria-pressed="false"
                        class="rich-editor__mode-btn">
                    Markdown
                </button>
            </div>
        </div>

        {{-- Inline link bar --}}
        <div data-editor-link-bar class="rich-editor__bar mt-2 hidden flex-wrap items-end gap-2 rounded-lg border border-stone-200 bg-white p-2.5">
            <div class="min-w-[14rem] flex-1">
                <label class="mb-1 block text-xs font-medium text-stone-600">Web address (URL)</label>
                <input type="url" data-editor-link-url placeholder="https://coventrychessclub.co.uk"
                       class="field-input !py-1.5 text-sm">
            </div>
            <div data-editor-link-text-wrap class="min-w-[10rem] flex-1">
                <label class="mb-1 block text-xs font-medium text-stone-600">Link text</label>
                <input type="text" data-editor-link-text placeholder="e.g. League fixtures"
                       class="field-input !py-1.5 text-sm">
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button" data-editor-link-apply class="btn-primary !px-3 !py-1.5 text-xs">
                    Apply link
                </button>
                <button type="button" data-editor-link-remove class="btn-secondary hidden !px-3 !py-1.5 text-xs text-red-700">
                    Remove
                </button>
                <button type="button" data-editor-link-cancel class="btn-ghost !px-2.5 !py-1.5 text-xs">
                    Cancel
                </button>
            </div>
        </div>

        {{-- Contextual table bar (only visible when cursor is inside a table) --}}
        <div data-editor-table-bar class="rich-editor__bar mt-2 hidden flex-wrap items-center gap-1.5 rounded-lg border border-club-200 bg-club-50/70 px-2.5 py-1.5 text-xs">
            <span class="mr-1 font-semibold text-club-800">Table:</span>
            <button type="button" data-editor-cmd="addRowAfter" class="rich-editor__btn !bg-white">+ Row</button>
            <button type="button" data-editor-cmd="addColumnAfter" class="rich-editor__btn !bg-white">+ Column</button>
            <button type="button" data-editor-cmd="deleteRow" class="rich-editor__btn !bg-white">Remove row</button>
            <button type="button" data-editor-cmd="deleteColumn" class="rich-editor__btn !bg-white">Remove column</button>
            <button type="button" data-editor-cmd="deleteTable" class="rich-editor__btn !bg-white text-red-700 hover:!bg-red-50">Delete table</button>
        </div>
    </div>

    {{-- Visual writing surface --}}
    <div data-editor-visual-pane class="hidden">
        <div data-editor-surface class="min-h-[22rem] px-4 py-4 sm:px-5"></div>
    </div>

    {{-- Underlying Markdown textarea (always submitted with the form; shown in Markdown mode or without JS) --}}
    <div data-editor-markdown-pane>
        <textarea
            id="{{ $id }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            data-body-input
            data-drop-target
            placeholder="{{ $placeholder }}"
            class="block w-full border-0 bg-white px-4 py-3.5 font-mono text-sm text-stone-900 placeholder:text-stone-400 focus:ring-0 focus:outline-none"
        >{{ $value }}</textarea>
    </div>

    {{-- Subtle footer bar with upload status, library link, and concise guidance --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-200 bg-stone-50/70 px-3.5 py-2 text-xs text-stone-500">
        <div>
            <span data-editor-visual-hint class="hidden">
                Press <kbd class="rounded bg-white px-1 py-0.5 font-sans text-[11px] font-medium text-stone-700 ring-1 ring-stone-200">Enter</kbd> for a new paragraph,
                <kbd class="rounded bg-white px-1 py-0.5 font-sans text-[11px] font-medium text-stone-700 ring-1 ring-stone-200">Shift + Enter</kbd> for a single line break.
                You can also drag or paste a photograph straight onto the page.
            </span>
            <span data-editor-markdown-hint>
                Markdown: <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">## Heading</code>,
                <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">**bold**</code>,
                <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">*italic*</code>,
                <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">- list</code>,
                <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">[link](https://…)</code>,
                <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">```fen</code>.
            </span>
        </div>

        <div class="flex items-center gap-3">
            <span data-editor-status aria-live="polite" class="text-xs text-stone-500"></span>
            @if ($showImageLibrary)
                <a href="{{ route('members.media.index') }}" target="_blank" rel="noopener"
                   class="font-medium text-club-700 hover:text-club-900">Image library &rarr;</a>
            @endif
        </div>
    </div>

    {{-- Modal dialog for inserting or editing an inline chess board --}}
    <div data-editor-fen-modal class="rich-editor__modal fixed inset-0 z-50 hidden items-center justify-center bg-stone-950/50 p-4">
        <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-5 shadow-xl ring-1 ring-stone-900/10 sm:p-6">
            <div class="flex items-center justify-between gap-4">
                <h3 data-modal-fen-title class="text-base font-semibold text-stone-900">Insert chess board</h3>
                <button type="button" data-modal-fen-cancel class="btn-ghost !px-2 !py-1 text-xs">Close</button>
            </div>
            <p class="mt-1 text-sm text-stone-600">
                Paste a FEN or drag pieces on the board below. Dragging a piece off the board removes it.
            </p>

            <div class="mt-4 grid gap-5 sm:grid-cols-[minmax(0,15rem)_minmax(0,1fr)]">
                <div>
                    <div data-modal-fen-board class="board-frame"></div>
                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                        <button type="button" data-modal-fen-preset="start" class="btn-secondary !px-2.5 !py-1 text-xs">Start</button>
                        <button type="button" data-modal-fen-preset="empty" class="btn-secondary !px-2.5 !py-1 text-xs">Empty</button>
                        <button type="button" data-modal-fen-flip class="btn-secondary !px-2.5 !py-1 text-xs">Flip</button>
                    </div>
                </div>

                <div class="space-y-3.5">
                    <div>
                        <label class="field-label text-xs">FEN</label>
                        <textarea rows="2" data-modal-fen-input class="field-input font-mono text-xs"></textarea>
                        <p data-modal-fen-feedback data-state="neutral"
                           class="mt-1 text-xs data-[state=error]:font-medium data-[state=error]:text-red-600 data-[state=neutral]:text-stone-500 data-[state=ok]:text-club-700"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <span class="field-label text-xs">Side to move</span>
                            <div class="flex gap-1.5">
                                <label class="flex flex-1 cursor-pointer items-center gap-1.5 rounded-md border border-stone-300 px-2.5 py-1.5 text-xs hover:bg-stone-50">
                                    <input type="radio" name="{{ $id }}_modal_turn" value="w" data-modal-fen-turn checked
                                           class="h-3.5 w-3.5 border-stone-300 text-club-700">
                                    White
                                </label>
                                <label class="flex flex-1 cursor-pointer items-center gap-1.5 rounded-md border border-stone-300 px-2.5 py-1.5 text-xs hover:bg-stone-50">
                                    <input type="radio" name="{{ $id }}_modal_turn" value="b" data-modal-fen-turn
                                           class="h-3.5 w-3.5 border-stone-300 text-club-700">
                                    Black
                                </label>
                            </div>
                        </div>

                        <div>
                            <span class="field-label text-xs">Show board from</span>
                            <div class="flex gap-1.5">
                                <label class="flex flex-1 cursor-pointer items-center gap-1.5 rounded-md border border-stone-300 px-2.5 py-1.5 text-xs hover:bg-stone-50">
                                    <input type="radio" name="{{ $id }}_modal_orientation" value="white" data-modal-fen-orientation checked
                                           class="h-3.5 w-3.5 border-stone-300 text-club-700">
                                    White
                                </label>
                                <label class="flex flex-1 cursor-pointer items-center gap-1.5 rounded-md border border-stone-300 px-2.5 py-1.5 text-xs hover:bg-stone-50">
                                    <input type="radio" name="{{ $id }}_modal_orientation" value="black" data-modal-fen-orientation
                                           class="h-3.5 w-3.5 border-stone-300 text-club-700">
                                    Black
                                </label>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="field-label text-xs">Caption <span class="text-stone-400">(optional)</span></label>
                        <input type="text" data-modal-fen-caption maxlength="180"
                               placeholder="e.g. White to play and mate in two"
                               class="field-input !py-1.5 text-sm">
                    </div>

                    <div>
                        <label class="field-label text-xs">Answer <span class="text-stone-400">(optional)</span></label>
                        <input type="text" data-modal-fen-solution maxlength="255"
                               placeholder="e.g. 1. Qa2!"
                               class="field-input !py-1.5 text-sm">
                    </div>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2 border-t border-stone-200 pt-4">
                <button type="button" data-modal-fen-cancel class="btn-secondary !py-2 text-sm">Cancel</button>
                <button type="button" data-modal-fen-save class="btn-primary !py-2 text-sm">Insert board</button>
            </div>
        </div>
    </div>
</div>
