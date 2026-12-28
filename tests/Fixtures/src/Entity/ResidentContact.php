<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * The embeddable a {@see Resident} is reached by, whose readonly property holds one object for good: a change edits it in
 * place.
 */
#[ORM\Embeddable]
final class ResidentContact
{
    #[ORM\Column]
    public string $phone = '';
}
