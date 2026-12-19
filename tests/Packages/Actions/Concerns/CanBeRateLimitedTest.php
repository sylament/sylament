<?php

declare(strict_types=1);

use Sylament\Actions\Testing\Testable;
use Sylament\Actions\Testing\TestAction;
use Sylament\Notifications\Notification;
use Sylament\Tests\Fixtures\Actions\Authorization\BuilderlessRateLimitedHost;
use Sylament\Tests\Fixtures\Actions\Authorization\RateLimitedHost;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Entity\Invoice;
use Sylament\Tests\Fixtures\Entity\InvoiceLine;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Entity\TariffBand;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\RateLimitedLineTable;

beforeEach(function (): void {
    $this->hooks = fn(): array => $this::getContainer()->get(HookLog::class)->hooks;
    $this->mountedNames = static fn(Testable $tester): array => array_column(json_decode((string) $tester->render()->crawler()->filter('[data-live-props-value]')->first()->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR)['mountedActions'], 'name');
});

it('refuses the call past its limit with the rate-limited notification', function (): void {
    $tester = $this->createLiveComponent(RateLimitedHost::class);

    foreach ([1, 2] as $call) {
        $tester->call('mountAction', ['name' => 'export'])->assertNotNotified();

        expect(($this->hooks)())->toBe(['export']);
    }

    $tester->call('mountAction', ['name' => 'export']);

    expect($hooks = ($this->hooks)())->toHaveCount(1);

    [$seconds, $minutes] = sscanf($hooks[0], 'throttled for %d seconds, %d minutes');

    expect($seconds)->toBeGreaterThan(0)->toBeLessThanOrEqual(61)
        ->and($minutes)->toBe($seconds > 60 ? 2 : 1);

    $tester->assertNotified(Notification::make()->danger()->title('Too many attempts')->body(sprintf('Please try again in %d seconds.', $seconds)));
});

it("keeps a refused action's modal open", function (): void {
    $tester = $this->createLiveComponent(RateLimitedHost::class)->call('mountAction', ['name' => 'exportReport'])->call('callMountedAction');

    expect(($this->hooks)())->toBe(['exportReport'])
        ->and(($this->mountedNames)($tester))->toBe([]);

    $tester->call('mountAction', ['name' => 'exportReport'])->call('callMountedAction');

    $tester->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([])
        ->and(($this->mountedNames)($tester))->toBe(['exportReport']);
});

it('limits a row action per record', function (string $class, object $first, object $second): void {
    $this->seed($first, $second);

    $tester = $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class]);

    foreach (['first' => $first, 'second' => $second] as $note => $line) {
        $tester->mountAction(TestAction::make('export')->table($line))->assertNotNotified();

        expect(($this->hooks)())->toBe(["export: {$note}"]);
    }

    $tester->mountAction(TestAction::make('export')->table($first))->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);
})->with([
    'scalar fields' => fn(): array => [OrderLine::class, new OrderLine(order: 7, line: 1, note: 'first'), new OrderLine(order: 7, line: 2, note: 'second')],
    'an association plus a scalar' => fn(): array => [InvoiceLine::class, new InvoiceLine($invoice = new Invoice(7), line: 1, note: 'first'), new InvoiceLine($invoice, line: 2, note: 'second')],
]);

it("keys a row action by the key its table mints for the row, whichever spelling of that key the client sends", function (): void {
    $this->seed(new TariffBand('1.50', 'z', 'first'));

    $tester = $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => TariffBand::class]);

    $tester->mountAction(TestAction::make('export')->table('1=2E5~z'))->assertNotNotified();

    expect(($this->hooks)())->toBe(['export: first']);

    $tester->mountAction(TestAction::make('export')->table('1=2E500~z'))->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);
});

