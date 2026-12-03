<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\CompactedContent;
use Domain\Dfr\Data\Thing;
use Domain\Dfr\Enums\FileKind;

/**
 * Cuts a file of a thing to the part that `read:all` shows, so that a long file does not fill the context of the reader.
 */
class CompactFile
{
    public function __construct(
        private KeepLastSession $keepLastSession,
        private CompactTable $compactTable,
        private CompactLog $compactLog,
        private CompactMarkdown $compactMarkdown,
    ) {}

    public function __invoke(Thing $thing, string $fileName): CompactedContent
    {
        $path = "$thing->folder/$fileName";
        $kind = FileKind::of($fileName);

        $result = match (true) {
            $fileName === 'work.log' => $this->workLog((string) file_get_contents($path)),
            $kind === FileKind::Table => ($this->compactTable)($path),
            $kind === FileKind::Log => ($this->compactLog)((string) file_get_contents($path)),
            $kind === FileKind::Markdown => ($this->compactMarkdown)((string) file_get_contents($path)),
            default => new CompactedContent((string) file_get_contents($path), false),
        };

        if (strlen($result->text) <= 20 * 1024) {
            return $result;
        }

        // A large file, like a data export, would fill the context of the reader.
        $kilobytes = round(strlen($result->text) / 1024);

        return new CompactedContent("($kilobytes KB, left out.)", true);
    }

    /**
     * Keeps the last session. A long session gets the same cut as a long Markdown file.
     */
    public function workLog(string $content): CompactedContent
    {
        $lastSession = ($this->keepLastSession)($content);
        $result = ($this->compactMarkdown)($lastSession);

        return new CompactedContent($result->text, $result->compacted || $lastSession !== $content);
    }
}
