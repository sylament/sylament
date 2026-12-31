<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas\Record;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Sylament\Tests\Fixtures\Entity\ResidentAddress;

/**
 * A record graph a dotted path walks across collections: a nullable to-one author, comments that are postings
 * themselves, so a path can cross two collections or lead back to where it began, tags of any shape, an array column,
 * and an enum, a date and an embeddable, which are values rather than records.
 */
final class Posting
{
    public ?self $parent = null;

    public ?CardShade $status = null;

    public ?DateTimeImmutable $at = null;

    public ?ResidentAddress $address = null;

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
