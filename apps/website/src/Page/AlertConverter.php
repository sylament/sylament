<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

use Sylament\Website\CompileError;

/**
 * Turns each GitHub alert (`> [!TIP]`) into the Starlight aside of the same weight (`:::tip`), outside code fences.
 * An alert is a blockquote whose first line is the marker alone, in any letter case, behind up to three spaces,
 * and its body takes lazy continuation lines as any blockquote does.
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

    private const string MARKER_LINE = '/^ {0,3}>[ \t]*\[!([A-Za-z]+)\][ \t]*$/';

    private const string MARKER = '/^ {0,3}>[ \t]*\[!([A-Za-z]+)\]/';

    private const string BLOCK_START = '/^ {0,3}(?:#{1,6}(?:\s|$)|`{3,}|~{3,}|[-*+](?:\s|$)|\d{1,9}[.)](?:\s|$)|<|(?:(?:\*[ \t]*){3,}|(?:-[ \t]*){3,}|(?:_[ \t]*){3,})$)/';

    /**
     * Refuses a line that is written like an alert but is none on GitHub (a type it lacks, or text after the
     * marker), which would reach the site as a plain blockquote. Give it the markdown with code masked.
     */
    public function refuse(string $maskedMarkdown, string $file, int $bodyLine): void
    {
        foreach (explode("\n", $maskedMarkdown) as $index => $line) {
            if (preg_match(self::MARKER, $line, $marker) !== 1) {
                continue;
            }

            if (! array_key_exists(mb_strtoupper($marker[1]), self::ASIDES)) {
                throw new CompileError($file, $bodyLine + $index, sprintf('[!%s] is no GitHub alert type; use one of %s', $marker[1], implode(', ', array_keys(self::ASIDES))));
            }

            if (preg_match(self::MARKER_LINE, $line) !== 1) {
                throw new CompileError($file, $bodyLine + $index, sprintf('write [!%s] alone on its line, with the alert text on the lines below, or GitHub shows a plain quote', $marker[1]));
            }
        }
    }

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

            if (preg_match(self::MARKER_LINE, $line, $alert) !== 1 || ! array_key_exists(mb_strtoupper($alert[1]), self::ASIDES)) {
                $converted[] = $line;

                continue;
            }

            $converted[] = ':::' . self::ASIDES[mb_strtoupper($alert[1])];
            $content = '';
            $innerFence = null;

            while ($index + 1 < $count) {
                $next = $lines[$index + 1];

                if (preg_match('/^ {0,3}>/', $next) === 1) {
                    $content = (string) preg_replace('/^ {0,3}> ?/', '', $next);
                } elseif ($innerFence === null && mb_trim($content) !== '' && mb_trim($next) !== '' && preg_match(self::BLOCK_START, $next) !== 1) {
                    $content = $next;
                } else {
                    break;
                }

                if ($innerFence !== null) {
                    if (preg_match('/^ {0,3}' . preg_quote($innerFence, '/') . '+\s*$/', $content) === 1) {
                        $innerFence = null;
                    }
                } elseif (preg_match('/^ {0,3}(`{3,}|~{3,})/', $content, $opening) === 1) {
                    $innerFence = $opening[1];
                }

                $converted[] = $content;
                $index++;
            }

            $converted[] = ':::';
        }

        return implode("\n", $converted);
    }
}
