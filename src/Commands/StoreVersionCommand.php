<?php

namespace Williamug\Versioning\Commands;

use Illuminate\Console\Command;
use Williamug\Versioning\Models\AppVersion;

class StoreVersionCommand extends Command
{
    protected $signature = 'version:store
                            {tag : The version tag (e.g. v1.0.0)}
                            {--commit= : The commit hash}
                            {--full= : The full version string}
                            {--release= : The release name}';

    protected $description = 'Store the deployed application version in the database';

    public function handle(): int
    {
        /** @var string $tag */
        $tag = $this->argument('tag');

        /** @var array{commit: string|null, full: string|null, release: string|null} $options */
        $options = $this->options();

        AppVersion::configured()::store(
            tag: $tag,
            full: $options['full'],
            commit: $options['commit'],
            releaseName: $options['release'],
            metadata: ['stored_by' => 'artisan'],
        );

        $this->components->info("Version {$tag} stored.");

        if (!config('versioning.use_database')) {
            $this->components->warn('It will not be displayed until VERSIONING_USE_DATABASE is enabled.');
        }

        return self::SUCCESS;
    }
}
