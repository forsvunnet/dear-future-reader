<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Contracts\FindDesktopSession;

/**
 * Finds the desktop app ID of a session in the session files of the Claude desktop app,
 * `claude-code-sessions/ACCOUNT/ORG/local_ID.json`. Each file starts with "sessionId" and "cliSessionId".
 * The Claude desktop app does not document this format.
 */
class FindDesktopSessionInClaudeApp implements FindDesktopSession
{
    /** @var ?array<string, string> The desktop app ID by the Claude Code session ID. */
    private ?array $ids = null;

    /**
     * @param  string  $sessionsFolder  Like "/Users/me/Library/Application Support/Claude/claude-code-sessions".
     */
    public function __construct(
        private string $sessionsFolder,
    ) {}

    public function __invoke(string $session): ?string
    {
        $this->ids ??= $this->readIds();

        return $this->ids[$session] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function readIds(): array
    {
        $ids = [];

        // ponytail: reads the start of each session file of the app once per request, about 1000 files. Cache the map by the mtime of the folders when the page gets slow.
        foreach (glob("$this->sessionsFolder/*/*/local_*.json") ?: [] as $path) {
            // The file can be large, but the two IDs are in its first few hundred bytes.
            $start = (string) @file_get_contents($path, length: 1024);

            if (preg_match('/"sessionId":"(local_[A-Za-z0-9-]+)"/', $start, $app) !== 1) {
                continue;
            }

            if (preg_match('/"cliSessionId":"([A-Za-z0-9-]+)"/', $start, $cli) !== 1) {
                continue;
            }

            $ids[$cli[1]] = $app[1];
        }

        return $ids;
    }
}
