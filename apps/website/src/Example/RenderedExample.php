<?php

declare(strict_types=1);

namespace Sylament\Website\Example;

final readonly class RenderedExample
{
    /**
     * @param ?string $html     the preview, or null for an example shown as code alone
     * @param bool    $framed   the HTML is a whole document, shown in a frame
     * @param string  $code     the code shown beside the preview
     * @param string  $language `php` or `twig`
     */
    public function __construct(
        public ?string $html,
        public bool $framed,
        public string $code,
        public string $language,
    ) {}
}
