<?php

declare(strict_types=1);

use Domain\Dfr\Livewire\ThingList;
use Domain\Dfr\ValueObjects\FactsRoot;
use Domain\Dfr\ValueObjects\ThingsRoot;
use Livewire\Livewire;

beforeEach(function () {
    // The sidebar starts in the Active mode. These tests are about the things.
    $this->withSession(['dfr.mode' => 'projects']);
    // The dfr script writes to the temporary home folder. The Web UI must read the same folders.
    $this->app->instance(ThingsRoot::class, new ThingsRoot("$this->home/.dfr/things"));
    $this->app->instance(FactsRoot::class, new FactsRoot("$this->home/.dfr/facts"));
});

it('shows a shared fact with its tags and its body as Markdown, with HTML escaped', function () {
    $this->dfr(['fact:write', 'sap', '--tag', 'sap', '--tag', 'outnordic'], "# SAP gift cards\n\nUse **ZSD_GIFT_MON**. <script>x</script>\n");

    $this->get('/facts/sap')
        ->assertOk()
        ->assertSee('SAP gift cards')
        ->assertSee('sap, outnordic')
        ->assertSee('<strong>ZSD_GIFT_MON</strong>', false)
        ->assertDontSee('<script>x</script>', false);
});

it('gives 404 for a fact that does not exist or a name that is not valid', function () {
    $this->get('/facts/nope')->assertNotFound();
    $this->get('/facts/..%2Fthings')->assertNotFound();
});

it('lists all shared facts with links', function () {
    $this->dfr(['fact:write', 'sap', '--tag', 'sap'], "# SAP gift cards\n");

    $this->get('/facts')
        ->assertOk()
        ->assertSee('SAP gift cards')
        ->assertSee(route('dfr.fact', 'sap'));
});

it('shows the tags and the matching facts on the thing page', function () {
    $id = $this->init('Gift cards');
    $this->dfr([$id, 'tag:add', 'sap']);
    $this->dfr(['fact:write', 'sap', '--tag', 'sap'], "# SAP gift cards\n");
    $this->dfr(['fact:write', 'other', '--tag', 'other'], "# Other fact\n");

    $this->get("/things/$id")
        ->assertOk()
        ->assertSee('Shared facts')
        ->assertSee(route('dfr.fact', 'sap'))
        ->assertDontSee('Other fact');
});

it('shows the shared facts that match the search in the sidebar', function () {
    $this->dfr(['fact:write', 'sap', '--tag', 'sap'], "# SAP gift cards\n\nBlock a gift card.\n");

    Livewire::test(ThingList::class)
        ->set('search', 'block gift')
        ->assertSee('SAP gift cards')
        ->assertSee(route('dfr.fact', 'sap'))
        ->assertDontSee('No thing or shared fact contains all the words.');
});
