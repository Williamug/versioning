<?php

namespace Williamug\Versioning\Sources;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Williamug\Versioning\Models\AppVersion;
use Williamug\Versioning\Version;

class DatabaseSource implements Source
{
    public function __construct(private readonly FileSource $files) {}

    public function resolve(): ?Version
    {
        if (!config('versioning.use_database')) {
            return null;
        }

        $model = AppVersion::configured();
        $current = $model::current();

        if (config('versioning.auto_sync') && $this->needsSync($current)) {
            $current = $this->sync($model);
        }

        return $current === null ? null : new Version(
            $current->version_tag,
            $current->commit_hash,
            $current->version_full,
        );
    }

    /**
     * The files are only recorded when they changed after the latest version was
     * stored. A version stored by hand therefore stays current until the next deployment.
     */
    private function needsSync(?AppVersion $current): bool
    {
        $files = $this->files->resolve();

        if ($files === null) {
            return false;
        }

        if ($current === null) {
            return true;
        }

        if (($current->metadata['version_files'] ?? null) === $this->files->fingerprint()) {
            return false;
        }

        return $current->version_tag !== $files->tag || !$this->sameCommit($current->commit_hash, $files->commit);
    }

    /**
     * Compare hashes that may be abbreviated. An unknown hash matches any other.
     */
    private function sameCommit(?string $a, ?string $b): bool
    {
        return $a === null || $b === null || str_starts_with($a, $b) || str_starts_with($b, $a);
    }

    /**
     * @param class-string<AppVersion> $model
     */
    private function sync(string $model): ?AppVersion
    {
        $record = function () use ($model): ?AppVersion {
            $current = $model::current();
            $files = $this->files->resolve();

            // Another request may have recorded the files while we waited for the lock.
            if ($files?->tag === null || !$this->needsSync($current)) {
                return $current;
            }

            return $model::store(
                tag: $files->tag,
                commit: $files->commit,
                metadata: ['auto_synced' => true],
            );
        };

        return Cache::getStore() instanceof LockProvider
            ? Cache::lock('versioning_sync', 10)->block(5, $record)
            : $record();
    }
}
