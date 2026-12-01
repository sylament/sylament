<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

final readonly class Page
{
    /**
     * @param string    $path     relative to the source root, without `.md`
     * @param string    $markdown the body after the frontmatter
     * @param list<Tag> $tags
     * @param int       $bodyLine the source file's line `$markdown` starts on, since `Tag::$line` counts the frontmatter
     */
    public function __construct(
        public string $path,
        public string $title,
        public ?string $description,
        public string $markdown,
        public array $tags,
        public int $bodyLine,
    ) {
    }
}
