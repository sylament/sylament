<?php

declare(strict_types=1);
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Sylament\Actions\Action;
use Sylament\Actions\EditAction;
use Sylament\Actions\Testing\TestAction;
use Sylament\Forms\Components\FileUpload;
use Sylament\Forms\Components\KeyValue;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;
use Sylament\Infolists\Components\ImageEntry;
use Sylament\Infolists\Components\RepeatableEntry;
use Sylament\Schemas\Components\Actions;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\StoredValues;
use Sylament\Support\Enums\TextSize;
use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Testing\Testable;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\FolderedPoster;
use Sylament\Tests\Fixtures\Entity\Poster;
use Sylament\Tests\Fixtures\Entity\PosterArtist;
use Sylament\Tests\Fixtures\Entity\PosterPrint;
use Sylament\Tests\Fixtures\Infolists\ImageProbe;
use Sylament\Tests\Fixtures\Infolists\PosterChild;
use Sylament\Tests\Fixtures\Infolists\PosterPage;
use Sylament\Tests\Fixtures\Infolists\RecordingStorage;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Uid\Uuid;
use Twig\Markup;

/*
 * `secret.png` lies in the same private storage as the poster's files and no record names it.
 */
beforeEach(function (): void {
    RecordingStorage::$asked = [];
    $directory = $this::getContainer()->getParameter('sylament_tests.worker_dir') . '/vault';
    $this->vault = RecordingStorage::registry($directory, ['mine.png', 'own.png', 'other.png', 'secret.png', 'theirs.png']);
    RecordingStorage::$asked = [];

    $poster = new Poster('One', cover: 'mine.png', gallery: [['path' => 'mine.png']]);
    $poster->artist = new PosterArtist('Ada', 'own.png');
    $poster->addPrint(new PosterPrint('mine.png'));
    $this->seed($poster, new PosterArtist('Bob', 'theirs.png'));
    // The mount of a test's component runs in the kernel that seeded, which a request of an application never does.
    $this::getContainer()->get(StoredValues::class)->reset();
});

