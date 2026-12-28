<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\StringType;

/**
 * A type that reads and writes a {@see Standing} itself, so the class metadata hands the enum over as it is.
 */
final class StandingType extends StringType
{
    public const string NAME = 'panels_standing';

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string
    {
        return $value instanceof Standing ? $value->value : throw InvalidType::new($value, self::NAME, [Standing::class]);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): Standing
    {
        return $value instanceof Standing ? $value : Standing::from(is_string($value) ? $value : '');
    }
}
