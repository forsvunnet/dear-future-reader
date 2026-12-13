<?php

declare(strict_types=1);

function factPath(object $test, string $name): string
{
    return "$test->home/.dfr/facts/$name.md";
}

it('writes a fact with its tags in the frontmatter', function () {
    $process = $this->dfr(['fact:write', 'sap-gift-cards', '--tag', 'SAP', '--tag', 'outnordic'], "# SAP gift cards\n\nZSD_GIFT_MON is the monitor.\n");

    expect($process->getExitCode())->toBe(0)
        ->and(file_get_contents(factPath($this, 'sap-gift-cards')))
        ->toBe("---\ntags: [sap, outnordic]\n---\n# SAP gift cards\n\nZSD_GIFT_MON is the monitor.\n");
});

it('keeps the other frontmatter keys and the old tags when no tag is given', function () {
    $this->dfr(['fact:write', 'sap.md', '--tag', 'sap'], "old\n");
    $process = $this->dfr(['fact:write', 'sap'], "---\nsource: x62\n---\n# New\n");

    expect($process->getExitCode())->toBe(0)
        ->and(file_get_contents(factPath($this, 'sap')))->toBe("---\nsource: x62\ntags: [sap]\n---\n# New\n");
});

it('fails on a new fact with no tags', function () {
    $process = $this->dfr(['fact:write', 'sap'], "text\n");

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('Give one or more tags')
        ->and(file_exists(factPath($this, 'sap')))->toBeFalse();
});

it('fails on a name that is not a valid slug', function (string $name) {
    $process = $this->dfr(['fact:write', $name, '--tag', 'sap'], "text\n");

    expect($process->getExitCode())->toBe(1)
        ->and(glob("$this->home/.dfr/facts/*") ?: [])->toBe([])
        ->and(glob("$this->home/*.md") ?: [])->toBe([]);
})->with(['../escape', 'a/b', '.hidden', 'Big Name']);

it('fails on empty content', function () {
    $process = $this->dfr(['fact:write', 'sap', '--tag', 'sap'], '');

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('Give the content');
});

it('shows a fact', function () {
    $this->dfr(['fact:write', 'sap', '--tag', 'sap'], "# SAP\n");

    expect($this->dfr(['fact:read', 'sap'])->getOutput())->toBe("---\ntags: [sap]\n---\n# SAP\n")
        ->and($this->dfr(['fact:read', 'none'])->getExitCode())->toBe(1);
});

it('lists all facts with their tags and first headings', function () {
    $this->dfr(['fact:write', 'sap', '--tag', 'sap', '--tag', 'outnordic'], "# SAP gift cards\n");
    $this->dfr(['fact:write', 'deploy', '--tag', 'outnordic'], "no heading\n");

    expect($this->dfr(['facts'])->getOutput())->toBe("deploy [outnordic]\nsap [sap, outnordic]: SAP gift cards\n");
});

it('adds and removes tags of a thing', function () {
    $id = $this->init();
    $this->dfr([$id, 'tag:add', 'SAP', 'outnordic']);
    $this->dfr([$id, 'tag:add', 'sap']);
    $added = $this->thingData($id)['tags'];
    $this->dfr([$id, 'tag:remove', 'sap']);

    expect($added)->toBe(['sap', 'outnordic'])
        ->and($this->thingData($id)['tags'])->toBe(['outnordic'])
        ->and($this->dfr([$id, 'tag:add', 'a b'])->getExitCode())->toBe(1);
});

it('lists the facts with a tag of the thing in read:all, with no body', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "# Plan\n");
    $this->dfr([$id, 'tag:add', 'sap']);
    $this->dfr(['fact:write', 'sap', '--tag', 'sap'], "# SAP gift cards\n\nsecret body\n");
    $this->dfr(['fact:write', 'other', '--tag', 'other'], "# Other\n");
    $output = $this->dfr([$id, 'read:all'])->getOutput();

    expect($output)->toContain("Run `dfr fact:read NAME` to see it.")
        ->and($output)->toEndWith("==> shared facts for the tags sap <==\nsap: SAP gift cards\n")
        ->and($output)->not->toContain('secret body')
        ->and($output)->not->toContain('Other');
});

it('shows no facts section when no fact matches', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "# Plan\n");
    $this->dfr([$id, 'tag:add', 'sap']);

    expect($this->dfr([$id, 'read:all'])->getOutput())->not->toContain('fact');
});