describe('what a client can make it show', function (): void {
    it('signs a private file a stored record names, through every association, list and embeddable', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => array_map($vaulted, [
            ImageEntry::make('cover'),
            ImageEntry::make('artist.portrait'),
            ImageEntry::make('prints.image'),
            ImageEntry::make('gallery.0.path'),
        ]));

        expect(ImageProbe::shown($this->createLiveComponent(PosterPage::class)->render()->crawler()))->toBe(['mine.png', 'own.png', 'mine.png', 'mine.png']);
    });

    it('signs the stored path of a repeater item and none a client typed there, without asking the storage for it', function (Closure $layout, string $field, string $name, string $whileTyped): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => $layout($vaulted));

        $seen = ImageProbe::moments($this->createLiveComponent(PosterPage::class), $this->entityManager(...), ImageProbe::typeIntoFirstItem($field, $name));

        expect($seen)->toBe(['load' => ['mine.png'], 'typed' => [$whileTyped], 'refused' => ['-'], 'after' => [$whileTyped]])
            ->and(RecordingStorage::$asked)->not->toContain('secret.png');
    })->with([
        'over an array column' => [static fn(Closure $vaulted): array => [Repeater::make('gallery')->components([TextInput::make('path'), $vaulted(ImageEntry::make('path'))])], 'gallery', 'path', '-'],
        // An item that is a stored record shows the record, whatever is typed, until a form writes onto it.
        'over a relation' => [static fn(Closure $vaulted): array => [Repeater::make('prints')->relationship()->components([TextInput::make('image'), $vaulted(ImageEntry::make('image'))])], 'prints', 'image', 'mine.png'],
    ]);

    it('reads nothing by the key a client gives an item, though it names an association or a key of the stored map', function (Closure $layout, Closure $write): void {
        $poster = $this->entityManager()->getRepository(Poster::class)->findOneBy(['title' => 'One']);
        $poster->gallery = ['a' => ['path' => 'mine.png'], 'path' => 'theirs.png'];
        $this->entityManager()->flush();
        $this::getContainer()->get(StoredValues::class)->reset();
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => $layout($vaulted));
        $shown = [];

        ImageProbe::warnings(function () use ($write, &$shown): void {
            $component = $this->createLiveComponent(PosterPage::class);
            $component->render();
            $shown = ImageProbe::shown($write($component)->render()->crawler());
        });

        expect($shown)->toContain('-')
            ->and($shown)->not->toContain('mine.png', 'own.png', 'theirs.png')
            ->and(RecordingStorage::$asked)->not->toContain('own.png', 'theirs.png');
    })->with([
        // `prints.poster.cover` is the poster's own file, which no print stores.
        'a relation repeater' => [
            static fn(Closure $vaulted): array => [Repeater::make('prints')->relationship()->components([TextInput::make('cover'), $vaulted(ImageEntry::make('cover'))])],
            static fn(Testable $component): Testable => $component->set('data.prints', ['poster' => ['cover' => 'mine.png']]),
        ],
        // `prints.poster.artist.portrait` is the file of the poster's artist.
        'a relation repeater, by a key with a dot, which adds two segments' => [
            static fn(Closure $vaulted): array => [Repeater::make('prints')->relationship()->components([TextInput::make('portrait'), $vaulted(ImageEntry::make('portrait'))])],
            static fn(Testable $component): Testable => $component->set('data.prints', ['poster.artist' => ['portrait' => 'any.png'], 'poster' => ['artist' => ['portrait' => 'own.png']]]),
        ],
        "a repeatable entry over \$get()" => [
            static fn(Closure $vaulted): array => [TextInput::make('q'), RepeatableEntry::make('prints')->state(static fn(Get $get) => $get('q'))->components([$vaulted(ImageEntry::make('cover'))])],
            static fn(Testable $component): Testable => $component->set('data.q', ['poster' => ['cover' => 'mine.png']]),
        ],
        // `gallery.path` holds a path of its own, which is no item's.
        'a stored map with a key of the name' => [
            static fn(Closure $vaulted): array => [TextInput::make('q'), RepeatableEntry::make('gallery')->state(static fn(Get $get) => $get('q'))->components([$vaulted(ImageEntry::make('path'))])],
            static fn(Testable $component): Testable => $component->set('data.q', ['path' => ['path' => 'theirs.png']]),
        ],
        'a repeatable entry inside another' => [
            static fn(Closure $vaulted): array => [TextInput::make('q'), RepeatableEntry::make('prints')->state(static fn(Get $get) => $get('q'))->components([
                RepeatableEntry::make('gallery')->components([$vaulted(ImageEntry::make('path'))]),
            ])],
            static fn(Testable $component): Testable => $component->set('data.q', ['poster' => ['gallery' => ['path' => ['path' => 'theirs.png']]]]),
        ],
    ]);

    it('signs a stored path in a slot of a component that has items, which stands beside them and has no key', function (Closure $component): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [$component()->belowContent([$vaulted(ImageEntry::make('image'))])]);

        expect(ImageProbe::shown($this->createLiveComponent(PosterPage::class)->render()->crawler()))->toBe(['mine.png']);
    })->with([
        'a repeatable entry' => [static fn(): RepeatableEntry => RepeatableEntry::make('prints')->components([])],
        'a relation repeater' => [static fn(): Repeater => Repeater::make('prints')->relationship()->components([TextInput::make('image')])],
    ]);

    it('signs the stored paths of a repeatable entry inside a repeater item, and none a client typed or added there', function (): void {
        $poster = $this->entityManager()->getRepository(Poster::class)->findOneBy(['title' => 'One']);
        $poster->gallery = [['shots' => [['path' => 'mine.png']]]];
        $this->entityManager()->flush();
        $this::getContainer()->get(StoredValues::class)->reset();
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [Repeater::make('gallery')->components([
            TextInput::make('title'),
            RepeatableEntry::make('shots')->components([$vaulted(ImageEntry::make('path'))]),
        ])]);
        $page = $this->createLiveComponent(PosterPage::class);
        $loaded = ImageProbe::shown($page->render()->crawler());
        $item = array_key_first($page->component()->data['gallery']);

        $typed = ImageProbe::shown($page->set("data.gallery.{$item}.shots", [['path' => 'secret.png'], ['path' => 'theirs.png'], ['path' => 'mine.png']])->render()->crawler());

        expect($loaded)->toBe(['mine.png'])
            ->and($typed)->toBe(['-', '-', 'mine.png'])
            ->and(RecordingStorage::$asked)->not->toContain('secret.png', 'theirs.png');
    });

    it('shows the default image for a path the record does not store, and the stored one again once it is read anew', function (Closure $layout, Closure $type): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => $layout($vaulted));

        $seen = ImageProbe::moments($this->createLiveComponent(PosterPage::class), $this->entityManager(...), $type);

        expect($seen['load'])->not->toContain('-')
            ->and($seen['typed'])->toBe($seen['load'])
            ->and($seen['refused'])->toBe(['-'])
            ->and($seen['after'])->toBe($seen['load'])
            ->and(RecordingStorage::$asked)->not->toContain('secret.png')
            ->not->toContain('posters/../secret.png');
    })->with([
        'beside the field' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('cover'))], ImageProbe::type('data.cover')],
        "a related record's" => [static fn(Closure $vaulted): array => [Section::make('Artist')->relationship('artist')->components([TextInput::make('portrait'), $vaulted(ImageEntry::make('portrait'))])], ImageProbe::type('data.artist.portrait')],
        'a to-one switched to another record' => [static fn(Closure $vaulted): array => [Select::make('artist')->relationship('artist', 'name'), $vaulted(ImageEntry::make('artist.portrait'))], ImageProbe::type('data.artist', '2')],
        'an allowed getter' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('coverPath')->checkFileExistence(false)->preventFilePathTampering(false))], ImageProbe::type('data.cover')],
        'an allowed state() over $record' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('preview')->state(static fn(Poster $record): ?string => $record->cover)->preventFilePathTampering(false))], ImageProbe::type('data.cover')],
    ]);

    it('warns and shows the default image once a closure hands it a path the record does not store, without asking the storage for what a client wrote', function (Closure $layout, Closure $type): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(PosterPage $page): array => $layout($vaulted, $page));
        $shown = [];

        $warnings = ImageProbe::warnings(function () use ($type, &$shown): void {
            $component = $this->createLiveComponent(PosterPage::class);
            $component->render();
            $type($component);
            $shown = ImageProbe::shown($component->call('refresh')->render()->crawler());
        });

        expect(implode("\n", $warnings))->toContain('preventFilePathTampering')
            ->and($shown)->toContain('-')
            ->and(RecordingStorage::$asked)->not->toContain('secret.png')
            ->not->toContain('nowhere.png,secret.png');
    })->with([
        'state($get)' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('preview')->state(static fn(Get $get): ?string => $get('cover')))], ImageProbe::type('data.cover')],
        'state($get) under the name of a column' => [static fn(Closure $vaulted): array => [TextInput::make('title_copy'), $vaulted(ImageEntry::make('cover')->state(static fn(Get $get): ?string => $get('title_copy')))], ImageProbe::type('data.title_copy')],
        'default($get)' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('preview')->default(static fn(Get $get): ?string => $get('cover')))], ImageProbe::type('data.cover')],
        'state($get) in a repeater item' => [static fn(Closure $vaulted): array => [Repeater::make('gallery')->components([TextInput::make('path'), $vaulted(ImageEntry::make('preview')->state(static fn(Get $get): ?string => $get('path')))])], ImageProbe::typeIntoFirstItem('gallery', 'path')],
        "a layout's record(\$get)" => [static fn(Closure $vaulted): array => [TextInput::make('cover'), Group::make([$vaulted(ImageEntry::make('cover'))])->record(static fn(Get $get): array => ['cover' => $get('cover')])], ImageProbe::type('data.cover')],
        "a schema's state() over the host" => [static fn(Closure $vaulted, PosterPage $page): array => [TextInput::make('cover'), Group::make(static fn(): Schema => Schema::make()->state(static fn(): array => $page->data)->components([$vaulted(ImageEntry::make('cover'))]))], ImageProbe::type('data.cover')],
        "a private property of an object the host holds" => [static fn(Closure $vaulted): array => [$vaulted(ImageEntry::make('preview')->state(static fn(PosterPage $liveComponent): string => $liveComponent->draft->getImage()))], ImageProbe::type('draft.image')],
        'the keys of an array the client writes' => [static fn(Closure $vaulted): array => [KeyValue::make('meta'), $vaulted(ImageEntry::make('preview')->state(static fn(Get $get): array => array_keys((array) $get('meta'))))], ImageProbe::type('data.meta', ['secret.png' => 'x'])],
    ]);

    it('warns where no save could ever put the path at its place, and shows the default image', function (Closure $schema): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $shown = [];

        $warnings = ImageProbe::warnings(function () use ($schema, $vaulted, &$shown): void {
            $shown = ImageProbe::shown($this->renderViewComponent($schema($vaulted)));
        });

        expect(implode("\n", $warnings))->toContain("ImageEntry::make('")
            ->and($shown)->toBe(['-']);
    })->with([
        'a state() of its own' => [static fn(Closure $vaulted): Schema => Schema::make()->record(new Poster(cover: 'mine.png'))->components([$vaulted(ImageEntry::make('logo')->state('theirs.png'))])],
        'a default()' => [static fn(Closure $vaulted): Schema => Schema::make()->record(new Poster())->components([$vaulted(ImageEntry::make('cover')->default('theirs.png'))])],
        'a getter' => [static fn(Closure $vaulted): Schema => Schema::make()->record(new Poster(cover: 'mine.png'))->components([$vaulted(ImageEntry::make('coverPath'))])],
        'an array for a record' => [static fn(Closure $vaulted): Schema => Schema::make()->record(['cover' => 'mine.png'])->components([$vaulted(ImageEntry::make('cover'))])],
        'an array for a state' => [static fn(Closure $vaulted): Schema => Schema::make()->state(['cover' => 'mine.png'])->components([$vaulted(ImageEntry::make('cover'))])],
        'a class Doctrine does not map' => [static fn(Closure $vaulted): Schema => Schema::make()->record((object) ['cover' => 'mine.png'])->components([$vaulted(ImageEntry::make('cover'))])],
    ]);

    it('warns once per entry and render, however many images it refuses', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $schema = Schema::make()->record(new Poster())->components([$vaulted(ImageEntry::make('logo')->state(['mine.png', 'own.png', 'other.png']))]);

        $warnings = ImageProbe::warnings(function () use ($schema): void {
            $this->renderViewComponent($schema);
            $this->renderViewComponent($schema);
        });

        expect($warnings)->toHaveCount(2);
    });

    it("shows the default image, without throwing, at a mapped place or over a state marked as the client's", function (Closure $schema): void {
        $vaulted = ImageProbe::vaulted($this->vault);

        expect(ImageProbe::shown($this->renderViewComponent($schema($vaulted, $this->entityManager()))))->toBe(['-'])
            ->and(RecordingStorage::$asked)->toBe([]);
    })->with([
        'a new record' => [static fn(Closure $vaulted): Schema => Schema::make()->record(new Poster(cover: 'mine.png'))->components([$vaulted(ImageEntry::make('cover'))])],
        'a detached record' => [static function (Closure $vaulted, EntityManagerInterface $entityManager): Schema {
            $poster = $entityManager->getRepository(Poster::class)->findOneBy([], ['id' => 'ASC']);
            $entityManager->detach($poster);

            return Schema::make()->record($poster)->components([$vaulted(ImageEntry::make('cover'))]);
        }],
        'a state marked as raw' => [static fn(Closure $vaulted): Schema => Schema::make()->state(['cover' => 'secret.png'])->constantStateFromRawState()->components([$vaulted(ImageEntry::make('cover'))])],
    ]);

    it('warns for a getter over its own column until it is allowed, and says nothing of a record written onto', function (): void {
        $vault = RecordingStorage::registry($this::getContainer()->getParameter('sylament_tests.worker_dir') . '/vault', ['uploads/mine.png']);
        $vaulted = ImageProbe::vaulted($vault);
        $this->seed($record = new FolderedPoster('One', cover: 'mine.png'));
        $record = $this->entityManager()->find(FolderedPoster::class, $record->id);
        $this::getContainer()->get(StoredValues::class)->reset();
        $shown = fn(ImageEntry $entry): array => ImageProbe::shown($this->renderViewComponent(Schema::make()->record($record)->components([$vaulted($entry)])));

        expect(ImageProbe::warnings(function () use ($shown): void {
            expect($shown(ImageEntry::make('cover')))->toBe(['-']);
        }))->toHaveCount(1)
            ->and($shown(ImageEntry::make('cover')->preventFilePathTampering(false)))->toBe(['uploads/mine.png']);

        // A listener of a load, or a controller, may have written the record: no request of a client's is needed for that.
        $record->setCover('secret.png');

        expect(ImageProbe::warnings(function () use ($shown): void {
            expect($shown(ImageEntry::make('cover')))->toBe(['-']);
        }))->toBe([]);
    });

    it('shows a path allowFilePathUsing allows only while no record holds what the database does not', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('logo')
            ->state('theirs.png')
            ->preventFilePathTampering(allowFilePathUsing: static fn(string $file): bool => true))]);

        $component = $this->createLiveComponent(PosterPage::class);
        $loaded = ImageProbe::shown($component->render()->crawler());
        $component->set('data.cover', 'secret.png')->set('data.title', 'refuse');

        try {
            $component->call('save');
        } catch (UnprocessableEntityHttpException) {
        }

        expect($loaded)->toBe(['theirs.png'])
            ->and(ImageProbe::shown($component->render()->crawler()))->toBe(['-']);
    });

    it("reads an item that is a record off that record, where a state() of the entry's own answers them", function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [RepeatableEntry::make('others')
            ->state(static fn(Poster $record): object => $record->prints)
            ->components([$vaulted(ImageEntry::make('image'))])]);

        expect(ImageProbe::shown($this->createLiveComponent(PosterPage::class)->render()->crawler()))->toBe(['mine.png']);
    });

    it('shows the default image, without a warning, once allowFilePathUsing answers false', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [TextInput::make('title_copy'), $vaulted(ImageEntry::make('preview')
            ->state(static fn(Get $get): ?string => $get('title_copy'))
            ->preventFilePathTampering(allowFilePathUsing: static fn(string $file): bool => false))]);
        $shown = [];

        $warnings = ImageProbe::warnings(function () use (&$shown): void {
            $shown = ImageProbe::shown($this->createLiveComponent(PosterPage::class)->set('data.title_copy', 'foo.png')->render()->crawler());
        });

        expect($warnings)->toBe([])
            ->and($shown)->toBe(['-']);
    });

    it('refuses a path that climbs out of the folder allowFilePathUsing allows, unless every path is allowed', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $asked = [];
        $images = static fn(Closure $allow): array => [$vaulted(ImageEntry::make('cover')->checkFileExistence(false)->preventFilePathTampering(...$allow()))];
        $render = fn(Closure $allow): array => ImageProbe::shown($this->renderViewComponent(Schema::make()->record(new Poster(cover: 'shared/../secret.png'))->components($images($allow))));
        $warnings = [];
        $shown = [];

        $warnings = ImageProbe::warnings(function () use ($render, &$asked, &$shown): void {
            $shown[] = $render(static function () use (&$asked): array {
                return ['allowFilePathUsing' => static function (string $file) use (&$asked): bool {
                    $asked[] = $file;

                    return str_starts_with($file, 'shared/');
                }];
            });
            $shown[] = $render(static fn(): array => ['condition' => false]);
        });

        // The storage resolves the segment, so that is the file the closure is asked about.
        expect($shown)->toBe([['-'], ['secret.png']])
            ->and($asked)->toBe(['secret.png'])
            ->and($warnings)->toBe([]);
    });

    it('asks allowFilePathUsing about the file a storage reads at a path, so none reaches a denied folder by another spelling', function (string $path, array $isAskedAbout): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $asked = [];
        $entry = $vaulted(ImageEntry::make('cover')->checkFileExistence(false)->preventFilePathTampering(allowFilePathUsing: static function (string $file) use (&$asked): bool {
            $asked[] = $file;

            return ! str_starts_with($file, 'private/');
        }));

        expect(ImageProbe::shown($this->renderViewComponent(Schema::make()->record(new Poster(cover: $path))->components([$entry]))))->toBe(['-'])
            ->and($asked)->toBe($isAskedAbout);
    })->with([
        'a current segment' => ['./private/x.png', ['private/x.png']],
        'a leading slash' => ['/private/x.png', ['private/x.png']],
        'a backslash' => ['private\\x.png', ['private/x.png']],
        'an empty segment' => ['private//x.png', ['private/x.png']],
        'a parent segment' => ['shared/../private/x.png', ['private/x.png']],
        'one that leaves the storage' => ['../x.png', []],
    ]);

    it('shows a stored path that has a .. segment, which the record holds', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $poster = new Poster('Two', cover: 'shared/../mine.png');
        $this->seed($poster);

        expect(ImageProbe::shown($this->renderViewComponent(Schema::make()->record($this->reload($poster))->components([
            $vaulted(ImageEntry::make('cover')->checkFileExistence(false)),
        ]))))->toBe(['mine.png']);
    });

    it('warns once a default() stands in for an emptied column, and not for the same path a client typed', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('cover')->default('other.png'))]);
        $shown = [];

        $typed = ImageProbe::warnings(function () use (&$shown): void {
            $component = $this->createLiveComponent(PosterPage::class)->set('data.cover', 'other.png')->set('data.title', 'refuse');

            try {
                $component->call('save');
            } catch (UnprocessableEntityHttpException) {
            }

            $shown[] = ImageProbe::shown($component->render()->crawler());
        });
        $this->entityManager()->clear();
        $emptied = ImageProbe::warnings(function () use (&$shown): void {
            $component = $this->createLiveComponent(PosterPage::class)->set('data.cover', '')->call('save');
            $shown[] = ImageProbe::shown($component->render()->crawler());
        });

        expect($typed)->toBe([])
            ->and($emptied)->not->toBe([])
            ->and($shown)->toBe([['-'], ['-']]);
    });

    it('warns for a default() of an entry in a repeater item, as everywhere', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [Repeater::make('gallery')->components([TextInput::make('path'), $vaulted(ImageEntry::make('preview')->default('theirs.png'))])]);
        $shown = [];

        $warnings = ImageProbe::warnings(function () use (&$shown): void {
            $shown = ImageProbe::shown($this->createLiveComponent(PosterPage::class)->render()->crawler());
        });

        expect($warnings)->not->toBe([])
            ->and($shown)->toBe(['-']);
    });

    it('shows the stored paths of a repeatable entry over a list column, and none a client typed there', function (Closure $wrap): void {
        $poster = $this->entityManager()->getRepository(Poster::class)->findOneBy(['title' => 'One']);
        $poster->gallery = [['path' => 'mine.png'], ['path' => 'own.png']];
        $this->entityManager()->flush();
        $this::getContainer()->get(StoredValues::class)->reset();
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [
            Repeater::make('gallery')->components([TextInput::make('path')]),
            RepeatableEntry::make('gallery')->components([$wrap($vaulted(ImageEntry::make('path')))]),
        ]);
        $shown = [];

        $warnings = ImageProbe::warnings(function () use (&$shown): void {
            $component = $this->createLiveComponent(PosterPage::class);
            $shown[] = ImageProbe::shown($component->render()->crawler());
            $item = array_key_first($component->component()->data['gallery']);
            $shown[] = ImageProbe::shown($component->set("data.gallery.{$item}.path", 'secret.png')->set('data.title', 'refuse')->render()->crawler());

            try {
                $component->call('save');
            } catch (UnprocessableEntityHttpException) {
            }

            $shown[] = ImageProbe::shown($component->render()->crawler());
        });

        expect($warnings)->toBe([])
            ->and($shown)->toBe([['mine.png', 'own.png'], ['mine.png', 'own.png'], ['-', 'own.png']])
            ->and(RecordingStorage::$asked)->not->toContain('secret.png');
    })->with([
        'as the item' => [static fn(ImageEntry $entry): ImageEntry => $entry],
        'in a layout of the item' => [static fn(ImageEntry $entry): Group => Group::make([Section::make('Shot')->components([$entry])])],
    ]);

    it('shows what the developer allows, asking allowFilePathUsing about each path', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $cover = static fn(): ImageEntry => $vaulted(ImageEntry::make('cover')
            ->preventFilePathTampering(allowFilePathUsing: static fn(string $file, Poster $record): bool => $file === 'theirs.png' && $record->title === 'New'));

        expect(ImageProbe::shown($this->renderViewComponent(Schema::make()->record(new Poster('New', cover: 'theirs.png'))->components([$cover()]))))->toBe(['theirs.png'])
            ->and(ImageProbe::shown($this->renderViewComponent(Schema::make()->record(new Poster('New', cover: 'secret.png'))->components([$cover()]))))->toBe(['-'])
            ->and(ImageProbe::shown($this->renderViewComponent(Schema::make()->state(['cover' => 'mine.png'])->components([
                $vaulted(ImageEntry::make('cover')->preventFilePathTampering(false)),
            ]))))->toBe(['mine.png']);
    });

    it('signs each part of a stored path separator() splits', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $poster = new Poster('Two', cover: 'mine.png,own.png');
        $this->seed($poster);

        expect(ImageProbe::shown($this->renderViewComponent(Schema::make()->record($this->reload($poster))->components([
            $vaulted(ImageEntry::make('cover')->separator()),
        ]))))->toBe(['mine.png', 'own.png']);
    });

    it('draws no url() link around an image it refused, and gives each shown one its own', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $registry = $this->vault;
        PosterPage::layOut(static fn(): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('cover')
            ->url(static fn(string $state): string => $registry->getFileUrl($registry->get('vault'), $state)))]);

        $component = $this->createLiveComponent(PosterPage::class);

        expect($component->render()->crawler()->filter('.sy-in-image a'))->toHaveCount(1);

        $component->set('data.cover', 'secret.png')->set('data.title', 'refuse');

        try {
            $component->call('save');
        } catch (UnprocessableEntityHttpException) {
        }

        expect($component->render()->crawler()->filter('.sy-in-image img'))->toHaveCount(1)
            ->and($component->render()->crawler()->filter('.sy-in-image a'))->toHaveCount(0)
            ->and(RecordingStorage::$asked)->not->toContain('secret.png');
    });

    it('draws the default image for a stored path its storage refuses to read, rather than failing the page', function (string $path, bool $isChecked): void {
        $this->seed($poster = new Poster('Two', cover: $path));
        $vaulted = ImageProbe::vaulted($this->vault);

        expect(ImageProbe::shown($this->renderViewComponent(Schema::make()->record($this->reload($poster))->components([
            $vaulted(ImageEntry::make('cover')->checkFileExistence($isChecked)),
        ]))))->toBe(['-']);
    })->with([
        'one that leaves the storage' => ['../../up.png'],
        'one with a control character' => ["a\u{1}.png"],
    ])->with(['checked' => [true], 'not checked' => [false]]);

    it('keeps the stored path of a FileUpload beside it', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $registry = $this->vault;
        PosterPage::layOut(static function () use ($vaulted, $registry): array {
            $upload = FileUpload::make('cover')->disk('vault');
            $upload->setFilesystemRegistry($registry);

            return [$upload, $vaulted(ImageEntry::make('cover'))];
        });

        expect(ImageProbe::shown($this->createLiveComponent(PosterPage::class)->render()->crawler()))->toBe(['mine.png']);
    });
});

