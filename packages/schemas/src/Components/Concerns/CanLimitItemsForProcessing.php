<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

trait CanLimitItemsForProcessing
{
    protected ?int $maxItemsForProcessing = null;

    abstract public function getName(): ?string;

    public function maxItemsForProcessing(?int $count): static
    {
        $this->maxItemsForProcessing = $count;

        return $this;
    }

    public function getMaxItemsForProcessing(): ?int
    {
        return $this->maxItemsForProcessing;
    }

    /**
     * @throws HttpException 413, when there are more items than maxItemsForProcessing() allows
     */
    protected function ensureItemsCanBeProcessed(int $count): void
    {
        $maxItems = $this->getMaxItemsForProcessing();

        if (($maxItems === null) || ($count <= $maxItems)) {
            return;
        }

        throw new HttpException(Response::HTTP_REQUEST_ENTITY_TOO_LARGE, sprintf(
            'The [%s] list of %s holds %d items, and maxItemsForProcessing() allows %d. Raise the limit, or shorten the list where it comes from.',
            $this->getName(),
            static::class,
            $count,
            $maxItems,
        ));
    }
}
