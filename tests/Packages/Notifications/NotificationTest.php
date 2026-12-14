<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Notifications\Delivery\SessionNotifications;
use Sylament\Notifications\Notification;
use Sylament\Support\Colors\Color;
use Sylament\Support\Enums\IconSize;
use Sylament\Support\Icons\IconManager;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Notifications\DecoratedNotification;
use Sylament\Tests\Fixtures\Notifications\Selectors;
use Sylament\Tests\Fixtures\Notifications\TitledNotification;
use Sylament\Tests\Fixtures\Support\Icons\SizedIcon;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('delivers a sent toast with everything it was configured with', function (): void {
    $this->startSessionRequest();

    Notification::make()
        ->title('Publishing failed')
        ->body('The feed is offline.')
        ->danger()
        ->color(Color::Rose)
        ->icon('notifications:bell')
        ->iconColor('info')
        ->seconds(2)
        ->actions([Action::make('retry')->url('/feeds/1')])
        ->send();

    $stack = $this->renderTwigComponent('SylamentNotifications:Notifications')->crawler();
    $toast = $stack->filter(Selectors::TOAST);

    expect($stack)
        ->toContainElement(Selectors::TITLE, 'Publishing failed')
        ->toContainElement(Selectors::BODY, 'The feed is offline.')
        ->toContainElement(Selectors::ICON . SupportSelectors::color('info'), 'Bell')
        ->toContainElement(Selectors::ACTIONS . ' a[href="/feeds/1"]', 'Retry')
        ->and($toast->attr('role'))->toBe('alert')
        ->and($toast->attr('style'))->toContain('--sy-color-500: ' . Color::Rose[500])
        ->and($toast->attr(Selectors::DURATION))->toBe('2000');
});

it('marks a delivered link that closes, in the same tab or a new one, so its click closes the toast', function (): void {
    $this->startSessionRequest();

    Notification::make()->title('Saved')->actions([
        Action::make('view')->label('View')->url('/view')->close(),
        Action::make('open')->label('Open')->url('/open')->openUrlInNewTab()->close(),
        Action::make('later')->label('Later')->url('/later'),
    ])->send();

    $stack = $this->renderTwigComponent('SylamentNotifications:Notifications')->crawler();

    expect($stack)
        ->toContainElement(Selectors::ACTIONS . ' a[href="/view"]' . ActionsSelectors::CLOSE_MARKER)
        ->toContainElement(Selectors::ACTIONS . ' a[href="/open"][target="_blank"]' . ActionsSelectors::CLOSE_MARKER)
        ->not->toContainElement(Selectors::ACTIONS . ' a[href="/later"]' . ActionsSelectors::CLOSE_MARKER);
});

it('delivers only the visible actions and groups of a sent toast', function (): void {
    $this->startSessionRequest();

    Notification::make()->title('Saved')->actions([
        Action::make('secret')->label('Secret')->url('/secret')->hidden(),
        Action::make('view')->label('View')->url('/view'),
        ActionGroup::make([Action::make('hush')->label('Hush')->url('/hush')->hidden()])->label('Empty'),
        ActionGroup::make([
            Action::make('share')->label('Share')->url('/share'),
            Action::make('muted')->label('Muted')->url('/muted')->hidden(),
        ])->label('More'),
    ])->send();

    $stack = $this->renderTwigComponent('SylamentNotifications:Notifications')->crawler();

    expect($stack)
        ->toContainButtons(Selectors::ACTIONS . ' ' . SupportSelectors::SMALL_LINK, ['View', 'More'])
        ->toContainButtons(Selectors::ACTIONS . ' ' . SupportSelectors::DROPDOWN_ITEM, ['Share'])
        ->toContainElement(Selectors::ACTIONS . ' a[href="/share"]', 'Share')
        ->not->toContainElement('a[href="/secret"]')
        ->not->toContainElement('a[href="/hush"]')
        ->not->toContainElement('a[href="/muted"]');
});