/*
 * Every one of these leaves the record holding a path the database does not, and the images beside it: `cover` reads its
 * stored column, `coverPath` is a getter the developer allows.
 */
describe('after a write the database does not hold', function (): void {
    beforeEach(function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $this->images = static fn(): array => [
            $vaulted(ImageEntry::make('cover')),
            $vaulted(ImageEntry::make('coverPath')->checkFileExistence(false)->preventFilePathTampering(false)),
        ];
        $this->refused = function (PosterPage|Testable $component): void {
            expect(ImageProbe::shown($component->render()->crawler()))->toBe(['-', '-'])
                ->and(RecordingStorage::$asked)->not->toContain('secret.png')
                ->not->toContain('posters/../secret.png');
        };
    });

    it('shows none after a good save whose listener keeps the old value, while the record still holds the typed one', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('cover'))]);
        PosterPage::saveWith(static function (PosterPage $page, Schema $schema): void {
            $page->entityManager()->getEventManager()->addEventListener([Events::preUpdate], new class {
                public function preUpdate(PreUpdateEventArgs $event): void
                {
                    $event->setNewValue('cover', $event->getOldValue('cover'));
                }
            });
            $schema->getData();
            $page->entityManager()->flush();
        });

        $component = $this->createLiveComponent(PosterPage::class)->set('data.cover', 'secret.png')->call('save');

        expect(ImageProbe::shown($component->render()->crawler()))->toBe(['-'])
            ->and(RecordingStorage::$asked)->not->toContain('secret.png');
    });

    it('shows none after a transaction the save ran in was rolled back', function (Closure $finish): void {
        $images = $this->images;
        PosterPage::layOut(static fn(PosterPage $page): array => [...$images(), Actions::make([
            EditAction::make('swap')->record(static fn(): Poster => $page->poster())->databaseTransaction()->schema([TextInput::make('cover')])->after($finish),
        ])->key('acts')]);

        $component = $this->createLiveComponent(PosterPage::class);
        $component->mountAction(TestAction::make('swap')->schemaComponent('acts', 'card'))->fillForm(['cover' => 'secret.png']);

        try {
            $component->callMountedAction();
        } catch (UnprocessableEntityHttpException) {
        }

        ($this->refused)($component);
        expect($this->entityManager()->getConnection()->fetchOne('select cover from Poster'))->toBe('mine.png');
    })->with([
        'halt()' => [static fn(Action $action) => $action->halt(shouldRollBackDatabaseTransaction: true)],
        'cancel()' => [static fn(Action $action) => $action->cancel(shouldRollBackDatabaseTransaction: true)],
        'a ValidationException' => [static fn(): never => throw new ValidationException(['data.cover' => ['No.']])],
    ]);

    it('shows none after an action undid its own write by hand and committed', function (Closure $before, Closure $after): void {
        $images = $this->images;
        PosterPage::layOut(static fn(PosterPage $page): array => [...$images(), Actions::make([
            EditAction::make('swap')->record(static fn(): Poster => $page->poster())->databaseTransaction()->schema([TextInput::make('cover')])
                ->before(static fn() => $before($page->entityManager()->getConnection()))
                ->after(static fn() => $after($page->entityManager()->getConnection())),
        ])->key('acts')]);

        $component = $this->createLiveComponent(PosterPage::class);
        $component->mountAction(TestAction::make('swap')->schemaComponent('acts', 'card'))->fillForm(['cover' => 'secret.png'])->callMountedAction();

        ($this->refused)($component);
    })->with([
        'rolled back and begun again' => [static fn(): null => null, static function (Connection $connection): void {
            $connection->rollBack();
            $connection->beginTransaction();
        }],
        'rolled back to a savepoint of its own' => [
            static fn(Connection $connection) => $connection->createSavepoint('preview'),
            static fn(Connection $connection) => $connection->rollbackSavepoint('preview'),
        ],
    ]);

    it('shows none of what a listener wrote beside a flush that was rolled back, once the record is saved again', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('cover')), $vaulted(ImageEntry::make('artist.portrait'))]);
        PosterPage::saveWith(static function (PosterPage $page, Schema $schema): void {
            $manager = $page->entityManager();
            $artist = $page->poster()->artist;
            $artist->name;
            // Files the artist's portrait after the poster's cover, as a listener of a flush does.
            $listener = new readonly class ($artist) {
                public function __construct(private PosterArtist $artist) {}

                public function onFlush(OnFlushEventArgs $event): void
                {
                    $unit = $event->getObjectManager()->getUnitOfWork();

                    foreach ($unit->getScheduledEntityUpdates() as $record) {
                        if ($record instanceof Poster && isset($unit->getEntityChangeSet($record)['cover'])) {
                            $this->artist->portrait = (string) $record->cover;
                            $unit->computeChangeSet($event->getObjectManager()->getClassMetadata(PosterArtist::class), $this->artist);
                        }
                    }
                }
            };
            $manager->getEventManager()->addEventListener([Events::onFlush], $listener);
            $manager->getConnection()->beginTransaction();
            $schema->getData();
            $manager->flush();
            $manager->getConnection()->rollBack();
            $manager->getEventManager()->removeEventListener([Events::onFlush], $listener);
            $page->poster()->cover = 'mine.png';
            $manager->flush();
        });

        $component = $this->createLiveComponent(PosterPage::class)->set('data.cover', 'secret.png')->call('save');

        expect(ImageProbe::shown($component->render()->crawler()))->toBe(['mine.png', '-'])
            ->and(RecordingStorage::$asked)->not->toContain('secret.png');
    });

    it('shows none after an action wrote onto the record itself and stopped', function (Closure $stop): void {
        $images = $this->images;
        PosterPage::layOut(static fn(PosterPage $page): array => [...$images(), Actions::make([
            Action::make('swap')->schema([TextInput::make('cover')])->action(static function (Action $action, array $data) use ($page, $stop): void {
                $page->poster()->cover = $data['cover'];
                $stop($action);
            }),
        ])->key('acts')]);

        $component = $this->createLiveComponent(PosterPage::class);
        $component->mountAction(TestAction::make('swap')->schemaComponent('acts', 'card'))->fillForm(['cover' => 'secret.png'])->callMountedAction();

        ($this->refused)($component);
    })->with([
        'halt()' => [static fn(Action $action) => $action->halt()],
        'cancel()' => [static fn(Action $action) => $action->cancel()],
    ]);

    it('shows none after a save stopped before the database had it', function (Closure $save): void {
        $images = $this->images;
        PosterPage::layOut(static fn(): array => [TextInput::make('cover'), ...$images()]);
        PosterPage::saveWith($save);

        $component = $this->createLiveComponent(PosterPage::class)->set('data.cover', 'secret.png');

        try {
            $component->call('save');
        } catch (UnprocessableEntityHttpException) {
        }

        ($this->refused)($component);
    })->with([
        'a hook throwing once the record is written' => [static function (PosterPage $page, Schema $schema): never {
            $schema->getData();

            throw new ValidationException(['data.cover' => ['No.']]);
        }],
        'change sets computed to see what changed' => [static function (PosterPage $page, Schema $schema): void {
            $schema->getData();
            $page->entityManager()->getUnitOfWork()->computeChangeSets();
        }],
        'a flush a listener refused' => [static function (PosterPage $page, Schema $schema): void {
            $schema->getData();
            $page->entityManager()->getEventManager()->addEventListener([Events::onFlush], new class {
                public function onFlush(): never
                {
                    throw new DomainException('Locked.');
                }
            });

            try {
                $page->entityManager()->flush();
            } catch (DomainException) {
            }
        }],
        'a flush rolled back' => [static function (PosterPage $page, Schema $schema): void {
            $connection = $page->entityManager()->getConnection();
            $connection->beginTransaction();
            $schema->getData();
            $page->entityManager()->flush();
            $connection->rollBack();
        }],
        'a flush rolled back, another record of which only changed the order of its JSON keys' => [static function (PosterPage $page, Schema $schema): void {
            $manager = $page->entityManager();
            $cabinet = new Cabinet(['en' => 'oak', 'fr' => 'chene']);
            $manager->persist($cabinet);
            $manager->flush();
            $manager->getConnection()->beginTransaction();
            $schema->getData();
            $cabinet->details = ['fr' => 'chene', 'en' => 'oak'];
            $manager->flush();
            $manager->getConnection()->rollBack();
        }],
        'a flush rolled back, whose other record later writes bring to the same value' => [static function (PosterPage $page, Schema $schema): void {
            $manager = $page->entityManager();
            $artist = $page->poster()->artist;
            $manager->getConnection()->beginTransaction();
            $schema->getData();
            $artist->name = 'Grace';
            $manager->flush();
            $manager->getConnection()->rollBack();
            $artist->name = 'Joan';
            $manager->flush();
            $artist->name = 'Grace';
            $manager->flush();
        }],
        'a flush rolled back, whose other value a bulk update had written already' => [static function (PosterPage $page, Schema $schema): void {
            $manager = $page->entityManager();
            $artist = $page->poster()->artist;
            $artist->name;
            $manager->createQuery('UPDATE ' . PosterArtist::class . " a SET a.name = 'Grace'")->execute();
            $manager->getConnection()->beginTransaction();
            $schema->getData();
            $artist->name = 'Grace';
            $manager->flush();
            $manager->getConnection()->rollBack();
        }],
        'a flush rolled back before a transaction that commits' => [static function (PosterPage $page, Schema $schema): void {
            $manager = $page->entityManager();
            $connection = $manager->getConnection();
            $connection->beginTransaction();
            $schema->getData();
            $manager->flush();
            $connection->rollBack();
            $connection->beginTransaction();
            $page->poster()->artist->name = 'Grace';
            $manager->flush();
            $connection->commit();
        }],
        'a flush rolled back to a savepoint inside a transaction that commits' => [static function (PosterPage $page, Schema $schema): void {
            $manager = $page->entityManager();
            $connection = $manager->getConnection();
            $connection->beginTransaction();
            $connection->beginTransaction();
            $schema->getData();
            $manager->flush();
            $connection->rollBack();
            $page->poster()->artist->name = 'Grace';
            $manager->flush();
            $connection->commit();
        }],
        'a manager closed' => [static function (PosterPage $page, Schema $schema): void {
            $schema->getData();
            $page->entityManager()->close();
        }],
        'a manager cleared' => [static function (PosterPage $page, Schema $schema): void {
            $schema->getData();
            $page->entityManager()->clear();
        }],
    ]);

    it('shows none of a record a writable prop of the host binds', function (): void {
        $images = $this->images;
        PosterPage::layOut(static fn(): array => $images());

        $component = $this->createLiveComponent(PosterPage::class, ['bound' => $this->entityManager()->getRepository(Poster::class)->findOneBy([], ['id' => 'ASC'])])
            ->set('bound.cover', 'secret.png');

        ($this->refused)($component);
    });

    it('shows none in a live component first drawn in the response of the refused save', function (): void {
        $images = $this->images;
        PosterPage::layOut(static fn(): array => [TextInput::make('cover')]);
        PosterPage::saveWith(static function (PosterPage $page, Schema $schema): void {
            $page->showsChild = true;
            $schema->getData();
        });
        $registry = $this->vault;
        PosterChild::layOut(static function () use ($images, $registry): array {
            $column = ImageColumn::make('cover');
            $column->setFilesystemRegistry($registry);

            return [$images(), [$column]];
        });

        $component = $this->createLiveComponent(PosterPage::class)->set('data.cover', 'secret.png')->set('data.title', 'refuse');

        try {
            $component->call('save');
        } catch (UnprocessableEntityHttpException) {
        }

        expect($component->render()->crawler()->filter('.sy-ta-image img'))->toHaveCount(1);
        ($this->refused)($component);
    });
});

