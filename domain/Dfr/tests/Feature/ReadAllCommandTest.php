<?php

declare(strict_types=1);

it('shows all files in the order they were first written', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'todo.md', 'the todo']);
    $this->dfr([$id, 'write', 'plan.md', 'the plan']);
    $this->dfr([$id, 'write', 'todo.md', 'the new todo']);

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("==> todo.md <==\nthe new todo\n\n==> plan.md <==\nthe plan\n");
});

it('shows only the last session of work.log', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'work.log'], "2026-11-01T10:00:00Z session 1\n2026-11-01T10:01:00Z old\n2026-11-02T10:00:00Z session 2\n2026-11-02T10:01:00Z older\n2026-11-03T10:00:00Z session 3\n2026-11-03T10:01:00Z new\n");

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("(compacted) marks a cut file. Run `dfr $id read FILE` to see all of it.\n\n==> work.log (compacted) <==\n(2 older sessions left out.)\n2026-11-03T10:00:00Z session 3\n2026-11-03T10:01:00Z new\n");
});

it('shows all of work.log when it has one session', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'work.log'], "2026-11-01T10:00:00Z session 1\n2026-11-01T10:01:00Z old\n");

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("==> work.log <==\n2026-11-01T10:00:00Z session 1\n2026-11-01T10:01:00Z old\n");
});

it('shows files made outside dfr last, and never dot files', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md', 'the plan']);
    file_put_contents($this->thingFolder($id).'/notes.md', 'by hand');

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("==> plan.md <==\nthe plan\n\n==> notes.md <==\nby hand\n");
});

it('shows only the frontmatter with --fm and --frontmatter', function (string $option) {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "---\ndescription: The plan\n---\nthe plan\n");
    $this->dfr([$id, 'write', 'notes.md', 'no frontmatter']);

    expect($this->dfr([$id, 'read:all', $option])->getOutput())
        ->toBe("==> plan.md <==\ndescription: The plan\n\n==> notes.md <==\n");
})->with(['--fm', '--frontmatter']);

it('shows all files as JSON', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "---\nstatus: draft\n---\nBody\n");
    $this->dfr([$id, 'write', 'notes.md', 'notes']);

    expect(json_decode($this->dfr([$id, 'read:all', '--json'])->getOutput(), true))->toBe([
        ['file' => 'plan.md', 'frontmatter' => 'status: draft', 'body' => "Body\n"],
        ['file' => 'notes.md', 'frontmatter' => null, 'body' => "notes\n"],
    ]);
});

it('shows only the frontmatter as JSON with --fm', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "---\nstatus: draft\n---\nBody\n");

    expect(json_decode($this->dfr([$id, 'read:all', '--fm', '--json'])->getOutput(), true))
        ->toBe([['file' => 'plan.md', 'frontmatter' => 'status: draft']]);
});

it('shows the projects before the files', function () {
    $repository = $this->makeRepository();
    $id = trim($this->dfr(['init', 'test'], folder: $repository)->getOutput());
    $this->dfr([$id, 'write', 'plan.md', 'the plan']);

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe('Projects: '.realpath($repository)."\n\n==> plan.md <==\nthe plan\n");
});

it('shows only the name and size of a file larger than 20 KB', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/notes.txt', str_repeat('a', 30 * 1024));
    $this->dfr([$id, 'write', 'plan.md', 'the plan']);

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("(compacted) marks a cut file. Run `dfr $id read FILE` to see all of it.\n\n==> plan.md <==\nthe plan\n\n==> notes.txt (compacted) <==\n(30 KB, left out.)\n");
});

it('shows a file larger than 20 KB in full as JSON', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/rows.csv', str_repeat('a', 30 * 1024));

    expect(json_decode($this->dfr([$id, 'read:all', '--json'])->getOutput(), true)[0]['body'])
        ->toBe(str_repeat('a', 30 * 1024));
});

it('shows the first 5 rows of a CSV, TSV or XLSX file and the number of rows', function (string $fileName, string $content) {
    $id = $this->init();
    $path = $this->thingFolder($id)."/$fileName";
    str_ends_with($fileName, '.xlsx')
        ? $this->writeXlsx($path, implode('', array_map(fn (int $n) => "<row r=\"$n\"><c r=\"A$n\" t=\"inlineStr\"><is><t>row$n</t></is></c><c r=\"B$n\"><v>$n</v></c></row>", range(1, 7))))
        : file_put_contents($path, $content);

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("(compacted) marks a cut file. Run `dfr $id read FILE` to see all of it.\n\n==> $fileName (compacted) <==\n(7 rows, the first 5 shown.)\nrow1,1\nrow2,2\nrow3,3\nrow4,4\nrow5,5\n");
})->with([
    ['rows.csv', "row1,1\nrow2,2\nrow3,3\nrow4,4\nrow5,5\nrow6,6\nrow7,7\n"],
    ['rows.tsv', "row1\t1\nrow2\t2\nrow3\t3\nrow4\t4\nrow5\t5\nrow6\t6\nrow7\t7\n"],
    ['rows.xlsx', ''],
]);

