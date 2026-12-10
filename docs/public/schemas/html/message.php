<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Html;

use function Symfony\Component\Translation\t;

return Html::make(
    t(
        '<p>Free returns within %days%.</p>',
        ['%days%' => '<strong>30 days</strong>'],
    ),
);
