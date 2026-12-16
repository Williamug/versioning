<?php

namespace Williamug\Versioning\Commands;

use Illuminate\Console\Command;
use Williamug\Versioning\VersionManager;

class ClearVersionCommand extends Command
{
    protected $signature = 'version:clear';

    protected $description = 'Clear the cached application version';

    public function handle(VersionManager $versions): int
    {
        $versions->clearCache();

        $this->components->info('Version cache cleared.');

        return self::SUCCESS;
    }
}
