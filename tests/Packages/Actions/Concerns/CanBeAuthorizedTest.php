<?php

declare(strict_types=1);

use Sylament\Actions\Testing\TestAction;
use Sylament\Tests\Fixtures\Actions\Authorization\AuthorizationHost;
use Sylament\Tests\Fixtures\Actions\Authorization\ClosedDeskHost;
use Sylament\Tests\Fixtures\Actions\Authorization\PublishVoter;
use Sylament\Tests\Fixtures\Actions\Selectors;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Authorization\IndividuallyAuthorizingProductTable;
use Twig\Error\RuntimeError;

beforeEach(function (): void {
    $this->seed(new Article('Draft'));

    $this->admin = new User('ada@example.com', ['ROLE_ADMIN']);
    $this->user = new User('bob@example.com');
});

it('grants an ability the voter grants on the record', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publish']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish'])
        ->and($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publish']])->actingAs($this->user)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, []);
});

it('denies an ability no voter supports', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publish', 'archive']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish']);
});

it('asks the record class when the action has no record', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['draft']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Draft'])
        ->and($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['draft']])->actingAs($this->user)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, []);
});

it('asks the explicit arguments in place of the record', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishListed', 'publishArticles']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish articles']);
});

it('grants any of several abilities', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishOrArchive', 'publishAndArchive']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish or archive'])
        ->and($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishOrArchive']])->actingAs($this->user)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, []);
});

it('asks the voters about an ability that is an object, as an expression is', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishByCheck']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish by check'])
        ->and($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishByCheck']])->actingAs($this->user)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, []);
});

it("reads the checker's answer when the checker fills no decision", function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishByOwnChecker']])->actingAs($this->user)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish by own checker']);
});

it('refuses a closure answer that is no decision', function (string $answer): void {
    expect(fn() => $this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['answer'], 'answer' => $answer])->actingAs($this->admin)->refresh())
        ->toThrow(static function (RuntimeError $error): void {
            expect($error->getPrevious())->toBeInstanceOf(LogicException::class)
                ->and($error->getPrevious()?->getMessage())->toContain('The authorization of the action [answer] answered a [')->toContain('which is no decision');
        });
})->with(['an int', 'a Vote', 'an undecided AccessDecision']);

it('reads a null closure answer as denied', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['answer', 'publish'], 'answer' => 'null'])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish']);
});

it('hides an unauthorized action with neither a tooltip nor a notification', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publish', 'publishWithTooltip', 'publishWithNotification']])->actingAs($this->user)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish with tooltip', 'Publish with notification']);
});

it('disables an unauthorized action with a tooltip showing its message', function (): void {
    $refused = $this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishWithTooltip']])->actingAs($this->user)->refresh()->render()->crawler();
    $granted = $this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishWithTooltip']])->actingAs($this->admin)->refresh()->render()->crawler();

    expect($refused)->toContainElement('button[disabled][title="' . AuthorizationHost::MESSAGE . '"]' . Selectors::TRIGGER . SupportSelectors::DISABLED, 'Publish with tooltip')
        ->and($granted)->toContainElement(Selectors::trigger('publishWithTooltip') . ':not([disabled]):not([title])', 'Publish with tooltip');
});

it('keeps an unauthorized action with a notification enabled', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishWithNotification']])->actingAs($this->user)->refresh()->render()->crawler())
        ->toContainElement(Selectors::trigger('publishWithNotification') . ':not([disabled]):not([title])', 'Publish with notification');
});

it('hides an unauthorized action whose tooltip has no message', function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishWithBareTooltip', 'publishWithTooltip']])->actingAs($this->user)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish with tooltip'])
        ->and($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishWithBareTooltip']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainButtons(Selectors::TRIGGER, ['Publish with bare tooltip']);
});

it("uses the authorization message over a DenyResponse's", function (): void {
    $render = $this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['lock', 'lockWithMessage']])->actingAs($this->admin)->refresh()->render()->crawler();

    expect($render)->toContainElement('[data-slot="lock"] button[disabled][title="Its editor has locked it."]', 'Lock')
        ->and($render)->toContainElement('[data-slot="lockWithMessage"] button[disabled][title="Ask its editor to unlock it."]', 'Lock with message');
});