it("limits a column's action per record", function (string $class, object $first, object $second): void {
    $this->seed($first, $second);

    $tester = $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class]);

    foreach (['first' => $first, 'second' => $second] as $note => $line) {
        $tester->mountAction(TestAction::make('flag')->table($line))->assertNotNotified();

        expect(($this->hooks)())->toBe(["flag: {$note}"]);
    }

    $tester->mountAction(TestAction::make('flag')->table($first))->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);
})->with([
    'scalar fields' => fn(): array => [OrderLine::class, new OrderLine(order: 7, line: 1, note: 'first'), new OrderLine(order: 7, line: 2, note: 'second')],
    'an association plus a scalar' => fn(): array => [InvoiceLine::class, new InvoiceLine($invoice = new Invoice(7), line: 1, note: 'first'), new InvoiceLine($invoice, line: 2, note: 'second')],
]);

it("limits an action nested in a row action's modal per record", function (string $class, object $first, object $second): void {
    $this->seed($first, $second);

    $ada = new User('ada@example.com');

    foreach (['first' => $first, 'second' => $second] as $note => $line) {
        $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class])->actingAs($ada)->mountAction([TestAction::make('review')->table($line), 'confirm'])->assertNotNotified();

        expect(($this->hooks)())->toBe(["confirm: {$note}"]);
    }

    $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class])->actingAs($ada)->mountAction([TestAction::make('review')->table($first), 'confirm'])->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);
})->with([
    'scalar fields' => fn(): array => [OrderLine::class, new OrderLine(order: 7, line: 1, note: 'first'), new OrderLine(order: 7, line: 2, note: 'second')],
    'an association plus a scalar' => fn(): array => [InvoiceLine::class, new InvoiceLine($invoice = new Invoice(7), line: 1, note: 'first'), new InvoiceLine($invoice, line: 2, note: 'second')],
]);

it("keys an action nested in a row action's modal by that row, whichever record its own record() reads off its arguments", function (string $class, object $first, object $second): void {
    $this->seed($first, $second);

    $ada = new User('ada@example.com');
    $recheck = function (object $row, object $line) use ($ada, $class): Testable {
        $tester = $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class])->actingAs($ada);

        return $tester->mountAction([TestAction::make('review')->table($row), TestAction::make('recheck')->arguments(['line' => $tester->component()->getTableRecordKey($line)])]);
    };

    $recheck($first, $first)->assertNotNotified();

    expect(($this->hooks)())->toBe(['recheck: first']);

    $recheck($first, $second)->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);

    $recheck($second, $first)->assertNotNotified();

    expect(($this->hooks)())->toBe(['recheck: first']);
})->with([
    'scalar fields' => fn(): array => [OrderLine::class, new OrderLine(order: 7, line: 1, note: 'first'), new OrderLine(order: 7, line: 2, note: 'second')],
    'one generated id' => fn(): array => [Article::class, new Article('first'), new Article('second')],
]);

it("keys an action two modals deep under a row action by that row, whichever record the modal between reads off its arguments", function (string $class, object $first, object $second): void {
    $this->seed($first, $second);

    $ada = new User('ada@example.com');
    $countersign = function (object $row, object $line) use ($ada, $class): Testable {
        $tester = $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class])->actingAs($ada);

        return $tester->mountAction([TestAction::make('review')->table($row), TestAction::make('inspect')->arguments(['line' => $tester->component()->getTableRecordKey($line)]), 'countersign']);
    };

    $countersign($first, $first)->assertNotNotified();

    expect(($this->hooks)())->toBe(['countersign: first']);

    $countersign($first, $second)->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);

    $countersign($second, $first)->assertNotNotified();

    expect(($this->hooks)())->toBe(['countersign: first']);
})->with([
    'scalar fields' => fn(): array => [OrderLine::class, new OrderLine(order: 7, line: 1, note: 'first'), new OrderLine(order: 7, line: 2, note: 'second')],
    'one generated id' => fn(): array => [Article::class, new Article('first'), new Article('second')],
]);

