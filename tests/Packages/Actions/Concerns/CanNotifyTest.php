<?php

declare(strict_types=1);

use Sylament\Actions\Testing\Testable;
use Sylament\Actions\Testing\TestAction;
use Sylament\Notifications\Notification;
use Sylament\Tests\Fixtures\Actions\Authorization\GuardedStackHost;
use Sylament\Tests\Fixtures\Actions\Authorization\PublishVoter;
use Sylament\Tests\Fixtures\Actions\Authorization\RateLimitedHost;
use Sylament\Tests\Fixtures\Actions\BulkBody\BodyReportingProductTable;
use Sylament\Tests\Fixtures\Actions\ToolbarHost;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Notifications\NotificationOverrideHost;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\SelectionReadingProductTable;

it('toasts its success title when the action succeeds', function (): void {
    $this->createLiveComponent(ToolbarHost::class)
        ->callAction('archive')
        ->assertNotified(Notification::make()->success()->title('Archived'));
});

it('toasts its success title translated when the title is a message', function (): void {
    $this->createLiveComponent(ToolbarHost::class)
        ->callAction('archiveTranslated')
        ->assertNotified(Notification::make()->success()->title('Archived (translated)'));
});

it('toasts a persistent danger notification with its failure title when the action fails', function (): void {
    $this->createLiveComponent(ToolbarHost::class)
        ->callAction('restore')
        ->assertNotified(Notification::make()->danger()->persistent()->title('Could not restore'));
});

describe('success notification', function (): void {
    it('toasts the notification it is given in place of the one it builds, or what its closure makes of the built one', function (string $action, Closure $notification): void {
        $this->createLiveComponent(NotificationOverrideHost::class)
            ->callAction($action)
            ->assertNotified($notification());
    })->with([
        'a notification' => ['replaced', static fn(): Notification => Notification::make()->info()->title('Filed')],
        'a closure re-titling it' => ['retitled', static fn(): Notification => Notification::make()->success()->title('Saved twice')->body('Both copies')],
        'a closure answering none' => ['kept', static fn(): Notification => Notification::make()->success()->title('Saved')],
        'a closure titling an untitled one' => ['titled', static fn(): Notification => Notification::make()->success()->title('Saved at last')],
    ]);

    it('toasts nothing when it has no title, its notification is switched off, or its closure takes the title away', function (string $action): void {
        $this->createLiveComponent(NotificationOverrideHost::class)
            ->callAction($action)
            ->assertNotNotified();
    })->with([
        'no title' => ['untitled'],
        'switched off' => ['silenced'],
        'its title taken away' => ['untitledByClosure'],
    ]);
});

describe('failure notification', function (): void {
    it('toasts the failure notification it is given in place of the one it builds, or what its closure makes of the built one', function (string $action, Closure $notification): void {
        $this->createLiveComponent(NotificationOverrideHost::class)
            ->callAction($action)
            ->assertNotified($notification());
    })->with([
        'a notification' => ['failureReplaced', static fn(): Notification => Notification::make()->warning()->title('Filed for later')],
        'a closure re-titling it' => ['failureRetitled', static fn(): Notification => Notification::make()->danger()->title('Not saved twice')->persistent()->body('Neither copy')],
        'a closure answering none' => ['failureKept', static fn(): Notification => Notification::make()->danger()->title('Not saved')->persistent()],
    ]);

    it('toasts no failure notification when it has no title or its notification is switched off', function (string $action): void {
        $this->createLiveComponent(NotificationOverrideHost::class)
            ->callAction($action)
            ->assertNotNotified();
    })->with([
        'no title' => ['failureUntitled'],
        'switched off' => ['failureSilenced'],
    ]);

    it('titles a bulk failure and its notification from the counts of the selected records, warning when some succeeded', function (string $action, Closure $notification): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));

        $this->createLiveComponent(SelectionReadingProductTable::class)
            ->selectTableRecords([$lamp, $vase, $rug])
            ->callAction(TestAction::make($action)->table()->bulk())
            ->assertNotified($notification());
    })->with([
        'some succeeded' => ['succeedOne', static fn(): Notification => Notification::make()->warning()->title('1 of 3 done')->persistent()->body('1 done and 2 not, of 3')],
        'none succeeded' => ['failAll', static fn(): Notification => Notification::make()->danger()->title('0 of 3 done')->persistent()->body('0 done and 3 not, of 3, every one failed')],
    ]);

    it('toasts danger for a failure that reports a successful count without reading selected records', function (): void {
        $this->createLiveComponent(NotificationOverrideHost::class)
            ->callAction('partlyFailed')
            ->assertNotified(Notification::make()->danger()->title('Partly saved')->persistent());
    });
});

