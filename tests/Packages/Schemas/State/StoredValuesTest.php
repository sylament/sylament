<?php

declare(strict_types=1);
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Sylament\Schemas\State\StoredValues;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Invoice;
use Sylament\Tests\Fixtures\Entity\InvoiceLine;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Entity\Plant;
use Sylament\Tests\Fixtures\Entity\Poster;
use Sylament\Tests\Fixtures\Entity\PosterArtist;
use Sylament\Tests\Fixtures\Entity\PosterPrint;
use Sylament\Tests\Fixtures\Entity\PosterProof;
use Sylament\Tests\Fixtures\Infolists\Record\PosterStamp;
use Sylament\Tests\Fixtures\SecondaryEntity\Observatory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;

beforeEach(function (): void {
    $poster = new Poster('One', cover: 'mine.png', gallery: [['path' => 'a.png'], ['path' => 'b.png']]);
    $poster->artist = new PosterArtist('Ada', 'ada.png');
    $poster->label->logo = 'logo.png';
    $poster->seal = JarSeal::Wax;
    $poster->pinnedAt = new DateTimeImmutable('2024-01-05 13:04:05');
    $poster->reference = Uuid::v4();
    $poster->addPrint(new PosterPrint('one.png'));
    $poster->addPrint(new PosterPrint('two.png'));
    $this->seed($poster);
    $this->entityManager()->clear();
    $this->poster = $this->entityManager()->find(Poster::class, $poster->id);
    // The service that hears the flushes, as a request a client wrote finds it.
    $this->values = $this::getContainer()->get(StoredValues::class);
    $this->values->reset();
    $this::getContainer()->get(RequestStack::class)->push(Request::create('/', 'POST'));
});