describe('after a good save', function (): void {
    it('shows the new image in the response that saved it, inside a transaction and out', function (bool $isTransaction): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(PosterPage $page): array => [
            $vaulted(ImageEntry::make('cover')),
            $vaulted(ImageEntry::make('coverPath')->checkFileExistence(false)->preventFilePathTampering(false)),
            $vaulted(ImageEntry::make('artist.portrait')),
            Actions::make([
                EditAction::make('swap')->record(static fn(): Poster => $page->poster())->databaseTransaction($isTransaction)->schema([TextInput::make('cover')]),
            ])->key('acts'),
        ]);

        $component = $this->createLiveComponent(PosterPage::class);
        $component->callAction(TestAction::make('swap')->schemaComponent('acts', 'card'), ['cover' => 'other.png']);

        expect(ImageProbe::shown($component->render()->crawler()))->toBe(['other.png', 'other.png', 'own.png']);
    })->with([true, false]);

    it('shows the images of the records it wrote and of those a related one was added to', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [
            Repeater::make('prints')->relationship()->components([TextInput::make('image'), $vaulted(ImageEntry::make('image'))]),
            $vaulted(ImageEntry::make('prints.image')),
        ]);

        $component = $this->createLiveComponent(PosterPage::class);
        /** @var PosterPage $page */
        $page = $component->component();
        $component->set('data.prints', [...$page->data['prints'], 'new' => ['image' => 'other.png']])->call('save');

        expect(ImageProbe::shown($component->render()->crawler()))->toBe(['mine.png', 'other.png', 'mine.png', 'other.png']);
    });

    it('keeps allowed images, a value object on the record and a field-level refusal notwithstanding', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $poster = $this->entityManager()->getRepository(Poster::class)->findOneBy([], ['id' => 'ASC']);
        $poster->reference = Uuid::v4();
        $poster->pinnedAt = new DateTimeImmutable();
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        PosterPage::layOut(static fn(): array => [
            TextInput::make('need')->required()->dehydrated(false),
            $vaulted(ImageEntry::make('logo')->state('theirs.png')->preventFilePathTampering(false)),
        ]);

        $component = $this->createLiveComponent(PosterPage::class);

        try {
            $component->call('save');
        } catch (UnprocessableEntityHttpException) {
        }

        expect(ImageProbe::shown($component->render()->crawler()))->toBe(['theirs.png']);

        $component->set('data.need', 'x')->set('data.title', 'Two')->call('save');

        expect(ImageProbe::shown($component->render()->crawler()))->toBe(['theirs.png']);
    });

    it('shows an allowed path of a page whose record Doctrine does not manage, while a field holds the same one', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [Group::make([
            TextInput::make('logo'),
            $vaulted(ImageEntry::make('logo')->preventFilePathTampering(false)),
        ])->record(['logo' => 'mine.png'])]);

        $component = $this->createLiveComponent(PosterPage::class)->set('data.logo', 'mine.png');

        expect(ImageProbe::shown($component->render()->crawler()))->toBe(['mine.png']);
    });
});