it("keys a table's header action by its name alone, whichever record its own record() reads off its arguments", function (string $class, object $first, object $second): void {
    $this->seed($first, $second);

    $tester = $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class]);
    $audit = static fn(object $line): TestAction => TestAction::make('audit')->table()->arguments(['line' => $tester->component()->getTableRecordKey($line)]);

    $tester->mountAction($audit($first))->assertNotNotified();

    expect(($this->hooks)())->toBe(['audit: first']);

    $tester->mountAction($audit($second))->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);
})->with([
    'scalar fields' => fn(): array => [OrderLine::class, new OrderLine(order: 7, line: 1, note: 'first'), new OrderLine(order: 7, line: 2, note: 'second')],
    'one generated id' => fn(): array => [Article::class, new Article('first'), new Article('second')],
]);

it("keys a toolbar action that shares a row action's name by its name alone, whichever record its own record() reads off its arguments", function (string $class, object $first, object $second): void {
    $this->seed($first, $second);

    $tester = $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class]);
    $stamp = static fn(object $line): TestAction => TestAction::make('stamp')->table()->arguments(['line' => $tester->component()->getTableRecordKey($line)]);

    $tester->mountAction($stamp($first))->assertNotNotified();

    expect(($this->hooks)())->toBe(['stamp: first']);

    $tester->mountAction($stamp($second))->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);
})->with([
    'scalar fields' => fn(): array => [OrderLine::class, new OrderLine(order: 7, line: 1, note: 'first'), new OrderLine(order: 7, line: 2, note: 'second')],
    'one generated id' => fn(): array => [Article::class, new Article('first'), new Article('second')],
]);

it('keys a grouped row action by the row it is mounted on, whichever record its own record() reads off its arguments', function (string $class, object $first, object $second): void {
    $this->seed($first, $second);

    $tester = $this->createLiveComponent(RateLimitedLineTable::class, ['lineClass' => $class]);
    $tally = static fn(object $row, object $line): TestAction => TestAction::make('tally')->table($row)->arguments(['line' => $tester->component()->getTableRecordKey($line)]);

    $tester->mountAction($tally($first, $first))->assertNotNotified();

    expect(($this->hooks)())->toBe(['tally: first']);

    $tester->mountAction($tally($first, $second))->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);

    $tester->mountAction($tally($second, $first))->assertNotNotified();

    expect(($this->hooks)())->toBe(['tally: first']);
})->with([
    'scalar fields' => fn(): array => [OrderLine::class, new OrderLine(order: 7, line: 1, note: 'first'), new OrderLine(order: 7, line: 2, note: 'second')],
    'an association plus a scalar' => fn(): array => [InvoiceLine::class, new InvoiceLine($invoice = new Invoice(7), line: 1, note: 'first'), new InvoiceLine($invoice, line: 2, note: 'second')],
]);

it("keys a field's action in a row action's modal by its name alone, whichever row the modal is open on", function (): void {
    $this->seed($first = new OrderLine(order: 7, line: 1, note: 'first'), $second = new OrderLine(order: 7, line: 2, note: 'second'));

    $pin = fn(object $row): Testable => $this->createLiveComponent(RateLimitedLineTable::class)->mountAction([TestAction::make('annotate')->table($row), TestAction::make('pin')->schemaComponent('remark', schema: 'mountedActionSchema0')]);

    $pin($first)->assertNotNotified();

    expect(($this->hooks)())->toBe(['pin']);

    $pin($second)->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);
});

it('keys an action of a host without a table by its name alone, whichever record its arguments name', function (): void {
    $this->seed($lamp = new Article('Lamp'), $desk = new Article('Desk'));

    $tester = $this->createLiveComponent(RateLimitedHost::class);

    foreach ([$lamp, $desk] as $article) {
        $tester->call('mountAction', ['name' => 'exportArticle', 'arguments' => ['article' => $article->id]]);

        expect(($this->hooks)())->toBe([sprintf('exportArticle: %s', $article->title)]);
    }

    $tester->call('mountAction', ['name' => 'exportArticle', 'arguments' => ['article' => $lamp->id]])->assertNotified('Too many attempts');

    expect(($this->hooks)())->toBe([]);
});

