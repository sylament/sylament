<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Translation\MessageCatalogueInterface;

/**
 * @internal
 */
readonly class CatalogueFormatCheck implements Check
{
    private const string FILE_NAME = '/^(?<domain>.+?)(?<icu>\+intl-icu)?\.(?<locale>[A-Za-z_]+)\.(?<format>\w+)\z/';

    public function __construct(
        private ParameterBagInterface $parameters,
    ) {}

    public function getSubject(): string
    {
        return '+intl-icu';
    }

    public function check(CheckContext $context): iterable
    {
        if (! $this->parameters->has('translator.default_path')) {
            return;
        }

        $translations = $this->parameters->get('translator.default_path');

        if ((! is_string($translations)) || (! is_dir($translations))) {
            return;
        }

        $icuDomains = [];

        foreach ($context->getPackages() as $package) {
            if ((! $package->isSylament()) && (! $package->isPlugin())) {
                continue;
            }

            foreach (glob("{$package->installPath}/translations/*") ?: [] as $file) {
                if ((preg_match(self::FILE_NAME, basename($file), $matches) === 1) && ($matches['icu'] !== '')) {
                    $icuDomains[$matches['domain']] = $package;
                }
            }
        }

        foreach (glob("{$translations}/*") ?: [] as $file) {
            if ((preg_match(self::FILE_NAME, basename($file), $matches) !== 1) || ($matches['icu'] !== '') || (! isset($icuDomains[$matches['domain']]))) {
                continue;
            }

            $package = $icuDomains[$matches['domain']];
            $relative = $context->relativePath($file);

            yield new Finding(
                $package->isSylament() ? Severity::Error : Severity::Warning,
                sprintf('%s overrides the domain "%s" of %s, whose messages are ICU, but its name lacks %s, so the translator prints the {placeholders} and plural syntax of every message it overrides as written.', $relative, $matches['domain'], $package->name, MessageCatalogueInterface::INTL_DOMAIN_SUFFIX),
                sprintf('Rename it to %s.', dirname($relative) . '/' . $matches['domain'] . MessageCatalogueInterface::INTL_DOMAIN_SUFFIX . ".{$matches['locale']}.{$matches['format']}"),
            );
        }
    }
}
