<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Williamug\Versioning\Facades\Versioning;
use Williamug\Versioning\Format;

it('returns every format', function (string $format, string $expected) {
    $this->deploy('v1.0.0', 'abc1234');

    expect(Versioning::getVersion($format))->toBe($expected)
        ->and(Versioning::getVersion(Format::from($format)))->toBe($expected)
        ->and(app_version($format))->toBe($expected);
})->with([
    ['tag', 'v1.0.0'],
    ['full', 'v1.0.0'],
    ['commit', 'abc1234'],
    ['tag-commit', 'v1.0.0-abc1234'],
]);

it('rejects an unknown format', function () {
    app_version('tga');
})->throws(ValueError::class);

it('uses the configured default format', function () {
    $this->deploy('v1.0.0', 'abc1234');
    config()->set('versioning.format', 'tag-commit');

    expect(app_version())->toBe('v1.0.0-abc1234')
        ->and(Blade::render('@app_version'))->toBe('v1.0.0-abc1234');
});

it('can remove the prefix', function (string $tag, string $expected) {
    $this->deploy($tag);
    config()->set('versioning.include_prefix', false);

    expect(Versioning::tag())->toBe($expected)
        ->and(Versioning::full())->toBe($expected);
})->with([
    ['v1.0.0', '1.0.0'],
    ['1.0.0', '1.0.0'],
    ['vega-1', 'vega-1'],
]);

it('removes the prefix of the fallback', function () {
    config()->set('versioning.include_prefix', false);
    config()->set('versioning.fallback_version', 'v3.0.0');

    expect(Versioning::tag())->toBe('3.0.0');
});

it('renders the blade directives', function () {
    $this->deploy('v1.0.0', 'abc1234');

    expect(Blade::render("@app_version|@app_version('commit')|@app_version_tag|@app_version_full|@app_version_commit"))
        ->toBe('v1.0.0|abc1234|v1.0.0|v1.0.0|abc1234');
});

it('escapes the version in blade', function () {
    $this->deploy('<b>v1</b>');

    expect(Blade::render('@app_version_tag'))->toBe('&lt;b&gt;v1&lt;/b&gt;');
});

it('keeps the v3 class name working', function () {
    $this->deploy('v1.0.0');

    expect(Williamug\Versioning\Versioning::tag())->toBe('v1.0.0');
});

describe('cache', function () {
    beforeEach(function () {
        $this->git('init', '--quiet');
        $this->gitCommit();
        $this->git('tag', 'v1.0.0');

        Versioning::tag();

        $this->gitCommit();
        $this->git('tag', 'v2.0.0');
        $this->nextRequest();
    });

    it('remembers the version between requests', function () {
        expect(Versioning::tag())->toBe('v1.0.0');
    });

    it('expires', function () {
        $this->travel(61)->minutes();

        expect(Versioning::tag())->toBe('v2.0.0');
    });

    it('can be cleared', function () {
        Versioning::clearCache();

        expect(Versioning::tag())->toBe('v2.0.0');
    });

    it('can be cleared with artisan', function () {
        $this->artisan('version:clear')->assertSuccessful();

        expect(Versioning::tag())->toBe('v2.0.0');
    });

    it('can be disabled', function () {
        config()->set('versioning.cache.enabled', false);

        expect(Versioning::tag())->toBe('v2.0.0');
    });

    it('notices new version files immediately', function () {
        $this->deploy('v3.0.0');

        expect(Versioning::tag())->toBe('v3.0.0');
    });
});

it('still shows the version when the cache store is down', function () {
    $this->deploy('v1.0.0');

    // There is no cache table.
    config()->set('cache.stores.database', ['driver' => 'database', 'connection' => null, 'table' => 'cache']);
    config()->set('cache.default', 'database');

    expect(fn () => Cache::get('key'))->toThrow(Exception::class)
        ->and(Versioning::tag())->toBe('v1.0.0');

    Versioning::clearCache();
});
