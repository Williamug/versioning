<?php

use Williamug\Versioning\Models\AppVersion;

return [
    /*
    |--------------------------------------------------------------------------
    | Repository Path
    |--------------------------------------------------------------------------
    |
    | The directory that holds your .git directory, version.txt, commit.txt
    | and composer.json.
    |
    */
    'repository_path' => base_path(),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | The resolved version is cached for "ttl" seconds. A changed version.txt
    | or commit.txt, or a newly stored version, takes effect immediately. After
    | a git based deployment, run "php artisan version:clear".
    |
    */
    'cache' => [
        'enabled' => env('VERSIONING_CACHE_ENABLED', true),
        'ttl' => env('VERSIONING_CACHE_TTL', 3600),
        'key' => 'app_version',
    ],

    /*
    |--------------------------------------------------------------------------
    | Fallback Version
    |--------------------------------------------------------------------------
    |
    | Shown when no version can be found.
    |
    */
    'fallback_version' => env('APP_VERSION', 'dev'),

    /*
    |--------------------------------------------------------------------------
    | Database Storage
    |--------------------------------------------------------------------------
    |
    | Keep a history of deployed versions in the app_versions table. Publish
    | and run the migration before enabling this.
    |
    | With "auto_sync", a new version.txt is recorded automatically the first
    | time the version is read after a deployment. "model" may be replaced by
    | your own class, which must extend AppVersion.
    |
    */
    'use_database' => env('VERSIONING_USE_DATABASE', false),
    'auto_sync' => env('VERSIONING_AUTO_SYNC', true),
    'model' => AppVersion::class,

    /*
    |--------------------------------------------------------------------------
    | Default Format
    |--------------------------------------------------------------------------
    |
    | Used by app_version() and @app_version when no format is given:
    |
    | - 'tag'         v1.0.0
    | - 'full'        v1.0.0-5-gabc1234 (git describe)
    | - 'commit'      abc1234
    | - 'tag-commit'  v1.0.0-abc1234
    |
    */
    'format' => env('VERSIONING_FORMAT', 'tag'),

    /*
    |--------------------------------------------------------------------------
    | Include Prefix
    |--------------------------------------------------------------------------
    |
    | Set to false to display '1.0.0' instead of 'v1.0.0'.
    |
    */
    'include_prefix' => env('VERSIONING_INCLUDE_PREFIX', true),
];
