<?php

declare(strict_types=1);

namespace Sylament\Schemas\Identity;

/**
 * The key of an item that shows or edits a record, one segment of a state path, so that the item is found by its record
 * and not by its place in the list.
 *
 * @internal
 */
final class RecordItemKey
{
    private const string PREFIX = 'record-';

    /**
     * The prefix of a record key holding a dot, which follows it in the record-key grammar's escape: every state path
     * splits on dots, and a record key without one may spell any escaped form, so only a prefix of its own keeps the two
     * apart.
     */
    private const string ESCAPED_PREFIX = 'record=';

    /**
     * An item is found by comparing this with its key, never by decoding the key, so a spelling no record mints names none.
     */
    public static function of(string $recordKey): string
    {
        return str_contains($recordKey, '.')
            ? self::ESCAPED_PREFIX . IdentifierFields::escape($recordKey)
            : self::PREFIX . $recordKey;
    }

    /**
     * Whether a key has the shape of a record's item, which does not say that such a record exists.
     */
    public static function is(string $itemKey): bool
    {
        return str_starts_with($itemKey, self::PREFIX) || str_starts_with($itemKey, self::ESCAPED_PREFIX);
    }
}
