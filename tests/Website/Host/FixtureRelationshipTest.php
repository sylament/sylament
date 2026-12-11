<?php

declare(strict_types=1);

use App\Entity\Author;
use App\Entity\Post;
use Sylament\Schemas\State\AssociationReader;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Host\FixtureRelationship;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/fixture-relationship', []);
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('reads a fixture entity and its to-many association', function (string $value, string $ownerClass, string $name): void {
    $relationship = FixtureRelationship::parse($value, $this::getContainer()->get(AssociationReader::class));

    expect([$relationship->ownerClass, $relationship->name])->toBe([$ownerClass, $name]);
})->with([
    'a many-to-many' => ['Post.tags', Post::class, 'tags'],
    'a one-to-many' => ['Author.posts', Author::class, 'posts'],
]);

it('refuses a value that names no to-many association of a fixture entity', function (string $value, string $message): void {
    expect(fn(): FixtureRelationship => FixtureRelationship::parse($value, $this::getContainer()->get(AssociationReader::class)))
        ->toThrow(InvalidArgumentException::class, $message);
})->with([
    'no association' => ['Post', 'the relationship "Post" is not <Entity>.<association>'],
    'an unknown entity' => ['Nope.tags', 'the relationship "Nope.tags" names no entity of fixtures/Entity/'],
    'an unmapped property' => ['Post.nope', 'the relationship "Post.nope" names no to-many association of App\\Entity\\Post'],
    'a to-one association' => ['Post.author', 'the relationship "Post.author" names no to-many association of App\\Entity\\Post'],
]);
