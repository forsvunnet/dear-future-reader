<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Contracts\ListActiveSessions;
use Domain\Dfr\Data\ActiveSession;
use Domain\Dfr\Enums\SessionMark;

/**
 * Reads the active sessions from the session files of the Claude desktop app, `claude-code-sessions/ACCOUNT/ORG/local_ID.json`.
 * The Claude desktop app does not document this format, so a file with missing fields is left out or gets no mark.
 * All times in the files are in milliseconds.
 */
class ListActiveSessionsInClaudeApp implements ListActiveSessions
{
    /**
     * @param  string  $sessionsFolder  Like "/Users/me/Library/Application Support/Claude/claude-code-sessions".
     */
    public function __construct(
        private string $sessionsFolder,
    ) {}

    public function __invoke(): array
    {
        $oldest = now()->subDays(7);
        $files = $this->readFilesSince($oldest->getTimestamp());
        $focusTimes = array_map(fn (array $data) => $this->time($data, 'lastFocusedAt'), $files);
        $sessions = [];

        foreach ($files as $data) {
            $id = $data['cliSessionId'] ?? null;
            $desktopId = $data['sessionId'] ?? null;
            $lastUpdated = $this->time($data, 'lastActivityAt');

            // The IDs go into a link and a file path, so they must have only safe characters.
            if (! is_string($id) || ! is_string($desktopId) || preg_match('/^[A-Za-z0-9-]+$/D', $id) !== 1 || preg_match('/^local_[A-Za-z0-9-]+$/D', $desktopId) !== 1) {
                continue;
            }

            if (($data['isArchived'] ?? false) === true || $lastUpdated < $oldest->getTimestampMs()) {
                continue;
            }

            $question = $this->question($data);
            $title = $data['title'] ?? null;
            $project = $data['originCwd'] ?? null;

            $sessions[] = new ActiveSession(
                id: $id,
                desktopId: $desktopId,
                title: is_string($title) && $title !== '' ? $title : $id,
                project: is_string($project) ? $project : '',
                lastUpdated: intdiv($lastUpdated, 1000),
                mark: match (true) {
                    isset($data['turnOpenAt']) => SessionMark::Running,
                    $question !== null => SessionMark::Decision,
                    $this->isUnread($data, $focusTimes) => SessionMark::Unread,
                    default => SessionMark::None,
                },
                question: $question,
            );
        }

        usort($sessions, fn (ActiveSession $a, ActiveSession $b) => $b->lastUpdated <=> $a->lastUpdated);

        return $sessions;
    }

    /**
     * @return list<array<mixed>>
     */
    public function readFilesSince(int $oldest): array
    {
        $files = [];
        // A file can be a megabyte, so only the needed fields stay in memory.
        $fields = array_flip(['sessionId', 'cliSessionId', 'title', 'originCwd', 'isArchived', 'lastActivityAt', 'lastFocusedAt', 'lastTurnEdgeAt', 'latestUserFrameAt', 'turnOpenAt', 'postTurnSummary']);

        foreach (glob("$this->sessionsFolder/*/*/local_*.json") ?: [] as $path) {
            // The app writes the file on each activity, so an old file cannot hold an active session.
            if ((int) @filemtime($path) < $oldest) {
                continue;
            }

            $data = json_decode((string) @file_get_contents($path), true);

            if (is_array($data)) {
                $files[] = array_intersect_key($data, $fields);
            }
        }

        return $files;
    }

    /**
     * @param  array<mixed>  $data
     * @return ?string Null when nothing waits for the person.
     */
    public function question(array $data): ?string
    {
        $summary = $data['postTurnSummary'] ?? null;
        $question = is_array($summary) ? ($summary['needs_action'] ?? null) : null;

        if (! is_string($question) || trim($question) === '' || isset($data['turnOpenAt'])) {
            return null;
        }

        // The summary stays in the file after the person answers.
        if ($this->time($data, 'latestUserFrameAt') > $this->time($data, 'lastTurnEdgeAt')) {
            return null;
        }

        return trim($question);
    }

    /**
     * The app stores only when the person entered a session, not when they left it.
     * The person left before the turn ended when they entered another session in between.
     *
     * ponytail: each file holds only the last focus. A session stays without the mark when the person left the app, or entered the other session again later. Read the state from the app if it gets a documented way.
     *
     * @param  array<mixed>  $data
     * @param  list<int>  $focusTimes  The last focus of each session.
     */
    public function isUnread(array $data, array $focusTimes): bool
    {
        $focused = $this->time($data, 'lastFocusedAt');
        $ended = $this->time($data, 'lastTurnEdgeAt');

        return array_any($focusTimes, fn (int $time) => $time > $focused && $time < $ended);
    }

    /**
     * @param  array<mixed>  $data
     */
    public function time(array $data, string $key): int
    {
        $time = $data[$key] ?? null;

        return is_int($time) ? $time : 0;
    }
}