it("evaluates a DenyResponse's message closure with the counts", function (): void {
    expect($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['lockByCount']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainElement('button[disabled][title="Its editor has locked 1 of 1."]' . Selectors::TRIGGER, 'Lock by count');
});

it("never shows a voter's reason", function (): void {
    $html = $this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishWithTooltip', 'publishWithNotification', 'openWithTooltip']])->actingAs($this->user)->refresh()->render()->toString();

    expect($html)->toContain(AuthorizationHost::MESSAGE)
        ->not->toContain(PublishVoter::REASON)
        ->not->toContain('Access Denied');
});

it('drops the URL of an unauthorized action with a tooltip or a notification', function (): void {
    $refused = $this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['openWithTooltip', 'openWithNotification']])->actingAs($this->user)->refresh()->render()->crawler();

    expect($refused->filter('a'))->toHaveCount(0)
        ->and($refused)->toContainElement('button[disabled]' . Selectors::TRIGGER, 'Open with tooltip')
        ->and($refused)->toContainElement(Selectors::trigger('openWithNotification') . ':not([disabled])', 'Open with notification')
        ->and($this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['openWithTooltip']])->actingAs($this->admin)->refresh()->render()->crawler())
        ->toContainElement('a[href="/articles/publish"]' . Selectors::TRIGGER, 'Open with tooltip');
});

it("falls back to the host's default authorization response", function (): void {
    $render = $this->createLiveComponent(ClosedDeskHost::class, ['actionNames' => ['open', 'peek', 'openAnyway']])->actingAs($this->admin)->refresh()->render()->crawler();

    expect($render)->toContainButtons(Selectors::TRIGGER, ['Open', 'Open anyway'])
        ->and($render)->toContainElement('[data-slot="open"] button[disabled][title="' . ClosedDeskHost::MESSAGE . '"]', 'Open')
        ->and($render)->toContainElement(Selectors::trigger('openAnyway') . ':not([disabled]):not([title])', 'Open anyway');
});

it('throws for a string ability without a checker', function (): void {
    expect(fn() => $this->createLiveComponent(AuthorizationHost::class, ['actionNames' => ['publishUnchecked']])->actingAs($this->admin)->refresh())
        ->toThrow(static function (RuntimeError $error): void {
            expect($error->getPrevious())->toBeInstanceOf(LogicException::class)
                ->and($error->getPrevious()?->getMessage())->toContain('The action [publishUnchecked] authorizes the ability [publish]')->toContain('symfony/security-bundle');
        });
});

describe('per-record authorization', function (): void {
    it("falls back to the host's default resolver for each record", function (): void {
        $this->seed($lamp = new Product('Lamp'), $heirloom = new Product('Heirloom'));

        $this->createLiveComponent(IndividuallyAuthorizingProductTable::class)
            ->actingAs($this->user)
            ->selectTableRecords([$lamp, $heirloom])
            ->callAction(TestAction::make('byHost')->table()->bulk());

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['byHost was handed Lamp']);
    });

    it("throws with neither a resolver of its own nor its host's", function (): void {
        $this->seed($lamp = new Product('Lamp'));

        expect(fn(): mixed => $this->createLiveComponent(IndividuallyAuthorizingProductTable::class)
            ->actingAs($this->user)
            ->selectTableRecords([$lamp])
            ->callAction(TestAction::make('unresolved')->table()->bulk()))
            ->toThrow(LogicException::class, 'No function was passed to [authorizeIndividualRecords()].')
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('refuses a per-record answer that is no decision', function (): void {
        $this->seed($lamp = new Product('Lamp'));

        expect(fn(): mixed => $this->createLiveComponent(IndividuallyAuthorizingProductTable::class)
            ->actingAs($this->user)
            ->selectTableRecords([$lamp])
            ->callAction(TestAction::make('undecided')->table()->bulk()))
            ->toThrow(LogicException::class, 'The authorization of a record of the action [undecided] answered a [int], which is no decision')
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });
});
