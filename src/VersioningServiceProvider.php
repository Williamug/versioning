<?php

namespace Williamug\Versioning;

use Illuminate\View\Compilers\BladeCompiler;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Williamug\Versioning\Commands\ClearVersionCommand;
use Williamug\Versioning\Commands\StoreVersionCommand;

class VersioningServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('versioning')
            ->hasConfigFile()
            ->hasMigration('create_app_versions_table')
            ->hasCommands(StoreVersionCommand::class, ClearVersionCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(VersionManager::class);

        $this->callAfterResolving('blade.compiler', function (BladeCompiler $blade): void {
            $blade->directive('app_version', fn (?string $format): string => "<?php echo e(app_version({$format})); ?>");
            $blade->directive('app_version_tag', fn (): string => "<?php echo e(app_version('tag')); ?>");
            $blade->directive('app_version_full', fn (): string => "<?php echo e(app_version('full')); ?>");
            $blade->directive('app_version_commit', fn (): string => "<?php echo e(app_version('commit')); ?>");
        });
    }
}
