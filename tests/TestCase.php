<?php

namespace Williamug\Versioning\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use Orchestra\Testbench\TestCase as Orchestra;
use Williamug\Versioning\VersioningServiceProvider;

abstract class TestCase extends Orchestra
{
    /** An empty directory that the package treats as the application root. */
    protected string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/versioning_'.bin2hex(random_bytes(6));
        mkdir($this->root);

        config()->set('versioning.repository_path', $this->root);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [VersioningServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    /** Simulate a deployment that ships version files. */
    public function deploy(string $tag, ?string $commit = null): void
    {
        file_put_contents($this->root.'/version.txt', $tag."\n");

        if ($commit !== null) {
            file_put_contents($this->root.'/commit.txt', $commit."\n");
        }
    }

    public function git(string ...$arguments): string
    {
        return trim(Process::path($this->root)->run([
            'git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', '-c', 'commit.gpgsign=false', ...$arguments,
        ])->throw()->output());
    }

    public function gitCommit(): void
    {
        $this->git('commit', '--quiet', '--allow-empty', '--message=Test');
    }

    public function enableDatabase(): void
    {
        config()->set('versioning.use_database', true);

        (include __DIR__.'/../database/migrations/create_app_versions_table.php.stub')->up();
    }

    /** Start a new request: scoped instances are dropped, the cache is kept. */
    public function nextRequest(): void
    {
        $this->app->forgetScopedInstances();
    }
}
