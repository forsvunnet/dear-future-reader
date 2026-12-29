<?php

declare(strict_types=1);

use Domain\Dfr\Actions\FindDesktopSessionInClaudeApp;
use Domain\Dfr\Actions\ReadSessionTitleFromClaudeCode;
use Domain\Dfr\Contracts\FindDesktopSession;
use Domain\Dfr\Contracts\FindLines;
use Domain\Dfr\Contracts\OpenFolder;
use Domain\Dfr\Contracts\ReadSessionTitle;
use Domain\Dfr\Contracts\RevealFile;
use Domain\Dfr\Livewire\ThingList;
use Domain\Dfr\Livewire\ThingPage;
use Domain\Dfr\ValueObjects\FactsRoot;
use Domain\Dfr\ValueObjects\ThingsRoot;
use Illuminate\Foundation\Console\ServeCommand;
use Livewire\Livewire;
use Symfony\Component\Process\Process;

beforeEach(function () {
    // The sidebar starts in the Active mode. These tests are about the things.
    $this->withSession(['dfr.mode' => 'projects']);
    // The dfr script reads the things from the temporary home folder. The Web UI must read the same folder.
    $this->app->instance(ThingsRoot::class, new ThingsRoot("$this->home/.dfr/things"));
    $this->app->instance(FactsRoot::class, new FactsRoot("$this->home/.dfr/facts"));
    $this->app->instance(ReadSessionTitle::class, new ReadSessionTitleFromClaudeCode("$this->home/.claude"));
    $this->app->instance(FindDesktopSession::class, new FindDesktopSessionInClaudeApp("$this->home/claude-code-sessions"));
});

/**
 * Writes a Claude Code transcript with the titles of the session in it, the last title last.
 */
function writeTranscript(string $home, string $session, string ...$titles): void
{
    @mkdir("$home/.claude/projects/-Users-me-shop", 0777, true);
    $lines = ['{"type":"user","sessionId":"'.$session.'","message":{"content":"custom-title"}}'];

    foreach ($titles as $title) {
        $lines[] = json_encode(['type' => 'custom-title', 'customTitle' => $title, 'sessionId' => $session]);
    }

    file_put_contents("$home/.claude/projects/-Users-me-shop/$session.jsonl", implode("\n", $lines)."\n");
}

it('lets php artisan serve pass the home folder to the Web UI', function () {
    expect(ServeCommand::$passthroughVariables)->toContain('HOME');
});

it('lists the things with each child under its parent', function () {
    $parent = $this->init('Parent thing');
    $child = $this->init('Child thing');
    $this->dfr([$child, 'parent', $parent]);

    $this->withSession(['dfr.project' => null])->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Parent thing', 'Child thing'])
        ->assertSee('padding-left: calc(1rem + 2ch)', false)
        ->assertSee("/things/$child", false);
});

it('shows the files of a thing in their order', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "---\nowner: web\n---\n# The plan\n");
    $this->dfr([$id, 'write', 'todo.md'], "- [ ] First step\n");
    $this->dfr([$id, 'files:reorder', 'todo.md']);

    $this->get("/things/$id")
        ->assertOk()
        ->assertSeeInOrder(['todo.md', 'First step', 'plan.md', 'owner: web', '<h1>The plan</h1>'], false);
});

it('gives the thing page a button that copies the text to continue the thing', function () {
    $id = $this->init();

    $this->get("/things/$id")
        ->assertOk()
        ->assertSee("copyText('dfr $id')", false);
});

it('shows when each file changed and marks the files that changed last', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'old.md'], "Old\n");
    $this->dfr([$id, 'write', 'new.md'], "New\n");
    $this->dfr([$id, 'write', 'same.md'], "Same\n");
    touch("$this->home/.dfr/things/$id/old.md", 1_700_000_000);
    touch("$this->home/.dfr/things/$id/new.md", 1_700_000_100);
    touch("$this->home/.dfr/things/$id/same.md", 1_700_000_100);

    $html = Livewire::test(ThingPage::class, ['id' => $id])->html();

    expect($html)->toContain('wire:poll')
        ->toContain('datetime="2023-11-14T22:13:20+00:00"')
        ->toContain('datetime="2023-11-14T22:15:00+00:00"')
        ->and(substr_count($html, 'Changed last'))->toBe(2)
        ->and(str($html)->betweenFirst('old.md', 'new.md')->toString())->not->toContain('Changed last');
});

