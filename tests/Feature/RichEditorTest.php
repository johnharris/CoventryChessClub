<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Support\Markdown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function createEditorMember(string $role = User::ROLE_MEMBER): User
{
    return User::create([
        'name' => $role === User::ROLE_ADMIN ? 'Club Admin' : 'Club Author',
        'email' => $role.'-editor@test.local',
        'password' => Hash::make('secret1234'),
        'role' => $role,
        'is_active' => true,
    ]);
}

it('renders the visual rich-text editor toolbar and progressive textarea on the post create form', function () {
    $member = createEditorMember();

    $this->actingAs($member)
        ->get(route('members.posts.create'))
        ->assertOk()
        ->assertSee('data-rich-editor', false)
        ->assertSee('data-editor-toolbar', false)
        ->assertSee('data-editor-cmd="h2"', false)
        ->assertSee('data-editor-cmd="bold"', false)
        ->assertSee('data-editor-cmd="bulletList"', false)
        ->assertSee('data-editor-cmd="link"', false)
        ->assertSee('data-editor-cmd="board"', false)
        ->assertSee('data-editor-cmd="notation"', false)
        ->assertSee('data-editor-cmd="table"', false)
        ->assertSee('data-editor-notation-bar', false)
        ->assertSee('data-notation-symbol="♘"', false)
        ->assertSee('data-notation-pgn-input', false)
        ->assertSee('data-editor-mode="visual"', false)
        ->assertSee('data-editor-mode="markdown"', false)
        ->assertSee('data-body-input', false);
});

it('loads existing post Markdown into the rich-text editor on the edit page', function () {
    $member = createEditorMember();

    $post = Post::create([
        'user_id' => $member->id,
        'title' => 'Club night recap',
        'slug' => 'club-night-recap',
        'type' => Post::TYPE_GENERAL,
        'body' => "## Results\n\n**Board 1** ended in a draw.",
        'is_published' => false,
    ]);

    $this->actingAs($member)
        ->get(route('members.posts.edit', $post))
        ->assertOk()
        ->assertSee('data-rich-editor', false)
        ->assertSee('## Results', false)
        ->assertSee('**Board 1** ended in a draw.', false);
});

it('renders the visual rich-text editor on admin standing page create and edit forms', function () {
    $admin = createEditorMember(User::ROLE_ADMIN);

    $this->actingAs($admin)
        ->get(route('members.pages.create'))
        ->assertOk()
        ->assertSee('data-rich-editor', false)
        ->assertSee('data-editor-cmd="board"', false);

    $page = Page::create([
        'title' => 'Club Rules',
        'slug' => 'club-rules',
        'body' => "## Etiquette\n\nShake hands before and after the game.",
        'is_published' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('members.pages.edit', $page))
        ->assertOk()
        ->assertSee('data-rich-editor', false)
        ->assertSee('Shake hands before and after the game.', false);
});

it('saves and renders visual-editor Markdown including hard line breaks, lists, tables, and inline fen boards while escaping raw HTML', function () {
    $member = createEditorMember();

    $body = implode("\n", [
        '## Rapidplay Summary',
        '',
        'Winners:  ',
        'Open — Magnus Borrisow',
        '',
        '- **First:** Alice',
        '- *Second:* Bob',
        '',
        '| Player | Score |',
        '| ------ | ----- |',
        '| Alice  | 5.0   |',
        '',
        '```fen',
        '8/8/4Q3/4b3/4R3/3pKp2/8/1N1rkr1N w - - 0 1',
        'Caption: Festive puzzle',
        'Orientation: white',
        'Solution: 1. Qa2!',
        '```',
        '',
        '<script>alert("xss")</script>',
    ]);

    $this->actingAs($member)
        ->post(route('members.posts.store'), [
            'type' => Post::TYPE_GENERAL,
            'title' => 'Formatted Rapidplay Report',
            'body' => $body,
            'is_published' => '1',
        ])
        ->assertRedirect();

    $post = Post::where('slug', 'formatted-rapidplay-report')->firstOrFail();

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('<h2>Rapidplay Summary</h2>', false)
        ->assertSee("Winners:<br />\nOpen — Magnus Borrisow", false)
        ->assertSee('<strong>First:</strong> Alice', false)
        ->assertSee('<em>Second:</em> Bob', false)
        ->assertSee('<table>', false)
        ->assertSee('data-fen="8/8/4Q3/4b3/4R3/3pKp2/8/1N1rkr1N w - - 0 1"', false)
        ->assertSee('Festive puzzle', false)
        ->assertSee('1. Qa2!', false)
        ->assertDontSee('<script>alert("xss")</script>', false);

    expect((string) Markdown::toHtml($body))->toContain('&lt;script&gt;');
});

it('renders inline playable ```pgn game blocks inside posts and falls back safely for invalid PGN or HTML', function () {
    $member = createEditorMember();

    $body = implode("\n", [
        '## Match Highlight',
        '',
        'Key moment: **1. e4 e5 2. ♘f3 ♘c6 3. ♗b5!**',
        '',
        '```pgn',
        'Caption: Board 1 — Coventry A vs Leamington',
        'Orientation: black',
        '[White "Alice Smith"]',
        '[Black "Bob Jones"]',
        '[Result "1-0"]',
        '',
        '1. e4 e5 2. Nf3 Nc6 3. Bb5 a6 1-0',
        '```',
        '',
        '```pgn',
        'not a valid pgn at all <script>alert(1)</script>',
        '```',
    ]);

    $this->actingAs($member)
        ->post(route('members.posts.store'), [
            'type' => Post::TYPE_GENERAL,
            'title' => 'Inline PGN Report',
            'body' => $body,
            'is_published' => '1',
        ])
        ->assertRedirect();

    $post = Post::where('slug', 'inline-pgn-report')->firstOrFail();

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('data-game-viewer', false)
        ->assertSee('data-orientation="black"', false)
        ->assertSee('Alice Smith', false)
        ->assertSee('Bob Jones', false)
        ->assertSee('Board 1 — Coventry A vs Leamington', false)
        ->assertSee('viewer-fen-inline-0', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});
