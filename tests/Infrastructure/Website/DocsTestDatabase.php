<?php

declare(strict_types=1);

namespace Sylament\Tests\Infrastructure\Website;

use App\DataFixtures\BlogFixtures;
use App\Entity\Post;
use Closure;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Driver\AbstractSQLiteDriver\Middleware\EnableForeignKeys;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use RuntimeException;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The docs tests' database, as an application's test database: a SQLite file seeded from the blog
 * fixtures before each test and removed after it, which every request of the test reads and writes,
 * whichever kernel the client rebooted into. Its state is the process's, so a rebooted kernel finds
 * the test's writes.
 *
 * A test starts stale ({@see testStarted()}); the first connection it opens copies a seeded template
 * over the file ({@see prepare()}), the template built once per process, and a test that never
 * connects pays nothing.
 */
final class DocsTestDatabase
{
    private const array SQLITE_SIDECARS = ['-journal', '-wal', '-shm'];

    private static bool $stale = true;

    private static bool $templateBuilt = false;

    public static function file(): string
    {
        return self::directory() . '/test.sqlite';
    }

    public static function testStarted(): void
    {
        self::$stale = true;
    }

    public static function testFinished(): void
    {
        new Filesystem()->remove(self::withSidecars(self::file()));
    }

    /**
     * Called before the kernel's connection connects: once per test, copies the seeded template over
     * the test's file, building the template from the docs entity manager's mapping first if this
     * process has none.
     *
     * @param Closure(): ManagerRegistry $doctrine
     */
    public static function prepare(Closure $doctrine, string $entityDirectory): void
    {
        if (! self::$stale) {
            return;
        }

        $filesystem = new Filesystem();
        $template = self::directory() . '/template.sqlite';

        if (! self::$templateBuilt) {
            $filesystem->mkdir(self::directory());
            $filesystem->remove(self::withSidecars($template));
            self::seed($template, $doctrine(), $entityDirectory);
            self::$templateBuilt = true;
        }

        // A sidecar left beside the old file would replay onto the fresh copy.
        $filesystem->remove(self::withSidecars(self::file()));

        if (! copy($template, self::file())) {
            throw new RuntimeException(sprintf("Could not copy the docs tests' template database to %s.", self::file()));
        }

        self::$stale = false;
    }

    /**
     * Builds the schema and runs `BlogFixtures` through a manager of its own over `$file`, with the
     * docs manager's mapping, as the docs app's `FixtureSeedWarmer` does over its in-memory database.
     */
    private static function seed(string $file, ManagerRegistry $registry, string $entityDirectory): void
    {
        $docs = $registry->getManagerForClass(Post::class);

        if (! $docs instanceof EntityManagerInterface) {
            throw new LogicException(sprintf('No entity manager maps %s.', Post::class));
        }

        $manager = new EntityManager(
            DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file], new Configuration()->setMiddlewares([new EnableForeignKeys()])),
            $docs->getConfiguration(),
        );

        new SchemaTool($manager)->createSchema(array_map($manager->getClassMetadata(...), ExampleClassLoader::classesIn($entityDirectory)));
        new BlogFixtures()->load($manager);
        $manager->getConnection()->close();
    }

    private static function directory(): string
    {
        return DocsTestsKernel::directory() . '/database';
    }

    /**
     * @return list<string>
     */
    private static function withSidecars(string $file): array
    {
        return [$file, ...array_map(static fn(string $suffix): string => $file . $suffix, self::SQLITE_SIDECARS)];
    }
}
