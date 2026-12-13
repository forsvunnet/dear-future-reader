<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use RuntimeException;

/**
 * Reads the folder of dfr from ~/.config/dfr/config.json. The default is ~/.dfr. It holds the folders things/ and facts/.
 */
class LoadDfrFolder
{
    public function __invoke(string $home): string
    {
        if ($home === '') {
            throw new RuntimeException('HOME is not set, so the folder of dfr is not known.');
        }

        $configPath = "$home/.config/dfr/config.json";
        $path = '~/.dfr';

        if (is_file($configPath)) {
            $config = json_decode((string) file_get_contents($configPath), true, flags: JSON_THROW_ON_ERROR);
            $path = is_array($config) ? ($config['path'] ?? $path) : null;
        }

        if (! is_string($path) || $path === '') {
            throw new RuntimeException("path in $configPath must be a folder path.");
        }

        if (str_starts_with($path, '~/')) {
            $path = $home.substr($path, 1);
        }

        return rtrim($path, '/');
    }
}
