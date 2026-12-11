<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Author;
use App\Entity\Post;
use App\Entity\PostSection;
use App\Entity\Tag;
use DateTimeImmutable;
use Doctrine\Persistence\ObjectManager;

final class BlogFixtures
{
    public function load(ObjectManager $manager): void
    {
        $authors = [];

        foreach ([
            ['Ada Lovelace', 'ada@example.com', $this->avatar('AL', '#be185d')],
            ['Grace Hopper', 'grace@example.com', $this->avatar('GH', '#0e7490')],
            ['Alan Turing', 'alan@example.com', $this->avatar('AT', '#b45309')],
            ['Katherine Johnson', 'katherine@freelance.example', null],
        ] as [$name, $email, $avatarUrl]) {
            $author = new Author();
            $author->setName($name);
            $author->setEmail($email);
            $author->setAvatarUrl($avatarUrl);
            $manager->persist($author);
            $authors[] = $author;
        }

        $tags = [];

        foreach ([
            ['php', 'The language, its releases and its features.', '#7c3aed'],
            ['symfony', 'The framework, its components and its bundles.', '#2563eb'],
            ['twig', 'Templates, filters and components.', '#16a34a'],
            ['doctrine', 'Entities, mapping and queries.', '#ea580c'],
            ['testing', 'Unit, functional and end-to-end tests.', '#dc2626'],
        ] as [$name, $description, $color]) {
            $tag = new Tag();
            $tag->setName($name);
            $tag->setDescription($description);
            $tag->setColor($color);
            $manager->persist($tag);
            $tags[] = $tag;
        }

        $posts = [];

        foreach ([
            ['Getting started with Symfony', 0, [0, 1], 'published', '2026-01-05 09:00:00', 1520, true],
            ['Twig templates in depth', 1, [2], 'published', '2026-01-12 09:00:00', 980, false],
            ['Mapping entities with Doctrine', 2, [3], 'published', '2026-01-19 09:00:00', 1240, true],
            ['Testing a Symfony application', 3, [4, 1], 'in_review', '2026-01-26 09:00:00', 310, false],
            ['Modern PHP features', 0, [0], 'published', '2026-02-02 09:00:00', 2180, true],
            ['Writing reusable Twig components', 1, [2, 1], 'draft', '2026-02-09 09:00:00', 45, false],
            ['Doctrine queries that stay fast', 2, [3, 0], 'published', '2026-02-16 09:00:00', 1730, false],
            ['Pest for PHP developers', 3, [4, 0], 'in_review', '2026-02-23 09:00:00', 420, false],
            ['Dependency injection explained', 0, [1, 0], 'published', '2026-03-02 09:00:00', 1960, false],
            ['Relations between entities', 1, [3, 1], 'draft', '2026-03-09 09:00:00', 60, false],
            ['Forms and validation', 2, [1, 2, 0], 'in_review', '2026-03-16 09:00:00', 640, true],
            ['Shipping a Symfony application', 3, [1, 4], 'draft', '2026-03-23 09:00:00', 25, false],
        ] as $row => [$title, $author, $tagIndexes, $status, $publishedAt, $views, $featured]) {
            $post = new Post();
            $post->setTitle($title);
            $post->setAuthor($authors[$author]);
            $post->setStatus($status);
            $post->setPublishedAt(new DateTimeImmutable($publishedAt));
            $post->setViews($views);
            $post->setFeatured($featured);
            $post->setPosition($row + 1);

            foreach ($tagIndexes as $index) {
                $post->addTag($tags[$index]);
            }

            $manager->persist($post);
            $posts[] = $post;
        }

        foreach ([
            ['Installing Symfony', 'Create the project with the Symfony CLI, then start its local web server.'],
            ['Creating a controller', 'A controller is a PHP method that turns a request into a response.'],
            ['Rendering a template', 'The controller renders a Twig template and returns the HTML as its response.'],
        ] as $row => [$heading, $body]) {
            $section = new PostSection();
            $section->setHeading($heading);
            $section->setBody($body);
            $section->setPosition($row + 1);
            $posts[0]->addSection($section);
            $manager->persist($section);
        }

        $manager->flush();
    }

    private function avatar(string $initials, string $background): string
    {
        return 'data:image/svg+xml,' . rawurlencode(
            "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'>"
            . "<rect width='40' height='40' fill='{$background}'/>"
            . "<text x='20' y='25' fill='#fff' font-family='sans-serif' font-size='14' text-anchor='middle'>{$initials}</text>"
            . '</svg>',
        );
    }
}
