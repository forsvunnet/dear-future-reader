<?php

declare(strict_types=1);

namespace Domain\Dfr\Tests;

use Domain\Dfr\Actions\ListActiveSessionsInClaudeApp;
use Domain\Dfr\Contracts\ListActiveSessions;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Runs the real dfr script with a temporary home folder, so the tests never touch ~/.dfr.
 */
abstract class DfrTestCase extends TestCase
{
    public string $home;

    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/dfr-test-'.bin2hex(random_bytes(4));
        mkdir($this->home);
        // The sidebar is on every page, so no test may read the real sessions of the Claude desktop app.
        $this->app->instance(ListActiveSessions::class, new ListActiveSessionsInClaudeApp("$this->home/claude-code-sessions"));
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->home);

        parent::tearDown();
    }

    /**
     * @param  list<string>  $arguments
     * @param  ?string  $folder  The current folder of the command. The default is the home folder.
     * @param  array<string, string>  $env
     */
    public function dfr(array $arguments, ?string $input = null, ?string $folder = null, array $env = []): Process
    {
        // false removes the variable, so a test never gets the session of the Claude Code that runs it.
        $env = [...['HOME' => $this->home, 'CLAUDE_CODE_SESSION_ID' => false], ...$env];
        $process = new Process([base_path('dfr'), ...$arguments], $folder ?? $this->home, $env, $input);
        $process->run();

        return $process;
    }

    /**
     * Makes a thing and returns its ID.
     */
    public function init(string $name = 'test'): string
    {
        return trim($this->dfr(['init', $name])->getOutput());
    }

    public function thingFolder(string $id): string
    {
        return "$this->home/.dfr/things/$id";
    }

    /**
     * @return array<mixed> The content of the .thing.json file.
     */
    public function thingData(string $id): array
    {
        return (array) json_decode((string) file_get_contents($this->thingFolder($id).'/.thing.json'), true);
    }

    /**
     * Makes a git repository with one commit and returns its folder.
     */
    public function makeRepository(string $name = 'repository'): string
    {
        $folder = "$this->home/$name";
        mkdir($folder);

        foreach ([['init', '-q'], ['-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '-q', '--allow-empty', '-m', 'first']] as $arguments) {
            (new Process(['git', ...$arguments], $folder, ['HOME' => $this->home]))->mustRun();
        }

        return $folder;
    }

    public function headHash(string $folder): string
    {
        return trim((new Process(['git', 'rev-parse', 'HEAD'], $folder))->mustRun()->getOutput());
    }

    /**
     * Writes a small XLSX file. The first sheet of the workbook is sheet2.xml, so a reader must follow the workbook.
     * sheet1.xml is the second sheet and holds the text "second-sheet".
     *
     * @param  string  $sheetData  The XML inside <sheetData> of the first sheet.
     * @param  list<string>  $sharedStrings
     */
    public function writeXlsx(string $path, string $sheetData, array $sharedStrings = []): void
    {
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $relations = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $strings = implode('', array_map(fn (string $text) => '<si><t>'.htmlspecialchars($text).'</t></si>', $sharedStrings));

        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', "<workbook xmlns=\"$main\" xmlns:r=\"$relations\"><sheets><sheet name=\"First\" sheetId=\"1\" r:id=\"rId7\"/><sheet name=\"Second\" sheetId=\"2\" r:id=\"rId1\"/></sheets></workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId7" Type="worksheet" Target="worksheets/sheet2.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', "<sst xmlns=\"$main\">$strings</sst>");
        $zip->addFromString('xl/worksheets/sheet2.xml', "<worksheet xmlns=\"$main\"><sheetData>$sheetData</sheetData></worksheet>");
        $zip->addFromString('xl/worksheets/sheet1.xml', "<worksheet xmlns=\"$main\"><sheetData><row r=\"1\"><c r=\"A1\" t=\"inlineStr\"><is><t>second-sheet</t></is></c></row></sheetData></worksheet>");
        $zip->close();
    }
}
