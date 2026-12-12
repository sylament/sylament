<?php

declare(strict_types=1);

namespace Sylament\Tests\Infrastructure\Website;

use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\ExampleClassLoader;
use Throwable;

/**
 * Prepares the run of the testing pages' tests before any test is collected: claims the run's
 * directory, points the docs kernel's writable directory at its own, registers the example classes,
 * writes the components' templates, and tells the database where each test starts and ends.
 */
final class DocsTestsExtension implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        try {
            $this->start($facade);
        } catch (Throwable $throwable) {
            // PHPUnit turns an exception thrown here into a warning and runs every test anyway.
            fwrite(STDERR, sprintf('%s: %s%s', $throwable::class, $throwable->getMessage(), PHP_EOL));

            exit(1);
        }
    }

    private function start(Facade $facade): void
    {
        WorkerDirectory::claim();

        $directory = DocsTestsKernel::directory();
        putenv("SYLAMENT_DOCS_VAR={$directory}");
        $_ENV['SYLAMENT_DOCS_VAR'] = $_SERVER['SYLAMENT_DOCS_VAR'] = $directory;

        ExampleClassLoader::register(DocsTestsKernel::sourceRoot());
        DocsTestsTemplates::write(DocsTestsKernel::templatesDirectory(), DocsTestsKernel::sourceRoot());

        $facade->registerSubscribers(
            new class implements PreparationStartedSubscriber {
                public function notify(PreparationStarted $event): void
                {
                    DocsTestDatabase::testStarted();
                }
            },
            new class implements FinishedSubscriber {
                public function notify(Finished $event): void
                {
                    DocsTestDatabase::testFinished();
                }
            },
        );
    }
}
