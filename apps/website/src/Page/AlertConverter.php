<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

/**
 * Turns each GitHub alert (`> [!TIP]`) into the Starlight aside of the same weight (`:::tip`), outside code fences.
 */
final class AlertConverter
{
    private const array ASIDES = [
        'NOTE' => 'note',
        'TIP' => 'tip',
        'IMPORTANT' => 'note',
        'WARNING' => 'caution',
        'CAUTION' => 'danger',
    ];

    public function convert(string $markdown): string
    {
        $lines = explode("\n", $markdown);
        $converted = [];
        $fence = null;

        for ($index = 0, $count = count($lines); $index < $count; $index++) {
            $line = $lines[$index];

            if ($fence !== null) {
                if (preg_match('/^ {0,3}' . preg_quote($fence, '/') . '+\s*$/', $line) === 1) {
                    $fence = null;
                }

                $converted[] = $line;

                continue;
            }

            if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $opening) === 1) {
                $fence = $opening[1];
                $converted[] = $line;

                continue;
            }

            if (preg_match('/^>\s*\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\]\s*$/', $line, $alert) !== 1) {
                $converted[] = $line;

                continue;
            }

            $converted[] = ':::' . self::ASIDES[$alert[1]];

            while ($index + 1 < $count && str_starts_with($lines[$index + 1], '>')) {
                $converted[] = preg_replace('/^> ?/', '', $lines[++$index]);
            }

            $converted[] = ':::';
        }

        return implode("\n", $converted);
    }
}
