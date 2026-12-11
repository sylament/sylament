<?php

declare(strict_types=1);

use App\DataFixtures\BlogFixtures;
use App\Entity\Author;
use App\Entity\Post;
use App\Entity\PostSection;
use App\Entity\Tag;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\SchemaTool;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/blog-fixtures', []);

    // A throwaway database carrying the docs manager's mapping: the docs connection builds its
    // own schema and seeds itself when it opens, so nothing here may write to it.
    $this->seeded = function (): EntityManager {
        $docs = $this::getContainer()->get('doctrine')->getManagerForClass(Post::class);
        assert($docs instanceof EntityManager);

        $manager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $docs->getConfiguration());
        new SchemaTool($manager)->createSchema(array_map($manager->getClassMetadata(...), [Author::class, Post::class, PostSection::class, Tag::class]));
        new BlogFixtures()->load($manager);

        return $manager;
    };
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('seeds the blog in a fixed order', function (): void {
    $manager = ($this->seeded)();

    $names = fn(string $class): array => array_map(
        static fn(object $record): string => $record->getName(),
        $manager->getRepository($class)->findBy([], ['id' => 'ASC']),
    );

    expect($names(Author::class))->toBe(['Ada Lovelace', 'Grace Hopper', 'Alan Turing', 'Katherine Johnson'])
        ->and($names(Tag::class))->toBe(['php', 'symfony', 'twig', 'doctrine', 'testing']);

    $posts = $manager->getRepository(Post::class)->findBy([], ['id' => 'ASC']);

    expect($posts)->toHaveCount(12);

    foreach ($posts as $post) {
        expect($post->getAuthor())->toBeInstanceOf(Author::class)
            ->and($post->getTags()->count())->toBeGreaterThanOrEqual(1)
            ->and($post->getStatus())->toBeIn(['draft', 'in_review', 'published']);
    }

    expect(array_values(array_unique(array_map(static fn(Post $post): string => $post->getStatus(), $posts))))->toHaveCount(3)
        ->and(array_map(static fn(PostSection $section): string => $section->getHeading(), $posts[0]->getSections()->toArray()))->toBe(['Installing Symfony', 'Creating a controller', 'Rendering a template'])
        ->and(array_sum(array_map(static fn(Post $post): int => $post->getSections()->count(), $posts)))->toBe(3);
});

it('gives two fresh databases identical rows', function (): void {
    $rows = function (EntityManager $manager): array {
        $connection = $manager->getConnection();

        return [
            'authors' => $connection->fetchAllAssociative('SELECT * FROM author ORDER BY id'),
            'tags' => $connection->fetchAllAssociative('SELECT * FROM tag ORDER BY id'),
            'posts' => $connection->fetchAllAssociative('SELECT * FROM post ORDER BY id'),
            'post_tag' => $connection->fetchAllAssociative('SELECT * FROM post_tag ORDER BY post_id, tag_id'),
            'sections' => $connection->fetchAllAssociative('SELECT * FROM PostSection ORDER BY id'),
        ];
    };

    expect($rows(($this->seeded)()))->toBe($rows(($this->seeded)()));
});