describe('what it shows', function (): void {
    it('shows the default image for a file the storage lacks, and passes a url state as it is', function (): void {
        $entry = ImageProbe::vaulted($this->vault)(ImageEntry::make('photos')->defaultImageUrl('https://img.example.com/default.png')->preventFilePathTampering(false));

        expect($this->renderEntry($entry, ['photos' => ['missing.png', 'https://img.example.com/lamp.png', 'javascript://a.example/x']])->filter('img')->extract(['src']))
            ->toBe(['https://img.example.com/default.png', 'https://img.example.com/lamp.png', 'https://img.example.com/default.png']);
    });

    it('is 8rem high, 2.5rem stacked, wraps unless told not to, and is as wide as high when circular', function (): void {
        $render = fn(ImageEntry $entry): Crawler => $this->renderEntry($entry, ['photo' => 'https://img.example.com/lamp.png']);

        expect($render(ImageEntry::make('photo'))->filter('img')->attr('style'))->toBe('height: 8rem')
            ->and($render(ImageEntry::make('photo')->stacked())->filter('img')->attr('style'))->toBe('height: 2.5rem')
            ->and($render(ImageEntry::make('photo')->circular()->imageHeight(40))->filter('.sy-in-image.sy-circular img')->attr('style'))->toBe('height: 40px; width: 40px')
            ->and($render(ImageEntry::make('photo'))->filter('.sy-in-image.sy-wrapped'))->toHaveCount(1)
            ->and($render(ImageEntry::make('photo')->wrap(false))->filter('.sy-in-image.sy-wrapped'))->toHaveCount(0);
    });

    it('roots its images with its alignment and extra attributes, overlapping a stacked one by two and ringing none unstacked', function (): void {
        $root = fn(ImageEntry $entry): Crawler => $this->renderEntry($entry, ['photo' => 'https://img.example.com/a.png'])->filter('.sy-in-image');

        expect($root(ImageEntry::make('photo')->alignEnd()->extraAttributes(['data-shelf' => 'top']))->matches('.sy-align-end[data-shelf="top"]'))->toBeTrue()
            ->and($root(ImageEntry::make('photo')->stacked())->matches('.sy-in-image-overlap-2:not(.sy-in-image-ring)'))->toBeTrue()
            ->and($root(ImageEntry::make('photo')->ring(2)->overlap(4))->matches(':not(.sy-in-image-ring):not([class*="sy-in-image-overlap-"])'))->toBeTrue();
    });

    it('counts the images past its limit, with the tooltip and the size it is given', function (): void {
        $render = $this->renderEntry(
            ImageEntry::make('photos')->stacked()->overlap(4)->ring(2)->limit(2)->limitedRemainingText(size: TextSize::Large)
                ->limitedRemainingTextTooltip(static fn(): Markup => new Markup('<b>Two more</b>', 'UTF-8')),
            ['photos' => ['https://img.example.com/a.png', 'https://img.example.com/b.png', 'https://img.example.com/c.png']],
        );
        $rest = $render->filter('.sy-in-image-limited-remaining-text');

        expect($render->filter('.sy-in-image.sy-stacked.sy-in-image-overlap-4.sy-in-image-ring-2 img'))->toHaveCount(2)
            ->and($rest->text())->toBe('+1')
            ->and($rest->attr('title'))->toBe('Two more')
            ->and($rest->attr('class'))->toContain('sy-size-lg')
            ->and($rest->attr('style'))->toBe('height: 2.5rem');
    });

    it('draws the count for no image past the limit, and none unless asked', function (): void {
        $photos = ['photos' => ['https://img.example.com/a.png', 'https://img.example.com/b.png']];

        expect($this->renderEntry(ImageEntry::make('photos')->limit(2)->limitedRemainingText(), $photos)->filter('.sy-in-image-limited-remaining-text'))->toHaveCount(0)
            ->and($this->renderEntry(ImageEntry::make('photos')->limit(1), $photos)->filter('.sy-in-image-limited-remaining-text'))->toHaveCount(0);
    });

    it('refuses a separate count, which nothing draws', function (): void {
        expect(static fn(): ImageEntry => ImageEntry::make('photos')->limitedRemainingText(isSeparate: true))->toThrow(LogicException::class, 'isSeparate')
            ->and(static fn(): ImageEntry => ImageEntry::make('photos')->limitedRemainingText(isSeparate: static fn(): bool => false))->toThrow(LogicException::class, 'isSeparate');
    });

    it('gives each image its own alt, tooltip, link and attributes, with its value and record', function (): void {
        $poster = new Poster();
        $poster->addPrint(new PosterPrint('https://img.example.com/a.png'));
        $poster->addPrint(new PosterPrint('https://img.example.com/b.png'));
        $of = static fn(string $state, PosterPrint $relatedRecord): string => basename($state, '.png') . ':' . basename((string) $relatedRecord->image, '.png');

        $render = $this->renderEntry(
            ImageEntry::make('prints.image')
                ->alt($of)
                ->tooltip($of)
                ->url(static fn(string $state, PosterPrint $relatedRecord): string => '/' . $of($state, $relatedRecord))
                ->extraImgAttributes(static fn(string $state, PosterPrint $relatedRecord): array => ['data-of' => $of($state, $relatedRecord)])
                ->openUrlInNewTab(),
            $poster,
        );
        $images = $render->filter('.sy-in-image a[target="_blank"] img');

        expect($images->extract(['alt']))->toBe(['a:a', 'b:b'])
            ->and($images->extract(['title']))->toBe(['a:a', 'b:b'])
            ->and($images->extract(['data-of']))->toBe(['a:a', 'b:b'])
            ->and($render->filter('.sy-in-image a')->extract(['href']))->toBe(['/a:a', '/b:b']);
    });

    it('titles an image by a tooltip that is filled, a zero included', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $entry = $vaulted(ImageEntry::make('cover')->tooltip('0'));

        expect($this->renderViewComponent(Schema::make()->record(new Poster(cover: 'https://img.example.com/a.png'))->components([$entry]))->filter('.sy-in-image img')->attr('title'))->toBe('0');
    });

    it('draws the link of the whole entry around its content, none around an image', function (): void {
        $render = $this->renderEntry(ImageEntry::make('photo')->url('/photo'), ['photo' => 'https://img.example.com/a.png']);

        expect($render->filter('a'))->toHaveCount(1)
            ->and($render->filter(Selectors::content('[href="/photo"]') . ' img'))->toHaveCount(1);
    });

    it('shows its placeholder and empty tooltip for no image', function (): void {
        $render = $this->renderEntry(ImageEntry::make('photo')->placeholder('No photo')->emptyTooltip('None yet'), ['photo' => null]);

        expect($render)->toContainElement(Selectors::PLACEHOLDER, 'No photo')
            ->and($render->filter('.sy-in-image')->attr('title'))->toBe('None yet')
            ->and($render->filter('img'))->toHaveCount(0);
    });
});
