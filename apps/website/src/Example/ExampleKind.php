<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

enum ExampleKind: string
{
    case Schema = 'schema';
    case Table = 'table';
    case Action = 'action';
    case Page = 'page';
    case Twig = 'twig';
}
