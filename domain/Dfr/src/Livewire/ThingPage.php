<?php

declare(strict_types=1);

namespace Domain\Dfr\Livewire;

use Domain\Dfr\Actions\AppendLog;
use Domain\Dfr\Actions\MatchingFacts;
use Domain\Dfr\Actions\OrderedFiles;
use Domain\Dfr\Actions\ParseTodoLists;
use Domain\Dfr\Actions\ReadTableAsCsv;
use Domain\Dfr\Actions\ReadTableAsTsv;
use Domain\Dfr\Actions\ReadTablePage;
use Domain\Dfr\Actions\ReadThing;
use Domain\Dfr\Actions\RenderBody;
use Domain\Dfr\Actions\RenderCode;
use Domain\Dfr\Actions\RenderLog;
use Domain\Dfr\Actions\RenderTable;
use Domain\Dfr\Actions\SaveFileIfUnchanged;
use Domain\Dfr\Actions\SplitFrontmatter;
use Domain\Dfr\Actions\ThingProjects;
use Domain\Dfr\Actions\ThingSessions;
use Domain\Dfr\Actions\ToggleTodoItem;
use Domain\Dfr\Contracts\OpenFolder;
use Domain\Dfr\Contracts\ReadGitCommitChanges;
use Domain\Dfr\Contracts\ReadGitCommitHeader;
use Domain\Dfr\Contracts\RevealFile;
use Domain\Dfr\Data\Document;
use Domain\Dfr\Data\GitCommit;
use Domain\Dfr\Data\LogEntry;
use Domain\Dfr\Data\TablePage;
use Domain\Dfr\Data\Thing;
use Domain\Dfr\Data\TodoList;
use Domain\Dfr\Enums\FileKind;
use Domain\Dfr\Enums\TablePageSize;
use ErrorException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use RuntimeException;

/**
 * The page that shows the context files of a thing, and lets you edit one file at a time.
 */
#[Layout('dfr::layout')]
class ThingPage extends Component
{
    #[Locked]
    public string $id;

    /** The file that is open in the editor, or null when no file is open. */
    #[Locked]
    public ?string $editing = null;

    /** The sha1 of the file when it was opened in the editor. */
    #[Locked]
    public string $oldHash = '';

    public string $content = '';

    /** The hash of the commit that is open in the panel, or null when the panel is closed. */
    #[Locked]
    public ?string $openCommit = null;

    public ?string $error = null;

    /**
     * The page that shows for each table file. A file that is not in the list shows page 1.
     *
     * @var array<string, int>
     */
    #[Locked]
    public array $tablePages = [];

    /**
     * The number of rows on a page for each table file, from TablePageSize. A file that is not in the list shows the smallest page.
     *
     * @var array<string, int>
     */
    #[Locked]
    public array $tablePageSizes = [];

    /**
     * The files that are folded shut. The session keeps them for each thing, so they stay shut when the page opens again.
     *
     * @var list<string>
     */
    #[Locked]
    public array $foldedFiles = [];

    /** The reason the last tick from the browser failed. */
    #[Locked]
    public ?string $tickError = null;

    private ReadThing $readThing;

    private OrderedFiles $orderedFiles;

    private SplitFrontmatter $splitFrontmatter;

    private SaveFileIfUnchanged $saveFile;

    private AppendLog $appendLog;

    private ParseTodoLists $parseTodoLists;

    private RenderBody $renderBody;

    private ReadTablePage $readTablePage;

    private ReadTableAsCsv $readTableAsCsv;

    private ReadTableAsTsv $readTableAsTsv;

    private RenderTable $renderTable;

    private RenderCode $renderCode;

    private RenderLog $renderLog;

    private ToggleTodoItem $toggleTodoItem;

    private ThingProjects $thingProjects;

    private ThingSessions $thingSessions;

    private ReadGitCommitHeader $readGitCommitHeader;

    private ReadGitCommitChanges $readGitCommitChanges;

    private OpenFolder $openFolder;

    private RevealFile $revealFile;

    private MatchingFacts $matchingFacts;