describe('the places it maps', function (): void {
    it('tells a place a save could fill from one none could, by the class', function (array $segments, bool $isMapped): void {
        expect($this->values->isMapped(new Poster(), $segments))->toBe($isMapped);
    })->with([
        'a field' => [['cover'], true],
        "an embeddable's" => [['label', 'logo'], true],
        'below a column that holds a list' => [['gallery', 'x', 'path'], true],
        "a related record's" => [['artist', 'portrait'], true],
        "a collection's" => [['prints', 'image'], true],
        "a collection's behind a key" => [['prints', 'record-1', 'image'], true],
        'a getter' => [['coverPath'], false],
        'an association itself' => [['artist'], false],
        'a property nothing maps' => [['artist', 'nickname'], false],
    ]);

    it('maps nothing of a class Doctrine does not', function (): void {
        expect($this->values->isMapped((object) ['cover' => 'a.png'], ['cover']))->toBeFalse()
            ->and($this->values->isMapped(new class {
                public string $cover = 'a.png';
            }, ['cover']))->toBeFalse();
    });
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

    it('reads what was read, or what a flush left, whatever has been written onto the record since', function (bool $isFlushedAndRolledBack): void {
        $this->poster->cover = 'other.png';
        $this->poster->label->logo = 'other.png';
        $this->poster->artist->portrait = 'other.png';
        $this->poster->prints->first()->image = 'other.png';
        $this->poster->gallery = [['path' => 'other.png']];
        $this->poster->addPrint(new PosterPrint('three.png'));

        if ($isFlushedAndRolledBack) {
            $connection = $this->entityManager()->getConnection();
            $connection->beginTransaction();
            $this->entityManager()->flush();
            $connection->rollBack();
        }

        expect($this->values->read($this->poster, ['cover']))->toBe(['mine.png'])
            ->and($this->values->read($this->poster, ['label', 'logo']))->toBe(['logo.png'])
            ->and($this->values->read($this->poster, ['artist', 'portrait']))->toBe(['ada.png'])
            ->and($this->values->read($this->poster, ['prints', 'image']))->toBe(['one.png', 'two.png'])
            ->and($this->values->read($this->poster, ['gallery', 'x', 'path']))->toBe(['a.png', 'b.png'])
            ->and($this->values->differ())->toBeTrue();
    })->with([false, true]);

    it('reads what a committed flush wrote, a record added by its owning side alone included', function (): void {
        $this->poster->prints->count();
        $print = new PosterPrint('three.png');
        $print->poster = $this->poster;
        $this->entityManager()->persist($print);
        $this->entityManager()->flush();

        expect($this->values->read($this->poster, ['prints', 'image']))->toBe(['one.png', 'two.png', 'three.png'])
            ->and($this->values->read($this->poster, ['prints', 'record-1', 'image']))->toBe(['one.png', 'two.png', 'three.png']);
    });

    it('reads anew after another flush, and again once a transaction it read in was rolled back', function (): void {
        $this->poster->cover = 'second.png';
        $this->entityManager()->flush();
        expect($this->values->read($this->poster, ['cover']))->toBe(['second.png']);

        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->cover = 'third.png';
        $this->entityManager()->flush();
        expect($this->values->read($this->poster, ['cover']))->toBe(['third.png']);
        $connection->rollBack();

        expect($this->values->read($this->poster, ['cover']))->toBe(['second.png']);
    });

    it('reads what a listener of the flush wrote itself, once that is rolled back', function (): void {
        $other = new PosterArtist('Bob', 'bob.png');
        $this->entityManager()->persist($other);
        $this->entityManager()->flush();
        $this->values->reset();
        $added = new PosterArtist('Cy', 'cy.png');
        $this->entityManager()->getEventManager()->addEventListener([Events::onFlush], new readonly class ($other, $added) {
            public function __construct(private PosterArtist $other, private PosterArtist $added) {}

            public function onFlush(OnFlushEventArgs $event): void
            {
                $manager = $event->getObjectManager();
                $unit = $manager->getUnitOfWork();
                $metadata = $manager->getClassMetadata(PosterArtist::class);
                $this->other->portrait = 'typed.png';
                $unit->computeChangeSet($metadata, $this->other);
                $manager->persist($this->added);
                $unit->computeChangeSet($metadata, $this->added);
            }
        });
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();
        $connection->rollBack();

        expect($this->values->read($other, ['portrait']))->toBe(['bob.png'])
            ->and($this->values->read($added, ['portrait']))->toBe([]);
    });

    it('reads an object a column holds off the database, since a form may have written into it', function (): void {
        $this->poster->stamp = new PosterStamp('stamp.png');
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        $this->values->reset();
        $poster = $this->entityManager()->find(Poster::class, $this->poster->id);

        expect($this->values->differ($poster))->toBeFalse();

        $poster->stamp->image = 'typed.png';

        expect($this->values->read($poster, ['stamp', 'image']))->toBe(['stamp.png'])
            ->and($this->values->differ($poster))->toBeTrue();
    });

    it('reads a field of a subclass behind a relation typed to its parent', function (): void {
        $proof = new PosterProof();
        $proof->scan = 'scan.png';
        $this->poster->addPrint($proof);
        $this->entityManager()->flush();

        expect($this->values->isMapped($this->poster, ['prints', 'scan']))->toBeTrue()
            ->and($this->values->read($this->poster, ['prints', 'scan']))->toContain('scan.png');
    });

    it('reads the inverse side of a many-to-many a saved owner joined', function (): void {
        $plant = new Plant('Fern');
        $this->seed($plant);
        $plant = $this->reload($plant);
        $plant->gardens->count();
        $this->values->reset();
        $garden = new Garden('Back');
        $garden->plants->add($plant);
        $this->entityManager()->persist($garden);
        $this->entityManager()->flush();

        expect($this->values->read($plant, ['gardens', 'name']))->toBe(['Back']);
    });

    it('reads a record read anew after the manager was cleared inside a transaction that was rolled back', function (): void {
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        $poster = $this->entityManager()->find(Poster::class, $this->poster->id);
        $connection->rollBack();

        expect($this->values->read($poster, ['cover']))->toBe(['mine.png']);
    });

    it('reads a record keyed by several fields again once a flush was rolled back', function (Closure $line): void {
        $line = $line();
        $this->seed($line);
        $line = $this->reload($line);
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $line->note = 'other';
        $this->entityManager()->flush();
        $connection->rollBack();

        expect($this->values->read($line, ['note']))->toBe(['first'])
            ->and($this->values->differ())->toBeTrue();
    })->with([
        'two fields' => [static fn(): OrderLine => new OrderLine(1, 2, 'first')],
        'an association and a field' => [static fn(): InvoiceLine => new InvoiceLine(new Invoice(1), 1, 'first')],
    ]);

    it('holds nothing of a new record, a persisted one not yet written, a detached one or an unmapped one', function (): void {
        $new = new Poster(cover: 'new.png');
        $persisted = new Poster(cover: 'persisted.png');
        $this->entityManager()->persist($persisted);
        $detached = $this->poster;
        $this->entityManager()->detach($detached);

        foreach ([$new, $persisted, $detached, new stdClass()] as $record) {
            expect($this->values->read($record, ['cover']))->toBe([]);
        }
    });

    it('reads nothing under a key a map does not have', function (): void {
        $cabinet = new Cabinet(['en' => 'oak.png']);
        $this->seed($cabinet);
        $cabinet = $this->entityManager()->find(Cabinet::class, $cabinet->id);

        expect($this->values->read($cabinet, ['details', 'en']))->toBe(['oak.png'])
            ->and($this->values->read($cabinet, ['details', 'fr']))->toBe([]);
    });

    it('reads a record of a manager that is not the default one, past a rolled back flush', function (): void {
        $observatory = new Observatory('Lomnický');
        $this->seed($observatory);
        $manager = $this->entityManagerFor(Observatory::class);
        $observatory = $manager->find(Observatory::class, $observatory->id);
        $manager->getConnection()->beginTransaction();
        $observatory->name = 'Other';
        $manager->flush();
        $manager->getConnection()->rollBack();

        expect($this->values->read($observatory, ['name']))->toBe(['Lomnický'])
            ->and($this->values->differ())->toBeTrue();
    });
});

