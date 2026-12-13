<?php

declare(strict_types=1);

use Domain\Dfr\Actions\LoadDfrFolder;

it('fails when the home folder is not known', function () {
    // Without the check, the things would be read from "/.dfr".
    (new LoadDfrFolder)('');
})->throws(RuntimeException::class);
