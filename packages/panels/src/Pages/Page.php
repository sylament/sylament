<?php

declare(strict_types=1);

namespace Sylament\Panels\Pages;

use BackedEnum;
use Closure;
use LogicException;
use ReflectionClass;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Panels\Concerns\BelongsToPanel;
use Sylament\Panels\Concerns\RefusesUndeclaredStatics;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Concerns\CanAuthorizeAccess;
use Sylament\Panels\Pages\Concerns\HasSubNavigation;
use Sylament\Panels\Pages\Concerns\InteractsWithFormActions;
use Sylament\Panels\Pages\Concerns\InteractsWithHeaderActions;
use Sylament\Panels\Panel;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\HasRenderHookScopes;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Support\Concerns\HasTranslator;
use Sylament\Support\Enums\Width;
use Sylament\Support\Exceptions\Halt;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Twig\Markup;
use UnitEnum;

use function Symfony\Component\String\u;

abstract class Page implements HasRenderHookScopes, InteractsWithActions, InteractsWithSchemas
{
    use BelongsToPanel {
        BelongsToPanel::hydratePanelId as protected hydrateBelongingPanelId;
    }
    use CanAuthorizeAccess;
    use DefaultActionTrait;
    /*
     * The alias stays ungrouped with the trait it renames: Rector splits a
     * grouped `use` and drops the adaptation block with it.
     */
    use HasActions {
        getAction as private getCachedOrDeclaredAction;
    }
    use HasSchemas;
    use HasSubNavigation;
    use HasTranslator;
    use InteractsWithFormActions;
    use InteractsWithHeaderActions;
    use RefusesUndeclaredStatics;

    /**
     * The Twig component the controller wraps this page's document in. A page
     * names its own by redeclaring the static; the constant is what a subclass
     * points that static at.
     */
    public const string LAYOUT = 'SylamentPanels:Layout';

    protected static string $layout = self::LAYOUT;

    protected static ?string $title = null;

    protected static ?string $slug = null;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|BackedEnum|null $activeNavigationIcon = null;

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = null;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $navigationParentItem = null;

    protected static string|Markup|null $navigationBadgeTooltip = null;

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isDiscovered = true;

    protected string $template = '@SylamentPanels/partials/Page/index.html.twig';

    protected ?string $heading = null;

    protected ?string $subheading = null;

    protected Width|string|null $maxContentWidth = null;

    /**
     * @var class-string<self>|null
     */
    private ?string $registeredClass = null;

    /**
     * @internal `PageComponentPass` calls it on a page decorator, with the class it decorates
     *
     * @param class-string<self> $class
     */
    public function setRegisteredClass(string $class): void
    {
        $this->registeredClass = $class;
    }

    /**
     * The access check reads the panel this restores and boots, so it waits for this too.
     *
     * @internal
     */
    public function hydratePanelId(?string $panelId): ?string
    {
        $panelId = $this->hydrateBelongingPanelId($panelId);
        $this->authorizeAccessOnceHydrated('panelId');

        return $panelId;
    }

    public function getPanel(): Panel
    {
        return $this->currentPanel?->get()
            ?? $this->panels?->getDefault()
            ?? throw new LogicException(sprintf('The page [%s] was built outside the container, so it can name no panel; register it as an autowired service.', static::class));
    }

    public function getLayout(): string
    {
        return static::$layout;
    }

    /**
     * The variables this page hands its layout beyond the ones the controller
     * resolves for every page.
     *
     * @return array<string, mixed>
     */
    public function getLayoutData(): array
    {
        return [];
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return $this->maxContentWidth;
    }

    /**
     * The classes this page's root element carries beyond the shared ones — the
     * scoping hook a stylesheet targets one page through.
     *
     * @return list<string>
     */
    public function getPageClasses(): array
    {
        return [];
    }

    /**
     * @return array<string, scalar>
     */
    public function getExtraBodyAttributes(): array
    {
        return [];
    }

    /**
     * The attributes the document's `<html>` carries beside its `lang`, which a value here replaces.
     *
     * @return array<string, scalar>
     */
    public function getExtraHtmlAttributes(): array
    {
        return [];
    }

    /**
     * The class a panel or resource lists this page under: the one a decorator stands in for, else its own.
     *
     * @internal
     *
     * @return class-string<self>
     */
    protected function getRegisteredClass(): string
    {
        return $this->registeredClass ?? static::class;
    }

    /**
     * A decorated page answers its own class and the one it decorates, so a hook scoped to either renders.
     *
     * @return array<string>
     */
    public function getRenderHookScopes(): array
    {
        return array_values(array_unique([static::class, $this->getRegisteredClass()]));
    }

    /**
     * The discovery list is empty rather than the default `schema`, which would
     * demand a `schema()` method on every dehydrate; a page names what it
     * declares.
     *
     * @return array<string>
     */
    public function schemas(): array
    {
        return [];
    }

    /**
     * `content` is always hydrated, so a field's `afterStateUpdated()` hook in
     * `content()` runs and a refused validation of it outlives the request,
     * without the page listing it in `schemas()`.
     *
     * @internal
     *
     * @return array<string>
     */
    protected function getHydratedSchemaNames(): array
    {
        return array_values(array_unique([...$this->schemas(), 'content']));
    }

    public function content(Schema $schema): Schema
    {
        return $schema;
    }

    public function getDefaultTestingSchemaName(): ?string
    {
        return ($this->resolveSchemaByName('form') instanceof Schema) ? 'form' : 'content';
    }