    // Livewire makes the component itself, so the dependencies come in through boot instead of the constructor.
    public function boot(
        ReadThing $readThing,
        OrderedFiles $orderedFiles,
        SplitFrontmatter $splitFrontmatter,
        SaveFileIfUnchanged $saveFile,
        AppendLog $appendLog,
        ParseTodoLists $parseTodoLists,
        RenderBody $renderBody,
        ReadTablePage $readTablePage,
        ReadTableAsCsv $readTableAsCsv,
        ReadTableAsTsv $readTableAsTsv,
        RenderTable $renderTable,
        RenderCode $renderCode,
        RenderLog $renderLog,
        ToggleTodoItem $toggleTodoItem,
        ThingProjects $thingProjects,
        ThingSessions $thingSessions,
        ReadGitCommitHeader $readGitCommitHeader,
        ReadGitCommitChanges $readGitCommitChanges,
        OpenFolder $openFolder,
        RevealFile $revealFile,
        MatchingFacts $matchingFacts,
    ): void {
        $this->readThing = $readThing;
        $this->orderedFiles = $orderedFiles;
        $this->splitFrontmatter = $splitFrontmatter;
        $this->saveFile = $saveFile;
        $this->appendLog = $appendLog;
        $this->parseTodoLists = $parseTodoLists;
        $this->renderBody = $renderBody;
        $this->readTablePage = $readTablePage;
        $this->readTableAsCsv = $readTableAsCsv;
        $this->readTableAsTsv = $readTableAsTsv;
        $this->renderTable = $renderTable;
        $this->renderCode = $renderCode;
        $this->renderLog = $renderLog;
        $this->toggleTodoItem = $toggleTodoItem;
        $this->thingProjects = $thingProjects;
        $this->thingSessions = $thingSessions;
        $this->readGitCommitHeader = $readGitCommitHeader;
        $this->readGitCommitChanges = $readGitCommitChanges;
        $this->openFolder = $openFolder;
        $this->revealFile = $revealFile;
        $this->matchingFacts = $matchingFacts;
    }

    public function mount(): void
    {
        $folded = session("dfr.folded.$this->id");

        // The session can hold an old or a broken value, so only a list of names is used.
        $this->foldedFiles = is_array($folded) ? array_values(array_filter($folded, 'is_string')) : [];
    }

    // The Web UI runs on the computer of the person, so the folder opens on the same screen as the browser.
    public function openFolder(): void
    {
        ($this->openFolder)($this->thing()->folder);
    }

    public function revealFile(string $fileName): void
    {
        // Only a table file in the list can show, so the name cannot point outside the folder of the thing.
        if (! $this->isTableFile($fileName)) {
            return;
        }

        ($this->revealFile)($this->thing()->folder.'/'.$fileName);
    }

    /**
     * The details element in the browser folds the file. This keeps the state for the next render and the next visit.
     */
    #[Renderless]
    public function foldFile(string $fileName, bool $folded): void
    {
        $files = ($this->orderedFiles)($this->thing());

        // Only a file in the list can fold, so the list cannot grow without end.
        if (! in_array($fileName, $files, true)) {
            return;
        }

        // A file that is no longer in the thing leaves the list.
        $others = array_diff($this->foldedFiles, [$fileName]);
        $this->foldedFiles = array_values(array_intersect($folded ? [...$others, $fileName] : $others, $files));
        session()->put("dfr.folded.$this->id", $this->foldedFiles);
    }

    public function showCommit(string $hash): void
    {
        // Only a commit of the thing can open, so the browser cannot read other commits.
        if ($this->commit($hash) === null) {
            return;
        }

        $this->openCommit = $hash;
    }

    public function closeCommit(): void
    {
        $this->openCommit = null;
    }

    public function showTablePage(string $fileName, int $page): void
    {
        // Only a file in the list has a page, so the list of pages cannot grow without end.
        if (! in_array($fileName, ($this->orderedFiles)($this->thing()), true)) {
            return;
        }

        $this->tablePages[$fileName] = max(1, $page);
    }

