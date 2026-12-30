<?php

declare(strict_types=1);

namespace Sylament\Tests;

use Sylament\Support\DependencyInjection\Contracts\StaticInstance;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Sylament\Tests\Fixtures\Actions\ActionsHelpers;
use Sylament\Tests\Fixtures\Forms\FormsHelpers;
use Sylament\Tests\Fixtures\Infolists\InfolistsHelpers;
use Sylament\Tests\Fixtures\Notifications\NotificationsHelpers;
use Sylament\Tests\Fixtures\Panels\PanelsHelpers;
use Sylament\Tests\Fixtures\Schemas\SchemasHelpers;
use Sylament\Tests\Fixtures\Support\SupportHelpers;
use Sylament\Tests\Fixtures\Tables\TablesHelpers;
use Sylament\Tests\Infrastructure\Concerns\InteractsWithDatabase;
use Sylament\Tests\Infrastructure\Concerns\InteractsWithMakers;
use Sylament\Tests\Infrastructure\Concerns\InteractsWithRendering;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;

abstract class TestCase extends KernelTestCase
{
    use ActionsHelpers;
    use FormsHelpers;
    use InfolistsHelpers;
    use InteractsWithDatabase;
    use InteractsWithLiveComponents;
    use InteractsWithMakers;
    use InteractsWithRendering;
    use InteractsWithTwigComponents;
    use NotificationsHelpers;
    use PanelsHelpers;
    use SchemasHelpers;
    use SupportHelpers;
    use TablesHelpers;

    private static int $declaredClassCount = 0;

    /**
     * @var list<class-string<StaticInstance>>
     */
    private static array $staticInstanceClasses = [];

    protected function tearDown(): void
    {
        foreach ($this->staticInstanceClasses() as $class) {
            $class::unsetInstance();
        }

        $storage = WorkerDirectory::path() . '/storage';

        if (is_dir($storage)) {
            new Filesystem()->remove($storage);
        }

        $this->unmapMakerNamespaces();

        parent::tearDown();
    }

    /**
     * @return list<class-string<StaticInstance>>
     */
    private function staticInstanceClasses(): array
    {
        $declared = get_declared_classes();

        if (count($declared) === self::$declaredClassCount) {
            return self::$staticInstanceClasses;
        }

        self::$declaredClassCount = count($declared);
        self::$staticInstanceClasses = [];

        foreach ($declared as $class) {
            if (is_subclass_of($class, StaticInstance::class)) {
                self::$staticInstanceClasses[] = $class;
            }
        }

        return self::$staticInstanceClasses;
    }
}
