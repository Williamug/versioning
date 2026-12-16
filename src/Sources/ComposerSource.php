<?php

namespace Williamug\Versioning\Sources;

use Williamug\Versioning\Version;

/**
 * Reads the "version" field of the application's composer.json.
 */
class ComposerSource implements Source
{
    public function resolve(): ?Version
    {
        $path = config('versioning.repository_path').'/composer.json';

        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $composer = json_decode((string) file_get_contents($path), true);
        $version = is_array($composer) ? ($composer['version'] ?? null) : null;

        return is_string($version) && $version !== '' ? new Version($version) : null;
    }
}