it('shows how many todo items of a file are ticked', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'todo.md'], "- [x] First\n- [ ] Second\n- [x] Third\n");
    $this->dfr([$id, 'write', 'plan.md'], "No items\n");

    $this->get("/things/$id")
        ->assertOk()
        ->assertSeeInOrder(['todo.md', '2/3', 'plan.md'])
        ->assertDontSee('0/0');
});

it('escapes HTML in a file', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'notes.md'], "<script>alert(1)</script>\n");

    $this->get("/things/$id")
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

it('does not show archived files', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'old.md'], 'Old text');
    $this->dfr([$id, 'files:archive', 'old.md']);

    $this->get("/things/$id")->assertOk()->assertDontSee('Old text');
});

it('shows 404 for an ID that no thing has', function () {
    $this->get('/things/nope')->assertNotFound();
});

it('saves an edited file and writes a log line', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "Old plan\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->call('edit', 'plan.md')
        ->assertSet('content', "Old plan\n")
        ->set('content', "New plan\r\nSecond line\r\n")
        ->call('save')
        ->assertSet('editing', null)
        ->assertSee('New plan');

    expect(file_get_contents($this->thingFolder($id).'/plan.md'))->toBe("New plan\nSecond line\n");

    $log = json_decode($this->dfr([$id, 'log', '--json'])->getOutput(), true);
    expect(end($log))->toMatchArray(['session' => 'web', 'command' => 'write', 'arguments' => ['plan.md'], 'exitCode' => 0]);
});

it('does not save when a session changed the file after it was opened', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "Old plan\n");

    $page = Livewire::test(ThingPage::class, ['id' => $id])
        ->call('edit', 'plan.md')
        ->set('content', "Text from the browser\n");

    $this->dfr([$id, 'write:append', 'plan.md'], 'Line from a session');

    $page->call('save')
        ->assertSet('editing', 'plan.md')
        ->assertSet('content', "Text from the browser\n")
        ->assertSee('changed after you opened it');

    expect(file_get_contents($this->thingFolder($id).'/plan.md'))->toContain('Line from a session');
});

it('does not save when the file was archived after it was opened', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "Old plan\n");

    $page = Livewire::test(ThingPage::class, ['id' => $id])->call('edit', 'plan.md');
    $this->dfr([$id, 'files:archive', 'plan.md']);
    $page->set('content', 'New plan')->call('save')->assertSee('changed after you opened it');

    expect($this->thingFolder($id).'/plan.md')->not->toBeFile();
});

it('opens only the context files of the thing', function (string $fileName) {
    $id = $this->init();

    Livewire::test(ThingPage::class, ['id' => $id])
        ->call('edit', $fileName)
        ->assertSet('editing', null)
        ->assertSet('content', '');
})->with(['.thing.json', '../../.bashrc', 'missing.md']);

it('does not open a file larger than 1 MB in the editor', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/big.csv', str_repeat("A line\n", 200_000));

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertDontSee('edit(&quot;big.csv&quot;)', false)
        ->call('edit', 'big.csv')
        ->assertSet('editing', null)
        ->assertSet('content', '');
});

it('does not show or open a file of a type that the Web UI does not know', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/report.bin', "\x00\x01 the-bytes");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSee(['report.bin', 'The Web UI does not show this type of file.'])
        ->assertDontSee('the-bytes')
        ->assertDontSee('edit(&quot;report.bin&quot;)', false)
        ->call('edit', 'report.bin')
        ->assertSet('editing', null)
        ->assertSet('content', '');
});

it('shows a TSV file as a table and gives it to the copy buttons as CSV or TSV', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/data.tsv', "Name\tNote\na, b\tc\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSee(['<th>Name</th>', '<td>a, b</td>'], false)
        ->call('fileText', 'data.tsv', 'csv')->assertReturned("Name,Note\n\"a, b\",c\n")
        ->call('fileText', 'data.tsv', 'tsv')->assertReturned("Name\tNote\na, b\tc\n");
});

