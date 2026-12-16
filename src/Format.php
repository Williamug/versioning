<?php

namespace Williamug\Versioning;

enum Format: string
{
    case Tag = 'tag';
    case Full = 'full';
    case Commit = 'commit';
    case TagCommit = 'tag-commit';
}
