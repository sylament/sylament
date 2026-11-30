<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

final readonly class Page
{
    /**
     * @param string    $path     relative to the source root, without `.md`
     * @param string    $markdown the body after the frontmatter
     * @param list<Tag> $tags
     */
    public function __construct(
        public string $path,
        public string $title,
        public ?string $description,
        public string $markdown,
        public array $tags,
    ) {
    }
}
