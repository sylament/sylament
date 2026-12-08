<?php

declare(strict_types=1);

namespace Sylament\Website\Database;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractStatementMiddleware;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;
use Doctrine\DBAL\ParameterType;
use SensitiveParameter;
use Throwable;

/**
 * Builds the docs database when its connection opens and reports each statement and
 * transaction to `FixtureDatabase`. Its priority is below `EnableForeignKeys`', so the pragma
 * is on before the seed runs.
 */
#[AsMiddleware(priority: 50)]
final readonly class FixtureDatabaseMiddleware implements Middleware
{
    public function __construct(
        private FixtureDatabase $database,
    ) {}

    public function wrap(Driver $driver): Driver
    {
        return new class ($driver, $this->database) extends AbstractDriverMiddleware {
            public function __construct(
                Driver $driver,
                private readonly FixtureDatabase $database,
            ) {
                parent::__construct($driver);
            }

            public function connect(
                #[SensitiveParameter]
                array $params,
            ): Connection {
                $connection = parent::connect($params);
                $this->database->open($connection);

                return $this->connection($connection, $this->database);
            }

            private function connection(Connection $connection, FixtureDatabase $database): Connection
            {
                return new class ($connection, $database) extends AbstractConnectionMiddleware {
                    public function __construct(
                        Connection $connection,
                        private readonly FixtureDatabase $database,
                    ) {
                        parent::__construct($connection);
                    }

                    public function prepare(string $sql): Statement
                    {
                        return $this->statement(parent::prepare($sql), $sql, $this->database);
                    }

                    // DBAL opens, releases and rolls back a savepoint through exec().
                    public function exec(string $sql): int|string
                    {
                        $this->database->admit($sql, []);
                        $affected = parent::exec($sql);

                        match (true) {
                            str_starts_with($sql, 'SAVEPOINT ') => $this->database->beginTransaction(),
                            str_starts_with($sql, 'RELEASE SAVEPOINT ') => $this->database->commit(),
                            str_starts_with($sql, 'ROLLBACK TO SAVEPOINT ') => $this->database->rollBack(),
                            default => $this->database->executed($sql, []),
                        };

                        return $affected;
                    }

                    public function beginTransaction(): void
                    {
                        parent::beginTransaction();
                        $this->database->beginTransaction();
                    }

                    public function commit(): void
                    {
                        try {
                            parent::commit();
                        } catch (Throwable $throwable) {
                            $this->database->rollBack();

                            throw $throwable;
                        }

                        $this->database->commit();
                    }

                    public function rollBack(): void
                    {
                        try {
                            parent::rollBack();
                        } finally {
                            $this->database->rollBack();
                        }
                    }

                    private function statement(Statement $statement, string $sql, FixtureDatabase $database): Statement
                    {
                        return new class ($statement, $sql, $database) extends AbstractStatementMiddleware {
                            /**
                             * @var array<int|string, array{0: mixed, 1: ParameterType}>
                             */
                            private array $params = [];

                            public function __construct(
                                Statement $statement,
                                private readonly string $sql,
                                private readonly FixtureDatabase $database,
                            ) {
                                parent::__construct($statement);
                            }

                            public function bindValue(int|string $param, mixed $value, ParameterType $type): void
                            {
                                parent::bindValue($param, $value, $type);
                                $this->params[$param] = [$value, $type];
                            }

                            public function execute(): Result
                            {
                                $this->database->admit($this->sql, $this->params);
                                $result = parent::execute();
                                $this->database->executed($this->sql, $this->params);

                                return $result;
                            }
                        };
                    }
                };
            }
        };
    }
}
