<?php

use Williamug\Versioning\Facades\Versioning;

describe('git', function () {
    beforeEach(function () {
        $this->git('init', '--quiet');
        $this->gitCommit();
    });

    it('reads a tagged commit', function () {
        $this->git('tag', 'v1.2.0');
        $hash = $this->git('rev-parse', '--short', 'HEAD');

        expect(Versioning::tag())->toBe('v1.2.0')
            ->and(Versioning::full())->toBe('v1.2.0')
            ->and(Versioning::commit())->toBe($hash)
            ->and(Versioning::tagWithCommit())->toBe("v1.2.0-{$hash}");
    });

    it('reads commits made after a tag that contains dashes', function () {
        $this->git('tag', 'v1.2.0-beta-1');
        $this->gitCommit();
        $this->gitCommit();
        $hash = $this->git('rev-parse', '--short', 'HEAD');

        expect(Versioning::tag())->toBe('v1.2.0-beta-1')
            ->and(Versioning::full())->toBe("v1.2.0-beta-1-2-g{$hash}")
            ->and(Versioning::commit())->toBe($hash);
    });

    it('uses the fallback tag but the real commit when there are no tags', function () {
        expect(Versioning::tag())->toBe('dev')
            ->and(Versioning::commit())->toBe($this->git('rev-parse', '--short', 'HEAD'));
    });

    it('works in a worktree', function () {
        $this->git('tag', 'v1.2.0');
        $this->git('worktree', 'add', '--quiet', $this->root.'/worktree');
        config()->set('versioning.repository_path', $this->root.'/worktree');

        expect(Versioning::tag())->toBe('v1.2.0');
    });

    it('is preferred over composer.json', function () {
        $this->git('tag', 'v1.2.0');
        file_put_contents($this->root.'/composer.json', '{"version": "9.0.0"}');

        expect(Versioning::tag())->toBe('v1.2.0');
    });

    it('gives way to version files', function () {
        $this->git('tag', 'v1.2.0');
        $this->deploy('v2.0.0');

        // The commit of the git repository must not be mixed in.
        expect(Versioning::tag())->toBe('v2.0.0')
            ->and(Versioning::commit())->toBeNull();
    });
});

it('reads version files', function () {
    $this->deploy('v1.0.0', 'abc1234');

    expect(Versioning::tag())->toBe('v1.0.0')
        ->and(Versioning::full())->toBe('v1.0.0')
        ->and(Versioning::commit())->toBe('abc1234')
        ->and(Versioning::tagWithCommit())->toBe('v1.0.0-abc1234');
});

it('does not invent a commit when it is unknown', function () {
    $this->deploy('v1.0.0');

    expect(Versioning::commit())->toBeNull()
        ->and(Versioning::tagWithCommit())->toBe('v1.0.0');
});

it('ignores an empty version file', function () {
    $this->deploy('');

    expect(Versioning::tag())->toBe('dev');
});

it('reads composer.json', function () {
    file_put_contents($this->root.'/composer.json', '{"version": "3.1.0"}');

    expect(Versioning::tag())->toBe('3.1.0');
});

it('survives an unusable composer.json', function (string $contents) {
    file_put_contents($this->root.'/composer.json', $contents);

    expect(Versioning::tag())->toBe('dev');
})->with(['not json', '"text"', '{"version": ["1"]}', '{}']);

it('uses the configured fallback', function () {
    config()->set('versioning.repository_path', '/nonexistent');
    config()->set('versioning.fallback_version', 'v0.1.0');

    expect(Versioning::tag())->toBe('v0.1.0')
        ->and(Versioning::full())->toBe('v0.1.0')
        ->and(Versioning::commit())->toBeNull();
});
