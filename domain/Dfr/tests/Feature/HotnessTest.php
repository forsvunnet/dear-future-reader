<?php

declare(strict_types=1);

use Domain\Dfr\Actions\ReadThing;
use Domain\Dfr\Actions\ThingHeat;
use Domain\Dfr\Actions\ThingStars;
use Domain\Dfr\Data\Thing;
use Domain\Dfr\Livewire\ThingList;
use Domain\Dfr\ValueObjects\ThingsRoot;
use Livewire\Livewire;

beforeEach(function () {
    // The sidebar starts in the Active mode. These tests are about the things.
    $this->withSession(['dfr.mode' => 'projects']);
    $this->app->instance(ThingsRoot::class, new ThingsRoot("$this->home/.dfr/things"));
    $this->travelTo('2026-11-24 12:00:00 UTC');
});

/**
 * Makes a thing with a command log.
 *
 * @param  list<array{string, string, string}>  $log  The time, the session and the command of each line.
 */
function thingWithLog(string $id, array $log): Thing
{
    $folder = app(ThingsRoot::class)->folder($id);
    mkdir($folder, 0777, true);
    file_put_contents("$folder/.thing.json", json_encode(['name' => "Thing $id", 'files' => []]));

    foreach ($log as [$time, $session, $command]) {
        file_put_contents("$folder/.log.jsonl", json_encode(compact('time', 'session', 'command') + ['arguments' => [], 'exitCode' => 0])."\n", FILE_APPEND);
    }

    return app(ReadThing::class)($id);
}

it('adds the work, the session and the active session', function () {
    $thing = thingWithLog('aaa', [['2026-11-24T12:00:00Z', 's1', 'write']]);

    // log2(1 + 1) + 1 session + 2 for the active session.
    expect(app(ThingHeat::class)($thing))->toEqualWithDelta(4.0, 0.0001);
});

it('goes cold with time', function () {
    $thing = thingWithLog('aaa', [['2026-11-23T12:00:00Z', 's1', 'write']]);

    // The work halved four times, the session halved once and is not active.
    expect(app(ThingHeat::class)($thing))->toEqualWithDelta(log(1 + 1 / 16, 2) + 0.5, 0.0001);
});

it('counts a read less than a write, and does not count web as a session', function () {
    $thing = thingWithLog('aaa', [['2026-11-24T12:00:00Z', 'web', 'read']]);

    expect(app(ThingHeat::class)($thing))->toEqualWithDelta(log(1.2, 2), 0.0001);
});

it('counts the size of the Markdown files less when the thing is old', function () {
    $thing = thingWithLog('aaa', [['2026-11-23T12:00:00Z', 'web', 'write']]);
    file_put_contents("$thing->folder/plan.md", str_repeat('a', 1024));
    file_put_contents("$thing->folder/data.csv", str_repeat('a', 4096));
    $withFiles = new Thing($thing->id, $thing->folder, $thing->name, null, null, [], [], ['plan.md', 'data.csv', 'gone.md'], []);

    // The size is log2(1 + 1 file) + log2(1 + 1 KB), which is 2. It is halved once.
    expect(app(ThingHeat::class)($withFiles) - app(ThingHeat::class)($thing))->toEqualWithDelta(0.25 * 2 * 0.5, 0.0001);
});

it('gives the hottest thing 4 stars and the others a share of it', function () {
    $hot = thingWithLog('aaa', [['2026-11-24T12:00:00Z', 's1', 'write']]);
    $warm = thingWithLog('bbb', [['2026-11-24T12:00:00Z', 'web', 'write']]);
    $new = thingWithLog('ccc', []);

    expect(app(ThingStars::class)([$hot, $warm, $new]))->toEqualWithDelta(['aaa' => 4.0, 'bbb' => 1.0, 'ccc' => 0.0], 0.0001);
});

it('gives no stars when no thing has heat', function () {
    expect(app(ThingStars::class)([thingWithLog('aaa', [])]))->toBe(['aaa' => 0.0])
        ->and(app(ThingStars::class)([]))->toBe([]);
});

it('shows the stars on the cards, and changes them on the poll', function () {
    thingWithLog('aaa', [['2026-11-24T12:00:00Z', 's1', 'write']]);
    thingWithLog('bbb', [['2026-11-24T12:00:00Z', 'web', 'write']]);

    $list = Livewire::test(ThingList::class)
        ->call('selectProject', null)
        ->assertSee(['aria-label="4.0 of 4 stars"', 'width: 100.000%', 'aria-label="1.0 of 4 stars"', 'width: 25.000%'], false);

    thingWithLog('ddd', [['2026-11-24T12:00:00Z', 's1', 'write'], ['2026-11-24T12:00:00Z', 's2', 'write']]);

    $list->call('$refresh')->assertSee('aria-label="4.0 of 4 stars"', false)->assertDontSee('width: 25.000%', false);
});
