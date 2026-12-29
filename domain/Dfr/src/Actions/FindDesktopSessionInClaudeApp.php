<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Contracts\FindDesktopSession;
use Domain\Dfr\Data\DesktopSession;
use Domain\Dfr\Enums\DesktopSessionStatus;

/**
 * Finds a session in the session files of the Claude desktop app, `claude-code-sessions/ACCOUNT/ORG/local_ID.json`.
 * Each file starts with "sessionId" and "cliSessionId". "turnOpenAt" is in the file while a turn runs.
 * The Claude desktop app does not document this format.
 */
class FindDesktopSessionInClaudeApp implements FindDesktopSession
{
    /** @var ?array<string, string> The path of the app file by the Claude Code session ID. */
    private ?array $paths = null;

    /**
     * @param  string  $sessionsFolder  Like "/Users/me/Library/Application Support/Claude/claude-code-sessions".
     */
    public function __construct(
        private string $sessionsFolder,
    ) {}

    public function __invoke(string $session): ?DesktopSession
    {
        $this->paths ??= $this->readPaths();
        $path = $this->paths[$session] ?? null;

        if ($path === null) {
            return null;
        }

        // The status fields can be far into the file, so this reads all of it. Only the sessions of one thing get here.
        $data = json_decode((string) @file_get_contents($path), true);

        if (! is_array($data) || ! is_string($data['sessionId'] ?? null)) {
            return null;
        }

        // ponytail: when the app stops during a turn, "turnOpenAt" can stay, and the session shows as running. Compare with the time of the last change of the transcript if this happens.
        $status = match (true) {
            ($data['isArchived'] ?? false) === true => DesktopSessionStatus::Archived,
            isset($data['turnOpenAt']) => DesktopSessionStatus::Running,
            default => DesktopSessionStatus::Idle,
        };

        return new DesktopSession($data['sessionId'], $status);
    }

    /**
     * @return array<string, string>
     */
    public function readPaths(): array
    {
        $paths = [];

        // ponytail: reads the start of each session file of the app once per request, about 1000 files. Cache the map by the mtime of the folders when the page gets slow.
        foreach (glob("$this->sessionsFolder/*/*/local_*.json") ?: [] as $path) {
            // The file can be large, but the IDs are at its start.
            $start = (string) @file_get_contents($path, length: 2048);

            if (preg_match('/"sessionId":"local_[A-Za-z0-9-]+"/', $start) !== 1) {
                continue;
            }

            if (preg_match('/"cliSessionId":"([A-Za-z0-9-]+)"/', $start, $cli) !== 1) {
                continue;
            }

            $paths[$cli[1]] = $path;
        }

        return $paths;
    }
}
