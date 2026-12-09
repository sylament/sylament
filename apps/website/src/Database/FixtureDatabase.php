<?php

declare(strict_types=1);

namespace Sylament\Website\Database;

use App\Entity\Post;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The request's in-memory docs database: built from the warmed fixtures when its connection
 * first opens, then from the log a preview's host hands over, and recording each write this
 * request commits, so the host can hand the whole log back.
 *
 * @phpstan-type Write array{0: string, 1: array<int|string, array{0: bool|float|int|string|null, 1: string}>}
 * @phpstan-type Fixtures array{schema: list<string>, seed: list<Write>, tables: list<string>}
 */
final class FixtureDatabase implements ResetInterface
{
    public const int LOG_LIMIT = 16_384;

    private const string RELOAD = 'Reload the page to start again.';

    /**
     * @var list<Write>
     */
    private array $received = [];

    /**
     * @var list<Write>
     */
    private array $committed = [];

    /**
     * The writes of each open transaction and savepoint, innermost last.
     *
     * @var list<list<Write>>
     */
    private array $pending = [];

    private bool $open = false;

    /**
     * @param Fixtures|null $fixtures the schema, seed and tables to build from, read from the warmed file in `$cacheDir` when null
     * @param int|null $logLimit the most bytes the log may take as JSON, or null for a log no prop carries
     */
    public function __construct(
        private readonly ManagerRegistry $registry,
        #[Autowire('%kernel.cache_dir%')]
        private readonly string $cacheDir,
        private ?array $fixtures = null,
        private readonly ?int $logLimit = self::LOG_LIMIT,
    ) {}

    /**
     * @param array<mixed> $writes the log a preview's host kept, as its signed prop carries it
     */
    public function receiveWrites(array $writes): void
    {
        if ($this->open) {
            throw new LogicException("The docs database is already open: hand a preview's writes over before its first query.");
        }

        $this->received = array_map($this->write(...), array_values($writes));
    }

    /**
     * @return list<Write>
     */
    public function writes(): array
    {
        return [...$this->received, ...$this->committed];
    }

    public function open(Connection $connection): void
    {
        $fixtures = $this->fixtures();
        $this->open = true;

        foreach ($fixtures['schema'] as $sql) {
            $connection->exec($sql);
        }

        foreach ($fixtures['seed'] as $write) {
            $this->run($connection, $write);
        }

        foreach ($this->received as $write) {
            if ($this->table($write[0]) === null) {
                throw new BadRequestHttpException(self::RELOAD);
            }

            try {
                $this->run($connection, $write);
            } catch (DriverException $exception) {
                throw new BadRequestHttpException(self::RELOAD, $exception);
            }
        }
    }

    /**
     * @param array<int|string, array{0: mixed, 1: ParameterType}> $params
     */
    public function admit(string $sql, array $params): void
    {
        if ($this->logLimit === null || $this->table($sql) === null) {
            return;
        }

        $log = [...$this->writes(), ...array_merge(...$this->pending), $this->record($sql, $params)];

        if (mb_strlen(json_encode($log, JSON_THROW_ON_ERROR), '8bit') > $this->logLimit) {
            throw new HttpException(413, self::RELOAD);
        }
    }

    /**
     * @param array<int|string, array{0: mixed, 1: ParameterType}> $params
     */
    public function executed(string $sql, array $params): void
    {
        if ($this->table($sql) === null) {
            return;
        }

        $write = $this->record($sql, $params);

        if ($this->pending === []) {
            $this->committed[] = $write;

            return;
        }

        $this->pending[array_key_last($this->pending)][] = $write;
    }

    public function beginTransaction(): void
    {
        $this->pending[] = [];
    }

    public function commit(): void
    {
        $writes = array_pop($this->pending) ?? throw new LogicException('No transaction of the docs database is open.');

        if ($this->pending === []) {
            $this->committed = [...$this->committed, ...$writes];

            return;
        }

        $last = array_key_last($this->pending);
        $this->pending[$last] = [...$this->pending[$last], ...$writes];
    }

    public function rollBack(): void
    {
        if (array_pop($this->pending) === null) {
            throw new LogicException('No transaction of the docs database is open.');
        }
    }

    public function reset(): void
    {
        $manager = $this->registry->getManagerForClass(Post::class);

        if (! $manager instanceof EntityManagerInterface) {
            throw new LogicException(sprintf('No entity manager maps %s.', Post::class));
        }

        $manager->getConnection()->close();
        $manager->clear();

        $this->received = [];
        $this->committed = [];
        $this->pending = [];
        $this->open = false;
    }

    /**
     * @return Fixtures
     */
    private function fixtures(): array
    {
        if ($this->fixtures !== null) {
            return $this->fixtures;
        }

        $file = "{$this->cacheDir}/" . FixtureSeedWarmer::FILE;

        if (! is_file($file)) {
            throw new LogicException(sprintf('The docs fixtures are not warmed: %s is missing.', $file));
        }

        /** @var Fixtures $fixtures */
        $fixtures = require $file;

        return $this->fixtures = $fixtures;
    }

    /**
     * The mapped table a write names, or null for any other statement.
     */
    private function table(string $sql): ?string
    {
        if (preg_match('/^\s*(INSERT INTO|UPDATE|DELETE FROM)\s+"?(\w+)"?/', $sql, $match) !== 1) {
            return null;
        }

        return in_array($match[2], $this->fixtures()['tables'], true) ? $match[2] : null;
    }

    /**
     * @param Write $write
     */
    private function run(Connection $connection, array $write): void
    {
        $statement = $connection->prepare($write[0]);

        foreach ($write[1] as $key => [$value, $type]) {
            $statement->bindValue($key, $value, $this->parameterType($type));
        }

        $statement->execute();
    }

    /**
     * @param array<int|string, array{0: mixed, 1: ParameterType}> $params
     *
     * @return Write
     */
    private function record(string $sql, array $params): array
    {
        $recorded = [];

        foreach ($params as $key => [$value, $type]) {
            if (! is_scalar($value) && $value !== null) {
                throw new LogicException(sprintf('The docs database records only scalar parameters; %s binds a %s.', $sql, get_debug_type($value)));
            }

            $recorded[$key] = [$value, $type->name];
        }

        return [$sql, $recorded];
    }

    /**
     * @return Write
     */
    private function write(mixed $write): array
    {
        if (! is_array($write) || ! array_is_list($write) || count($write) !== 2 || ! is_string($write[0]) || ! is_array($write[1])) {
            throw new BadRequestHttpException(self::RELOAD);
        }

        $params = [];

        foreach ($write[1] as $key => $param) {
            // PDO binds a positional parameter from 1 and refuses key 0, a negative one or "" with a ValueError.
            if (is_int($key) ? $key < 1 : $key === '') {
                throw new BadRequestHttpException(self::RELOAD);
            }

            if (! is_array($param) || ! array_is_list($param) || count($param) !== 2 || (! is_scalar($param[0]) && $param[0] !== null) || ! is_string($param[1])) {
                throw new BadRequestHttpException(self::RELOAD);
            }

            $params[$key] = [$param[0], $param[1]];
        }

        return [$write[0], $params];
    }

    private function parameterType(string $name): ParameterType
    {
        foreach (ParameterType::cases() as $type) {
            if ($type->name === $name) {
                return $type;
            }
        }

        throw new BadRequestHttpException(self::RELOAD);
    }
}