it("stops a toast's time while the pointer is over it", function (): void {
    $toast = $this->renderViewComponent(Notification::make()->title('Saved'));

    expect($toast)
        ->toContainElement(Selectors::TOAST_PAUSING_ON_HOVER)
        ->toContainElement(Selectors::TOAST_RESUMING_ON_LEAVE);
});

it('drops a flashed value it cannot type and delivers the rest of the toast', function (): void {
    $this->notificationsBag($this->startSessionRequest())->add(SessionNotifications::KEY, [
        'title' => ['Saved'],
        'body' => 'All changes are live.',
        'color' => array_replace(Color::Rose, [500 => 7]),
        'duration' => 1.5,
        'actions' => ['retry', ['name' => 'view', 'url' => '/articles/1']],
    ]);

    $stack = $this->renderTwigComponent('SylamentNotifications:Notifications')->crawler();

    expect($stack)
        ->not->toContainElement(Selectors::TITLE)
        ->toContainElement(Selectors::BODY, 'All changes are live.')
        ->toContainElement(Selectors::TOAST . SupportSelectors::GRAY)
        ->toContainElement(Selectors::ACTIONS . ' a[href="/articles/1"]', 'View')
        ->and($stack->filter(Selectors::TOAST)->attr(Selectors::DURATION))->toBe('6000');
});

it("draws a scalable icon at the icon size, and a sent toast's at the sent size", function (): void {
    $this->startSessionRequest();
    $notification = Notification::make()->title('Saved')->icon(SizedIcon::Star)->iconSize(IconSize::Large);

    expect($this->renderViewComponent($notification))->toContainElement(Selectors::ICON, 'Star, large');

    $notification->send();

    expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())->toContainElement(Selectors::ICON, 'Star, large');
});