it('shows the first sheet of an XLSX file as a table, and does not open it in the editor', function () {
    $id = $this->init();
    // B2 is empty, so the reader must place C2 by its column. Row 3 has no cells, so it is skipped.
    $this->writeXlsx($this->thingFolder($id).'/report.xlsx', implode('', [
        '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="inlineStr"><is><t>Paid</t></is></c></row>',
        '<row r="2"><c r="A2" t="s"><v>2</v></c><c r="C2" t="b"><v>1</v></c></row>',
        '<row r="4"><c r="A4"><v>12.5</v></c><c r="B4" t="str"><v>&lt;b&gt;x&lt;/b&gt;</v></c></row>',
    ]), ['Name', 'Amount', 'Ann']);

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSee(['<th>Name</th><th>Amount</th><th>Paid</th>', '<td>Ann</td><td></td><td>TRUE</td>', '<td>12.5</td><td>&lt;b&gt;x&lt;/b&gt;</td></tr>'], false)
        ->assertDontSee('second-sheet')
        ->assertDontSee('edit(&quot;report.xlsx&quot;)', false)
        ->call('fileText', 'report.xlsx', 'csv')->assertReturned("Name,Amount,Paid\nAnn,,TRUE\n12.5,<b>x</b>\n")
        ->call('edit', 'report.xlsx')
        ->assertSet('editing', null);
});

it('shows a broken XLSX file as a message', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/report.xlsx', 'not a zip');

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSee('The Web UI cannot read this file.');
});

it('shows a text file as plain text in a code block', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/notes.txt', "# not a heading\n<b>x</b>\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSee("<pre><code># not a heading\n&lt;b&gt;x&lt;/b&gt;\n</code></pre>", false)
        ->assertDontSee('x-highlight', false);
});

it('gives an SQL or a Python file to Shiki to color', function (string $fileName, string $language) {
    $id = $this->init();
    file_put_contents($this->thingFolder($id)."/$fileName", "select 1 < 2 -- x\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSee(['x-highlight', "data-lang=\"$language\"", "<code class=\"language-$language\">select 1 &lt; 2 -- x\n</code>"], false);
})->with([['query.sql', 'sql'], ['set_images.py', 'python']]);

