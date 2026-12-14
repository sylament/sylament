<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tests\Fixtures\Actions\RenderHooksHost;
use Sylament\Tests\Fixtures\Actions\SchemaDeclarationHost;
use Sylament\Tests\Fixtures\Actions\Selectors;
use Sylament\Tests\Fixtures\Entity\CappedHeadline;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

it('renders its content, its form and its content footer in that order', function (): void {
    $modal = $this->createLiveComponent(SchemaDeclarationHost::class)->mountAction('layered')->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

    expect($modal->filter('[data-slot], input')->each(static fn(Crawler $part): ?string => $part->attr('data-slot') ?? $part->attr('name')))->toBe(['content', 'title', 'footer']);
});

it('renders no content region for a modal with no content, schema, content footer or hook', function (): void {
    $modal = $this->renderTwigComponent('SylamentActions:ActionModal', ['action' => Action::make('archive')->requiresConfirmation(), 'id' => 'archive-modal'])->crawler()->filter('dialog#archive-modal');

    expect($modal)->toContainElement(SupportSelectors::MODAL_WINDOW . ':not(.sy-modal-window-has-content) footer button', 'Confirm')
        ->not->toContainElement('.sy-modal-content');
});

it('starts its footer actions at the start of the footer', function (): void {
    $crawler = $this->renderTwigComponent('SylamentActions:ActionModal', ['action' => Action::make('archive'), 'id' => 'archive-modal'])->crawler();

    expect($crawler)->toContainElement('footer' . SupportSelectors::MODAL_FOOTER . SupportSelectors::align('start') . ' .sy-modal-footer-actions');
});

it('unmounts its frame when the browser dismisses its dialog, cancelling the parents its action names', function (): void {
    $wrapper = fn(Action $action): Crawler => $this->renderTwigComponent('SylamentActions:ActionModal', ['action' => $action, 'id' => 'archive-modal'])->crawler()->filter('[id="archive-modal-w-archive"]');
    $dismissal = '[data-action="sy:modal-dismissed->live#action"]' . Selectors::liveParameter('action', 'unmountAction');

    expect($wrapper(Action::make('archive')))->toContainElement($dismissal . Selectors::liveParameter('cancel-parent-actions', 'false') . ' dialog#archive-modal')
        ->and($wrapper(Action::make('archive')->cancelParentActionsOnClose('details')))->toContainElement($dismissal . Selectors::liveParameter('cancel-parent-actions', 'details') . ' dialog#archive-modal');
});

it('lists above its form the violations that name none of its fields, keeping the modal open, and lists nothing without them', function (): void {
    $this->seed(new CappedHeadline(code: 'H1', title: 'One', slug: 'taken'));

    $tester = $this->createLiveComponent(SchemaDeclarationHost::class)->mountAction('retitle');
    $modal = $tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

    expect($modal)->toContainElement('input[name="title"]')
        ->and($modal->filter(Selectors::RECORD_ERRORS)->count())->toBe(0);

    $modal = $tester->fillForm(['code' => 'H2', 'title' => 'Two'])->callMountedAction()->assertActionMounted('retitle')
        ->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

    expect($modal->filter(Selectors::RECORD_ERROR)->each(static fn(Crawler $error): string => $error->text()))->toBe(['This value is already used.'])
        ->and($modal->filter(Selectors::RECORD_ERRORS . ', input')->each(static fn(Crawler $part): string => $part->nodeName()))->toBe(['ul', 'input', 'input'])
        ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
});

it("renders an application's override of its content footer around the shipped footer", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    $modal = $this->renderTwigComponent('SylamentActions:ActionModal', [
        'action' => Action::make('overridden')->modalContentFooter(new Markup('<p data-slot="footer">After the form</p>', 'UTF-8')),
        'id' => 'overridden-modal',
    ])->crawler()->filter('dialog#overridden-modal');

    expect($modal->filter('[data-slot], [data-fixture-override]')->each(static fn(Crawler $part): ?string => $part->attr('data-slot') ?? $part->attr('data-fixture-override')))->toBe(['footer', 'action_modal_content_footer']);
});

it("renders an application's override of its content footer, by its bundle path, around the shipped footer", function (): void {
    $this::bootKernel(['environment' => 'bundle_path_overrides']);

    $modal = $this->renderTwigComponent('SylamentActions:ActionModal', [
        'action' => Action::make('overridden')->modalContentFooter(new Markup('<p data-slot="footer">After the form</p>', 'UTF-8')),
        'id' => 'overridden-modal',
    ])->crawler()->filter('dialog#overridden-modal');

    expect($modal->filter('[data-slot], [data-fixture-override]')->each(static fn(Crawler $part): ?string => $part->attr('data-slot') ?? $part->attr('data-fixture-override')))->toBe(['footer', 'action_modal_content_footer']);
});

describe('render hooks', function (): void {
    it("renders an action modal's hooks around its content, its schema and its content footer, under its host's scope, each given the action", function (): void {
        $modal = $this->createLiveComponent(RenderHooksHost::class)->mountAction('hooked')->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

        expect($modal->filter('[data-hook], [data-slot], input')->each(static fn(Crawler $part): ?string => $part->attr('data-hook') ?? $part->attr('data-slot') ?? $part->attr('name')))->toBe([
            'actions::modal.custom-content.before',
            'content',
            'actions::modal.custom-content.after',
            'actions::modal.schema.before',
            'title',
            'actions::modal.schema.after',
            'actions::modal.custom-content-footer.before',
            'footer',
            'actions::modal.custom-content-footer.after',
        ])
            ->and($modal->filter('[data-hook]')->each(static fn(Crawler $hook): string => $hook->text()))->each->toBe('hooked')
            ->and($modal)->toContainElement('[data-slot="footer"]', 'After the form');
    });

    it('renders the schema hooks only around a schema', function (): void {
        $modal = $this->createLiveComponent(RenderHooksHost::class)->mountAction('schemaless')->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

        expect($modal->filter('[data-hook]')->each(static fn(Crawler $hook): ?string => $hook->attr('data-hook')))->toBe([
            'actions::modal.custom-content.before',
            'actions::modal.custom-content.after',
            'actions::modal.custom-content-footer.before',
            'actions::modal.custom-content-footer.after',
        ]);
    });

    it("renders no hook scoped to another host in a host's action modal", function (): void {
        $modal = $this->createLiveComponent(SchemaDeclarationHost::class)->mountAction('layered')->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

        expect($modal)->toContainElement('[data-slot="footer"]')
            ->and($modal->filter('[data-hook]'))->toHaveCount(0);
    });
});
