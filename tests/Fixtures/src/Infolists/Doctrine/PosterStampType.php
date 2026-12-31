<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\StringType;
use Sylament\Tests\Fixtures\Infolists\Record\PosterStamp;

/**
 * A {@see PosterStamp} stored as the path it names.
 */
final class PosterStampType extends StringType
{
    public const string NAME = 'infolists_poster_stamp';

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof PosterStamp ? $value->image : null;
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?PosterStamp
    {
        return is_string($value) ? new PosterStamp($value) : null;
    }
}