    /**
     * The page changes so that the first row that showed is still on the page.
     *
     * @param  string  $size  The value of the list in the browser.
     */
    public function setTablePageSize(string $fileName, string $size): void
    {
        $newSize = TablePageSize::tryFrom((int) $size);

        // Only a file in the list has a page size, so the list cannot grow without end.
        if ($newSize === null || ! in_array($fileName, ($this->orderedFiles)($this->thing()), true)) {
            return;
        }

        $firstRowIndex = (($this->tablePages[$fileName] ?? 1) - 1) * $this->tablePageSize($fileName);
        $this->tablePageSizes[$fileName] = $newSize->value;
        $this->tablePages[$fileName] = intdiv($firstRowIndex, $newSize->value) + 1;
    }

    /**
     * The full text of a table file for the copy buttons, as CSV or as TSV.
     * The page has only the rows of one page, so the browser asks for the full file here.
     */
    #[Renderless]
    public function fileText(string $fileName, string $format): string
    {
        $thing = $this->thing();

        // Only a table file in the list can be read, so the name cannot point outside the folder of the thing.
        if (! $this->isTableFile($fileName)) {
            return '';
        }

        $path = "$thing->folder/$fileName";

        try {
            return $format === 'tsv' ? ($this->readTableAsTsv)($path) : ($this->readTableAsCsv)($path);
        } catch (RuntimeException|ErrorException) {
            return '';
        }
    }

    public function edit(string $fileName): void
    {
        $thing = $this->thing();

        // Only a file in the list can be opened, so the name cannot point outside the folder of the thing.
        if (! in_array($fileName, ($this->orderedFiles)($thing), true)) {
            return;
        }

        if (! $this->canEdit("$thing->folder/$fileName")) {
            return;
        }

        $this->editing = $fileName;
        $this->content = (string) file_get_contents("$thing->folder/$fileName");
        $this->oldHash = sha1($this->content);
        $this->error = null;
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->content = '';
        $this->error = null;
    }

    public function save(): void
    {
        if ($this->editing === null) {
            return;
        }

        $thing = $this->thing();

        // The textarea sends line breaks as "\r\n". The files from the CLI use "\n".
        $content = str_replace("\r\n", "\n", $this->content);

        if (! ($this->saveFile)($thing, $this->editing, $this->oldHash, $content)) {
            // Keep the text in the editor, so the person does not lose it.
            $this->error = "$this->editing changed after you opened it. Copy your text, then cancel and open the file again.";

            return;
        }

        ($this->appendLog)($thing, new LogEntry(
            time: gmdate('Y-m-d\TH:i:s\Z'),
            session: 'web',
            command: 'write',
            arguments: [$this->editing],
            exitCode: 0,
        ));

        $this->cancel();
    }

    /**
     * @param  int  $line  The index of the line of the todo item in the file.
     * @param  string  $hash  The sha1 of the file when the page loaded.
     */
    public function tick(string $fileName, int $line, string $hash): void
    {
        $thing = $this->thing();

        // Only a file in the list can change, so the name cannot point outside the folder of the thing.
        if (! in_array($fileName, ($this->orderedFiles)($thing), true)) {
            $this->tickError = "$fileName is not a file of this thing.";

            return;
        }

        $result = ($this->toggleTodoItem)($thing, $fileName, $line, $hash);
        $this->tickError = $result->errors[0] ?? null;

        if ($result->items === []) {
            return;
        }

        ($this->appendLog)($thing, new LogEntry(
            time: gmdate('Y-m-d\TH:i:s\Z'),
            session: 'web',
            command: $result->items[0]->ticked ? 'todo untick' : 'todo tick',
            arguments: [$result->items[0]->text],
            exitCode: 0,
        ));
    }