it('shows a large CSV file one page at a time', function () {
    $id = $this->init();
    $rows = array_map(fn (int $row) => "row-$row", range(1, 450));
    file_put_contents($this->thingFolder($id).'/data.csv', "Name\n".implode("\n", $rows)."\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSee(['Rows 1–50', 'row-50', '450 rows'])
        ->assertDontSee('row-51')
        ->call('showTablePage', 'data.csv', 9)
        ->assertSee(['Rows 401–450', 'row-450'])
        ->assertDontSee('row-400');
});

it('lets the person pick the number of rows on a page, and keeps the first row of the page in view', function () {
    $id = $this->init();
    $rows = array_map(fn (int $row) => "row-$row", range(1, 450));
    file_put_contents($this->thingFolder($id).'/data.csv', "Name\n".implode("\n", $rows)."\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->call('showTablePage', 'data.csv', 6)
        ->assertSee('Rows 251–300')
        ->call('setTablePageSize', 'data.csv', '200')
        ->assertSee(['Rows 201–400', 'row-400'])
        ->assertDontSee('row-401')
        ->call('setTablePageSize', 'data.csv', '7')
        ->assertSee('Rows 201–400')
        ->call('setTablePageSize', '../other.csv', '200')
        ->assertSet('tablePageSizes', ['data.csv' => 200]);
});

it('shows the number of rows below the head row of a table file', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/one.csv', "Name\nAnn\n");
    file_put_contents($this->thingFolder($id).'/two.tsv', "Name\nAnn\nBo\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSee(['1 row', '2 rows']);
});

it('shows a table file in Finder, but only a table file of the thing', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/data.csv', "Name\nAnn\n");
    file_put_contents($this->thingFolder($id).'/notes.md', "# Notes\n");
    $revealed = [];
    $this->app->instance(RevealFile::class, new class($revealed) implements RevealFile
    {
        /** @param  list<string>  $revealed */
        public function __construct(private array &$revealed) {}

        public function __invoke(string $path): void
        {
            $this->revealed[] = $path;
        }
    });

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSeeHtml('wire:click="revealFile(\'data.csv\')"')
        ->assertDontSeeHtml('revealFile(\'notes.md\')')
        ->call('revealFile', 'data.csv')
        ->call('revealFile', '../other.csv')
        ->call('revealFile', 'notes.md');

    expect($revealed)->toBe([$this->thingFolder($id).'/data.csv']);
});

it('lets each file fold shut, and keeps a folded file shut when the page updates or opens again', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/notes.md', "# Notes\n");
    file_put_contents($this->thingFolder($id).'/plan.md', "# Plan\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSeeHtml('<details open wire:ignore.self x-on:toggle="if ($el.open === $wire.foldedFiles.includes(\'notes.md\')) $wire.foldFile(\'notes.md\', ! $el.open)">')
        ->assertSeeHtml('<summary')
        ->call('foldFile', 'notes.md', true)
        ->call('foldFile', '../other.md', true)
        ->assertSet('foldedFiles', ['notes.md']);

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSet('foldedFiles', ['notes.md'])
        ->assertSeeHtml('<details  wire:ignore.self x-on:toggle="if ($el.open === $wire.foldedFiles.includes(\'notes.md\'))')
        ->assertSeeHtml('<details open wire:ignore.self x-on:toggle="if ($el.open === $wire.foldedFiles.includes(\'plan.md\'))')
        ->call('foldFile', 'notes.md', false)
        ->assertSet('foldedFiles', []);
});

it('gives the full CSV file as CSV or TSV to the copy buttons', function () {
    $id = $this->init();
    file_put_contents($this->thingFolder($id).'/data.csv', "Name,Note\n\"a, b\",c\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->call('fileText', 'data.csv', 'csv')->assertReturned("Name,Note\n\"a, b\",c\n")
        ->call('fileText', 'data.csv', 'tsv')->assertReturned("Name\tNote\na, b\tc\n")
        ->call('fileText', '../other.csv', 'csv')->assertReturned('')
        ->call('fileText', '.thing.json', 'csv')->assertReturned('');
});

it('keeps no page for a file that is not a context file of the thing', function () {
    $id = $this->init();

    Livewire::test(ThingPage::class, ['id' => $id])
        ->call('showTablePage', '../other.csv', 2)
        ->assertSet('tablePages', []);
});

it('gives each todo item a checkbox that ticks the line of the item', function () {
    $id = $this->init();
    $content = "---\nowner: web\n---\n# Todo\n\n- [ ] First\n- [x] Second\n";
    $this->dfr([$id, 'write', 'todo.md'], $content);
    $hash = sha1($content);

    // The frontmatter has 3 lines, so "First" has the index 5 in the file.
    $this->get("/things/$id")
        ->assertOk()
        ->assertSee("wire:click.prevent=\"tick(&quot;todo.md&quot;, 5, &quot;$hash&quot;)\"", false)
        ->assertSee("wire:click.prevent=\"tick(&quot;todo.md&quot;, 6, &quot;$hash&quot;)\"", false);
});

it('puts the text of a todo item in the label of its checkbox', function (string $content) {
    $id = $this->init();
    $this->dfr([$id, 'write', 'todo.md'], $content);

    // A click on the text ticks the item, because the browser sends a click on a label to its checkbox.
    $this->get("/things/$id")
        ->assertOk()
        ->assertSeeInOrder(['<label><input type="checkbox"', '> First</label>'], false);
})->with([
    'tight list' => "- [ ] First\n- [ ] Second\n",
    'loose list' => "- [ ] First\n\n- [ ] Second\n",
]);

it('keeps a checkbox disabled when it is not a todo item for dfr', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'todo.md'], "1. [ ] Numbered\n");

    $this->get("/things/$id")
        ->assertOk()
        ->assertSee('disabled', false)
        ->assertDontSee('tick(', false);
});

it('ticks and unticks a todo item from the browser and writes a log line', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'todo.md'], "- [ ] First\n- [ ] Second\n");
    $path = $this->thingFolder($id).'/todo.md';

    $page = Livewire::test(ThingPage::class, ['id' => $id])
        ->call('tick', 'todo.md', 1, sha1((string) file_get_contents($path)))
        ->assertSet('tickError', null);

    expect(file_get_contents($path))->toBe("- [ ] First\n- [x] Second\n");

    $page->call('tick', 'todo.md', 1, sha1((string) file_get_contents($path)));

    expect(file_get_contents($path))->toBe("- [ ] First\n- [ ] Second\n");

    $log = json_decode($this->dfr([$id, 'log', '--json'])->getOutput(), true);
    expect(array_slice($log, -2))->sequence(
        fn ($entry) => $entry->toMatchArray(['session' => 'web', 'command' => 'todo tick', 'arguments' => ['Second']]),
        fn ($entry) => $entry->toMatchArray(['session' => 'web', 'command' => 'todo untick', 'arguments' => ['Second']]),
    );
});