it('keys a signed-in user by the user alone, apart from another user on one address', function (): void {
    $ada = new User('ada@example.com');

    $this->createLiveComponent(RateLimitedHost::class)->actingAs($ada)->call('mountAction', ['name' => 'exportRetitled']);

    $client = $this::getContainer()->get('test.client');
    $client->setServerParameter('REMOTE_ADDR', '192.0.2.10');

    $this->createLiveComponent(RateLimitedHost::class, client: $client)->actingAs($ada)->call('mountAction', ['name' => 'exportRetitled'])->assertNotified('Limited to 1 a minute');

    $this->createLiveComponent(RateLimitedHost::class)->actingAs(new User('bob@example.com'))->call('mountAction', ['name' => 'exportRetitled'])->assertNotNotified();

    expect(($this->hooks)())->toBe(['exportRetitled']);
});

it('keys a guest by its address', function (): void {
    $this->createLiveComponent(RateLimitedHost::class)->call('mountAction', ['name' => 'exportRetitled']);
    $this->createLiveComponent(RateLimitedHost::class)->call('mountAction', ['name' => 'exportRetitled'])->assertNotified('Limited to 1 a minute');

    $client = $this::getContainer()->get('test.client');
    $client->setServerParameter('REMOTE_ADDR', '192.0.2.10');

    $this->createLiveComponent(RateLimitedHost::class, client: $client)->call('mountAction', ['name' => 'exportRetitled'])->assertNotNotified();

    expect(($this->hooks)())->toBe(['exportRetitled']);
});

it('ignores a forged argument or context entry in the key', function (): void {
    $this->createLiveComponent(RateLimitedHost::class)
        ->call('mountAction', ['name' => 'exportRetitled', 'arguments' => ['forged' => 'first'], 'context' => ['forged' => 'first']])
        ->call('mountAction', ['name' => 'exportRetitled', 'arguments' => ['forged' => 'second'], 'context' => ['forged' => 'second']])
        ->assertNotified('Limited to 1 a minute');

    expect(($this->hooks)())->toBe([]);
});

it('counts an action in one window whatever stack a client mounts it on', function (): void {
    $stamp = ['name' => 'stamp', 'context' => ['schemaComponent' => 'form.title']];

    $this->createLiveComponent(RateLimitedHost::class)->call('mountAction', $stamp)->call('callMountedAction')->assertNotNotified();

    expect(($this->hooks)())->toBe(['stamp']);

    foreach (['over another modal' => 'exportReport', 'under itself' => 'stamp'] as $parent) {
        $tester = $this->createLiveComponent(RateLimitedHost::class)
            ->call('mountAction', ($parent === 'stamp') ? $stamp : ['name' => $parent])
            ->call('mountAction', $stamp)
            ->call('callMountedAction')
            ->assertNotified('Too many attempts');

        expect(($this->hooks)())->toBe([])
            ->and(($this->mountedNames)($tester))->toBe([$parent, 'stamp']);
    }
});

it('throws for a rate limit without the builder', function (): void {
    expect(fn() => $this->createLiveComponent(BuilderlessRateLimitedHost::class)->call('mountAction', ['name' => 'export']))
        ->toThrow(static function (LogicException $exception): void {
            expect($exception->getMessage())->toContain('symfony/rate-limiter')->toContain('framework.rate_limiter');
        });
});

it('runs an action without a rate limit when the builder is missing', function (string $name): void {
    $this->createLiveComponent(BuilderlessRateLimitedHost::class)->call('mountAction', ['name' => $name]);

    expect(($this->hooks)())->toBe([$name]);
})->with([
    'no limit' => ['exportUnlimited'],
    'a limit of 0' => ['exportUnlimitedByZero'],
]);
