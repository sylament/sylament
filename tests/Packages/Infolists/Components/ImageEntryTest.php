<?php

declare(strict_types=1);
use Sylament\Forms\Components\FileUpload;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;
use Sylament\Infolists\Components\ImageEntry;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Support\Enums\TextSize;
use Sylament\Tests\Fixtures\Entity\Poster;
use Sylament\Tests\Fixtures\Entity\PosterArtist;
use Sylament\Tests\Fixtures\Entity\PosterPrint;
use Sylament\Tests\Fixtures\Infolists\ImageProbe;
use Sylament\Tests\Fixtures\Infolists\PosterPage;
use Sylament\Tests\Fixtures\Infolists\RecordingStorage;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Symfony\Component\DomCrawler\Crawler;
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
        'read by state($get)' => [static fn(Closure $vaulted): array => [Repeater::make('gallery')->components([TextInput::make('path'), $vaulted(ImageEntry::make('preview')->state(static fn(Get $get): ?string => $get('path')))])], 'gallery', 'path', '-'],
        'read by default($get)' => [static fn(Closure $vaulted): array => [Repeater::make('gallery')->components([TextInput::make('path'), $vaulted(ImageEntry::make('preview')->default(static fn(Get $get): ?string => $get('path')))])], 'gallery', 'path', '-'],
    ]);

    it('signs none a client typed into a repeatable entry inside a repeater item')
        ->todo(note: 'RepeatableEntry is not written yet; turned on once it is.');

    it('shows no typed path after a save the record refused', function (Closure $layout, Closure $type): void {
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
        'through a getter' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('coverPath')->checkFileExistence(false))], ImageProbe::type('data.cover')],
        'a state() over $record' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('preview')->state(static fn(Poster $record): ?string => $record->cover))], ImageProbe::type('data.cover')],
        "a related record's" => [static fn(Closure $vaulted): array => [Section::make('Artist')->relationship('artist')->components([TextInput::make('portrait'), $vaulted(ImageEntry::make('portrait'))])], ImageProbe::type('data.artist.portrait')],
        'a to-one switched to another record' => [static fn(Closure $vaulted): array => [Select::make('artist')->relationship('artist', 'name'), $vaulted(ImageEntry::make('artist.portrait'))], ImageProbe::type('data.artist', '2')],
    ]);

    it('shows nothing a client typed that a closure hands it, before and after a refused save', function (Closure $layout, Closure $type): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(PosterPage $page): array => $layout($vaulted, $page));

        $seen = ImageProbe::moments($this->createLiveComponent(PosterPage::class), $this->entityManager(...), $type);

        // One image with no URL, or two where `separator()` splits what was typed.
        expect(array_values(array_unique([...$seen['typed'], ...$seen['refused'], ...$seen['after']])))->toBe(['-'])
            ->and(RecordingStorage::$asked)->not->toContain('secret.png');
    })->with([
        'state($get)' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('preview')->state(static fn(Get $get): ?string => $get('cover')))], ImageProbe::type('data.cover')],
        'default($get)' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('preview')->default(static fn(Get $get): ?string => $get('cover')))], ImageProbe::type('data.cover')],
        "a layout's record(\$get)" => [static fn(Closure $vaulted): array => [TextInput::make('cover'), Group::make([$vaulted(ImageEntry::make('cover'))])->record(static fn(Get $get): array => ['cover' => $get('cover')])], ImageProbe::type('data.cover')],
        "a schema's state() over the host" => [static fn(Closure $vaulted, PosterPage $page): array => [TextInput::make('cover'), Group::make(static fn(): Schema => Schema::make()->state(static fn(): array => $page->data)->components([$vaulted(ImageEntry::make('cover'))]))], ImageProbe::type('data.cover')],
        'a path split off by separator()' => [static fn(Closure $vaulted): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('preview')->state(static fn(Get $get): ?string => $get('cover'))->separator())], ImageProbe::type('data.cover', 'nowhere.png,secret.png')],
        'a path a state cast makes of it' => [static fn(Closure $vaulted): array => [TextInput::make('cover')->stripCharacters(';'), $vaulted(ImageEntry::make('preview')->state(static fn(Get $get): ?string => $get('cover')))], ImageProbe::type('data.cover', 'sec;ret.png')],
        'a property of the host no schema holds' => [static fn(Closure $vaulted): array => [$vaulted(ImageEntry::make('preview')->state(static fn(Get $get): ?string => $get('/search')))], ImageProbe::type('search')],
        "a writable path of an object the host holds" => [static fn(Closure $vaulted): array => [$vaulted(ImageEntry::make('preview')->state(static fn(PosterPage $liveComponent): string => $liveComponent->draft->getImage()))], ImageProbe::type('draft.image')],
        'the raw state of a field the form hides' => [static fn(Closure $vaulted): array => [TextInput::make('cover')->hidden(), $vaulted(ImageEntry::make('preview')->state(static fn(Get $get): ?string => $get('cover')))], ImageProbe::type('data.cover')],
    ]);

    it('shows nothing a query string seeded, nor a path typed where the record stores none although it stores it elsewhere', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(static fn(): array => [$vaulted(ImageEntry::make('preview')->state(static fn(PosterPage $liveComponent): string => $liveComponent->seeded))]);

        expect(ImageProbe::shown($this->createLiveComponent(PosterPage::class, ['seeded' => 'secret.png'])->render()->crawler()))->toBe(['-']);

        PosterPage::layOut(static fn(): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('preview')->state(static fn(Poster $record): ?string => $record->cover))]);
        $component = $this->createLiveComponent(PosterPage::class)->set('search', 'mine.png');

        expect(ImageProbe::shown($component->render()->crawler()))->toBe(['-']);
    });

    it('signs no path marked as written by a client that stands nowhere it could be checked', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);

        expect(ImageProbe::shown($this->renderViewComponent(Schema::make()->state(['cover' => 'secret.png'])->constantStateFromRawState()->components([
            $vaulted(ImageEntry::make('cover')),
        ]))))->toBe(['-']);

        PosterPage::layOut(static fn(): array => [Group::make(Schema::make()->state(['cover' => 'secret.png'])->constantStateFromRawState()->components([
            $vaulted(ImageEntry::make('cover')),
        ]))]);

        expect(ImageProbe::shown($this->createLiveComponent(PosterPage::class)->render()->crawler()))->toBe(['-']);
    });

    it('keeps the stored path of a FileUpload beside it, which holds it under a key of its own', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        $registry = $this->vault;
        PosterPage::layOut(static function () use ($vaulted, $registry): array {
            $upload = FileUpload::make('cover')->disk('vault');
            $upload->setFilesystemRegistry($registry);

            return [$upload, $vaulted(ImageEntry::make('preview')->state(static fn(Poster $record): ?string => $record->cover))];
        });

        expect(ImageProbe::shown($this->createLiveComponent(PosterPage::class)->render()->crawler()))->toBe(['mine.png']);
    });

    it('shows no path of a new record a form wrote onto, which no database holds', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);
        PosterPage::layOut(
            static fn(): array => [TextInput::make('cover'), $vaulted(ImageEntry::make('coverPath')->checkFileExistence(false))],
            static fn(): Poster => new Poster(),
        );

        $seen = ImageProbe::moments($this->createLiveComponent(PosterPage::class), $this->entityManager(...), ImageProbe::type('data.cover'));

        expect($seen['refused'])->not->toContain('posters/../secret.png')
            ->and(RecordingStorage::$asked)->not->toContain('posters/../secret.png');
    });

    it('signs a computed and a constant path on a page without a form', function (): void {
        $vaulted = ImageProbe::vaulted($this->vault);

        expect(ImageProbe::shown($this->renderViewComponent(Schema::make()->record(new Poster(cover: 'mine.png'))->components([
            $vaulted(ImageEntry::make('logo')->state('theirs.png')),
            $vaulted(ImageEntry::make('computed')->state(static fn(Poster $record): string => "{$record->cover}")),
        ]))))->toBe(['theirs.png', 'mine.png']);
    });
});

describe('what it shows', function (): void {
    it('shows the default image for a file the storage lacks, and passes a url state as it is', function (): void {
        $entry = ImageProbe::vaulted($this->vault)(ImageEntry::make('photos')->defaultImageUrl('https://img.example.com/default.png'));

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
