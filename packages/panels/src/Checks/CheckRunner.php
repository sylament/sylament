<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Panels\Commands\InstalledPackageReader;
use Sylament\Panels\PanelRegistry;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Routing\RouterInterface;
use Throwable;

/**
 * Runs the checks against one fresh context, so each failed source is one error, and prints what they find.
 *
 * @internal
 */
readonly class CheckRunner
{
    /**
     * @param iterable<Check>       $checks
     * @param array<string, string> $bundles the `kernel.bundles` parameter
     */
    public function __construct(
        private iterable $checks,
        private string $projectDirectory,
        private array $bundles,
        private bool $isDebug,
        private PanelRegistry $panelRegistry,
        private ImportMapConfigReader $importMapConfigReader,
        private AssetMapperRepository $assetMapperRepository,
        private RouterInterface $router,
        private InstalledPackageReader $installedPackageReader,
    ) {}

    /**
     * @param iterable<Check>|null $checks every check when null
     *
     * @return list<Finding> errors first, then warnings, then notes
     */
    public function run(SymfonyStyle $io, ?iterable $checks = null): array
    {
        $context = new CheckContext($this->projectDirectory, $this->bundles, $this->isDebug, $this->panelRegistry, $this->importMapConfigReader, $this->assetMapperRepository, $this->router, $this->installedPackageReader);
        $findings = [];
        $failedSources = [];
        $skipped = [];

        foreach ($checks ?? $this->checks as $check) {
            try {
                foreach ($check->check($context) as $finding) {
                    $findings[] = $finding;
                }
            } catch (SourceUnavailable $sourceUnavailable) {
                if ($sourceUnavailable->isFirst) {
                    $failedSources[$sourceUnavailable->source] = $sourceUnavailable;
                }

                $skipped[$sourceUnavailable->source][] = $this->name($check);
            } catch (Throwable $throwable) {
                $findings[] = new Finding(Severity::Error, sprintf('The check %s failed: %s', $this->name($check), $throwable->getMessage()), 'Fix the cause, then run the check again; run it with -vvv for the trace if the cause is unclear.', $throwable);
            }
        }

        foreach ($failedSources as $source => $failure) {
            $findings[] = new Finding(Severity::Error, $failure->getMessage(), sprintf('Fix the cause; these checks, which need it, did not run: %s.', implode(', ', $skipped[$source] ?? [])));
        }

        foreach ($context->getUnreadableSections() as $package => $failure) {
            $findings[] = new Finding($failure->severity, $failure->getMessage(), sprintf(
                '%s; the checks of its controllers and importmap entries skipped it.',
                ($failure->severity === Severity::Warning) ? "Ask the author of {$package} to fix it" : 'Fix the cause',
            ));
        }

        usort($findings, static fn(Finding $a, Finding $b): int => self::rank($a->severity) <=> self::rank($b->severity));

        foreach ($findings as $finding) {
            $lines = array_values(array_filter([$finding->message, $finding->fix], static fn(string $line): bool => $line !== ''));

            match ($finding->severity) {
                Severity::Error => $io->error($lines),
                Severity::Warning => $io->warning($lines),
                Severity::Note => $io->note($lines),
            };

            if ($finding->cause instanceof Throwable && $io->isDebug()) {
                $io->writeln((string) $finding->cause, OutputInterface::OUTPUT_RAW);
            }
        }

        return $findings;
    }

    private static function rank(Severity $severity): int
    {
        return match ($severity) {
            Severity::Error => 0,
            Severity::Warning => 1,
            Severity::Note => 2,
        };
    }

    private function name(Check $check): string
    {
        $class = $check::class;
        $position = mb_strrpos($class, '\\');

        return ($position === false) ? $class : mb_substr($class, $position + 1);
    }
}
