<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Author;
use App\Entity\Post;
use App\Entity\Tag;
use DateTimeImmutable;
use Doctrine\Persistence\ObjectManager;

final class BlogFixtures
{
    public function load(ObjectManager $manager): void
    {
        $authors = [];

        foreach ([
            ['Ada Lovelace', 'ada@example.com'],
            ['Grace Hopper', 'grace@example.com'],
            ['Alan Turing', 'alan@example.com'],
            ['Katherine Johnson', 'katherine@freelance.example'],
        ] as [$name, $email]) {
            $author = new Author();
            $author->setName($name);
            $author->setEmail($email);
            $manager->persist($author);
            $authors[] = $author;
        }

        $tags = [];

        foreach ([
            ['php', 'The language, its releases and its features.'],
            ['symfony', 'The framework, its components and its bundles.'],
            ['twig', 'Templates, filters and components.'],
            ['doctrine', 'Entities, mapping and queries.'],
            ['testing', 'Unit, functional and end-to-end tests.'],
        ] as [$name, $description]) {
            $tag = new Tag();
            $tag->setName($name);
            $tag->setDescription($description);
            $manager->persist($tag);
            $tags[] = $tag;
        }

        foreach ([
            ['Getting started with Symfony', 0, [0, 1], 'published', '2026-01-05 09:00:00', 1520],
            ['Twig templates in depth', 1, [2], 'published', '2026-01-12 09:00:00', 980],
            ['Mapping entities with Doctrine', 2, [3], 'published', '2026-01-19 09:00:00', 1240],
            ['Testing a Symfony application', 3, [4, 1], 'in_review', '2026-01-26 09:00:00', 310],
            ['Modern PHP features', 0, [0], 'published', '2026-02-02 09:00:00', 2180],
            ['Writing reusable Twig components', 1, [2, 1], 'draft', '2026-02-09 09:00:00', 45],
            ['Doctrine queries that stay fast', 2, [3, 0], 'published', '2026-02-16 09:00:00', 1730],
            ['Pest for PHP developers', 3, [4, 0], 'in_review', '2026-02-23 09:00:00', 420],
            ['Dependency injection explained', 0, [1, 0], 'published', '2026-03-02 09:00:00', 1960],
            ['Relations between entities', 1, [3, 1], 'draft', '2026-03-09 09:00:00', 60],
            ['Forms and validation', 2, [1, 2, 0], 'in_review', '2026-03-16 09:00:00', 640],
            ['Shipping a Symfony application', 3, [1, 4], 'draft', '2026-03-23 09:00:00', 25],
        ] as [$title, $author, $tagIndexes, $status, $publishedAt, $views]) {
            $post = new Post();
            $post->setTitle($title);
            $post->setAuthor($authors[$author]);
            $post->setStatus($status);
            $post->setPublishedAt(new DateTimeImmutable($publishedAt));
            $post->setViews($views);

            foreach ($tagIndexes as $index) {
                $post->addTag($tags[$index]);
            }

            $manager->persist($post);
        }

        $manager->flush();
    }
}
