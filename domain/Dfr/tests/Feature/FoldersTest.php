<?php

declare(strict_types=1);

it('writes a file into a folder of the thing', function () {
    $id = $this->init();
    $process = $this->dfr([$id, 'write', 'plan/plan.md', 'the plan']);

    expect($process->getExitCode())->toBe(0)
        ->and(file_get_contents($this->thingFolder($id).'/plan/plan.md'))->toBe("the plan\n")
        ->and($this->dfr([$id, 'files'])->getOutput())->toBe("plan/plan.md\n");
});

it('fails on a folder name that is deeper than one level or starts with a dot', function (string $fileName) {
    $id = $this->init();
    $process = $this->dfr([$id, 'write', $fileName, 'text']);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('is not a valid filename');
})->with(['a/b/plan.md', '../plan.md', 'plan/../x.md', '.archive/plan.md', 'plan/.hidden.md', 'plan/', '/plan.md']);

it('reads one file in a folder', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan/plan.md', 'the plan']);

    expect($this->dfr([$id, 'read', 'plan/plan.md'])->getOutput())->toBe("the plan\n");
});

it('reads all files in a folder', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan/plan.md', 'the plan']);
    $this->dfr([$id, 'write', 'goal.md', 'the goal']);
    $this->dfr([$id, 'write', 'plan/options.md', 'the options']);

    expect($this->dfr([$id, 'read', 'plan/'])->getOutput())
        ->toBe("==> plan/plan.md <==\nthe plan\n\n==> plan/options.md <==\nthe options\n");
});

it('fails to read a folder that the thing does not have', function () {
    $id = $this->init();
    $process = $this->dfr([$id, 'read', 'plan/']);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('The thing has no folder plan/.');
});

it('shows the files of a folder as a list in read:all', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'goal.md', 'the goal']);
    $this->dfr([$id, 'write', 'plan/plan.md'], "---\nstatus: draft\n---\n# Plan for the login\n\nThe body.\n");
    $this->dfr([$id, 'write', 'todo.md'], "- [ ] one\n");
    $this->dfr([$id, 'write', 'plan/notes.md', 'no heading']);

    expect($this->dfr([$id, 'read:all'])->getOutput())->toBe(
        "A folder shows only its files. Run `dfr $id read FOLDER/` to see all of them.\n\n"
        ."==> goal.md <==\nthe goal\n\n"
        ."==> plan/ (folder) <==\nplan/plan.md: Plan for the login\nplan/notes.md\n\n"
        ."==> todo.md <==\n- [ ] one\n"
    );
});

it('gives the files of a folder in full in read:all --json', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan/plan.md', 'the plan']);

    expect(json_decode($this->dfr([$id, 'read:all', '--json'])->getOutput(), true))->toBe([
        ['file' => 'plan/plan.md', 'frontmatter' => null, 'body' => "the plan\n"],
    ]);
});

it('keeps the folder when it archives a file', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan/plan.md', 'the plan']);
    $this->dfr([$id, 'files:archive', 'plan/plan.md']);

    expect(file_get_contents($this->thingFolder($id).'/.archive/plan/plan.md'))->toBe("the plan\n")
        ->and($this->dfr([$id, 'files'])->getOutput())->toBe('');
});

it('finds a thing by the text of a file in a folder', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan/plan.md', 'a rare word']);

    expect($this->dfr(['search', 'rare'])->getOutput())->toContain($id);
});