    public function render(): View
    {
        $thing = $this->thing();
        $documents = [];
        $bodies = [];
        $progress = [];
        $times = [];
        $editable = [];
        $kinds = [];
        $rowCounts = [];

        foreach (($this->orderedFiles)($thing) as $fileName) {
            $path = "$thing->folder/$fileName";
            $times[$fileName] = filemtime($path) ?: 0;
            $editable[$fileName] = $this->canEdit($path);

            $kind = FileKind::of($fileName);
            $kinds[$fileName] = $kind;
            $documents[$fileName] = new Document(null, '');

            // A file of another type can be binary, so the page does not read it.
            if ($kind === null) {
                $bodies[$fileName] = '<p class="dfr-muted">The Web UI does not show this type of file.</p>';

                continue;
            }

            // A table file can be large, so only the rows of one page are read.
            if ($kind === FileKind::Table) {
                $page = $this->tablePage($fileName, $path);
                // A broken file, like a spreadsheet that is not a zip, shows a message in place of the table.
                $bodies[$fileName] = $page === null ? '<p class="dfr-muted">The Web UI cannot read this file.</p>' : ($this->renderTable)($fileName, $page);

                if ($page !== null) {
                    $rowCounts[$fileName] = $page->totalRows;
                }

                continue;
            }

            $content = (string) file_get_contents($path);

            if ($kind === FileKind::Text) {
                $bodies[$fileName] = '<pre><code>'.e($content).'</code></pre>';

                continue;
            }

            if ($kind === FileKind::Code) {
                $bodies[$fileName] = ($this->renderCode)($fileName, $content);

                continue;
            }

            $documents[$fileName] = ($this->splitFrontmatter)($content);

            if ($kind === FileKind::Log) {
                $bodies[$fileName] = ($this->renderLog)($content);

                continue;
            }

            $items = array_merge(...array_map(fn (TodoList $list) => $list->items, ($this->parseTodoLists)($fileName, $content)));
            $bodies[$fileName] = ($this->renderBody)($fileName, $content, $items);

            if ($items !== []) {
                $progress[$fileName] = count(array_filter($items, fn ($item) => $item->ticked)).'/'.count($items);
            }
        }

        // The commit that was connected last is first.
        // ponytail: one git process for each commit on each render. Read all hashes of a repository in one `git show` when a thing has many commits.
        $commits = array_reverse($thing->commits);
        $openCommit = $this->openCommit === null ? null : $this->commit($this->openCommit);

        return view('dfr::thing-page', [
            'thing' => $thing,
            'parent' => $thing->parent === null ? null : ($this->readThing)($thing->parent),
            'projects' => ($this->thingProjects)($thing),
            'sessions' => ($this->thingSessions)($thing),
            'facts' => ($this->matchingFacts)($thing),
            'documents' => $documents,
            'bodies' => $bodies,
            'progress' => $progress,
            'times' => $times,
            'editable' => $editable,
            'kinds' => $kinds,
            'rowCounts' => $rowCounts,
            // Files that changed in the same second as the newest file all count as changed last.
            'lastTime' => max([0, ...$times]),
            'commits' => $commits,
            'headers' => array_map(fn (GitCommit $commit) => ($this->readGitCommitHeader)($commit), $commits),
            'openHeader' => $openCommit === null ? null : ($this->readGitCommitHeader)($openCommit),
            'openChanges' => $openCommit === null ? [] : ($this->readGitCommitChanges)($openCommit),
        ])->title($thing->name);
    }

    // A large file, like a data export, is too large to change in a textarea. An XLSX file is binary.
    private function canEdit(string $path): bool
    {
        return FileKind::of($path) !== null
            && ! str_ends_with($path, '.xlsx')
            && (filesize($path) ?: 0) <= 1024 * 1024;
    }

    // Null when the file is broken, like a spreadsheet that is not a zip.
    private function tablePage(string $fileName, string $path): ?TablePage
    {
        try {
            return ($this->readTablePage)($path, $this->tablePages[$fileName] ?? 1, $this->tablePageSize($fileName));
        } catch (RuntimeException|ErrorException) {
            return null;
        }
    }

    private function tablePageSize(string $fileName): int
    {
        return $this->tablePageSizes[$fileName] ?? TablePageSize::Small->value;
    }

    private function isTableFile(string $fileName): bool
    {
        return FileKind::of($fileName) === FileKind::Table && in_array($fileName, ($this->orderedFiles)($this->thing()), true);
    }

    private function commit(string $hash): ?GitCommit
    {
        foreach ($this->thing()->commits as $commit) {
            if ($commit->hash === $hash) {
                return $commit;
            }
        }

        return null;
    }

    private function thing(): Thing
    {
        return ($this->readThing)($this->id) ?? abort(404);
    }
}
