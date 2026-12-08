<?php

declare(strict_types=1);

use App\Entity\Post;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Kernel;
use Symfony\Component\HttpFoundation\Request;

beforeEach(function (): void {
    $this->directory = WorkerDirectory::path() . '/website/fixture-database-middleware';

    DocsKernel::useSource($this->directory, []);

    $this->connection = function (ManagerRegistry $registry): Connection {
        $manager = $registry->getManagerForClass(Post::class);
        assert($manager instanceof EntityManagerInterface);

        return $manager->getConnection();
    };
});

afterEach(function (): void {
    unset($_SERVER['APP_SECRET']);
    DocsKernel::restore();
});

it('seeds only when a query runs', function (): void {
    $_SERVER['APP_SECRET'] = 'fixture-database-middleware-test';
    $kernel = new Kernel("{$this->directory}/source", 'prod', false);

    try {
        expect($kernel->handle(Request::create('/health'))->getStatusCode())->toBe(200);

        $connection = ($this->connection)($kernel->getContainer()->get('doctrine'));

        expect($connection->isConnected())->toBeFalse()
            ->and($connection->fetchOne('SELECT COUNT(*) FROM Post'))->toBe(12);
    } finally {
        $kernel->shutdown();
    }
});

it('starts every request from the seed', function (): void {
    $client = $this::getContainer()->get('test.client');
    $client->disableReboot();

    // The kernel resets its services as the next request starts, so each count follows a request.
    $writeAndCount = function () use ($client): mixed {
        $client->request('GET', '/');
        $connection = ($this->connection)($this::getContainer()->get('doctrine'));
        $connection->insert('Author', ['name' => 'Mary Shelley', 'email' => 'mary@example.com']);

        return $connection->fetchOne('SELECT COUNT(*) FROM Author');
    };

    expect([$writeAndCount(), $writeAndCount()])->toBe([5, 5]);
});
