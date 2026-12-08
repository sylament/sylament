<?php

declare(strict_types=1);

use App\Entity\Post;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\PDO\SQLite\Driver;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Database\FixtureDatabase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->directory = WorkerDirectory::path() . '/website/fixture-database';

    DocsKernel::useSource($this->directory, []);

    $this->database = fn(): FixtureDatabase => $this::getContainer()->get(FixtureDatabase::class);

    $this->connection = function (): Connection {
        $manager = $this::getContainer()->get('doctrine')->getManagerForClass(Post::class);
        assert($manager instanceof EntityManagerInterface);

        return $manager->getConnection();
    };

    $this->rows = fn(Connection $connection): array => [
        'Author' => $connection->fetchAllAssociative('SELECT * FROM Author ORDER BY id'),
        'Tag' => $connection->fetchAllAssociative('SELECT * FROM Tag ORDER BY id'),
        'Post' => $connection->fetchAllAssociative('SELECT * FROM Post ORDER BY id'),
        'post_tag' => $connection->fetchAllAssociative('SELECT * FROM post_tag ORDER BY post_id, tag_id'),
        'sqlite_sequence' => $connection->fetchAllAssociative('SELECT * FROM sqlite_sequence ORDER BY name'),
    ];
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('replays a received log onto the seed with the same ids', function (): void {
    $connection = ($this->connection)();

    $connection->insert('Author', ['name' => 'Mary Shelley', 'email' => 'mary@example.com']);
    $connection->executeStatement('UPDATE Post SET title = ? WHERE id = ?', ['Getting started again', 1]);
    $connection->executeStatement('INSERT INTO post_tag (post_id, tag_id) VALUES (2, 5)');
    $connection->executeStatement('DELETE FROM post_tag WHERE post_id = ? AND tag_id = ?', [1, 1]);
    $connection->executeStatement('DELETE FROM Post WHERE id = ?', [12]);
    $connection->insert('Post', ['title' => 'Frankenstein', 'status' => 'draft', 'publishedAt' => '2026-04-06 09:00:00', 'author_id' => 5]);

    $direct = ($this->rows)($connection);
    $log = ($this->database)()->writes();

    expect($log)->toHaveCount(6)
        ->and(array_column($direct['Post'], 'id'))->toContain(13)->not->toContain(12);

    ($this->database)()->reset();
    ($this->database)()->receiveWrites(json_decode(json_encode($log, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR));

    expect(($this->rows)($connection))->toBe($direct)
        ->and(($this->database)()->writes())->toBe($log);
});

it('refuses a replayed statement outside the filter', function (): void {
    foreach ([
        'DROP TABLE Post',
        "INSERT INTO sqlite_master (type, name, tbl_name, rootpage, sql) VALUES ('table', 'x', 'x', 0, '')",
        "UPDATE sqlite_sequence SET seq = 100 WHERE name = 'Post'",
    ] as $sql) {
        ($this->database)()->reset();
        ($this->database)()->receiveWrites([[$sql, []]]);

        expect(fn() => ($this->connection)()->fetchOne('SELECT COUNT(*) FROM Post'))
            ->toThrow(BadRequestHttpException::class, 'Reload the page to start again.');
    }
});

it('refuses a replayed statement the schema no longer accepts', function (): void {
    ($this->database)()->receiveWrites([['UPDATE Post SET subtitle = ? WHERE id = ?', [1 => ['Stale', 'STRING'], 2 => [1, 'INTEGER']]]]);

    expect(fn() => ($this->connection)()->fetchOne('SELECT COUNT(*) FROM Post'))
        ->toThrow(BadRequestHttpException::class, 'Reload the page to start again.');
});

it('refuses a log entry of another shape, or a parameter type DBAL lacks', function (): void {
    expect(fn() => ($this->database)()->receiveWrites([['DELETE FROM Tag WHERE id = ?', [1 => [['nested'], 'INTEGER']]]]))
        ->toThrow(BadRequestHttpException::class, 'Reload the page to start again.')
        ->and(fn() => ($this->database)()->receiveWrites(['DELETE FROM Tag']))
        ->toThrow(BadRequestHttpException::class, 'Reload the page to start again.')
        ->and(fn() => ($this->database)()->receiveWrites([['DELETE FROM Tag WHERE id = ?', [[5, 'INTEGER']]]]))
        ->toThrow(BadRequestHttpException::class, 'Reload the page to start again.');

    ($this->database)()->receiveWrites([['DELETE FROM Tag WHERE id = ?', [1 => [5, 'DECIMAL']]]]);

    expect(fn() => ($this->connection)()->fetchOne('SELECT COUNT(*) FROM Tag'))
        ->toThrow(BadRequestHttpException::class, 'Reload the page to start again.');
});

it('refuses the write that would take the log past its limit, before it runs', function (): void {
    $filler = ['UPDATE Post SET title = ? WHERE id = ?', [1 => [str_repeat('a', 16_250), 'STRING'], 2 => [1, 'INTEGER']]];

    expect(mb_strlen(json_encode([$filler], JSON_THROW_ON_ERROR), '8bit'))->toBeLessThan(FixtureDatabase::LOG_LIMIT);

    ($this->database)()->receiveWrites([$filler]);
    $connection = ($this->connection)();

    expect(fn() => $connection->insert('Author', ['name' => 'Mary Shelley', 'email' => 'mary@example.com']))
        ->toThrow(function (HttpException $exception): void {
            expect($exception->getStatusCode())->toBe(413)
                ->and($exception->getMessage())->toBe('Reload the page to start again.');
        });

    expect($connection->fetchFirstColumn('SELECT name FROM Author'))->not->toContain('Mary Shelley')
        ->and(($this->database)()->writes())->toBe([$filler]);
});

it('drops the writes of a rolled-back transaction and savepoint', function (): void {
    $connection = ($this->connection)();

    $connection->beginTransaction();
    $connection->insert('Tag', ['name' => 'kept']);
    $connection->beginTransaction();
    $connection->insert('Tag', ['name' => 'savepoint']);
    $connection->rollBack();
    $connection->insert('Tag', ['name' => 'after the savepoint']);
    $connection->commit();

    $connection->beginTransaction();
    $connection->insert('Tag', ['name' => 'rolled back']);
    $connection->rollBack();

    expect(array_map(static fn(array $write): mixed => $write[1][1][0], ($this->database)()->writes()))
        ->toBe(['kept', 'after the savepoint']);
});

it('keeps the writes of a released savepoint once its transaction commits', function (): void {
    $connection = ($this->connection)();

    $connection->beginTransaction();
    $connection->insert('Tag', ['name' => 'outer']);
    $connection->beginTransaction();
    $connection->insert('Tag', ['name' => 'savepoint']);
    $connection->commit();
    $connection->commit();

    expect(array_map(static fn(array $write): mixed => $write[1][1][0], ($this->database)()->writes()))
        ->toBe(['outer', 'savepoint']);
});

it('keeps no write the database refused', function (): void {
    $connection = ($this->connection)();
    $connection->insert('Tag', ['name' => 'kept']);

    $log = ($this->database)()->writes();

    expect(fn() => $connection->delete('Author', ['id' => 1]))->toThrow(ForeignKeyConstraintViolationException::class);

    expect(($this->database)()->writes())->toBe($log)
        ->and($log)->toHaveCount(1);
});

it('takes no log once the connection is open', function (): void {
    ($this->connection)()->fetchOne('SELECT COUNT(*) FROM Post');

    expect(fn() => ($this->database)()->receiveWrites([]))->toThrow(LogicException::class);
});

it('fails without a warmed seed', function (): void {
    $database = new FixtureDatabase($this::getContainer()->get('doctrine'), "{$this->directory}/unwarmed");

    expect(fn() => $database->open(new Driver()->connect(['memory' => true])))->toThrow(LogicException::class);
});
