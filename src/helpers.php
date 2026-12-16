<?php

use Williamug\Versioning\Format;
use Williamug\Versioning\VersionManager;

if (!function_exists('app_version')) {
    /**
     * Get the application version.
     *
     * @param Format|string|null $format 'tag', 'full', 'commit' or 'tag-commit'. Defaults to the configured format.
     */
    function app_version(Format|string|null $format = null): ?string
    {
        return app(VersionManager::class)->getVersion($format);
    }
}
