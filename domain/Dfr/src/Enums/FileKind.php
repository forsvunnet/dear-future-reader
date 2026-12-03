<?php

declare(strict_types=1);

namespace Domain\Dfr\Enums;

/**
 * How the Web UI shows a context file. The type of the file picks the kind.
 */
enum FileKind
{
    case Markdown;
    case Log;
    case Table;
    case Text;
    case Code;

    /**
     * Null for a type that the Web UI does not show. Such a file can be binary.
     */
    public static function of(string $fileName): ?self
    {
        return match (pathinfo($fileName, PATHINFO_EXTENSION)) {
            'md' => self::Markdown,
            'log' => self::Log,
            'csv', 'tsv', 'xlsx' => self::Table,
            'txt' => self::Text,
            'sql', 'py' => self::Code,
            default => null,
        };
    }
}
