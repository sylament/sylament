<?php

declare(strict_types=1);
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Sylament\Schemas\State\StoredValues;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CachedLantern;
use Sylament\Tests\Fixtures\Entity\CaselessHandle;
use Sylament\Tests\Fixtures\Entity\Charter;
use Sylament\Tests\Fixtures\Entity\CharterSeal;
use Sylament\Tests\Fixtures\Entity\CharterSealClause;
use Sylament\Tests\Fixtures\Entity\FolderedPoster;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Invoice;
use Sylament\Tests\Fixtures\Entity\InvoiceLine;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\LanternDisplay;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Entity\Plant;
use Sylament\Tests\Fixtures\Entity\Poster;
use Sylament\Tests\Fixtures\Entity\PosterArtist;
use Sylament\Tests\Fixtures\Entity\PosterPrint;
use Sylament\Tests\Fixtures\Entity\PosterProof;
use Sylament\Tests\Fixtures\Entity\Resident;
use Sylament\Tests\Fixtures\Entity\ResidentAddress;
use Sylament\Tests\Fixtures\Entity\ResidentRole;
use Sylament\Tests\Fixtures\Entity\StowedCrate;
use Sylament\Tests\Fixtures\Infolists\Record\PosterStamp;
use Sylament\Tests\Fixtures\SecondaryEntity\Observatory;
use Sylament\Tests\Infrastructure\Doctrine\TestPlatform;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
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
        "a collection's behind the key of an item, which names nothing" => [['prints', null, 'image'], ['one.png', 'two.png']],
        "nothing behind a key that names no association, told to be one" => [['prints', 'record-1', 'image'], []],
        "every item's behind an item's key" => [['gallery', null, 'path'], ['a.png', 'b.png']],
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

    it('reads what a committed flush wrote, an item added to a written record by its owning side included', function (): void {
        $this->poster->prints->count();
        $this->poster->cover = 'other.png';
        $print = new PosterPrint('three.png');
        $print->poster = $this->poster;
        $this->entityManager()->persist($print);
        $this->entityManager()->flush();

        expect($this->values->read($this->poster, ['cover']))->toBe(['other.png'])
            ->and($this->values->read($this->poster, ['prints', null, 'image']))->toBe(['one.png', 'two.png', 'three.png']);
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

    it('reads the inverse side of a many-to-many of an unwritten record as it was loaded, which fails closed', function (): void {
        $plant = new Plant('Fern');
        $this->seed($plant);
        $plant = $this->reload($plant);
        $plant->gardens->count();
        $this->values->reset();
        $garden = new Garden('Back');
        $garden->plants->add($plant);
        $this->entityManager()->persist($garden);
        $this->entityManager()->flush();

        expect($this->values->read($plant, ['gardens', 'name']))->toBe([]);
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

    it('reads nothing as written once a record it noted was freed and read anew before a rollback', function (): void {
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $id = $this->poster->id;
        unset($this->poster);
        $this->entityManager()->clear();
        (function () use ($id): void {
            $poster = $this->entityManager()->find(Poster::class, $id);
            $poster->cover = 'typed.png';
            $this->entityManager()->flush();
        })();
        $this->entityManager()->clear();
        gc_collect_cycles();
        $poster = $this->entityManager()->find(Poster::class, $id);
        $connection->rollBack();

        expect($this->values->read($poster, ['cover']))->toBe(['mine.png']);
    });

    it('reads what a listener wrote during a flush that had nothing to write', function (): void {
        $artist = $this->poster->artist;
        $artist->name;
        $listener = new readonly class ($artist) {
            public function __construct(private PosterArtist $artist) {}

            public function onFlush(OnFlushEventArgs $event): void
            {
                $this->artist->portrait = 'typed.png';
                $event->getObjectManager()->getUnitOfWork()->computeChangeSet($event->getObjectManager()->getClassMetadata(PosterArtist::class), $this->artist);
            }
        };
        $this->entityManager()->getEventManager()->addEventListener([Events::onFlush], $listener);
        $this->entityManager()->flush();

        expect($this->values->read($artist, ['portrait']))->toBe(['ada.png']);
    });

    it('keeps what a nested flush rolled back apart from the flush around it', function (): void {
        $artist = $this->poster->artist;
        $artist->name;
        $listener = new class ($artist) {
            private bool $hasRun = false;

            public function __construct(private readonly PosterArtist $artist) {}

            public function postUpdate(PostUpdateEventArgs $event): void
            {
                if ($this->hasRun) {
                    return;
                }

                $this->hasRun = true;
                $manager = $event->getObjectManager();
                $connection = $manager->getConnection();
                $connection->beginTransaction();
                $this->artist->portrait = 'typed.png';
                $manager->flush();
                $connection->rollBack();
            }
        };
        $this->entityManager()->getEventManager()->addEventListener([Events::postUpdate], $listener);
        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();

        expect($this->values->read($artist, ['portrait']))->toBe(['ada.png'])
            ->and($this->values->read($this->poster, ['cover']))->toBe(['other.png']);
    });

    it('keeps what was not seen written of a record, whatever is written of it later', function (): void {
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->cover = 'typed.png';
        $this->entityManager()->flush();
        $connection->rollBack();
        $this->poster->title = 'Two';
        $this->entityManager()->flush();

        expect($this->values->read($this->poster, ['cover']))->toBe(['mine.png']);
    });

    it('keeps what a refused flush was to write, once a later one is committed and the manager cleared', function (): void {
        $listener = new class {
            public function onFlush(): never
            {
                throw new DomainException('Locked.');
            }
        };
        $this->entityManager()->getEventManager()->addEventListener([Events::onFlush], $listener);
        $this->poster->cover = 'typed.png';

        try {
            $this->entityManager()->flush();
        } catch (DomainException) {
        }

        $this->entityManager()->getEventManager()->removeEventListener([Events::onFlush], $listener);
        $this->entityManager()->clear();
        $this->entityManager()->persist(new Poster('Two'));
        $this->entityManager()->flush();

        expect($this->values->differ())->toBeTrue();
    });

    it('reads a record a listener of the flush added, once that is rolled back and the first one written back', function (): void {
        $added = new PosterArtist('Cy', 'typed.png');
        $listener = new readonly class ($added) {
            public function __construct(private PosterArtist $added) {}

            public function onFlush(OnFlushEventArgs $event): void
            {
                $event->getObjectManager()->persist($this->added);
                $event->getObjectManager()->getUnitOfWork()->computeChangeSet($event->getObjectManager()->getClassMetadata(PosterArtist::class), $this->added);
            }
        };
        $this->entityManager()->getEventManager()->addEventListener([Events::onFlush], $listener);
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();
        $connection->rollBack();
        $this->entityManager()->getEventManager()->removeEventListener([Events::onFlush], $listener);
        $this->poster->cover = 'mine.png';
        $this->entityManager()->flush();

        expect($this->values->read($added, ['portrait']))->toBe([]);
    });

    it('asks the database anew after every flush, not the row it read before', function (): void {
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->cover = 'first.png';
        $this->entityManager()->flush();
        $connection->commit();
        expect($this->values->differ())->toBeFalse();

        $connection->beginTransaction();
        $this->poster->cover = 'second.png';
        $this->entityManager()->flush();
        $connection->commit();
        expect($this->values->differ())->toBeFalse();

        $connection->beginTransaction();
        $this->poster->cover = 'first.png';
        $this->entityManager()->flush();
        $connection->rollBack();

        expect($this->values->read($this->poster, ['cover']))->toBe(['second.png']);
    });

    it('keeps what was not seen written of a record a refused removal then keeps', function (): void {
        $print = $this->poster->prints->first();
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $print->image = 'typed.png';
        $this->entityManager()->flush();
        $connection->rollBack();
        $listener = new class {
            public function onFlush(): never
            {
                throw new DomainException('Locked.');
            }
        };
        $this->entityManager()->getEventManager()->addEventListener([Events::onFlush], $listener);
        $this->entityManager()->remove($print);

        try {
            $this->entityManager()->flush();
        } catch (DomainException) {
        }

        $this->entityManager()->persist($print);

        expect($this->values->read($print, ['image']))->toBe(['one.png']);
    });

    it('reads a versioned record with a value the database generates, past a rolled back flush', function (): void {
        $crate = new StowedCrate('Old');
        $this->seed($crate);
        $crate = $this->reload($crate);
        $this->values->reset();
        $connection = $this->entityManager()->getConnection();
        $crate->contents = 'First';
        $this->entityManager()->flush();

        expect($this->values->differ($crate))->toBeFalse();

        $connection->beginTransaction();
        $crate->contents = 'Second';
        $this->entityManager()->flush();
        $connection->rollBack();

        expect($this->values->read($crate, ['contents']))->toBe(['First'])
            ->and($this->values->differ($crate))->toBeTrue();
    });

    it('finds a written value its column rounds differing', function (): void {
        $resident = new Resident('ada@example.com', 'x', ResidentRole::Tenant, new DateTimeImmutable('2020-01-01'), new ResidentAddress('Mill Lane'));
        $this->entityManager()->persist($resident);
        $this->entityManager()->flush();
        $resident->rent = '1.005';
        $this->entityManager()->flush();

        // SQLite keeps every digit, a DECIMAL(n, 2) does not.
        expect($this->values->differ($resident))->toBe(match (TestPlatform::current()) {
            TestPlatform::Sqlite => false,
            default => true,
        });
    });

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

describe('a record a flush computed', function (): void {
    it('reads what the flush wrote, where that is not what the record says it held', function (bool $isTransaction): void {
        $this->entityManager()->getEventManager()->addEventListener([Events::preUpdate], new class {
            public function preUpdate(PreUpdateEventArgs $event): void
            {
                $event->setNewValue('cover', $event->getOldValue('cover'));
            }
        });
        $connection = $this->entityManager()->getConnection();

        if ($isTransaction) {
            $connection->beginTransaction();
        }

        $this->poster->cover = 'typed.png';
        $this->entityManager()->flush();

        if ($isTransaction) {
            $connection->commit();
        }

        expect($this->values->read($this->poster, ['cover']))->toBe(['mine.png'])
            ->and($this->values->differ($this->poster))->toBeTrue();
    })->with(['out of a transaction' => [false], 'inside a committed one' => [true]]);

    it('reads what a column no insert writes, or a type that rewrites a value, left in the database', function (): void {
        $crate = new StowedCrate('Old');
        $crate->status = 'typed';
        $handle = new CaselessHandle('Typed.png');
        $this->entityManager()->persist($crate);
        $this->entityManager()->persist($handle);
        $this->entityManager()->flush();

        expect($this->values->read($crate, ['status']))->toBe(['pending'])
            ->and($this->values->read($handle, ['handle']))->toBe(['typed.png']);
    });

    it('reads nothing of another record into a collection whose owning side the flush left, and differs', function (): void {
        $other = new Poster('Other', cover: 'other.png');
        $print = new PosterPrint('theirs.png');
        $other->addPrint($print);
        $this->seed($other);
        $this->entityManager()->clear();
        $this->values->reset();
        $poster = $this->entityManager()->find(Poster::class, $this->poster->id);
        $poster->prints->add($this->entityManager()->find(PosterPrint::class, $print->id));
        $this->entityManager()->flush();

        expect($this->values->read($poster, ['prints', 'image']))->toBe(['one.png', 'two.png'])
            ->and($this->values->differ())->toBeTrue();
    });

    it('differs where a to-many the database does not link holds a record on the inverse side', function (): void {
        $plant = new Plant('Fern');
        $garden = new Garden('Back');
        $this->entityManager()->persist($plant);
        $this->seed($plant, $garden);
        $plant = $this->reload($plant);
        $this->values->reset();
        $plant->name = 'Moss';
        $this->entityManager()->flush();

        expect($this->values->differ())->toBeFalse();

        $plant->gardens->add($this->entityManager()->find(Garden::class, $garden->id));
        $plant->name = 'Ivy';
        $this->entityManager()->flush();

        expect($this->values->differ())->toBeTrue();
    });

    it('differs after no committed save of either side of a relation that links both', function (bool $isTransaction): void {
        $garden = new Garden('Back');
        $plant = new Plant('Fern');
        $this->entityManager()->persist($plant);
        $this->seed($plant, $garden);
        $garden = $this->reload($garden);
        $this->values->reset();
        $connection = $this->entityManager()->getConnection();

        if ($isTransaction) {
            $connection->beginTransaction();
        }

        $this->entityManager()->find(Poster::class, $this->poster->id)->addPrint(new PosterPrint('three.png'));

        if (! $isTransaction) {
            $garden->plants->add($this->entityManager()->find(Plant::class, $plant->id));
        }

        $this->entityManager()->flush();

        if ($isTransaction) {
            $connection->commit();
        }

        expect($this->values->differ())->toBeFalse();
    })->with(['a one-to-many, inside a transaction' => [true], 'a join table, out of one' => [false]]);

    it('reads a collection loaded in a transaction that was rolled back as the database links it', function (Closure $load): void {
        $other = new Poster('Other');
        $print = new PosterPrint('theirs.png');
        $other->addPrint($print);
        $this->seed($other);
        $this->entityManager()->clear();
        $this->values->reset();
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->entityManager()->find(PosterPrint::class, $print->id)->poster = $this->entityManager()->find(Poster::class, $this->poster->id);
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        $owner = $load($this->entityManager()->find(Poster::class, $this->poster->id));
        $connection->rollBack();

        expect($this->values->read($owner, ['prints', 'image']))->toBe(['one.png', 'two.png']);
    })->with([
        'after the write' => [static function (Poster $poster): Poster {
            $poster->prints->count();

            return $poster;
        }],
    ]);

    it('reads a related record loaded in a transaction that was rolled back as the database holds it', function (): void {
        $plant = new Plant('Fern');
        $garden = new Garden('Back');
        $this->entityManager()->persist($plant);
        $this->seed($plant, $garden);
        $garden = $this->reload($garden);
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $garden->plants->add($this->entityManager()->find(Plant::class, $plant->id));
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        $plant = $this->entityManager()->find(Plant::class, $plant->id);
        $plant->gardens->count();
        $connection->rollBack();

        expect($this->values->read($plant, ['gardens', 'name']))->toBe([]);
    });

    it("reads nothing of a new record under another one's assigned key", function (Closure $stop): void {
        $this->seed(new OrderLine(1, 2, 'first'));
        $this->entityManager()->clear();
        $line = new OrderLine(1, 2, 'typed');
        $this->entityManager()->persist($line);
        $stop($this->entityManager());

        expect($this->values->read($line, ['note']))->toBe([]);
    })->with([
        'persisted' => [static fn(): null => null],
        'computed' => [static fn(EntityManagerInterface $manager) => $manager->getUnitOfWork()->computeChangeSets()],
    ]);

    it('evicts it from the second-level cache as the response is drawn, which a rollback does not', function (): void {
        $lantern = new CachedLantern('oil');
        $this->seed($lantern);
        $lantern = $this->entityManager()->find(CachedLantern::class, $lantern->id);
        $this->values->reset();
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $lantern->name = 'typed';
        $this->entityManager()->flush();
        $connection->rollBack();
        $cache = $this->entityManager()->getCache();

        expect($cache?->containsEntity(CachedLantern::class, $lantern->id))->toBeTrue();

        $this->values->onDraw();

        expect($cache?->containsEntity(CachedLantern::class, $lantern->id))->toBeFalse();
    });

    it('evicts the cached members of its to-many, which a rollback leaves too, whether or not it is cached itself', function (): void {
        $first = new CachedLantern('oil');
        $display = new LanternDisplay();
        $display->lanterns->add($first);
        $this->seed($first, $second = new CachedLantern('gas'), $display);
        $display = $this->entityManager()->find(LanternDisplay::class, $display->id);
        $display->lanterns->count();
        $this->values->reset();
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $display->lanterns->add($this->entityManager()->find(CachedLantern::class, $second->id));
        $this->entityManager()->flush();
        $connection->rollBack();

        $this->values->onDraw();
        $this->entityManager()->clear();

        expect($this->entityManager()->find(LanternDisplay::class, $display->id)->lanterns)->toHaveCount(1);
    });

    it('evicts it as a response leaves too, which a controller that redirects never draws, and starts no draw there', function (): void {
        $this->seed($lantern = new CachedLantern('oil'));
        $lantern = $this->entityManager()->find(CachedLantern::class, $lantern->id);
        $values = $this::getContainer()->get(StoredValues::class);
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $lantern->name = 'typed';
        $this->entityManager()->flush();
        $connection->rollBack();

        $this::getContainer()->get('event_dispatcher')->dispatch(
            new ResponseEvent($this::getContainer()->get('kernel'), Request::create('/', 'POST'), HttpKernelInterface::MAIN_REQUEST, new RedirectResponse('/')),
            KernelEvents::RESPONSE,
        );

        expect($this->entityManager()->getCache()?->containsEntity(CachedLantern::class, $lantern->id))->toBeFalse();

        $values->reset();
        $this->poster = $this->entityManager()->find(Poster::class, $this->poster->id);

        expect($values->differ())->toBeFalse();

        $this->poster->cover = 'other.png';

        expect($values->differ())->toBeTrue();
    });

    it('differs while a transaction it was written in is open', function (): void {
        $this->entityManager()->getConnection()->beginTransaction();
        $this->poster->cover = 'typed.png';
        $this->entityManager()->flush();

        expect($this->values->differ($this->poster))->toBeTrue();
        $this->entityManager()->getConnection()->rollBack();
    });
});

describe('what the mapped values alone make of a record', function (): void {
    it('copies it and every record it reaches, back to itself, and answers it as it is where no client can have written', function (): void {
        $copy = $this->values->withoutUnmappedValues($this->poster);

        expect($copy)->not->toBe($this->poster)
            ->and([$copy->cover, $copy->label->logo, $copy->artist->portrait])->toBe(['mine.png', 'logo.png', 'ada.png'])
            ->and($copy->artist)->not->toBe($this->poster->artist)
            ->and($copy->prints->map(static fn(PosterPrint $print): ?string => $print->image)->toArray())->toBe(['one.png', 'two.png'])
            ->and($copy->prints->first()->poster)->toBe($copy);

        $stack = $this::getContainer()->get(RequestStack::class);
        $stack->pop();
        $stack->push(Request::create('/'));

        expect($this->values->withoutUnmappedValues($this->poster))->toBe($this->poster);
    });

    it('takes an object its column holds from the database, with nothing the column does not store', function (): void {
        $this->poster->stamp = new PosterStamp('stamp.png');
        $this->entityManager()->flush();
        $this->poster->stamp->note = 'typed.png';

        expect($this->values->differ())->toBeFalse()
            ->and($this->values->withoutUnmappedValues($this->poster)->stamp)->toEqual(new PosterStamp('stamp.png'));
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

        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();
        $connection->rollBack();
        $this->entityManager()->clear();
        expect($this->values->differ())->toBeTrue();

        $this::getContainer()->get('services_resetter')->reset();
        $this::getContainer()->get(RequestStack::class)->push(Request::create('/', 'POST'));

        expect($this->values->differ())->toBeFalse();
    });
    it('finds nothing changed by a committed removal', function (): void {
        $this->poster->removePrint($this->poster->prints->first());
        $this->entityManager()->flush();

        expect($this->values->differ())->toBeFalse();
    });

    it('keeps its answer while a response is drawn, until the next flush', function (string $event): void {
        $request = Request::create('/', 'POST');
        $kernel = $this::getContainer()->get('kernel');
        $values = $this::getContainer()->get(StoredValues::class);
        $values->reset();
        $this::getContainer()->get('event_dispatcher')->dispatch($event === KernelEvents::VIEW
            ? new ViewEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, [])
            : new ExceptionEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST, new RuntimeException()), $event);

        expect($values->differ())->toBeFalse();

        $this->poster->cover = 'other.png';

        expect($values->differ())->toBeFalse();

        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->entityManager()->flush();
        $connection->rollBack();

        expect($values->differ())->toBeTrue();
    })->with([KernelEvents::VIEW, KernelEvents::EXCEPTION]);

    it('asks the database nothing of a record no flush wrote, and once for each one a flush did', function (): void {
        $before = count($this->statementsRun());

        expect($this->values->differ())->toBeFalse()
            ->and($this->values->read($this->poster, ['cover']))->toBe(['mine.png'])
            ->and($this->statementsRun())->toHaveCount($before);

        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();
        $before = count($this->statementsRun());

        expect($this->values->differ())->toBeFalse()
            ->and($this->values->differ())->toBeFalse()
            ->and($this->values->read($this->poster, ['cover']))->toBe(['other.png'])
            ->and($this->statementsRun())->toHaveCount($before + 1);
    });

    it('reads the rows of all the records of a class a flush wrote with one statement, the first time one is asked for', function (): void {
        $posters = [$this->poster, new Poster('Two', cover: 'two.png'), new Poster('Three', cover: 'three.png')];
        $this->entityManager()->persist($posters[1]);
        $this->entityManager()->persist($posters[2]);
        $this->entityManager()->flush();
        $before = count($this->statementsRun());

        expect(array_map(fn(Poster $poster): array => $this->values->read($poster, ['cover']), $posters))->toBe([['mine.png'], ['two.png'], ['three.png']])
            ->and($this->values->differ())->toBeFalse()
            ->and($this->statementsRun())->toHaveCount($before + 1);
    });

    it('reads the rows of a class with one statement after a path across an association was read of each record', function (): void {
        $other = new Poster('Two', cover: 'two.png');
        $other->artist = $this->poster->artist;
        $this->poster->title = 'Changed';
        $this->entityManager()->persist($other);
        $this->entityManager()->flush();
        $before = count($this->statementsRun());

        foreach ([$this->poster, $other] as $poster) {
            expect($this->values->read($poster, ['artist', 'portrait']))->toBe(['ada.png']);
        }

        expect($this->statementsRun())->toHaveCount($before + 2)
            ->and($this->values->read($this->poster, ['cover']))->toBe(['mine.png'])
            ->and($this->values->read($other, ['cover']))->toBe(['two.png'])
            ->and($this->values->read($other, ['artist', 'portrait']))->toBe(['ada.png'])
            ->and($this->statementsRun())->toHaveCount($before + 3);
    });

    it('files each row of a composite key with its own record', function (Closure $lines): void {
        [$first, $second] = $lines();
        $this->seed($first, $second);
        [$first, $second] = [$this->reload($first), $this->reload($second)];
        $first->note = 'one';
        $second->note = 'two';
        $this->entityManager()->flush();
        $before = count($this->statementsRun());

        expect($this->values->read($second, ['note']))->toBe(['two'])
            ->and($this->values->read($first, ['note']))->toBe(['one'])
            ->and($this->statementsRun())->toHaveCount($before + 1);
    })->with([
        'two fields' => [static fn(): array => [new OrderLine(1, 2, 'a'), new OrderLine(2, 1, 'b')]],
        'an association and a field' => [static function (): array {
            $invoice = new Invoice(1);

            return [new InvoiceLine($invoice, 1, 'a'), new InvoiceLine($invoice, 2, 'b')];
        }],
    ]);

    it('asks once for all the records of a class whose column holds an object that can be changed in place', function (): void {
        $this->poster->stamp = new PosterStamp('one.png');
        $other = new Poster('Two');
        $other->stamp = new PosterStamp('two.png');
        $this->entityManager()->persist($other);
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        $this->values->reset();
        $this->entityManager()->getRepository(Poster::class)->findAll();
        $before = count($this->statementsRun());

        expect($this->values->differ())->toBeFalse()
            ->and($this->statementsRun())->toHaveCount($before + 1);
    });

    it('notes nothing of a flush no request runs, which no client can have written', function (): void {
        $stack = $this::getContainer()->get(RequestStack::class);
        $stack->pop();
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->cover = 'other.png';
        $this->entityManager()->flush();
        $connection->commit();
        $stack->push(Request::create('/', 'POST'));
        $before = count($this->statementsRun());

        expect($this->values->read($this->poster, ['cover']))->toBe(['other.png'])
            ->and($this->values->differ())->toBeFalse()
            ->and($this->statementsRun())->toHaveCount($before);
    });

    it('finds nothing changed on a record that types a decimal column as a float', function (?float $price): void {
        $record = new FolderedPoster('One');
        $record->price = $price;
        $this->seed($record);
        $this->entityManager()->clear();
        $this->values->reset();
        $this->entityManager()->find(FolderedPoster::class, $record->id);

        expect($this->values->differ())->toBeFalse();
    })->with([null, 2.0, 1.25, 1.5]);

    it('finds nothing changed once a flush wrote a float its column rounds, until the record holds another', function (): void {
        $record = new FolderedPoster('One');
        $record->price = 1.25;
        $this->seed($record);
        $record = $this->entityManager()->find(FolderedPoster::class, $record->id);
        $this->values->reset();
        $record->price = 1.256;
        $this->entityManager()->flush();

        // A save of what the record holds writes what the database holds already.
        expect($this->values->differ($record))->toBeFalse();

        $record->price = 1.27;

        expect($this->values->differ($record))->toBeTrue();
    });

    it('finds nothing changed once a flush wrote a decimal string its database pads or trims, until the record holds another', function (string $weight, string $other): void {
        $record = new FolderedPoster('One');
        $this->seed($record);
        $record = $this->entityManager()->find(FolderedPoster::class, $record->id);
        $this->values->reset();
        $record->weight = $weight;
        $this->entityManager()->flush();

        expect($this->values->differ($record))->toBeFalse();

        $record->weight = $other;

        expect($this->values->differ($record))->toBeTrue();
    })->with([['1.5', '1.05'], ['1.50', '15'], ['100', '1']]);

    it('finds nothing changed on a record that refers to one keyed by an association, once a flush wrote it', function (): void {
        $clause = new CharterSealClause(new CharterSeal(new Charter(7)), 'first');

        foreach ([$clause->seal->charter, $clause->seal, $clause] as $record) {
            $this->entityManager()->persist($record);
            $this->entityManager()->flush();
        }

        expect($this->values->differ($clause))->toBeFalse();
    });

    it('finds a written identifier, which no flush stores', function (): void {
        $this->poster->id = 4711;

        expect($this->values->differ())->toBeTrue();
    });

    it('finds a record never stored where a flush wrote a to-one the database holds none of', function (): void {
        $this->poster->artist = null;
        $this->entityManager()->flush();

        expect($this->values->differ())->toBeFalse();

        $this->poster->artist = new PosterArtist('Typed', 'typed.png');

        expect($this->values->differ())->toBeTrue();
    });

    it('finds a to-one switched inside a committed transaction in the database', function (): void {
        $other = new PosterArtist('Bob', 'bob.png');
        $this->entityManager()->persist($other);
        $connection = $this->entityManager()->getConnection();
        $connection->beginTransaction();
        $this->poster->artist = $other;
        $this->entityManager()->flush();
        $connection->commit();

        expect($this->values->differ())->toBeFalse();
    });
    it('counts a manager closed, or cleared of a record it wrote, and a record the database never held', function (Closure $lose): void {
        $lose($this->poster, $this->entityManager());

        expect($this->values->differ())->toBeTrue();
    })->with([
        'closed' => [static fn(Poster $poster, $entityManager) => $entityManager->close()],
        'cleared after a write that was rolled back' => [static function (Poster $poster, $entityManager): void {
            $connection = $entityManager->getConnection();
            $connection->beginTransaction();
            $poster->cover = 'other.png';
            $entityManager->flush();
            $connection->rollBack();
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
