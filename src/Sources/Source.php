<?php

namespace Williamug\Versioning\Sources;

use Williamug\Versioning\Version;

interface Source
{
    /**
     * Find the version, or return null when this source has none.
     */
    public function resolve(): ?Version;
}