describe('whether anything differs from it', function (): void {
    it('finds nothing changed after a load, an enum, a date and a Uuid included, nor by reading an unloaded association', function (): void {
        $artist = $this->poster->artist;

        expect($this->values->differ($this->poster))->toBeFalse()
            ->and($this->entityManager()->isUninitializedObject($artist))->toBeTrue();
    });

    it('finds a value, a relation or a collection that differs', function (Closure $write): void {
        $write($this->poster);

        expect($this->values->differ())->toBeTrue();
    })->with([
        'a field' => [static fn(Poster $poster): string => $poster->cover = 'other.png'],
        "an embeddable's" => [static fn(Poster $poster): string => $poster->label->logo = 'other.png'],
        'a list' => [static fn(Poster $poster): array => $poster->gallery = [['path' => 'a.png']]],
        'an enum' => [static fn(Poster $poster): JarSeal => $poster->seal = JarSeal::Screw],
        'a date' => [static fn(Poster $poster): DateTimeImmutable => $poster->pinnedAt = new DateTimeImmutable('2025-01-01')],
        'a Uuid' => [static fn(Poster $poster): Uuid => $poster->reference = Uuid::v4()],
        'a to-one' => [static fn(Poster $poster): ?PosterArtist => $poster->artist = null],
        'a related record' => [static fn(Poster $poster): string => $poster->artist->name = 'Grace'],
        'an added record' => [static fn(Poster $poster) => $poster->addPrint(new PosterPrint('three.png'))],
        'a removed record' => [static fn(Poster $poster) => $poster->removePrint($poster->prints->first())],
        'a replaced collection' => [static fn(Poster $poster): object => $poster->prints = new ArrayCollection()],
    ]);

    it('finds nothing changed once a write is committed, a date with a fraction its column drops included', function (): void {
        $this->poster->cover = 'other.png';
        $this->poster->label->logo = 'other.png';
        $this->poster->pinnedAt = new DateTimeImmutable('2025-02-03 04:05:06.789012');
        $this->poster->reference = Uuid::v4();
        $this->poster->artist = new PosterArtist('Bob', 'bob.png');
        $this->entityManager()->flush();

        expect($this->values->differ($this->poster))->toBeFalse()
            ->and($this->values->read($this->poster, ['artist', 'portrait']))->toBe(['bob.png']);
    });

    it('finds what a rolled back flush left on a record it then reads anew', function (Closure $write): void {
        $garden = new Garden('Front');
        $garden->plants->add(new Plant('Fern'));
        $this->entityManager()->persist($garden->plants->first());
        $this->seed($garden->plants->first(), $garden);
        $garden = $this->reload($garden);
        $garden->plants->count();
        $other = new PosterArtist('Bob', 'bob.png');
        $this->entityManager()->persist($other);
        $this->entityManager()->flush();
        $poster = $this->entityManager()->find(Poster::class, $this->poster->id);
        $this->values->reset();
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $write($poster, $garden, $other);
        $this->entityManager()->flush();
        $connection->rollBack();

        expect($this->values->differ())->toBeTrue();
    })->with([
        'a to-one removed' => [static fn(Poster $poster): null => $poster->artist = null],
        'a to-one switched' => [static fn(Poster $poster, Garden $garden, PosterArtist $other): PosterArtist => $poster->artist = $other],
        'a membership cleared' => [static fn(Poster $poster, Garden $garden) => $garden->plants->clear()],
        'a membership removed' => [static fn(Poster $poster, Garden $garden): bool => $garden->plants->removeElement($garden->plants->first())],
    ]);

    it('finds nothing changed on a written record whose JSON keys are in another order, loading no collection to learn it', function (): void {
        $garden = new Garden('Front');
        $cabinet = new Cabinet(['en' => 'oak.png', 'fr' => 'chene.png']);
        $this->entityManager()->persist($garden);
        $this->entityManager()->persist($cabinet);
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        $this->values->reset();
        $garden = $this->entityManager()->find(Garden::class, $garden->id);
        $cabinet = $this->entityManager()->find(Cabinet::class, $cabinet->id);
        $garden->name = 'Back';
        $cabinet->details = ['fr' => 'chene.png', 'en' => 'oak.png'];
        $this->entityManager()->flush();
        $cabinet->details = ['en' => 'oak.png', 'fr' => 'chene.png'];

        expect($this->values->differ())->toBeFalse()
            ->and($garden->plants->isInitialized())->toBeFalse();
    });

    it('finds an item a written record gained and no flush wrote', function (): void {
        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();
        $this->poster->addPrint(new PosterPrint('three.png'));

        expect($this->values->differ($this->poster))->toBeTrue();
    });

    it('asks the database nothing about a loaded record a Uuid is on', function (): void {
        $before = count($this->statementsRun());

        $this->values->differ($this->poster);

        expect($this->statementsRun())->toHaveCount($before);
    });

    it('finds nothing amiss in a record written and then deleted, and forgets every flush at a kernel reset', function (): void {
        $print = $this->poster->prints->first();
        $print->image = 'other.png';
        $this->entityManager()->flush();
        $this->entityManager()->remove($print);
        $this->poster->prints->removeElement($print);
        $this->entityManager()->flush();

        expect($this->values->differ())->toBeFalse();

        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        expect($this->values->differ())->toBeTrue();

        $this::getContainer()->get('services_resetter')->reset();
        $this::getContainer()->get(RequestStack::class)->push(Request::create('/', 'POST'));

        expect($this->values->differ())->toBeFalse();
    });

    it('finds nothing changed by a committed removal, and a change by one of a record written onto first', function (bool $isWrittenFirst): void {
        $print = $this->poster->prints->first();

        if ($isWrittenFirst) {
            $print->image = 'other.png';
        }

        $this->poster->removePrint($print);
        $this->entityManager()->flush();

        expect($this->values->differ())->toBe($isWrittenFirst);
    })->with([false, true]);

    it('counts a manager closed, or cleared of a record it wrote, and a record the database never held', function (Closure $lose): void {
        $lose($this->poster, $this->entityManager());

        expect($this->values->differ())->toBeTrue();
    })->with([
        'closed' => [static fn(Poster $poster, $entityManager) => $entityManager->close()],
        'cleared after a write' => [static function (Poster $poster, $entityManager): void {
            $poster->cover = 'other.png';
            $entityManager->flush();
            $entityManager->clear();
        }],
        'a record waiting to be inserted' => [static fn(Poster $poster, $entityManager) => $entityManager->persist(new Poster())],
    ]);

    it('counts the record it is asked about where no database holds it, one of an unmapped class apart', function (): void {
        expect($this->values->differ(new Poster()))->toBeTrue()
            ->and($this->values->differ(new stdClass()))->toBeFalse();
    });

    it('asks nothing in a request a client cannot have written', function (): void {
        $this->poster->cover = 'other.png';
        $stack = $this::getContainer()->get(RequestStack::class);
        $stack->pop();
        $stack->push(Request::create('/'));

        expect($this->values->differ())->toBeFalse();
    });
});
