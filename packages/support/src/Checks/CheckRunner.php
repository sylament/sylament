<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

use Sylament\Support\Commands\InstalledPackageReader;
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
        protected string $projectDirectory,
        protected array $bundles,
        protected string $environment,
        protected bool $isDebug,
        protected ImportMapConfigReader $importMapConfigReader,
        protected AssetMapperRepository $assetMapperRepository,
        protected RouterInterface $router,
        protected InstalledPackageReader $installedPackageReader,
    ) {}

    /**
     * @param iterable<Check>|null $checks every check when null
     *
     * @return list<Finding> errors first, then warnings, then notes
     */
    public function run(SymfonyStyle $io, ?iterable $checks = null): array
    {
        $context = $this->createContext();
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

                $skipped[$sourceUnavailable->source][] = $check->getSubject();
            } catch (Throwable $throwable) {
                $findings[] = new Finding(Severity::Error, sprintf('The %s check failed: %s', $check->getSubject(), $throwable->getMessage()), 'Fix the cause, then run the check again; run it with -vvv for the trace if the cause is unclear.', $throwable);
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

    /**
     * The sources one run reads, fresh on every run.
     */
    protected function createContext(): CheckContext
    {
        return new CheckContext($this->projectDirectory, $this->bundles, $this->environment, $this->isDebug, $this->importMapConfigReader, $this->assetMapperRepository, $this->router, $this->installedPackageReader);
    }

    private static function rank(Severity $severity): int
    {
        return match ($severity) {
            Severity::Error => 0,
            Severity::Warning => 1,
            Severity::Note => 2,
        };
    }
}