it('does not tick when the file changed after the page loaded', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'todo.md'], "- [ ] First\n");
    $oldHash = sha1("- [ ] First\n");
    $this->dfr([$id, 'write', 'todo.md'], "- [ ] New first\n- [ ] First\n");

    Livewire::test(ThingPage::class, ['id' => $id])
        ->call('tick', 'todo.md', 0, $oldHash)
        ->assertSet('tickError', 'todo.md changed after the page loaded. The page now shows the new content.');

    expect(file_get_contents($this->thingFolder($id).'/todo.md'))->toBe("- [ ] New first\n- [ ] First\n");
});

it('does not tick in a file that is not a context file of the thing', function () {
    $id = $this->init();

    Livewire::test(ThingPage::class, ['id' => $id])
        ->call('tick', '../other/todo.md', 0, 'hash')
        ->assertSet('tickError', '../other/todo.md is not a file of this thing.');
});

it('shows the things in the sidebar, the most recently active first', function () {
    $old = $this->init('Old parent');
    $child = $this->init('Active child');
    $middle = $this->init('Middle thing');
    $this->dfr([$child, 'parent', $old]);

    $setTime = function (string $id, int $time) {
        foreach (['.thing.json', '.log.jsonl'] as $file) {
            touch($this->thingFolder($id)."/$file", $time);
        }
    };
    $setTime($old, time() - 3 * 86400);
    $setTime($middle, time() - 2 * 86400);
    $setTime($child, time() - 120);

    // The parent goes first, because its child is the most recently active thing.
    $this->withSession(['dfr.project' => null])->get("/things/$middle")
        ->assertOk()
        ->assertSeeInOrder(['Old parent', '3 days ago', 'Active child', '2 minutes ago', 'Middle thing', '2 days ago'])
        ->assertSee('aria-current="page"', false);
});

it('shows all projects and then the projects in the sidebar, the most recently active first', function () {
    $shop = $this->makeRepository('shop');
    $blog = $this->makeRepository('blog');
    $old = trim($this->dfr(['init', 'Old shop thing'], folder: $shop)->getOutput());
    $new = trim($this->dfr(['init', 'New blog thing'], folder: $blog)->getOutput());
    touch($this->thingFolder($old).'/.log.jsonl', time() - 86400);
    touch($this->thingFolder($new).'/.log.jsonl', time() - 60);

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['All projects', 'blog', 'shop'])
        ->assertDontSee('Old shop thing');
});

it('shows only the things of the selected project, and goes back to the projects', function () {
    $shop = $this->makeRepository('shop');
    $blog = $this->makeRepository('blog');
    $this->dfr(['init', 'Shop thing'], folder: $shop);
    $this->dfr(['init', 'Blog thing'], folder: $blog);

    Livewire::test(ThingList::class)
        ->call('selectProject', realpath($shop))
        ->assertSee('Shop thing')
        ->assertDontSee('Blog thing')
        ->call('selectProject', null)
        ->assertSee(['Shop thing', 'Blog thing'])
        ->call('showProjects')
        ->assertSee('All projects')
        ->assertDontSee('Shop thing');
});

it('shows the projects of a thing', function () {
    $repository = $this->makeRepository('shop');
    $id = trim($this->dfr(['init', 'test'], folder: $repository)->getOutput());

    $this->withSession(['dfr.project' => null])->get("/things/$id")
        ->assertOk()
        ->assertSeeInOrder(['Projects', realpath($repository)])
        ->assertSeeInOrder(["/things/$id", 'shop'], false);
});

it('marks a code block with a language for Shiki and escapes the code', function () {
    $id = $this->init();
    $this->dfr([$id, 'write', 'plan.md'], "```php\necho '<b>';\n```\n\n```\nplain\n```\n");

    $this->get("/things/$id")
        ->assertOk()
        ->assertSee('x-highlight="" data-lang="php" wire:ignore=""', false)
        ->assertSee("echo '&lt;b&gt;';", false)
        ->assertSee("<pre><code>plain\n</code></pre>", false);
});

