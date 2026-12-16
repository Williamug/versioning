<?php

namespace Williamug\Versioning;

use Illuminate\Support\Facades\Cache;
use Throwable;
use Williamug\Versioning\Sources\ComposerSource;
use Williamug\Versioning\Sources\DatabaseSource;
use Williamug\Versioning\Sources\FileSource;
use Williamug\Versioning\Sources\GitSource;
use Williamug\Versioning\Sources\Source;

/**
 * Finds the application version. Displaying a version must never break the
 * application, so failing sources and cache stores are reported and skipped.
 */
class VersionManager
{
    /** @var list<Source> */
    private readonly array $sources;

    private ?Version $resolved = null;

    public function __construct(
        private readonly FileSource $files,
        DatabaseSource $database,
        GitSource $git,
        ComposerSource $composer,
    ) {
        $this->sources = [$database, $files, $git, $composer];
    }

    public function tag(): string
    {
        return (string) $this->current()->format(Format::Tag);
    }

    public function full(): string
    {
        return (string) $this->current()->format(Format::Full);
    }

    /**
     * The short commit hash, or null when it is unknown.
     */
    public function commit(): ?string
    {
        return $this->current()->format(Format::Commit);
    }

    public function tagWithCommit(): string
    {
        return (string) $this->current()->format(Format::TagCommit);
    }

    /**
     * @param Format|string|null $format Defaults to the "versioning.format" config value.
     */
    public function getVersion(Format|string|null $format = null): ?string
    {
        $format ??= (string) config('versioning.format', 'tag');

        return $this->current()->format($format instanceof Format ? $format : Format::from($format));
    }

    public function current(): Version
    {
        $this->resolved ??= $this->remember();

        return $this->resolved->present(
            (string) config('versioning.fallback_version', 'dev'),
            (bool) config('versioning.include_prefix', true),
        );
    }

    public function clearCache(): void
    {
        $this->resolved = null;

        rescue(fn () => Cache::forget($this->cacheKey()));
    }

    private function remember(): Version
    {
        if (!config('versioning.cache.enabled', true)) {
            return $this->resolve()[0];
        }

        $fingerprint = $this->files->fingerprint();
        $cached = rescue(fn () => Cache::get($this->cacheKey()));

        // The fingerprint makes a new version.txt take effect without clearing the cache.
        if (is_array($cached) && $cached['fingerprint'] === $fingerprint) {
            return new Version($cached['tag'], $cached['commit'], $cached['full']);
        }

        [$version, $healthy] = $this->resolve();

        if ($healthy) {
            rescue(fn () => Cache::put(
                $this->cacheKey(),
                ['fingerprint' => $fingerprint, ...get_object_vars($version)],
                (int) config('versioning.cache.ttl', 3600),
            ));
        }

        return $version;
    }

    /**
     * Use the first source that knows the tag. A source that only knows the
     * commit (git without tags) is used when no other source has a tag.
     *
     * @return array{Version, bool} The version, and whether every source that was tried worked.
     */
    private function resolve(): array
    {
        $untagged = null;
        $healthy = true;

        foreach ($this->sources as $source) {
            try {
                $version = $source->resolve();
            } catch (Throwable $e) {
                report($e);
                $healthy = false;

                continue;
            }

            if ($version?->tag !== null) {
                return [$version, $healthy];
            }

            $untagged ??= $version;
        }

        return [$untagged ?? new Version(null), $healthy];
    }

    private function cacheKey(): string
    {
        return (string) config('versioning.cache.key', 'app_version');
    }
}
