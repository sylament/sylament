<?php

declare(strict_types=1);

namespace Sylament\Website\Database;

use App\DataFixtures\BlogFixtures;
use App\Entity\Post;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Driver\AbstractSQLiteDriver\Middleware\EnableForeignKeys;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Table;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

/**
 * Records the docs fixtures' schema and seed once per container build, by running
 * `BlogFixtures` through the ORM on a throwaway database that `FixtureDatabase` records.
 */
final readonly class FixtureSeedWarmer implements CacheWarmerInterface
{
    public const string FILE = 'docs_fixtures.php';

    public function __construct(
        private ManagerRegistry $registry,
        #[Autowire('%sylament_docs.source_root%/fixtures/Entity')]
        private string $entityDirectory,
        private Filesystem $filesystem = new Filesystem(),
    ) {}

    public function isOptional(): bool
    {
        return false;
    }

    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        $docs = $this->registry->getManagerForClass(Post::class);

        if (! $docs instanceof EntityManagerInterface) {
            throw new LogicException(sprintf('No entity manager maps %s.', Post::class));
        }

        // A manager of its own reads the metadata: loaded into the docs manager at boot, it would make
        // Doctrine's metadata warmer refuse to run in the same `cache:warmup`.
        $mapping = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $docs->getConfiguration());
        $schemaTool = new SchemaTool($mapping);
        $metadata = array_map($mapping->getClassMetadata(...), ExampleClassLoader::classesIn($this->entityDirectory));
        $tables = array_map(
            static fn(Table $table): string => $table->getObjectName()->getUnqualifiedName()->getValue(),
            $schemaTool->getSchemaFromMetadata($metadata)->getTables(),
        );
        sort($tables);
        $schema = $schemaTool->getCreateSchemaSql($metadata);

        $database = new FixtureDatabase($this->registry, $cacheDir, ['schema' => $schema, 'seed' => [], 'tables' => $tables]);
        $manager = new EntityManager(
            DriverManager::getConnection(
                ['driver' => 'pdo_sqlite', 'memory' => true],
                new Configuration()->setMiddlewares([new EnableForeignKeys(), new FixtureDatabaseMiddleware($database)]),
            ),
            $docs->getConfiguration(),
        );

        new BlogFixtures()->load($manager);
        $manager->getConnection()->close();

        $this->filesystem->dumpFile(
            "{$cacheDir}/" . self::FILE,
            "<?php\n\nreturn " . var_export(['schema' => $schema, 'seed' => $database->writes(), 'tables' => $tables], true) . ";\n",
        );

        return [];
    }
}
