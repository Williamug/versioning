<?php

use Williamug\Versioning\Facades\Versioning;
use Williamug\Versioning\Models\AppVersion;

class CustomAppVersion extends AppVersion {}

function storedTags(): array
{
    return AppVersion::query()->orderBy('id')->pluck('version_tag')->all();
}

it('ignores the database unless it is enabled', function () {
    $this->enableDatabase();
    AppVersion::store('v5.0.0');
    config()->set('versioning.use_database', false);

    expect(Versioning::tag())->toBe('dev');
});

it('falls back to the files when the table is missing', function () {
    config()->set('versioning.use_database', true);
    $this->deploy('v1.0.0');

    expect(Versioning::tag())->toBe('v1.0.0');
});

it('does not cache a version that was found while a source was failing', function () {
    config()->set('versioning.use_database', true);
    expect(Versioning::tag())->toBe('dev');

    $this->enableDatabase();
    AppVersion::query()->toBase()->insert(['version_tag' => 'v5.0.0', 'deployed_at' => now()]);
    $this->nextRequest();

    expect(Versioning::tag())->toBe('v5.0.0');
});

describe('with the table', function () {
    beforeEach(fn () => $this->enableDatabase());

    it('reads a stored version', function () {
        AppVersion::store('v5.0.0', full: 'v5.0.0-2-gabc1234', commit: 'abc1234');

        expect(Versioning::tag())->toBe('v5.0.0')
            ->and(Versioning::full())->toBe('v5.0.0-2-gabc1234')
            ->and(Versioning::commit())->toBe('abc1234');
    });

    it('does not mix in the commit of the files', function () {
        $this->deploy('v1.0.0', 'aaa1111');
        AppVersion::store('v5.0.0');

        expect(Versioning::tag())->toBe('v5.0.0')
            ->and(Versioning::commit())->toBeNull();
    });

    it('uses the last of two versions stored in the same second', function () {
        $this->freezeTime();
        AppVersion::store('v1.0.0');
        AppVersion::store('v2.0.0');

        expect(AppVersion::current()->version_tag)->toBe('v2.0.0');
    });

    it('shows a stored, changed or deleted version immediately', function () {
        $first = AppVersion::store('v1.0.0');
        expect(Versioning::tag())->toBe('v1.0.0');

        $second = AppVersion::store('v2.0.0');
        expect(Versioning::tag())->toBe('v2.0.0');

        $second->update(['version_tag' => 'v2.0.1']);
        expect(Versioning::tag())->toBe('v2.0.1');

        $second->delete();
        expect(Versioning::tag())->toBe('v1.0.0');
    });

    it('syncs each deployment once and immediately', function () {
        foreach (['v1.0.0', 'v1.0.0', 'v2.0.0', 'v2.0.0', 'v1.0.0'] as $tag) {
            $this->deploy($tag, 'abc1234');
            $this->nextRequest();

            expect(Versioning::tag())->toBe($tag);
        }

        expect(storedTags())->toBe(['v1.0.0', 'v2.0.0', 'v1.0.0'])
            ->and(AppVersion::current()->commit_hash)->toBe('abc1234')
            ->and(AppVersion::current()->metadata)->toHaveKey('auto_synced', true);
    });

    it('syncs without a cache', function () {
        config()->set('versioning.cache.enabled', false);
        $this->deploy('v1.0.0');

        Versioning::tag();
        $this->nextRequest();
        Versioning::tag();

        expect(storedTags())->toBe(['v1.0.0']);
    });

    it('keeps a version stored by hand until the next deployment', function () {
        $this->deploy('v1.0.0');
        Versioning::tag();

        AppVersion::store('v7.0.0');
        Versioning::clearCache();
        expect(Versioning::tag())->toBe('v7.0.0');

        $this->deploy('v8.0.0');
        $this->nextRequest();
        expect(Versioning::tag())->toBe('v8.0.0');
    });

    it('does not sync a version that the deployment already stored', function () {
        AppVersion::store('v1.0.0', commit: 'abc1234def5678');
        $this->deploy('v1.0.0', 'abc1234');

        Versioning::tag();

        expect(storedTags())->toBe(['v1.0.0']);
    });

    it('can disable auto sync', function () {
        config()->set('versioning.auto_sync', false);
        $this->deploy('v1.0.0');

        expect(Versioning::tag())->toBe('v1.0.0')
            ->and(storedTags())->toBe([]);
    });

    it('uses the configured model', function () {
        config()->set('versioning.model', CustomAppVersion::class);
        $classes = [];
        CustomAppVersion::created(function ($version) use (&$classes) {
            $classes[] = $version::class;
        });

        $this->deploy('v1.0.0');
        Versioning::tag();
        $this->artisan('version:store', ['tag' => 'v2.0.0'])->assertSuccessful();

        expect($classes)->toBe([CustomAppVersion::class, CustomAppVersion::class])
            ->and(Versioning::tag())->toBe('v2.0.0');
    });

    it('stores a version with artisan', function () {
        $this->artisan('version:store', [
            'tag' => 'v5.0.0',
            '--commit' => 'abc1234',
            '--full' => 'v5.0.0-1-gabc1234',
            '--release' => 'Spring',
        ])->assertSuccessful();

        expect(AppVersion::current())
            ->version_tag->toBe('v5.0.0')
            ->version_full->toBe('v5.0.0-1-gabc1234')
            ->commit_hash->toBe('abc1234')
            ->release_name->toBe('Spring')
            ->metadata->toHaveKey('stored_by', 'artisan');
    });

    it('warns when a stored version will not be shown', function () {
        config()->set('versioning.use_database', false);

        $this->artisan('version:store', ['tag' => 'v5.0.0'])
            ->expectsOutputToContain('VERSIONING_USE_DATABASE')
            ->assertSuccessful();
    });
});
