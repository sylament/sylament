<?php

declare(strict_types=1);

namespace Sylament\Panels\FontProviders;

use Sylament\Panels\FontProviders\Contracts\FontProvider;
use Twig\Markup;

class GoogleFontProvider implements FontProvider
{
    public function getHtml(string $family, ?string $url = null): Markup
    {
        $family = str_replace(' ', '+', $family);
        $url ??= "https://fonts.googleapis.com/css2?family={$family}:wght@400;500;600;700&display=swap";

        return new Markup(
            "<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">\n"
            . "<link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>\n"
            . '<link href="' . htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8') . "\" rel=\"stylesheet\">\n",
            'UTF-8',
        );
    }
}