it('lists the commits of a thing and opens one in the panel', function () {
    $repository = $this->makeRepository('shop');
    file_put_contents("$repository/cart.php", "<?php\necho 1;\n");
    (new Process(['git', 'add', '-A'], $repository))->mustRun();
    (new Process(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '-q', '-m', "Add the cart\n\nThe cart holds items."], $repository))->mustRun();
    $id = $this->init();
    $this->dfr([$id, 'git:add', 'HEAD~1'], folder: $repository);
    $this->dfr([$id, 'git:add', 'HEAD'], folder: $repository);
    $hash = $this->headHash($repository);

    // The commit that was connected last is first.
    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSeeInOrder(['Commits', 'Add the cart', substr($hash, 0, 7).' · shop', 'first'])
        ->assertDontSee('The cart holds items.')
        ->call('showCommit', $hash)
        ->assertSet('openCommit', $hash)
        ->assertSeeHtmlInOrder(['role="dialog"', 'Add the cart', $hash, 'The cart holds items.', 'cart.php', '+2 −0', 'data-file="cart.php"', '+echo 1;'])
        ->call('closeCommit')
        ->assertDontSeeHtml('role="dialog"');
});

it('opens only a commit of the thing', function () {
    $id = $this->init();

    Livewire::test(ThingPage::class, ['id' => $id])
        ->call('showCommit', str_repeat('a', 40))
        ->assertSet('openCommit', null);
});

it('closes a file with more than 400 changed lines', function () {
    $repository = $this->makeRepository('shop');
    file_put_contents("$repository/small.txt", "one\n");
    file_put_contents("$repository/large.txt", str_repeat("line\n", 401));
    (new Process(['git', 'add', '-A'], $repository))->mustRun();
    (new Process(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '-q', '-m', 'Add files'], $repository))->mustRun();
    $id = $this->init();
    $this->dfr([$id, 'git:add', 'HEAD'], folder: $repository);

    $html = Livewire::test(ThingPage::class, ['id' => $id])->call('showCommit', $this->headHash($repository))->html();

    // The attributes of each <details>, by the path in its summary.
    preg_match_all('/<details([^>]*)>\s*<summary[^>]*>(?:\s|<!--.*?-->)*(\S+)/s', $html, $matches);
    $open = array_combine($matches[2], array_map(fn ($attributes) => str_contains($attributes, ' open '), $matches[1]));

    expect($open)->toBe(['large.txt' => false, 'small.txt' => true]);
});

it('shows a .log file as plain text, with each time as a relative time and the full time in the tooltip', function () {
    $this->travelTo(Carbon\Carbon::parse('2026-11-01T12:00:00Z'));
    $id = $this->init();
    $this->dfr([$id, 'write', 'work.log'], "2026-11-01T10:00:00Z session 1\n2026-11-01T11:59:00Z <b>old</b>\nno time here\n");

    $this->get("/things/$id")
        ->assertOk()
        ->assertSee('<div class="dfr-log">'
            .'<time datetime="2026-11-01T10:00:00Z" title="2026-11-01T10:00:00Z" class="dfr-log-time">2 hours ago</time> session 1'."\n"
            .'<time datetime="2026-11-01T11:59:00Z" title="2026-11-01T11:59:00Z" class="dfr-log-time">1 minute ago</time> &lt;b&gt;old&lt;/b&gt;'."\n"
            ."no time here\n</div>", false);
});

it('opens the folder of the thing in Finder', function () {
    $id = $this->init();
    $opened = [];
    $this->app->instance(OpenFolder::class, new class($opened) implements OpenFolder
    {
        /** @param  list<string>  $opened */
        public function __construct(private array &$opened) {}

        public function __invoke(string $folder): void
        {
            $this->opened[] = $folder;
        }
    });

    Livewire::test(ThingPage::class, ['id' => $id])
        ->assertSeeHtml('wire:click="openFolder"')
        ->call('openFolder');

    expect($opened)->toBe(["$this->home/.dfr/things/$id"]);
});

it('shows the current session title in place of the session ID in work.log', function () {
    $id = $this->init();
    $this->dfr([$id, 'work:log', 'Did it.'], env: ['CLAUDE_CODE_SESSION_ID' => 'aaa-1']);
    writeTranscript($this->home, 'aaa-1', 'Old title', 'Fix the <cart>');

    $this->get("/things/$id")
        ->assertOk()
        ->assertSee('session 1 <span title="aaa-1">Fix the &lt;cart&gt;</span>', false)
        ->assertDontSee('Old title');
});

