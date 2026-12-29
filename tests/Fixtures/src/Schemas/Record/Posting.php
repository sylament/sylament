<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas\Record;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * A record graph a dotted path walks across collections: a nullable to-one author, comments that are postings
 * themselves, so a path can cross two collections or lead back to where it began, tags of any shape and an array column.
 */
final class Posting
{
    public ?self $parent = null;

    /**
     * @var Collection<int, self>
     */
    public Collection $comments;

    /**
     * @var Collection<int, mixed>
     */
    public Collection $tags;

    /**
     * @var array<string, mixed>
     */
    public array $meta = [];

    public function __construct(
        public ?ManuscriptWriter $author = null,
        public string $title = '',
    ) {
        $this->comments = new ArrayCollection();
        $this->tags = new ArrayCollection();
    }

    public function addComment(self $comment): self
    {
        $comment->parent = $this;
        $this->comments->add($comment);

        return $this;
    }
}