describe('fromArray()', function (): void {
    it('rebuilds a sent subclass as a plain notification that keeps what its payload carries', function (): void {
        $this->startSessionRequest();
        $titled = new TitledNotification();
        $titled->setSessionNotifications($this::getContainer()->get(SessionNotifications::class));
        $titled->id('titled');
        $titled->configure();

        $rebuilt = Notification::fromArray($titled->toArray());
        $titled->send();

        expect($rebuilt::class)->toBe(Notification::class)
            ->and($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
            ->toContainElement(Selectors::TITLE, 'From setUp')
            ->toContainElement(Selectors::TOAST . SupportSelectors::color('danger'));
    });

    it('lets a sent value beat a global one for a key the payload carries', function (): void {
        $this->startSessionRequest();
        Notification::configureUsing(static fn(Notification $notification): Notification => $notification->title('Global')->color('danger'));

        Notification::make()->title('Sent')->color('primary')->send();

        expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
            ->toContainElement(Selectors::TITLE, 'Sent')
            ->toContainElement(Selectors::TOAST . SupportSelectors::color('primary'));
    });

    it('rebuilds a decorated notification as the decorator', function (): void {
        $this::bootKernel(['environment' => 'decorated_components']);

        expect(Notification::fromArray(['id' => 'sent', 'title' => 'Saved']))->toBeInstanceOf(DecoratedNotification::class);
    });
});

describe('template()', function (): void {
    $custom = '@Fixtures/notifications/CustomToast.html.twig';

    it('renders the shipped toast for a sent template its class does not list', function () use ($custom): void {
        $this->startSessionRequest();

        Notification::make()->title('Saved')->template($custom)->send();

        expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
            ->not->toContainElement('.fixture-custom-toast')
            ->toContainElement(Selectors::TITLE, 'Saved');
    });

    it('renders a sent template its class lists, with the template data it was sent with', function () use ($custom): void {
        $this->startSessionRequest();
        Notification::configureUsing(static fn(Notification $notification): Notification => $notification->safeTemplates($custom));

        Notification::make()->title('Saved')->template($custom, ['shade' => 'teal'])->send();

        expect($this->renderTwigComponent('SylamentNotifications:Notifications')->crawler())
            ->toContainElement('.fixture-custom-toast', 'Saved teal');
    });

    it('drops a stored template data key that would shadow what the template reads', function () use ($custom): void {
        $this->startSessionRequest();
        Notification::configureUsing(static fn(Notification $notification): Notification => $notification->safeTemplates($custom));

        $notification = Notification::fromArray([
            'id' => 'stored',
            'title' => 'Saved',
            'template' => $custom,
            'templateData' => ['component' => 'stolen', 'shade' => 'teal'],
        ]);

        expect($this->renderViewComponent($notification))->toContainElement('.fixture-custom-toast', 'Saved teal');
    });
});

it('refuses to send from an instance the container did not build', function (): void {
    expect(fn(): Notification => new Notification()->title('Saved')->send())
        ->toThrow(LogicException::class, 'Notification::send() needs the container-built instance');
});

it('refuses to send a link that asks for a confirmation it can never show', function (): void {
    expect(fn(): Notification => Notification::make()->actions([Action::make('view')->url('/orders')->requiresConfirmation()])->send())
        ->toThrow(LogicException::class, 'The action [view] has a url(), so its requiresConfirmation() never shows');
});

it('interrupts with a danger toast and leaves any other to the polite stack', function (): void {
    expect($this->renderViewComponent(Notification::make()->title('Failed')->danger())->filter(Selectors::TOAST)->attr('role'))->toBe('alert')
        ->and($this->renderViewComponent(Notification::make()->title('Saved')->success())->filter(Selectors::TOAST)->attr('role'))->toBeNull();
});

it('strips unsafe markup and every attribute from the title and body', function (): void {
    $toast = $this->renderViewComponent(Notification::make()
        ->title('Saved <b>fine</b><script>alert(1)</script>')
        ->body('<span class="badge" onclick="steal()">Live</span>'));

    expect($toast)
        ->toContainElement(Selectors::TITLE . ' b', 'fine')
        ->toContainElement(Selectors::BODY . ' span', 'Live')
        ->not->toContainElement('script')
        ->not->toContainElement(Selectors::BODY . ' span[class]');
});

it('shows its icon over the status icon, whatever the status alias names', function (): void {
    $this::getContainer()->get(IconManager::class)->register(['notification.success' => 'notifications:bell-lg']);

    expect($this->renderViewComponent(Notification::make()->title('Saved')->success()->icon('notifications:bell')))
        ->toContainElement(Selectors::ICON, 'Bell');
});

it('paints its icon in the icon colour over the status colour, and gray without either', function (): void {
    expect($this->renderViewComponent(Notification::make()->title('Saved')->success()->iconColor('info')))
        ->toContainElement(Selectors::ICON . SupportSelectors::color('info'))
        ->and($this->renderViewComponent(Notification::make()->title('Saved')->icon('notifications:bell')))
        ->toContainElement(Selectors::ICON . SupportSelectors::GRAY);
});

it('tints the toast in its colour, and leaves it gray without one', function (): void {
    expect($this->renderViewComponent(Notification::make()->title('Saved')->color('primary')))
        ->toContainElement(Selectors::TOAST . SupportSelectors::color('primary'))
        ->and($this->renderViewComponent(Notification::make()->title('Saved')))
        ->toContainElement(Selectors::TOAST . SupportSelectors::GRAY);
});

it('closes from a medium button named "Close notification" that shows the mini x-mark', function (): void {
    $toast = $this->renderViewComponent(Notification::make()->title('Saved'));

    expect($toast)
        ->toContainElement(Selectors::CLOSING_BUTTON . SupportSelectors::MEDIUM)
        ->toContainElement(Selectors::CLOSE_BUTTON . ' svg', 'x-mark-20-solid');
});

it("renders an application's override of its title after the shipped title, and neither without a title", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    expect($this->renderViewComponent(Notification::make()->title('Saved')))
        ->toContainElement(Selectors::TITLE, 'Saved')
        ->toContainElement(Selectors::TOAST . ' [data-fixture-override="notification_title"]')
        ->and($this->renderViewComponent(Notification::make()->body('Your order shipped.')))
        ->toContainElement(Selectors::BODY, 'Your order shipped.')
        ->not->toContainElement('[data-fixture-override="notification_title"]');
});
