<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\DetachAction;
use Sylament\Actions\DetachBulkAction;
use Sylament\Actions\DissociateAction;
use Sylament\Actions\DissociateBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ReplicateAction;
use Sylament\Actions\Twig\ActionsIconAlias;
use Sylament\Actions\ViewAction;
use Sylament\Support\Icons\IconManager;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Panels\Selectors as PanelsSelectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;

it('names no alias that another package already names', function (): void {
    $others = [];

    foreach (glob(dirname(__DIR__, 4) . '/packages/*/src/Twig/*IconAlias.php') ?: [] as $file) {
        $class = 'Sylament\\' . ucfirst(basename(dirname($file, 3))) . '\\Twig\\' . basename($file, '.php');

        if ($class !== ActionsIconAlias::class) {
            $others[$class] = array_values(new ReflectionClass($class)->getConstants());
        }
    }

    $values = array_values(new ReflectionClass(ActionsIconAlias::class)->getConstants());

    expect($others)->not->toBeEmpty()
        ->and(array_unique($values))->toBe($values)
        ->and(array_intersect($values, array_merge(...array_values($others))))->toBe([])
        ->and(array_filter($values, static fn(mixed $value): bool => !is_string($value) || str_contains($value, '::')))->toBe([]);
});

it('draws the icon its own site names until an application registers one under the alias', function (string $alias, Closure $build, string $icon, string $literal): void {
    $render = fn(): Crawler => $this->renderViewComponent($build());

    expect($render())->toContainElement($icon, $literal);

    $this::getContainer()->get(IconManager::class)->register([$alias => 'support:heart']);

    $rendered = $render();

    expect($rendered)->toContainElement($icon, 'Heart')
        ->and(array_count_values($rendered->filter('svg')->each(fn(Crawler $svg): string => $svg->text()))['Heart'] ?? 0)->toBe(1);
})->with([
    'the group trigger' => [ActionsIconAlias::ACTION_GROUP, fn(): ActionGroup => ActionGroup::make([Action::make('save')]), SupportSelectors::ICON_BUTTON . ' svg', 'ellipsis-vertical-20-solid'],
    "a create action's grouped row" => [ActionsIconAlias::CREATE_ACTION_GROUPED, fn(): ActionGroup => ActionGroup::make([CreateAction::make()]), SupportSelectors::DROPDOWN_ITEM . ' svg', 'plus-20-solid'],
    'the delete action' => [ActionsIconAlias::DELETE_ACTION, fn(): DeleteAction => DeleteAction::make()->table(Table::make(new class implements InteractsWithTable {
        use HasTable;
    })), SupportSelectors::BUTTON . ' svg', 'trash-20-solid'],
    'the delete bulk action' => [ActionsIconAlias::DELETE_ACTION, fn(): DeleteBulkAction => DeleteBulkAction::make(), SupportSelectors::BUTTON . ' svg', 'trash-20-solid'],
    'the detach action' => [ActionsIconAlias::DETACH_ACTION, fn(): DetachAction => DetachAction::make(), SupportSelectors::BUTTON . ' svg', 'x-mark-20-solid'],
    'the detach bulk action' => [ActionsIconAlias::DETACH_ACTION, fn(): DetachBulkAction => DetachBulkAction::make(), SupportSelectors::BUTTON . ' svg', 'x-mark-20-solid'],
    'the dissociate action' => [ActionsIconAlias::DISSOCIATE_ACTION, fn(): DissociateAction => DissociateAction::make(), SupportSelectors::BUTTON . ' svg', 'x-mark-20-solid'],
    'the dissociate bulk action' => [ActionsIconAlias::DISSOCIATE_ACTION, fn(): DissociateBulkAction => DissociateBulkAction::make(), SupportSelectors::BUTTON . ' svg', 'x-mark-20-solid'],
    'the edit action' => [ActionsIconAlias::EDIT_ACTION, fn(): EditAction => EditAction::make()->table(Table::make(new class implements InteractsWithTable {
        use HasTable;
    })), SupportSelectors::BUTTON . ' svg', 'pencil-square-20-solid'],
    'the replicate action' => [ActionsIconAlias::REPLICATE_ACTION, fn(): ReplicateAction => ReplicateAction::make()->table(Table::make(new class implements InteractsWithTable {
        use HasTable;
    })), SupportSelectors::BUTTON . ' svg', 'square-2-stack-20-solid'],
    "a delete action's dropdown row" => [ActionsIconAlias::DELETE_ACTION_GROUPED, fn(): ActionGroup => ActionGroup::make([DeleteAction::make()]), SupportSelectors::DROPDOWN_ITEM . ' svg', 'trash-20-solid'],
    "an edit action's dropdown row" => [ActionsIconAlias::EDIT_ACTION_GROUPED, fn(): ActionGroup => ActionGroup::make([EditAction::make()]), SupportSelectors::DROPDOWN_ITEM . ' svg', 'pencil-square-20-solid'],
    "a replicate action's dropdown row" => [ActionsIconAlias::REPLICATE_ACTION_GROUPED, fn(): ActionGroup => ActionGroup::make([ReplicateAction::make()]), SupportSelectors::DROPDOWN_ITEM . ' svg', 'square-2-stack-20-solid'],
    'the view action' => [ActionsIconAlias::VIEW_ACTION, fn(): ViewAction => ViewAction::make()->table(Table::make(new class implements InteractsWithTable {
        use HasTable;
    })), SupportSelectors::BUTTON . ' svg', 'eye-20-solid'],
    "a view action's dropdown row" => [ActionsIconAlias::VIEW_ACTION_GROUPED, fn(): ActionGroup => ActionGroup::make([ViewAction::make()]), SupportSelectors::DROPDOWN_ITEM . ' svg', 'eye-20-solid'],
]);