it('shows all rows of a table with 5 rows or less', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/rows.tsv', "a\tb\nc\td\n");

    expect($this->dfr([$id, 'read:all'])->getOutput())->toBe("==> rows.tsv <==\na,b\nc,d\n");
});

it('shows the first 5 rows of a table file larger than 20 KB', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/rows.csv', str_repeat("a,b\n", 10 * 1024));

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toContain("==> rows.csv (compacted) <==\n(10240 rows, the first 5 shown.)\na,b\n");
});

it('shows the last 5 lines of a log file', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/server.log', implode("\n", range(1, 8))."\n");

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("(compacted) marks a cut file. Run `dfr $id read FILE` to see all of it.\n\n==> server.log (compacted) <==\n(8 lines, the last 5 shown.)\n4\n5\n6\n7\n8\n");
});

it('shows all of a log file with 5 lines or less', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/server.log', "1\n2\n3\n4\n5\n");

    expect($this->dfr([$id, 'read:all'])->getOutput())->toBe("==> server.log <==\n1\n2\n3\n4\n5\n");
});

it('shows the first 30 and the last 30 lines of a Markdown file longer than 60 lines', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'notes.md'], implode("\n", range(1, 100))."\n");

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("(compacted) marks a cut file. Run `dfr $id read FILE` to see all of it.\n\n==> notes.md (compacted) <==\n"
            .implode("\n", range(1, 30))."\n… (40 lines left out)\n".implode("\n", range(71, 100))."\n");
});

it('shows all of a Markdown file with 60 lines', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'notes.md'], implode("\n", range(1, 60))."\n");

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("==> notes.md <==\n".implode("\n", range(1, 60))."\n");
});

it('gives the read instruction once when it cuts many files', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'notes.md'], implode("\n", range(1, 100))."\n");
    file_put_contents($this->thingFolder($id).'/server.log', implode("\n", range(1, 8))."\n");

    expect(substr_count($this->dfr([$id, 'read:all'])->getOutput(), 'dfr '))->toBe(1);
});

it('shows a cut Markdown file in full as JSON', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'notes.md'], implode("\n", range(1, 100))."\n");

    expect(json_decode($this->dfr([$id, 'read:all', '--json'])->getOutput(), true)[0]['body'])
        ->toBe(implode("\n", range(1, 100))."\n");
});

it('shows the first 30 and the last 30 lines of the last session of a long work.log', function () {
    $id = $this->init();
    $lines = array_map(fn (int $n) => "2026-11-03T10:00:00Z line $n", range(1, 99));
    $this->dfr([$id, 'write', 'work.log'], "2026-11-02T10:00:00Z session 1\n2026-11-03T10:00:00Z session 2\n".implode("\n", $lines)."\n");

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toBe("(compacted) marks a cut file. Run `dfr $id read FILE` to see all of it.\n\n==> work.log (compacted) <==\n"
            ."(1 older session left out.)\n2026-11-03T10:00:00Z session 2\n".implode("\n", array_slice($lines, 0, 28))
            ."\n… (41 lines left out)\n".implode("\n", array_slice($lines, -30))."\n");
});

it('shows the goal of the parent before the files of a child', function () {
    $parent = $this->init('parent');
    $this->dfr([$parent, 'write', 'goal.md', 'the big goal']);
    $this->dfr([$parent, 'write', 'plan.md', 'the big plan']);
    $child = $this->init('child');
    $this->dfr([$child, 'parent', $parent]);
    $this->dfr([$child, 'write', 'plan.md', 'the plan']);

    expect($this->dfr([$child, 'read:all'])->getOutput())
        ->toBe("==> goal.md of the parent $parent <==\nthe big goal\n\n==> plan.md <==\nthe plan\n");
});

it('lists the children of a parent with their next todo item after the files', function () {
    $parent = $this->init('parent');
    $this->dfr([$parent, 'write', 'goal.md', 'the big goal']);
    $first = $this->init('first task');
    $this->dfr([$first, 'parent', $parent]);
    $this->dfr([$first, 'write', 'todo.md'], "- [x] done\n- [ ] next one\n");
    $second = $this->init('second task');
    $this->dfr([$second, 'parent', $parent]);
    $grandchild = $this->init('grandchild');
    $this->dfr([$grandchild, 'parent', $first]);

    expect($this->dfr([$parent, 'read:all'])->getOutput())
        ->toBe("==> goal.md <==\nthe big goal\n\n==> children <==\n$first first task: next one\n$second second task\n");
});

it('ends with a note when the output is larger than 20 KB', function () {
    $id = $this->init();

    foreach (range(1, 3) as $number) {
        $this->dfr([$id, 'write', "notes-$number.md"], str_repeat("a line of text\n", 50).str_repeat('b', 8 * 1024)."\n");
    }

    expect($this->dfr([$id, 'read:all'])->getOutput())
        ->toMatch('/\n\(This output is 2[67] KB\. A new session reads all of it\. Move the files of a step into a folder, or split the thing\. See the dfr skill\.\)\n$/');
});

it('has no size note when the output is 20 KB or less', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'notes.md'], str_repeat('a', 10 * 1024));

    expect($this->dfr([$id, 'read:all'])->getOutput())->not->toContain('This output is');
});