it('shows the session ID in work.log when the session has no title', function () {
    $id = $this->init();
    $this->dfr([$id, 'work:log', 'Did it.'], env: ['CLAUDE_CODE_SESSION_ID' => 'bbb-2']);

    $this->get("/things/$id")
        ->assertOk()
        ->assertSee('session 1 <span title="bbb-2">bbb-2</span>', false);
});

it('lists the sessions of a thing under the projects', function () {
    $repository = $this->makeRepository('shop');
    $id = trim($this->dfr(['init', 'test'], folder: $repository)->getOutput());
    $this->dfr([$id, 'work:log', 'First.'], env: ['CLAUDE_CODE_SESSION_ID' => 'aaa-1']);
    $this->dfr([$id, 'work:log', 'Second.'], env: ['CLAUDE_CODE_SESSION_ID' => 'bbb-2']);
    $this->dfr([$id, 'read:all']);
    writeTranscript($this->home, 'aaa-1', 'Fix the cart');

    $this->withSession(['dfr.project' => null])->get("/things/$id")
        ->assertOk()
        ->assertSeeInOrder(['Projects', realpath($repository), 'Sessions', 'bbb-2', 'Fix the cart'])
        ->assertDontSee('>unknown<', false);
});

it('links each session that the desktop app knows to the session in the app, with its status', function () {
    $id = $this->init();
    $this->dfr([$id, 'work:log', 'First.'], env: ['CLAUDE_CODE_SESSION_ID' => 'aaa-1']);
    $this->dfr([$id, 'work:log', 'Second.'], env: ['CLAUDE_CODE_SESSION_ID' => 'bbb-2']);
    $this->dfr([$id, 'work:log', 'Third.'], env: ['CLAUDE_CODE_SESSION_ID' => 'ccc-3']);
    $this->dfr([$id, 'work:log', 'Fourth.'], env: ['CLAUDE_CODE_SESSION_ID' => 'ddd-4']);
    @mkdir("$this->home/claude-code-sessions/account/org", 0777, true);
    $writeAppFile = fn (string $app, string $cli, string $more) => file_put_contents(
        "$this->home/claude-code-sessions/account/org/$app.json",
        '{"sessionId":"'.$app.'","cliSessionId":"'.$cli.'","cwd":"/x"'.$more.'}',
    );
    $writeAppFile('local_idle', 'aaa-1', ',"isArchived":false');
    $writeAppFile('local_running', 'bbb-2', ',"isArchived":false,"turnOpenAt":1797871442039');
    $writeAppFile('local_archived', 'ccc-3', ',"isArchived":true');

    // The session that was active last is first.
    $this->get("/things/$id")
        ->assertOk()
        ->assertSeeInOrder(['ddd-4', 'ccc-3', 'Archived', 'session=local_archived', 'bbb-2', 'Running', 'session=local_running', 'aaa-1', 'session=local_idle'], false)
        ->assertDontSee('session=ddd-4', false);
});

it('shows the search results in the sidebar, with the lines that match', function () {
    $match = $this->init('Login page');
    $other = $this->init('Other thing');
    $this->dfr([$match, 'write', 'plan.md'], "Add the login button\n");
    $this->dfr([$other, 'write', 'plan.md'], "Nothing here\n");

    Livewire::test(ThingList::class)
        ->set('search', 'login button')
        ->assertSee('Login page')
        ->assertSee('plan.md:1 Add the login button')
        ->assertDontSee('Other thing');
});

it('keeps the search text in the session, so the results stay on the next page', function () {
    $this->init('Login page');

    Livewire::test(ThingList::class)->set('search', 'login');

    Livewire::test(ThingList::class)
        ->assertSet('search', 'login')
        ->assertSee('Login page');
});

it('says so when no thing matches the search', function () {
    $this->init('Login page');

    Livewire::test(ThingList::class)
        ->set('search', 'nothing')
        ->assertSee('No thing or shared fact contains all the words.');
});

it('shows the error in the sidebar when the search fails', function () {
    $this->init('Login page');
    $this->app->instance(FindLines::class, new class implements FindLines
    {
        public function __invoke(array $paths, array $words): array
        {
            throw new RuntimeException('ripgrep failed: rg: not found');
        }
    });

    Livewire::test(ThingList::class)
        ->set('search', 'login')
        ->assertSee('The search failed: ripgrep failed: rg: not found');
});
