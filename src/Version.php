<?php

namespace Williamug\Versioning;

/**
 * Everything known about one version. All parts always come from the same source.
 */
final readonly class Version
{
    public function __construct(
        public ?string $tag,
        public ?string $commit = null,
        public ?string $full = null,
    ) {}

    public function format(Format $format): ?string
    {
        return match ($format) {
            Format::Tag => $this->tag,
            Format::Full => $this->full ?? $this->tag,
            Format::Commit => $this->commit,
            Format::TagCommit => implode('-', array_filter([$this->tag, $this->commit])),
        };
    }

    /**
     * Prepare the version for display, using the fallback when there is no tag.
     */
    public function present(string $fallback, bool $includePrefix): self
    {
        $clean = fn (string $version): string => $includePrefix
            ? $version
            : (string) preg_replace('/^v(?=\d)/i', '', $version);

        $tag = $clean($this->tag ?? $fallback);

        return new self($tag, $this->commit, $this->full === null ? $tag : $clean($this->full));
    }
}
