<?php

namespace Williamug\Versioning\Sources;

use Williamug\Versioning\Version;

/**
 * Reads version.txt and commit.txt, for deployments without a .git directory.
 */
class FileSource implements Source
{
    public function resolve(): ?Version
    {
        $tag = $this->read('version.txt');

        return $tag === null ? null : new Version($tag, $this->read('commit.txt'));
    }

    /**
     * Identifies the contents of the version files, so that a deployment can be detected.
     */
    public function fingerprint(): ?string
    {
        $version = $this->resolve();

        return $version === null ? null : md5($version->tag.'|'.$version->commit);
    }

    private function read(string $file): ?string
    {
        $path = config('versioning.repository_path').'/'.$file;

        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $contents = trim((string) file_get_contents($path));

        return $contents === '' ? null : $contents;
    }
}