it("draws a modal's icon until an application registers one under the alias", function (string $alias, Closure $build, string $literal): void {
    $render = fn(): Crawler => $this->renderTwigComponent('SylamentActions:ActionModal', ['action' => $build(), 'id' => 'icon-modal', 'open' => true])->crawler();

    expect($render())->toContainElement(SupportSelectors::MODAL_ICON, $literal);

    $this::getContainer()->get(IconManager::class)->register([$alias => 'support:heart']);

    expect($render())->toContainElement(SupportSelectors::MODAL_ICON, 'Heart');
})->with([
    'the detach action' => [ActionsIconAlias::DETACH_ACTION_MODAL, fn(): DetachAction => DetachAction::make(), 'x-mark'],
    'the detach bulk action' => [ActionsIconAlias::DETACH_ACTION_MODAL, fn(): DetachBulkAction => DetachBulkAction::make(), 'x-mark'],
    'the dissociate action' => [ActionsIconAlias::DISSOCIATE_ACTION_MODAL, fn(): DissociateAction => DissociateAction::make(), 'x-mark'],
    'the dissociate bulk action' => [ActionsIconAlias::DISSOCIATE_ACTION_MODAL, fn(): DissociateBulkAction => DissociateBulkAction::make(), 'x-mark'],
    'a confirmation' => [ActionsIconAlias::MODAL_CONFIRMATION, fn(): Action => Action::make('archive')->requiresConfirmation(), 'exclamation-triangle'],
]);

it('keeps an icon an action is given over the alias', function (): void {
    $this::getContainer()->get(IconManager::class)->register([ActionsIconAlias::EDIT_ACTION => 'support:heart']);

    $table = Table::make(new class implements InteractsWithTable {
        use HasTable;
    });

    expect($this->renderViewComponent(EditAction::make()->icon('support:star')->table($table)))->toContainElement(SupportSelectors::BUTTON . ' svg', 'Star');
});

it("draws an action's shipped icon on a panel page, the application's alias in its place, and the panel's own over both", function (): void {
    $look = function (string $panel): array {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        return $this->visit("/{$panel}/action-icons-page", client: $client)->filter(PanelsSelectors::HEADER_ACTIONS . ' ' . SupportSelectors::DROPDOWN_ITEM . ' ' . SupportSelectors::ICON)->each(fn(Crawler $icon): string => $icon->text());
    };

    expect($look('action-icons'))->toBe(['pencil-square-20-solid', 'trash-20-solid'])
        ->and($look('action-icons-rebranded'))->toBe(['Star, medium', 'Star, large']);

    $this::bootKernel(['environment' => 'registered_icons']);

    expect($look('action-icons'))->toBe(['Heart', 'Star'])
        ->and($look('action-icons-rebranded'))->toBe(['Star, medium', 'Star, large']);
});
