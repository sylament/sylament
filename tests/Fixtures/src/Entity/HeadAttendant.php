<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * The leaf of the {@see Attendant} hierarchy.
 */
#[ORM\Entity]
class HeadAttendant extends Attendant {}
