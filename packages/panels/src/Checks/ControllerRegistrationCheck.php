<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

/**
 * @internal
 */
class ControllerRegistrationCheck implements Check
{
    /**
     * The packages outside `sylament/*` whose controllers `sylament:install` also adds, so a missing one is the application's to fix.
     */
    private const array REQUIRED_PACKAGES = ['symfony/stimulus-bundle', 'symfony/ux-live-component'];

    public function getSubject(): string
    {
        return 'assets/controllers.json';
    }

    public function check(CheckContext $context): iterable
    {
        $applicationControllers = $context->getApplicationControllers();
        $declared = 0;

        foreach ($context->getPackages() as $package) {
            $isRequired = $package->isSylament() || in_array($package->name, self::REQUIRED_PACKAGES, true);

            if ((! $isRequired) && (! $package->isPlugin())) {
                continue;
            }

            $missing = [];
            $disabled = [];

            foreach ($context->getSymfonySection($package)['controllers'] ?? [] as $name => $controller) {
                if (($controller['enabled'] ?? true) === false) {
                    continue;
                }

                $declared++;

                if ($applicationControllers === null) {
                    continue;
                }

                $registered = $applicationControllers["@{$package->name}"][$name] ?? null;

                if ($registered === null) {
                    $missing[] = $name;
                } elseif (($registered['enabled'] ?? true) === false) {
                    $disabled[] = $name;
                }
            }

            if ($missing !== []) {
                $message = sprintf('assets/controllers.json lacks the %s controller%s of %s, so its markup renders without behaviour.', implode(', ', $missing), (count($missing) === 1) ? '' : 's', $package->name);

                yield $isRequired
                    ? new Finding(Severity::Error, $message, sprintf('Run bin/console sylament:install, which adds them; with Flex, composer update %s adds them too.', $package->isSylament() ? '"sylament/*"' : $package->name))
                    : new Finding(Severity::Warning, $message, sprintf('Flex adds them on composer update when %s has the "symfony-ux" keyword; otherwise add them to assets/controllers.json under "@%s" yourself: sylament:install does not read plugins.', $package->name, $package->name));
            }

            if ($disabled !== []) {
                $message = sprintf('assets/controllers.json sets "enabled" to false for the %s controller%s of %s, so StimulusBundle skips %s and its markup renders without behaviour.', implode(', ', $disabled), (count($disabled) === 1) ? '' : 's', $package->name, (count($disabled) === 1) ? 'it' : 'them');
                $fix = sprintf('Set "enabled" to true under "@%s" in assets/controllers.json; sylament:install keeps an entry as the application set it, so it does not.', $package->name);

                yield $isRequired ? new Finding(Severity::Error, $message, $fix) : new Finding(Severity::Warning, $message, $fix);
            }
        }

        if (($applicationControllers === null) && ($declared > 0)) {
            yield new Finding(
                Severity::Error,
                sprintf('assets/controllers.json is missing, so StimulusBundle registers none of the %d controllers the installed Sylament packages and plugins declare.', $declared),
                "Install StimulusBundle's recipe, which creates the file, then run bin/console sylament:install.",
            );
        }
    }
}
