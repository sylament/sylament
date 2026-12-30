<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use LogicException;

class ViewEntry extends Entry
{
    public function getTemplate(): string
    {
        return parent::getTemplate() ?? throw new LogicException(sprintf(
            'The [%s] entry has no template. Call template() on it, or declare a $template property on a subclass.',
            static::class,
        ));
    }
}
