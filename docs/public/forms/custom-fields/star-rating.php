<?php

declare(strict_types=1);

namespace App\Sylament\Forms\Components;

use Closure;
use Sylament\Forms\Components\Field;

class StarRating extends Field
{
    protected string $template = 'sylament/forms/components/star-rating.html.twig';

    protected int|Closure $stars = 5;

    public function stars(int|Closure $stars): static
    {
        $this->stars = $stars;

        return $this;
    }

    public function getStars(): int
    {
        return $this->evaluate($this->stars);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->default(3);
    }
}

return StarRating::class;
