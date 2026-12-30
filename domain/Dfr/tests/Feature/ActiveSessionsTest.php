<?php

declare(strict_types=1);

use Domain\Dfr\Actions\ListActiveSessionsInClaudeApp;
use Domain\Dfr\Data\ActiveSession;
use Domain\Dfr\Enums\SessionMark;
use Domain\Dfr\Livewire\ThingList;
use Domain\Dfr\ValueObjects\FactsRoot;
use Domain\Dfr\ValueObjects\ThingsRoot;
use Livewire\Livewire;

beforeEach(function () {
    // The session files compare times, so the clock must not move between two files.
    $this->freezeTime();
    $this->app->instance(ThingsRoot::class, new ThingsRoot("$this->home/.dfr/things"));
    $this->app->instance(FactsRoot::class, new FactsRoot("$this->home/.dfr/facts"));
});

/**
 * Writes a session file of the Claude desktop app. By default the person sent a message 10 minutes ago
 * and stayed in the session, and the turn ended 5 minutes ago.
 */
function writeAppSession(string $home, string $name, array $data = []): void
{
    @mkdir("$home/claude-code-sessions/account/org", 0777, true);
    file_put_contents("$home/claude-code-sessions/account/org/local_$name.json", json_encode([
        'sessionId' => "local_$name",
        'cliSessionId' => "cli-$name",
        'originCwd' => '/Users/me/shop',
        'title' => $name,
        'isArchived' => false,
        'lastFocusedAt' => minutesAgo(11),
        'latestUserFrameAt' => minutesAgo(10),
        'lastTurnEdgeAt' => minutesAgo(5),
        'lastActivityAt' => minutesAgo(5),
        ...$data,
    ]));
}

function minutesAgo(int $minutes): int
{
    return now()->subMinutes($minutes)->getTimestampMs();
}

/** @return array<string, ActiveSession> The sessions by title, in their order. */
function activeSessions(string $home): array
{
    return array_column((new ListActiveSessionsInClaudeApp("$home/claude-code-sessions"))(), null, 'title');
}

it('lists the sessions of the last 7 days that are not archived, the last updated first', function () {
    writeAppSession($this->home, 'older', ['lastActivityAt' => minutesAgo(60)]);
    writeAppSession($this->home, 'newest', ['lastActivityAt' => minutesAgo(1)]);
    writeAppSession($this->home, 'archived', ['isArchived' => true]);
    writeAppSession($this->home, 'too-old', ['lastActivityAt' => minutesAgo(8 * 24 * 60)]);
    file_put_contents("$this->home/claude-code-sessions/account/org/local_broken.json", '{"sessionId":');

    expect(array_keys(activeSessions($this->home)))->toBe(['newest', 'older']);
});

it('marks a session that waits for a decision and gives the question', function () {
    writeAppSession($this->home, 'waits', ['postTurnSummary' => ['needs_action' => 'Shall I push?']]);
    writeAppSession($this->home, 'done', ['postTurnSummary' => ['needs_action' => '']]);

    $sessions = activeSessions($this->home);

    expect($sessions['waits']->mark)->toBe(SessionMark::Decision)
        ->and($sessions['waits']->question)->toBe('Shall I push?')
        ->and($sessions['done']->mark)->toBe(SessionMark::None)
        ->and($sessions['done']->question)->toBeNull();
});

it('drops the question when the person answered it or a turn runs', function () {
    $question = ['postTurnSummary' => ['needs_action' => 'Shall I push?']];
    writeAppSession($this->home, 'answered', [...$question, 'latestUserFrameAt' => minutesAgo(2)]);
    writeAppSession($this->home, 'running', [...$question, 'turnOpenAt' => minutesAgo(2)]);

    $sessions = activeSessions($this->home);

    expect($sessions['answered']->mark)->toBe(SessionMark::None)
        ->and($sessions['running']->mark)->toBe(SessionMark::Running)
        ->and($sessions['running']->question)->toBeNull();
});

it('marks a session as unread when the person went to another session before the turn ended', function () {
    writeAppSession($this->home, 'left', ['lastFocusedAt' => minutesAgo(11), 'lastTurnEdgeAt' => minutesAgo(5)]);
    writeAppSession($this->home, 'other', ['lastFocusedAt' => minutesAgo(8), 'lastTurnEdgeAt' => minutesAgo(7)]);

    $sessions = activeSessions($this->home);

    // The person stayed in "other" until its turn ended, so its result is read.
    expect($sessions['left']->mark)->toBe(SessionMark::Unread)
        ->and($sessions['other']->mark)->toBe(SessionMark::None);
});

it('opens the thing of an active session, or the app when the session has no thing', function () {
    $id = $this->init('Gift cards');
    @mkdir("$this->home/.dfr/things/.sessions", 0777, true);
    file_put_contents("$this->home/.dfr/things/.sessions/cli-waits.json", json_encode(['thing' => $id]));
    writeAppSession($this->home, 'waits', ['postTurnSummary' => ['needs_action' => 'Shall I <push>?']]);
    writeAppSession($this->home, 'no-thing', ['lastActivityAt' => minutesAgo(30)]);

    $response = $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(["/things/$id\"", 'Needs a decision', 'waits', 'shop', 'Shall I &lt;push&gt;?', 'claude://code/continue?session=local_waits', 'Open in app', 'claude://code/continue?session=local_no-thing', 'no-thing'], false);

    // Livewire puts comments around an @if. A comment inside a tag ends the tag too early, and the attributes show as text.
    expect($response->getContent())->not->toMatch('/<a\s[^>]*<!--/');
});

it('switches between the active sessions and the projects, and keeps the choice', function () {
    $this->init('Gift cards');
    writeAppSession($this->home, 'my-session');

    Livewire::test(ThingList::class)
        ->assertSee('my-session')
        ->assertDontSee('All projects')
        ->call('showMode', 'projects')
        ->assertSee('All projects')
        ->assertDontSee('my-session');

    Livewire::test(ThingList::class)
        ->assertSee('All projects')
        ->call('showMode', 'active')
        ->assertSee('my-session');
});

it('says so when there are no active sessions', function () {
    Livewire::test(ThingList::class)->assertSee('No session was active in the last 7 days.');
});

it('shows the state of each active session as a named grid of 9 LEDs', function () {
    writeAppSession($this->home, 'waits', ['lastActivityAt' => minutesAgo(1), 'postTurnSummary' => ['needs_action' => 'Shall I push?']]);
    writeAppSession($this->home, 'left', ['lastActivityAt' => minutesAgo(2), 'lastFocusedAt' => minutesAgo(11), 'lastTurnEdgeAt' => minutesAgo(5)]);
    writeAppSession($this->home, 'works', ['lastActivityAt' => minutesAgo(3), 'lastFocusedAt' => minutesAgo(8), 'turnOpenAt' => minutesAgo(3)]);
    writeAppSession($this->home, 'rests', ['lastActivityAt' => minutesAgo(4), 'lastFocusedAt' => minutesAgo(7), 'lastTurnEdgeAt' => minutesAgo(6)]);

    $html = $this->get('/')->assertOk()->getContent();
    preg_match_all('~<span role="img" aria-label="([^"]+)" title="[^"]+" class="dfr-leds dfr-leds-(\w+)">((?:<i></i>)+)</span>~', $html, $marks);

    expect($marks[1])->toBe(['Needs a decision', 'Unread', 'Running', 'Idle'])
        ->and($marks[2])->toBe(['decision', 'unread', 'running', 'idle'])
        ->and(array_unique($marks[3]))->toBe([str_repeat('<i></i>', 9)]);
});
