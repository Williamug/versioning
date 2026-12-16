<?php

namespace Williamug\Versioning\Sources;

use Illuminate\Support\Facades\Process;
use Williamug\Versioning\Version;

class GitSource implements Source
{
    public function resolve(): ?Version
    {
        $path = (string) config('versioning.repository_path');

        // .git is a file, not a directory, in worktrees and submodules.
        if (!file_exists($path.'/.git')) {
            return null;
        }

        $result = Process::path($path)
            ->timeout(5)
            ->run(['git', 'describe', '--tags', '--long', '--always']);

        $output = trim($result->output());

        if ($result->failed() || $output === '') {
            return null;
        }

        // "<tag>-<commits since tag>-g<hash>", or only "<hash>" when there are no tags.
        if (!preg_match('/^(.+)-(\d+)-g([0-9a-f]+)$/', $output, $matches)) {
            return new Version(null, $output);
        }

        [, $tag, $distance, $commit] = $matches;

        return new Version($tag, $commit, $distance === '0' ? $tag : $output);
    }
}
