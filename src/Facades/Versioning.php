<?php

namespace Williamug\Versioning\Facades;

use Illuminate\Support\Facades\Facade;
use Williamug\Versioning\VersionManager;

/**
 * @method static string tag()
 * @method static string full()
 * @method static string|null commit()
 * @method static string tagWithCommit()
 * @method static string|null getVersion(\Williamug\Versioning\Format|string|null $format = null)
 * @method static \Williamug\Versioning\Version current()
 * @method static void clearCache()
 *
 * @see VersionManager
 */
class Versioning extends Facade
{
    // The manager is scoped to a request or job, so the facade must not hold on to it.
    protected static $cached = false;

    protected static function getFacadeAccessor(): string
    {
        return VersionManager::class;
    }
}