    public function hasUnsavedDataChangesAlert(): bool
    {
        return false;
    }

    /**
     * The trait's own lookup first, then the two declared lists — a page's
     * header and form actions are built lazily, so an action reached by name
     * before either walk ran is what forces them.
     */
    public function getAction(string $name): ?Action
    {
        $action = $this->getCachedOrDeclaredAction($name);

        if ($action instanceof Action || ($this->cachedHeaderActions !== null && $this->cachedFormActions !== null)) {
            return $action;
        }

        $this->getCachedHeaderActions();
        $this->getCachedFormActions();

        return $this->getCachedOrDeclaredAction($name);
    }

    #[LiveListener('refresh-page')]
    public function refresh(): void {}

    public function getTitle(): string|Markup
    {
        return static::$title ?? static::getHumanizedClassBasename();
    }

    public function getHeading(): string|Markup|null
    {
        return $this->heading ?? $this->getTitle();
    }

    public function getSubheading(): string|Markup|null
    {
        return $this->subheading;
    }

    /**
     * A string key is the crumb's URL and renders as a link; an int key renders
     * as plain text.
     *
     * @return array<int|string, string|Markup|TranslatableInterface>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getTemplate(): string
    {
        return $this->template;
    }

    public static function getSlug(): string
    {
        return static::$slug ?? u(new ReflectionClass(static::class)->getShortName())->kebab()->toString();
    }

    public static function getRoutePath(): string
    {
        return '/' . static::getSlug();
    }

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('pages.' . str_replace('/', '.', static::getSlug()));
    }

    /**
     * Whether the page opens only to a user whose email address is verified, on a panel with `emailVerification()`.
     */
    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return $panel->isEmailVerificationRequired();
    }

    public static function getComponentName(): string
    {
        return str_replace('\\', ':', static::class);
    }

    public static function getNavigationLabel(): string|Markup|TranslatableInterface
    {
        return static::$navigationLabel ?? static::$title ?? static::getHumanizedClassBasename();
    }

    public static function getNavigationIcon(): string|BackedEnum|Markup|Closure|null
    {
        return static::$navigationIcon;
    }

    public static function getActiveNavigationIcon(): string|BackedEnum|Markup|Closure|null
    {
        return static::$activeNavigationIcon ?? static::getNavigationIcon();
    }

    public static function getNavigationSort(): ?int
    {
        return static::$navigationSort;
    }

    public static function getNavigationGroup(): string|UnitEnum|TranslatableInterface|null
    {
        return static::$navigationGroup;
    }

    public static function navigationGroup(string|UnitEnum|null $group): void
    {
        static::assertDeclaresStatic('navigationGroup', __FUNCTION__);

        static::$navigationGroup = $group;
    }

    public static function getNavigationParentItem(): ?string
    {
        return static::$navigationParentItem;
    }

    public static function navigationParentItem(?string $item): void
    {
        static::assertDeclaresStatic('navigationParentItem', __FUNCTION__);

        static::$navigationParentItem = $item;
    }

    public static function navigationIcon(string|BackedEnum $icon): void
    {
        static::assertDeclaresStatic('navigationIcon', __FUNCTION__);

        static::$navigationIcon = $icon;
    }

    public static function navigationLabel(?string $label): void
    {
        static::assertDeclaresStatic('navigationLabel', __FUNCTION__);

        static::$navigationLabel = $label;
    }

    public static function navigationSort(?int $sort): void
    {
        static::assertDeclaresStatic('navigationSort', __FUNCTION__);

        static::$navigationSort = $sort;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::$shouldRegisterNavigation;
    }

    public static function isDiscovered(): bool
    {
        return static::$isDiscovered;
    }

    public static function getNavigationBadge(): string|TranslatableInterface|null
    {
        return null;
    }

    public static function getNavigationBadgeTooltip(): string|Markup|TranslatableInterface|null
    {
        return static::$navigationBadgeTooltip;
    }

    /**
     * @return string|array<int|string, string>|null
     */
    public static function getNavigationBadgeColor(): string|array|null
    {
        return null;
    }

    /**
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(Panel $panel): array
    {
        $routeName = static::getRouteName($panel);

        return [
            NavigationItem::make(static::getNavigationLabel())
                ->key(static::class)
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationParentItem())
                ->icon(static::getNavigationIcon())
                ->activeIcon(static::getActiveNavigationIcon())
                ->sort(static::getNavigationSort())
                ->badge(static::getNavigationBadge(), color: static::getNavigationBadgeColor())
                ->badgeTooltip(static::getNavigationBadgeTooltip())
                ->url(fn(UrlGeneratorInterface $urlGenerator): string => $urlGenerator->generate($routeName))
                ->activeWhen(fn(RequestStack $requestStack): bool => $requestStack->getCurrentRequest()?->attributes->get('_route') === $routeName),
        ];
    }

    /**
     * @internal
     */
    protected static function getHumanizedClassBasename(): string
    {
        return u(new ReflectionClass(static::class)->getShortName())->kebab()->replace('-', ' ')->title(allWords: true)->toString();
    }

    /**
     * Filament's convention hook: `beforeSave`, `afterCreate`, … run when the
     * page declares a method of that name, and are silent otherwise.
     */
    protected function callHook(string $hook): void
    {
        if (! method_exists($this, $hook)) {
            return;
        }

        $this->{$hook}();
    }

    protected function halt(bool $shouldRollbackDatabaseTransaction = false): void
    {
        throw new Halt()->rollBackDatabaseTransaction($shouldRollbackDatabaseTransaction);
    }
}
