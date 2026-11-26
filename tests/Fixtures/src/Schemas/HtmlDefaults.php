<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Support\Contracts\ConfiguresDefaults;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Appends to every `DefaultedHtml`'s content, so a registration made twice shows twice, and names a constructor service in it.
 */
final readonly class HtmlDefaults implements ConfiguresDefaults
{
    public function __construct(
        private KernelInterface $kernel,
    ) {
    }

    public function configureDefaults(): void
    {
        DefaultedHtml::configureUsing(fn (DefaultedHtml $html): DefaultedHtml => $html->content("{$html->getContent()}, defaulted in the {$this->kernel->getEnvironment()} environment"));
    }
}
