<?php

namespace Williamug\Versioning\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Williamug\Versioning\Sources\FileSource;
use Williamug\Versioning\VersionManager;

/**
 * @property int $id
 * @property string|null $version_tag
 * @property string|null $version_full
 * @property string|null $commit_hash
 * @property string|null $release_name
 * @property Carbon|null $deployed_at
 * @property array<string, mixed>|null $metadata
 */
class AppVersion extends Model
{
    protected $table = 'app_versions';

    protected $fillable = [
        'version_tag',
        'version_full',
        'commit_hash',
        'release_name',
        'deployed_at',
        'metadata',
    ];

    protected $casts = [
        'deployed_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => app(VersionManager::class)->clearCache());
        static::deleted(fn () => app(VersionManager::class)->clearCache());
    }

    /**
     * The model class set in the config.
     *
     * @return class-string<self>
     */
    public static function configured(): string
    {
        $model = config('versioning.model') ?? self::class;

        if (!is_string($model) || !is_a($model, self::class, true)) {
            throw new InvalidArgumentException('The "versioning.model" config value must be a class that extends '.self::class.'.');
        }

        return $model;
    }

    /**
     * The most recently deployed version.
     */
    public static function current(): ?static
    {
        return static::query()->latest('deployed_at')->latest('id')->first();
    }

    /**
     * Record a deployed version and make it the current one.
     *
     * @param array<string, mixed> $metadata
     */
    public static function store(
        string $tag,
        ?string $full = null,
        ?string $commit = null,
        ?string $releaseName = null,
        ?array $metadata = null,
    ): static {
        return static::query()->create([
            'version_tag' => $tag,
            'version_full' => $full,
            'commit_hash' => $commit,
            'release_name' => $releaseName,
            'deployed_at' => now(),
            // Lets auto-sync tell files that were already there from a new deployment.
            'metadata' => [...$metadata ?? [], 'version_files' => app(FileSource::class)->fingerprint()],
        ]);
    }
}
