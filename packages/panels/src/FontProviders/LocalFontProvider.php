<?php

declare(strict_types=1);

namespace Sylament\Panels\FontProviders;

use Sylament\Panels\FontProviders\Contracts\FontProvider;
use Twig\Markup;

use function Sylament\Support\blank;

class LocalFontProvider implements FontProvider
{
    public function getHtml(string $family, ?string $url = null): Markup
    {
        if (blank($url)) {
            return new Markup('', 'UTF-8');
        }

        return new Markup('<link href="' . htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8') . "\" rel=\"stylesheet\">\n", 'UTF-8');
    }
}
