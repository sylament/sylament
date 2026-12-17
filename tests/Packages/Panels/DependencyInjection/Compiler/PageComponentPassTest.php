<?php

declare(strict_types=1);

use Sylament\Panels\DependencyInjection\Compiler\PageComponentPass;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\Pages\Page;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages\BasePage;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages\DeskPage;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages\GuestbookPage;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages\HiddenPage;
use Sylament\Tests\Fixtures\Panels\Discovery\Beta\Pages\BetaPage;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Panels\Pages\OrphanPage;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

it('makes a registered page a live component that renders and answers its route', function (): void {
    expect($this->createLiveComponent(NotesPage::class, ['panelId' => 'pages'])->call('refresh')->render()->crawler()->filter(Selectors::PAGE_HEADING)->text())->toBe('Notes Page')
        ->and($this->visit('/pages/notes-page')->filter(Selectors::PAGE . ' ' . Selectors::PAGE_HEADING)->text())->toBe('Notes Page');
});

it('makes a page no panel lists a live component too, with no route of its own', function (): void {
    expect($this->createLiveComponent(OrphanPage::class)->call('refresh')->render()->crawler()->filter(Selectors::PAGE))->toHaveCount(1)
        ->and(fn() => $this->visit('/pages/orphan-page'))->toThrow(NotFoundHttpException::class);
});

it('refuses a page without a bare #[AsLiveComponent], naming its class, and skips an abstract definition', function (): void {
    $unmarked = new class extends Page {};

    $abstract = new ContainerBuilder();
    $abstract->register('unmarked', $unmarked::class)->setAbstract(true)->addTag('sylament.panels.page');

    $concrete = new ContainerBuilder();
    $concrete->register('unmarked', $unmarked::class)->addTag('sylament.panels.page');

    expect(new PageComponentPass()->process($abstract))->toBeNull()
        ->and(fn() => new PageComponentPass()->process($concrete))->toThrow(LogicException::class, sprintf('Panel page "%s" must carry a bare #[AsLiveComponent] attribute.', $unmarked::class));
});

it('refuses a page whose #[AsLiveComponent] carries arguments, naming them, since the panel names, routes and templates the page itself', function (): void {
    $argumented = new #[AsLiveComponent(name: 'custom_reports', method: 'get')] class extends Page {};
    $container = new ContainerBuilder();
    $container->register('argumented', $argumented::class)->addTag('sylament.panels.page');

    expect(fn() => new PageComponentPass()->process($container))->toThrow(LogicException::class, sprintf('Panel page "%s" must carry a bare #[AsLiveComponent]: the panel names, routes and templates the page itself, so name, method would be dropped.', $argumented::class));
});

it('refuses two pages deriving one component name, naming both services', function (): void {
    $container = new ContainerBuilder();
    $container->register('notes', NotesPage::class)->addTag('sylament.panels.page');
    $container->register('notes.again', NotesPage::class)->addTag('sylament.panels.page');

    expect(fn() => new PageComponentPass()->process($container))->toThrow(LogicException::class, 'Two panel pages derive the live component name "Sylament:Tests:Fixtures:Panels:Pages:NotesPage": notes and notes.again.');
});

it("makes a page's decorator non-shared, keeping one twig.component registration, the original's", function (): void {
    $decorator = new #[AsLiveComponent] class extends EditGarden {};
    $container = new ContainerBuilder();
    $container->register(EditGarden::class, EditGarden::class)->addTag('sylament.panels.page')->addTag('twig.component');
    $container->register('decorator', $decorator::class)->setDecoratedService(EditGarden::class)->addTag('twig.component');

    new PageComponentPass()->process($container);

    expect($container->getDefinition('decorator')->isShared())->toBeFalse()
        ->and($container->getDefinition('decorator')->hasTag('twig.component'))->toBeFalse()
        ->and(array_column($container->getDefinition(EditGarden::class)->getTag('twig.component'), 'key'))->toBe([EditGarden::getComponentName()]);
});

it('refuses a decorating page that declares its own LiveProp', function (): void {
    $decorator = new #[AsLiveComponent] class extends EditGarden {
        #[LiveProp]
        public ?string $note = null;
    };
    $container = new ContainerBuilder();
    $container->register(EditGarden::class, EditGarden::class)->addTag('sylament.panels.page');
    $container->register('decorator', $decorator::class)->setDecoratedService(EditGarden::class);

    expect(fn() => new PageComponentPass()->process($container))->toThrow(LogicException::class, sprintf('Panel page decorator "%s" declares the LiveProp "note", which the panel page "%s" it decorates lacks', $decorator::class, EditGarden::class))
        ->and(fn() => new PageComponentPass()->process($container))->toThrow(LogicException::class, 'a new LiveProp needs a page class of its own registered in the panel');
});

it('refuses a page decorator without #[AsLiveComponent]', function (): void {
    $decorator = new class extends EditGarden {};
    $container = new ContainerBuilder();
    $container->register(EditGarden::class, EditGarden::class)->addTag('sylament.panels.page');
    $container->register('decorator', $decorator::class)->setDecoratedService(EditGarden::class);

    expect(fn() => new PageComponentPass()->process($container))->toThrow(LogicException::class, sprintf('Panel page decorator "%s" must carry a bare #[AsLiveComponent] attribute, as the panel page "%s" it decorates does.', $decorator::class, EditGarden::class));
});

it('refuses a decorator of a panel page whose slug derives from its own class', function (): void {
    $derived = new #[AsLiveComponent] class extends Page {};
    $declared = new #[AsLiveComponent] class extends Page {
        protected static ?string $slug = 'notes-page';
    };
    $container = static function (string $decorator): ContainerBuilder {
        $container = new ContainerBuilder();
        $container->register(NotesPage::class, NotesPage::class)->addTag('sylament.panels.page');
        $container->register('decorator', $decorator)->setDecoratedService(NotesPage::class);

        return $container;
    };

    expect(fn() => new PageComponentPass()->process($container($derived::class)))->toThrow(LogicException::class, sprintf('Declare protected static ?string $slug = \'notes-page\'; on "%s".', $derived::class))
        ->and(new PageComponentPass()->process($container($declared::class)))->toBeNull();
});

it('hands the discoverable pages to the panels as a sorted list of class names, leaving out an abstract class, an opted-out page, a simple page and a resource page', function (): void {
    $container = new ContainerBuilder();
    $container->register(DiscoverableComponents::class, DiscoverableComponents::class)->setArgument('$resources', [])->setArgument('$pages', []);

    foreach ([NotesPage::class, DeskPage::class, BetaPage::class, HiddenPage::class, GuestbookPage::class, BasePage::class, EditGarden::class] as $class) {
        $container->register($class, $class)->addTag('sylament.panels.page');
    }

    new PageComponentPass()->process($container);

    expect($container->getDefinition(DiscoverableComponents::class)->getArgument('$pages'))->toBe([DeskPage::class, BetaPage::class, NotesPage::class]);
});