describe('unauthorized notification', function (): void {
    beforeEach(function (): void {
        $this->admin = new User('ada@example.com', ['ROLE_ADMIN']);
        $this->user = new User('bob@example.com');
        $this->mountedNames = static fn(Testable $tester): array => array_column(json_decode((string) $tester->render()->crawler()->filter('[data-live-props-value]')->first()->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR)['mountedActions'], 'name');
    });

    it('sends the unauthorized notification instead of mounting', function (): void {
        $refused = $this->createLiveComponent(GuardedStackHost::class)->actingAs($this->user)->call('mountAction', ['name' => 'publishLater']);

        $refused->assertNotified(Notification::make()->danger()->title(GuardedStackHost::MESSAGE)->persistent());

        expect(($this->mountedNames)($refused))->toBe([])
            ->and($refused->render()->toString())->not->toContain(PublishVoter::REASON);

        $granted = $this->createLiveComponent(GuardedStackHost::class)->actingAs($this->admin)->call('mountAction', ['name' => 'publishLater']);

        $granted->assertNotNotified();

        expect(($this->mountedNames)($granted))->toBe(['publishLater']);
    });

    it('titles and builds the unauthorized notification as its overrides answer, and sends none once it is switched off', function (): void {
        $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($this->user)
            ->call('mountAction', ['name' => 'publishLaterRetitled'])
            ->assertNotified(Notification::make()->danger()->title('Refused as embargoed')->persistent()->body('Ask an editor.'));

        $silenced = $this->createLiveComponent(GuardedStackHost::class)->actingAs($this->user)->call('mountAction', ['name' => 'publishLaterSilenced']);

        $silenced->assertNotNotified();

        expect(($this->mountedNames)($silenced))->toBe([]);
    });
});

describe('rate-limited notification', function (): void {
    it('titles and builds the rate-limited notification as its overrides answer, and sends none once it is switched off', function (): void {
        $this->createLiveComponent(RateLimitedHost::class)
            ->call('mountAction', ['name' => 'exportRetitled'])
            ->call('mountAction', ['name' => 'exportRetitled'])
            ->assertNotified(Notification::make()->danger()->title('Limited to 1 a minute')->body('Try the export later.'));

        $this->createLiveComponent(RateLimitedHost::class)
            ->call('mountAction', ['name' => 'exportSilenced'])
            ->call('mountAction', ['name' => 'exportSilenced'])
            ->assertNotNotified();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });
});

describe('failure body', function (): void {
    it('escapes a reported message and keeps a rendered template as markup', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));

        $this->createLiveComponent(BodyReportingProductTable::class)
            ->selectTableRecords([$lamp, $vase, $rug])
            ->callAction(TestAction::make('escaped')->table()->bulk())
            ->assertNotified(Notification::make()->warning()->title('Not all done')->persistent()->body("<p>&lt;b&gt;bold&lt;/b&gt; &amp; &quot;quoted&quot;</p><p><span>VAT for Lamp</span>\n</p>"));
    });

    it('uses a custom failure body over the message list', function (string $action, string $body): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));

        $this->createLiveComponent(BodyReportingProductTable::class)
            ->selectTableRecords([$lamp, $vase, $rug])
            ->callAction(TestAction::make($action)->table()->bulk())
            ->assertNotified(Notification::make()->warning()->title('Not all done')->persistent()->body($body));
    })->with([
        'a text, escaped' => ['custom', '2 failed, 1 with a message &amp; a reason'],
        'a rendered template, kept' => ['customMarkup', "<span>VAT for Rug</span>\n"],
    ]);

    it('hands a failure title the five message injections', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'), $mat = new Product('Mat'));

        $this->createLiveComponent(BodyReportingProductTable::class)
            ->selectTableRecords([$lamp, $vase, $rug, $mat])
            ->callAction(TestAction::make('injected')->table()->bulk())
            ->assertNotified(Notification::make()->danger()->title('auth [No delete] + 1, processing [1 out of stock] + 1, all [No delete|1 out of stock]')->persistent()->body('<p>No delete</p><p>1 out of stock</p>'));
    });

    it('shows the missing authorization message for counted denials', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $rug = new Product('Rug'));

        $this->createLiveComponent(BodyReportingProductTable::class)
            ->selectTableRecords([$lamp, $vase, $rug])
            ->callAction(TestAction::make('denied')->table()->bulk())
            ->assertNotified(Notification::make()->warning()->title('Not all done')->persistent()->body('<p>You may &lt;b&gt;not&lt;/b&gt; delete 1 &amp; more.</p><p>You may &lt;i&gt;not&lt;/i&gt; touch 1 of 3 &amp; co.</p>'));
    });
});
