<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\Authorization;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * An ability that is an object, as an expression is, which only `EditorialCheckVoter` answers; a test builds it by hand.
 */
#[Exclude]
final readonly class EditorialCheck {}
