<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Sylament\Schemas\State\StoredValues;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\Poster;
use Sylament\Tests\Fixtures\Entity\PosterArtist;
use Sylament\Tests\Fixtures\Entity\PosterPrint;
use Sylament\Tests\Fixtures\SecondaryEntity\Observatory;
use Symfony\Component\Uid\Uuid;

beforeEach(function (): void {
    $poster = new Poster('One', cover: 'mine.png', gallery: [['path' => 'a.png'], ['path' => 'b.png']]);
    $poster->artist = new PosterArtist('Ada', 'ada.png');
    $poster->label->logo = 'logo.png';
    $poster->seal = JarSeal::Wax;
    $poster->pinnedAt = new DateTimeImmutable('2024-01-05 13:04:05');
    $poster->addPrint(new PosterPrint('one.png'));
    $poster->addPrint(new PosterPrint('two.png'));
    $this->seed($poster);
    $this->entityManager()->clear();
    $this->poster = $this->entityManager()->find(Poster::class, $poster->id);
    $this->values = new StoredValues($this::getContainer()->get('doctrine'));
});

describe('what the database holds', function (): void {
    it('reads a field, an embedded one, a list, an owned collection and a related record', function (array $segments, array $values): void {
        expect($this->values->read($this->poster, $segments))->toBe($values);
    })->with([
        'a field' => [['cover'], ['mine.png']],
        "an embeddable's" => [['label', 'logo'], ['logo.png']],
        "every item's of a list" => [['gallery', 'x', 'path'], ['a.png', 'b.png']],
        "one item's by its own key" => [['gallery', '1', 'path'], ['b.png']],
        "every record's of a collection" => [['prints', 'image'], ['one.png', 'two.png']],
        "a collection's behind a key that names a record" => [['prints', 'record-1', 'image'], ['one.png', 'two.png']],
        "a related record's" => [['artist', 'portrait'], ['ada.png']],
        'a field under any further key, as a single upload holds it' => [['cover', 'b099'], ['mine.png']],
        'nothing it does not map' => [['coverPath'], []],
        'nothing of a related record itself' => [['artist'], []],
    ]);

    it('reads what was read, whatever has been written onto the record since', function (): void {
        $this->poster->cover = 'other.png';
        $this->poster->artist->portrait = 'other.png';
        $this->poster->prints->first()->image = 'other.png';
        $this->poster->gallery = [['path' => 'other.png']];
        $this->poster->artist = new PosterArtist('Bob', 'bob.png');

        expect($this->values->read($this->poster, ['cover']))->toBe(['mine.png'])
            ->and($this->values->read($this->poster, ['artist', 'portrait']))->toBe(['ada.png'])
            ->and($this->values->read($this->poster, ['prints', 'image']))->toBe(['one.png', 'two.png'])
            ->and($this->values->read($this->poster, ['gallery', 'x', 'path']))->toBe(['a.png', 'b.png']);
    });

    it('holds nothing of a new record, a persisted one not yet written, a detached one or an unmapped one', function (): void {
        $new = new Poster(cover: 'new.png');
        $persisted = new Poster(cover: 'persisted.png');
        $this->entityManager()->persist($persisted);
        $detached = $this->poster;
        $this->entityManager()->detach($detached);

        foreach ([$new, $persisted, $detached, new stdClass()] as $record) {
            expect($this->values->read($record, ['cover']))->toBe([])
                ->and($this->values->isStored($record))->toBeFalse();
        }
    });

    it('reads nothing under a key a map does not have', function (): void {
        $cabinet = new Cabinet(['en' => 'oak.png']);
        $this->seed($cabinet);
        $cabinet = $this->entityManager()->find(Cabinet::class, $cabinet->id);

        expect($this->values->read($cabinet, ['details', 'en']))->toBe(['oak.png'])
            ->and($this->values->read($cabinet, ['details', 'fr']))->toBe([]);
    });

    it('reads nothing out of an object a column holds, which the record shares, and counts it changed once written', function (): void {
        $this->poster->reference = Uuid::v4();
        $this->entityManager()->flush();

        expect($this->values->read($this->poster, ['reference']))->toBe([])
            ->and($this->values->hasChanges())->toBeTrue();
    });

    it('reads a record of a manager that is not the default one', function (): void {
        $observatory = new Observatory('Lomnický');
        $this->seed($observatory);
        $observatory = $this->entityManagerFor(Observatory::class)->find(Observatory::class, $observatory->id);
        $observatory->name = 'Other';

        expect($this->values->read($observatory, ['name']))->toBe(['Lomnický'])
            ->and($this->values->isStored($observatory))->toBeTrue()
            ->and($this->values->hasChanges())->toBeTrue();
    });
});

describe('whether anything differs from it', function (): void {
    it('finds nothing changed after a load, an enum and a date included, nor by reading an unloaded association', function (): void {
        $artist = $this->poster->artist;

        expect($this->values->isStored($this->poster))->toBeTrue()
            ->and($this->values->hasChanges())->toBeFalse()
            ->and($this->entityManager()->isUninitializedObject($artist))->toBeTrue();
    });

    it('finds a value, a relation or a collection that differs', function (Closure $write): void {
        $write($this->poster);

        expect($this->values->hasChanges())->toBeTrue();
    })->with([
        'a field' => [static fn(Poster $poster): string => $poster->cover = 'other.png'],
        "an embeddable's" => [static fn(Poster $poster): string => $poster->label->logo = 'other.png'],
        'a list' => [static fn(Poster $poster): array => $poster->gallery = [['path' => 'a.png']]],
        'an enum' => [static fn(Poster $poster): JarSeal => $poster->seal = JarSeal::Screw],
        'a date' => [static fn(Poster $poster): DateTimeImmutable => $poster->pinnedAt = new DateTimeImmutable('2025-01-01')],
        'a to-one' => [static fn(Poster $poster): ?PosterArtist => $poster->artist = null],
        'a related record' => [static fn(Poster $poster): string => $poster->artist->name = 'Grace'],
        'an added record' => [static fn(Poster $poster) => $poster->addPrint(new PosterPrint('three.png'))],
        'a removed record' => [static fn(Poster $poster) => $poster->removePrint($poster->prints->first())],
        'a replaced collection' => [static fn(Poster $poster): object => $poster->prints = new ArrayCollection()],
    ]);

    it('finds nothing changed once a write is flushed', function (): void {
        $this->poster->cover = 'other.png';
        $this->poster->label->logo = 'other.png';
        $this->entityManager()->flush();

        expect($this->values->hasChanges())->toBeFalse()
            ->and($this->values->read($this->poster, ['label', 'logo']))->toBe(['other.png']);
    });

    it('finds nothing changed by an equal date in another object', function (): void {
        $this->poster->pinnedAt = new DateTimeImmutable('2024-01-05 13:04:05');

        expect($this->values->hasChanges())->toBeFalse();
    });
});
