<?php

declare(strict_types=1);

namespace Sylament\Panels\FontProviders;

use Sylament\Panels\FontProviders\Contracts\FontProvider;
use Twig\Markup;

class BunnyFontProvider implements FontProvider
{
    public function getHtml(string $family, ?string $url = null): Markup
    {
        $family = mb_strtolower(str_replace(' ', '-', $family));
        $url ??= "https://fonts.bunny.net/css?family={$family}:400,500,600,700&display=swap";

        return new Markup(
            "<link rel=\"preconnect\" href=\"https://fonts.bunny.net\">\n"
            . '<link href="' . htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8') . "\" rel=\"stylesheet\">\n",
            'UTF-8',
        );
    }
}
