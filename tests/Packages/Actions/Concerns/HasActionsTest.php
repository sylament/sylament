<?php

declare(strict_types=1);

use PHPUnit\Framework\AssertionFailedError;
use Sylament\Actions\Action;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\Exceptions\ActionNotResolvableException;
use Sylament\Actions\Testing\Testable;
use Sylament\Actions\Testing\TestAction;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Tests\Fixtures\Actions\ActionStackHost;
use Sylament\Tests\Fixtures\Actions\AtelierResolvingHost;
use Sylament\Tests\Fixtures\Actions\Authorization\GuardedStackHost;
use Sylament\Tests\Fixtures\Actions\MemoDefaultsHost;
use Sylament\Tests\Fixtures\Actions\PositionalItemsHost;
use Sylament\Tests\Fixtures\Actions\RecordActionsHost;
use Sylament\Tests\Fixtures\Actions\SchemaDeclarationHost;
use Sylament\Tests\Fixtures\Actions\SchemaModalHost;
use Sylament\Tests\Fixtures\Actions\SchemaRecordHost;
use Sylament\Tests\Fixtures\Actions\Selectors;
use Sylament\Tests\Fixtures\Entity\Atelier;
use Sylament\Tests\Fixtures\Entity\CappedHeadline;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\OrderLine;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Entity\Tally;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Sylament\Tests\Fixtures\Tables\ActionSetsProductTable;
use Sylament\Tests\Fixtures\Tables\AdminColumnLarderJarTable;
use Sylament\Tests\Fixtures\Tables\ClickableCellsLarderJarTable;
use Sylament\Tests\Fixtures\Tables\DeletingProductTable;
use Sylament\Tests\Fixtures\Tables\InjectingProductTable;
use Sylament\Tests\Fixtures\Tables\OrderLineTable;
use Sylament\Tests\Fixtures\Tables\ProductTable;
use Sylament\Tests\Fixtures\Tables\RecordHiddenColumnLarderJarTable;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Sylament\Tests\Fixtures\Tables\SharedNameProductTable;
use Sylament\Tests\Fixtures\Tables\StockedProductTable;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Process\Process;
use Symfony\UX\LiveComponent\Exception\HydrationException;

describe('mounting', function (): void {
    it('pushes a frame of the name, arguments and context, opens its dialog and asks the browser to open it', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('confirm', ['tone' => 'loud']);
        $dialog = $tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

        expect($tester->component()->mountedActions)->toBe([['name' => 'confirm', 'arguments' => ['tone' => 'loud'], 'context' => []]])
            ->and($dialog->text())->toContain('Confirm the run')
            ->and($this->dispatchedBrowserEvents($tester, 'sy:open-modal'))->toBe([['id' => $dialog->attr('id')]]);
    });

    it('pushes a second frame for a nested mount under one host id, closing the parent behind a child that does not overlay it', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('confirm')->mountAction('details');
        $crawler = $tester->render()->crawler();
        $parentId = (string) $crawler->filter(Selectors::mountedModal(0))->attr('id');

        expect(array_column($tester->component()->mountedActions, 'name'))->toBe(['confirm', 'details'])
            ->and($crawler->filter(Selectors::mountedModal(1))->attr('id'))->toBe(mb_substr($parentId, 0, -1) . '1')
            ->and($crawler->filter(Selectors::mountedModal(0) . Selectors::OPEN)->count())->toBe(0)
            ->and($crawler->filter(Selectors::mountedModal(1) . Selectors::OPEN)->text())->toContain('Details');

        $crawler = $tester->unmountAction()->mountAction('overlay')->render()->crawler();

        expect($crawler->filter(Selectors::mountedModal(0))->attr('id'))->toBe($parentId)
            ->and($crawler->filter(Selectors::mountedModal(0) . Selectors::OPEN)->count())->toBe(1)
            ->and($crawler->filter(Selectors::mountedModal(1) . Selectors::OPEN)->text())->toContain('Overlay');
    });

    it('refuses a client write to the stack while its data bag takes one', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('confirm')->set('mountedActionsData', [0 => ['tone' => 'loud']]);

        expect($tester->component()->mountedActionsData)->toBe([0 => ['tone' => 'loud']])
            ->and(fn() => $tester->set('mountedActions', []))->toThrow(HydrationException::class, 'The model "mountedActions" was sent for update, but it is not writable.');
    });

    it('runs a modal-less action at once, toasting and leaving nothing mounted or shown', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('quick');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['quick', 'afterActionCalled: quick'])
            ->and($tester->render()->crawler()->filter(Selectors::MOUNTED_MODAL)->count())->toBe(0);

        $tester->assertNotified('Done quickly')->assertActionNotMounted();
    });

    it('unmounts a modal-less action that halts as it runs, so the next action mounts and runs', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('stall')->assertActionNotMounted()->mountAction('quick');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['quick', 'afterActionCalled: quick']);

        $tester->assertNotified('Done quickly')->assertActionNotMounted();
    });

    it('unmounts an action that halts or cancels while mounting, or is disabled, and opens nothing', function (string $name): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction($name)->assertActionNotMounted();

        expect($tester->render()->crawler()->filter(Selectors::MOUNTED_MODAL)->count())->toBe(0)
            ->and($this->dispatchedBrowserEvents($tester, 'sy:open-modal'))->toBe([])
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

        expect($tester->mountAction('confirm')->render()->crawler()->filter(Selectors::MOUNTED_MODAL . Selectors::OPEN)->count())->toBe(1);
    })->with([
        'a halt while mounting' => ['haltOnMount'],
        'a cancel while mounting' => ['cancelOnMount'],
        'a disabled action' => ['locked'],
    ]);

    it('unmounts an action that fails validation while mounting, answering the failed validation', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('refuseOnMount');

        expect($tester->response()->getStatusCode())->toBe(422)
            ->and($tester->render()->crawler()->filter(Selectors::MOUNTED_MODAL)->count())->toBe(0);

        $tester->assertActionNotMounted();
    });

    it('drops only the frame it pushed when the name resolves nothing, leaving its parents mounted', function (string $name): void {
        $this->createLiveComponent(ActionStackHost::class)
            ->mountAction('confirm')
            ->call('mountAction', ['name' => $name])
            ->assertActionMounted('confirm')
            ->assertActionNotMounted(['confirm', $name]);
    })->with([
        'a name no action has' => ['nowhere'],
        'a blank name' => [' '],
    ]);
});

describe('unmounting', function (): void {
    it('pops one frame, every frame or up to a named parent, as the caller or the closing action says, dropping the closed frames', function (string $top, bool|string|null $cancelParentActions, array $remaining): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('confirm')->mountAction('details')->mountAction($top);
        $topId = $tester->render()->crawler()->filter(Selectors::mountedModal(2))->attr('id');

        $tester->unmountAction($cancelParentActions);

        expect(array_column($tester->component()->mountedActions, 'name'))->toBe($remaining)
            ->and(array_keys($tester->component()->mountedActionsData))->toBe(array_keys($remaining))
            ->and($tester->render()->crawler()->filter(Selectors::MOUNTED_MODAL)->count())->toBe(count($remaining))
            ->and($this->dispatchedBrowserEvents($tester, 'sy:close-modal'))->toBe([['id' => $topId]]);
    })->with([
        'false pops the top frame' => ['discardAll', false, ['confirm', 'details']],
        'true clears the stack' => ['notes', true, []],
        "a parent's name pops up to it" => ['notes', 'details', ['confirm']],
        'an action canceling every parent' => ['discardAll', null, []],
        'an action canceling up to a parent' => ['backToConfirm', null, ['confirm']],
        'an action canceling no parent' => ['notes', null, ['confirm', 'details']],
    ]);

    it('keeps a parent open when a non-modal child halts on top of it, unmounting the child', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)
            ->mountAction('confirm')
            ->mountAction('hold');
        $crawler = $tester->render()->crawler();
        $otherHostId = $this->createLiveComponent(ActionStackHost::class)->mountAction('confirm')->render()->crawler()->filter(Selectors::mountedModal(0))->attr('id');

        expect(array_column($tester->component()->mountedActions, 'name'))->toBe(['confirm'])
            ->and($crawler->filter(Selectors::mountedModal(0) . Selectors::OPEN)->text())->toContain('Confirm the run')
            ->and($crawler->filter(Selectors::mountedModal(1))->count())->toBe(0)
            ->and($otherHostId)->not->toBe($crawler->filter(Selectors::mountedModal(0))->attr('id'));
    });

    it('unmounts a modal-less action left under the modal it mounted as it ran, once that modal closes', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('launch');

        expect(array_column($tester->component()->mountedActions, 'name'))->toBe(['launch', 'briefing'])
            ->and($tester->render()->crawler()->filter(Selectors::mountedModal(1) . Selectors::OPEN)->text())->toContain('Briefing');

        $tester->unmountAction()->assertActionNotMounted();
    });
});

describe('resolving', function (): void {
    it('answers the top frame, an earlier one by index and the whole stack in order', function (): void {
        $host = $this->createLiveComponent(ActionStackHost::class)->mountAction('confirm')->mountAction('details')->component();
        $parent = $host->getMountedAction(0);

        expect($host->getMountedAction()->getName())->toBe('details')
            ->and($parent->getName())->toBe('confirm')
            ->and($host->getMountedAction(0))->toBe($parent)
            ->and($host->getMountedActions())->toBe([$parent, $host->getMountedAction()]);

        $empty = $this->createLiveComponent(ActionStackHost::class)->component();

        expect($empty->getMountedAction())->toBeNull()
            ->and($empty->getMountedActions())->toBe([]);
    });

    it('opens twenty nested frames and refuses a twenty-first, keeping the frames beneath it', function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class);

        foreach (range(1, 21) as $level) {
            $tester->call('mountAction', ['name' => 'annotate', 'context' => ['schemaComponent' => 'form']]);
        }

        expect(array_column($tester->component()->mountedActions, 'name'))->toBe(array_fill(0, 20, 'annotate'));
    });

    it('finds an action by its factory before a bare method, by a bare method alone, by its own name when it ends in Action, by a factory declaring a union with an action, and once per request', function (): void {
        $host = $this->createLiveComponent(ActionStackHost::class)->component();
        $archive = $host->getAction('archive');

        expect($archive->getLabel())->toBe('Archive by factory')
            ->and($host->getAction('archive'))->toBe($archive)
            ->and($archive->getLiveComponent())->toBe($host)
            ->and($host->getAction('purge')->getLabel())->toBe('Purge')
            ->and($host->getAction('stampAction')->getLabel())->toBe('Stamp by its own name')
            ->and($host->getAction('draft')->getLabel())->toBe('Draft')
            ->and($host->getAction('nowhere'))->toBeNull();
    });

    it('never invokes a method whose return type is not an action, mounting nothing by its name', function (string $name, array $hooks): void {
        $this->createLiveComponent(ActionStackHost::class)
            ->call('mountAction', ['name' => $name])
            ->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe($hooks);
    })->with([
        'a method answering a string' => ['status', []],
        'a method declaring no return type' => ['untyped', []],
    ]);

    it('mounts an action only under its own name, answering a method whose action has another name uncached and mounting nothing through it', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('disguised')->assertActionNotMounted();
        $host = $tester->component();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($host->getAction('remove'))->toBeNull();

        $disguised = $host->getAction('disguised');

        expect($disguised->getName())->toBe('remove')
            ->and($disguised->getLiveComponent())->toBe($host)
            ->and($host->getAction('remove'))->toBeNull();

        $tester->mountAction('quick')->assertNotified('Done quickly');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['quick', 'afterActionCalled: quick']);
    });

    it('never invokes a method that requires a parameter, mounting nothing by its name', function (): void {
        $this->createLiveComponent(RecordActionsHost::class)->mountAction('charm')->assertActionNotMounted();
    });

    it('never invokes a method of the actions contract, mounting nothing by its name', function (string $name): void {
        $this->createLiveComponent(ActionStackHost::class)
            ->call('mountAction', ['name' => $name])
            ->assertActionNotMounted();
    })->with([
        'the mounted action by its bare name' => ['getMounted'],
        'the mounted action by its method' => ['getMountedAction'],
    ]);

    it('throws for a factory that answers no action at run time, and mounts nothing through it', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class);

        expect(fn() => $tester->component()->getAction('lying'))
            ->toThrow(ActionNotResolvableException::class, 'The [lyingAction] method on the live component returned an instance of [null].');

        $tester->call('mountAction', ['name' => 'lying'])->assertActionNotMounted();
    });

    it('mounts an action whose arguments arrive as a list, handing it the list', function (): void {
        $host = $this->createLiveComponent(ActionStackHost::class)->call('mountAction', ['name' => 'confirm', 'arguments' => ['a', 'b']])->component();

        expect($host->mountedActions)->toBe([['name' => 'confirm', 'arguments' => ['a', 'b'], 'context' => []]])
            ->and($host->getMountedAction()->getArguments())->toBe(['a', 'b']);
    });

    it('throws when a frame names a schema on a host that is not a schema host', function (): void {
        expect(fn() => $this->createLiveComponent(ActionStackHost::class)->call('mountAction', ['name' => 'ping', 'context' => ['schemaComponent' => 'form']]))
            ->toThrow(LogicException::class, 'is not a schema host — implement ' . InteractsWithSchemas::class . ' and use the ' . HasSchemas::class . ' trait.');
    });

    it('throws when an action with a form mounts on a host without schemas, and mounts one without a form', function (): void {
        expect(fn() => $this->createLiveComponent(ActionStackHost::class)->mountAction('rename'))
            ->toThrow(LogicException::class, 'Action [rename] declares a schema but ' . ActionStackHost::class . ' is not a schema host');

        expect($this->createLiveComponent(ActionStackHost::class)->mountAction('ping')->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN)->text())->toContain('Ping');
    });

    it('unmounts an action whose URL is filled and whose click handler is off, mounting it once the click handler is on', function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        $this->createLiveComponent(RecordActionsHost::class, client: $client)
            ->call('mountAction', ['name' => 'linkedCreate'])
            ->assertActionNotMounted()
            ->call('callMountedAction');

        expect($this->entityManager()->getRepository(CappedHeadline::class)->count())->toBe(0);

        Action::configureUsing(static function (Action $action): void {
            if ($action->getName() === 'linkedCreate') {
                $action->liveComponentClickHandlerEnabled(true);
            }
        });

        $this->createLiveComponent(RecordActionsHost::class, client: $client)
            ->call('mountAction', ['name' => 'linkedCreate'])
            ->assertActionMounted('linkedCreate');
    });

    it('clears a stack whose record no longer exists on the next request', function (): void {
        $this->seed($product = new Product('Lamp'));

        $tester = $this->createLiveComponent(ProductTable::class)
            ->mountAction(TestAction::make('delete')->table($product))
            ->assertActionMounted(TestAction::make('delete')->table($product));

        $this->entityManager()->remove($this->reload($product));
        $this->entityManager()->flush();

        $tester->refresh()->assertActionNotMounted();
    });
});

describe('a schema context', function (): void {
    it('resolves a schema-component action through the schema it names, never through a host method of another shape', function (string $schemaComponent, array $hooks): void {
        $this->createLiveComponent(SchemaModalHost::class)
            ->call('mountAction', ['name' => 'probe', 'context' => ['schemaComponent' => $schemaComponent]])
            ->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe($hooks);
    })->with([
        'a declared schema' => ['form', ['probe: form']],
        'a host method of the contract' => ['unmountAction', []],
        'a parameterless host method' => ['save', []],
        'no method at all' => ['nowhere', []],
    ]);

    it("refuses a schema component's record key where its action mints none", function (): void {
        $this->createLiveComponent(SchemaModalHost::class)
            ->call('mountAction', ['name' => 'probe', 'context' => ['schemaComponent' => 'form', 'recordKey' => '7']])
            ->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('lets an exception out of a schema builder it calls', function (): void {
        expect(fn() => $this->createLiveComponent(SchemaModalHost::class)->call('mountAction', ['name' => 'probe', 'context' => ['schemaComponent' => 'broken']]))
            ->toThrow(RuntimeException::class, 'The broken schema failed to build.');
    });

    it("resolves a deeper frame's schema context through the schema of the modal under it", function (): void {
        $this->createLiveComponent(SchemaModalHost::class)
            ->mountAction('edit')
            ->mountAction(TestAction::make('count')->schemaComponent()->arguments(['extra' => true]))
            ->assertActionMounted('edit');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['count: [{"extra":true},[]]']);
    });

    it('drops a deeper frame whose schema context names a schema the host builds on demand, leaving its parent mounted', function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)->mountAction(TestAction::make('peek')->schemaComponent(schema: 'sidebar'));

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['peek']);

        $tester->mountAction('edit')
            ->call('mountAction', ['name' => 'peek', 'context' => ['schemaComponent' => 'sidebar']])
            ->assertActionMounted('edit');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('throws when an action of a modal schema asks for $set, which no component of a root schema answers', function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)->mountAction('edit');

        expect(fn() => $tester->mountAction(TestAction::make('fill')->schemaComponent()))
            ->toThrow(LogicException::class, 'has no schema component: none was resolved from the action itself, its schema container, or its group.');
    });
});

describe('the mounted schema', function (): void {
    it("builds a frame's form as a schema of its own, keyed by its index and bound to its data bag", function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)->mountAction('edit')->fillForm(['title' => 'Lamp']);
        $host = $tester->component();

        expect($host->getMountedActionSchema()->getKey())->toBe('mountedActionSchema0')
            ->and($host->mountedActionHasSchema())->toBeTrue()
            ->and($host->getMountedActionData())->toMatchArray(['title' => 'Lamp'])
            ->and($tester->render()->crawler()->filter(Selectors::mountedModal(0) . ' ' . SchemasSelectors::boundTo('mountedActionsData.0.title'))->count())->toBe(1);

        $tester->assertSchemaStateSet(['title' => 'Lamp']);

        $bare = $this->createLiveComponent(SchemaModalHost::class)->mountAction('bare')->component();

        expect($bare->mountedActionHasSchema())->toBeFalse()
            ->and($bare->getMountedActionSchema())->toBeNull();
    });

    it("seeds each frame's form with the dotted chain of mounted names as its operation", function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)->mountAction('edit');
        $edit = $tester->render()->crawler()->filter(Selectors::mountedModal(0));

        expect($edit->filter(SchemasSelectors::boundTo('mountedActionsData.0.shownOnEdit'))->count())->toBe(1)
            ->and($edit->filter(SchemasSelectors::boundTo('mountedActionsData.0.shownOnAttach'))->count())->toBe(0);

        $attach = $tester->mountAction('attachFile')->render()->crawler()->filter(Selectors::mountedModal(1));

        expect($attach->filter(SchemasSelectors::boundTo('mountedActionsData.1.shownOnAttach'))->count())->toBe(1)
            ->and($attach->filter(SchemasSelectors::boundTo('mountedActionsData.1.shownOnEdit'))->count())->toBe(0);
    });

    it('seeds a data bag slot per mount and purges every slot the stack no longer has, by index whatever the order', function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)->mountAction('edit');

        expect(array_keys($tester->component()->mountedActionsData))->toBe([0]);

        $tester->fillForm(['title' => 'Lamp'])->mountAction('attachFile');

        expect(array_keys($tester->component()->mountedActionsData))->toBe([0, 1]);

        $tester->set('mountedActionsData', [5 => [], 1 => ['file' => 'a.txt'], 0 => ['title' => 'Lamp']])->unmountAction();

        expect($tester->component()->mountedActionsData)->toBe([0 => ['title' => 'Lamp']]);

        $tester->unmountAction();

        expect($tester->component()->mountedActionsData)->toBe([]);
    });

    it("keeps a parent modal's errors while a child opens above it, and forgets a frame's errors with the frame", function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)
            ->mountAction('edit')
            ->callMountedAction()
            ->assertHasFormErrors(['title'])
            ->mountAction('attachFile');

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . ' ' . SchemasSelectors::boundTo('mountedActionsData.0.title') . '[aria-invalid="true"]')->count())->toBe(1);

        $tester->unmountAction(true)->mountAction('edit');

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . ' ' . SchemasSelectors::boundTo('mountedActionsData.0.title') . '[aria-invalid="true"]')->count())->toBe(0);
    });

    it("keeps a failed modal's errors through an unrelated live update, and drops them once the field is fixed", function (): void {
        $this->createLiveComponent(SchemaModalHost::class)
            ->mountAction('edit')
            ->callMountedAction()
            ->assertHasFormErrors(['title'])
            ->set('data.outside', 'Shelf')
            ->assertHasFormErrors(['title'])
            ->fillForm(['title' => 'Lamp'])
            ->assertHasNoFormErrors();
    });

    it("checks a field of an action that names no record class against the record class the host answers for its modal schemas", function (): void {
        $this->seed(new Product('Lamp'));

        $this->createLiveComponent(SchemaRecordHost::class)
            ->mountAction('register')
            ->fillForm(['name' => 'Lamp'])
            ->callMountedAction()
            ->assertHasFormErrors(['name'])
            ->fillForm(['name' => 'Desk'])
            ->callMountedAction()
            ->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['register: {"name":"Desk"}']);
    });

    it("replaces the whole stack from an action's own call, forgetting the old frame's data and form", function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)
            ->mountAction('swap')
            ->fillForm(['code' => 'X1'])
            ->callMountedAction()
            ->assertActionMounted('bare');
        $bare = $tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN);

        expect($tester->component()->mountedActionsData)->toBe([0 => []])
            ->and($bare->text())->toContain('Bare')
            ->and($bare->filter(SchemasSelectors::boundTo('mountedActionsData.0.code'))->count())->toBe(0);

        $tester->callMountedAction()->assertActionMounted('swap');

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN . ' ' . SchemasSelectors::boundTo('mountedActionsData.0.code'))->count())->toBe(1);
    });
});

describe('calling', function (): void {
    it('runs the hooks, the body, afterActionCalled(), the notification and the redirect in that order', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->callAction('ordered');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['before', 'action', 'after', 'afterActionCalled: ordered', 'notification', 'redirect']);

        $tester->assertRedirect('/ordered')->assertNotified('Ordered');
    });

    it('runs the form arm before the body, with the modal schema as both schema and form, and nothing past a failed validation', function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)->mountAction('edit')->callMountedAction();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['beforeFormValidated']);

        $tester->assertHasFormErrors(['title'])->assertActionMounted('edit')->fillForm(['title' => 'Lamp'])->callMountedAction();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([
            'beforeFormValidated',
            'afterFormValidated',
            'before',
            'action: mountedActionSchema0 as form {"title":"Lamp","shownOnEdit":null}',
            'after',
        ]);

        $tester->assertActionNotMounted();
    });

    it("calls an action without a form with the schema it was registered on, or none", function (): void {
        $this->createLiveComponent(SchemaModalHost::class)->mountAction(TestAction::make('probe')->schemaComponent());

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['probe: form']);

        $this->createLiveComponent(ActionStackHost::class)->callAction('ping');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['ping: no schema', 'afterActionCalled: ping']);
    });

    it("validates only the mounted action's form, whatever the host's own form holds", function (): void {
        $this->createLiveComponent(SchemaModalHost::class)
            ->callAction(TestAction::make('annotate')->schemaComponent(), data: ['remark' => 'Fragile'])
            ->assertHasNoFormErrors()
            ->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['annotate: {"remark":"Fragile"}']);
    });

    it('unmounts a modal-less action whose form fails, answering the failed validation', function (): void {
        $tester = $this->createLiveComponent(SchemaModalHost::class)->mountAction('quickRename');

        expect($tester->response()->getStatusCode())->toBe(422)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

        $tester->assertActionNotMounted();
    });

    it('commits the work before a halt or a cancel unless it asks for a rollback, keeping a halted action mounted', function (array $arguments, int $rows, string $marker, bool $mounted): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->callAction('tally', arguments: $arguments);

        expect($this->statementsRun())->toContain('"START TRANSACTION"', $marker)
            ->and($this->entityManager()->getRepository(Tally::class)->count([]))->toBe($rows);

        $mounted ? $tester->assertActionHalted('tally') : $tester->assertActionNotMounted();
    })->with([
        'nothing stops it' => [[], 1, '"COMMIT"', false],
        'a halt' => [['outcome' => 'halt'], 1, '"COMMIT"', true],
        'a halt rolling back' => [['outcome' => 'halt', 'rollBack' => true], 0, '"ROLLBACK"', true],
        'a cancel' => [['outcome' => 'cancel'], 1, '"COMMIT"', false],
        'a cancel rolling back' => [['outcome' => 'cancel', 'rollBack' => true], 0, '"ROLLBACK"', false],
    ]);

    it('rolls back and rethrows what the body throws', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('tally', ['outcome' => 'throw']);

        expect(fn() => $tester->callMountedAction())->toThrow(RuntimeException::class, 'The tally failed.')
            ->and($this->statementsRun())->toContain('"START TRANSACTION"', '"ROLLBACK"')
            ->and($this->entityManager()->getRepository(Tally::class)->count([]))->toBe(0);
    });

    it('runs nothing for a call while no action is mounted', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->call('callMountedAction');

        expect($tester->response()->getStatusCode())->toBe(200)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

        $tester->assertActionNotMounted();
    });

    it('redirects from a modal-less action run at mount', function (): void {
        $this->createLiveComponent(ActionStackHost::class)->mountAction('leave')->assertRedirect('/left');
    });

    it('redirects from an action that replaced the stack during its call', function (): void {
        $this->createLiveComponent(SchemaModalHost::class)->callAction('relocate')->assertRedirect('/relocated');
    });

    it('skips the body of an action its call arguments disable, keeping it mounted until a call that leaves it enabled', function (): void {
        $tester = $this->createLiveComponent(ActionStackHost::class)->mountAction('guarded')->callMountedAction(['locked' => true]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

        $tester->assertActionMounted('guarded')->callMountedAction();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['guarded', 'afterActionCalled: guarded']);

        $tester->assertActionNotMounted();
    });
});

describe('records', function (): void {
    it('refuses a record key on a root action that carries no record', function (array $context): void {
        $this->seed(new Product('Lamp'));

        $this->createLiveComponent(ActionStackHost::class)
            ->call('mountAction', ['name' => 'confirm', 'context' => [...$context, 'recordKey' => '1']])
            ->assertActionNotMounted();
    })->with([
        'a host action' => [[]],
        'a table context on a host that is not a table' => [['table' => true]],
    ]);

    it("accepts the key a record page's action mints for its record", function (Closure $key): void {
        $this->seed($lamp = new Product('Lamp'));
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();
        Action::configureUsing(static function (Action $action) use ($lamp): void {
            if ($action->getName() === 'confirm') {
                $action->record($lamp);
            }
        });

        $tester = $this->createLiveComponent(ActionStackHost::class, client: $client)
            ->call('mountAction', ['name' => 'confirm', 'context' => ['recordKey' => $key($lamp)]]);

        expect($tester->component()->getMountedAction()->getRecord())->toBeRecord(name: 'Lamp');

        $tester->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['confirm', 'afterActionCalled: confirm']);
    })->with([
        'a string' => [static fn(Product $lamp): string => (string) $lamp->id],
        'an int' => [static fn(Product $lamp): int => $lamp->id],
    ]);

    it("refuses a record key naming another record than the action's own", function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'));
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();
        Action::configureUsing(static function (Action $action) use ($lamp): void {
            if ($action->getName() === 'confirm') {
                $action->record($lamp);
            }
        });

        $this->createLiveComponent(ActionStackHost::class, client: $client)
            ->call('mountAction', ['name' => 'confirm', 'context' => ['recordKey' => (string) $vase->id]])
            ->assertActionNotMounted();
    });

    it('refuses a record key that is neither a string nor an int', function (Closure $key): void {
        $this->seed($atelier = new Atelier('Loft'));

        $this->createLiveComponent(AtelierResolvingHost::class)
            ->mountAction(['name' => 'inspect', 'arguments' => ['atelier' => $atelier->id], 'context' => ['recordKey' => $key($atelier)]])
            ->assertActionNotMounted();
    })->with([
        'a list' => [static fn(Atelier $atelier): array => [(string) $atelier->id]],
        'a bool' => [static fn(): bool => true],
    ]);

    it('judges a per-record action on the record its arguments name', function (): void {
        $this->seed($loft = new Atelier('Loft'), $sealed = new Atelier(AtelierResolvingHost::SEALED), $unlisted = new Atelier(AtelierResolvingHost::UNLISTED));
        $inspect = fn(Atelier $atelier): Testable => $this->createLiveComponent(AtelierResolvingHost::class)->mountAction('inspect', ['atelier' => $atelier->id]);

        $inspect($loft)->assertActionMounted('inspect')->callMountedAction();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(["inspect: {$loft->id}"]);

        $inspect($sealed)->assertActionNotMounted();
        $inspect($unlisted)->assertActionNotMounted();

        $inspect($loft)->callMountedAction(['atelier' => $sealed->id])->assertActionMounted('inspect');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('refuses a key forged against the arguments, at the mount and at the call', function (): void {
        $this->seed($loft = new Atelier('Loft'), $attic = new Atelier('Attic'));
        $inspect = fn(Atelier $named, Atelier $keyed): Testable => $this->createLiveComponent(AtelierResolvingHost::class)
            ->mountAction(['name' => 'inspect', 'arguments' => ['atelier' => $named->id], 'context' => ['recordKey' => (string) $keyed->id]]);

        $inspect($loft, $attic)->assertActionNotMounted();

        $inspect($loft, $loft)->assertActionMounted()->callMountedAction(['atelier' => $attic->id])->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it("resolves a root frame's record from its arguments for its heading, its form and its body, under the key it mints", function (array $context): void {
        $this->seed($atelier = new Atelier('Loft'));

        $tester = $this->createLiveComponent(AtelierResolvingHost::class)->mountAction(['name' => 'inspect', 'arguments' => ['atelier' => $atelier->id], 'context' => [...$context, 'recordKey' => (string) $atelier->id]]);

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN)->text())->toContain("Inspect atelier {$atelier->id}");

        expect($tester->component()->getMountedActionSchema()->getRecord())->toBeInstanceOf(Atelier::class)->toBeRecord(id: $atelier->id);

        $tester->assertSchemaStateSet(['name' => 'Loft'])->callMountedAction();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(["inspect: {$atelier->id}"]);
    })->with([
        'a host action' => [[]],
        'a table context on a host that is not a table' => [['table' => true]],
    ]);

    it('binds a record its arguments name whose name prints blank', function (): void {
        $this->seed($atelier = new Atelier());

        $tester = $this->createLiveComponent(AtelierResolvingHost::class)->mountAction('inspect', ['atelier' => $atelier->id]);

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN)->text())->toContain("Inspect atelier {$atelier->id}");
    });

    it('keeps the record a child frame inherited from its parent when the child is called', function (): void {
        $this->seed($atelier = new Atelier('Loft'));

        $tester = $this->createLiveComponent(AtelierResolvingHost::class)
            ->mountAction('inspect', ['atelier' => $atelier->id])
            ->mountAction('stamp');

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(1) . Selectors::OPEN)->text())->toContain("Stamp atelier {$atelier->id}");

        $tester->callMountedAction();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(["stamp: {$atelier->id}"]);
    });

    it('clears the record of a create-shaped action once the stack empties or the action replaced itself, never under an open parent', function (): void {
        $this->seed($atelier = new Atelier('Loft'));
        $arguments = ['atelier' => $atelier->id];

        $host = $this->createLiveComponent(AtelierResolvingHost::class)->mountAction('inspect', $arguments)->mountAction('copy')->component();
        $copy = $host->getMountedAction();
        $host->unmountAction();

        expect($copy->getRecord(withDefault: false))->toBeInstanceOf(Atelier::class)->toBeRecord(id: $atelier->id);

        $host = $this->createLiveComponent(AtelierResolvingHost::class)->mountAction('draft', $arguments)->component();
        $draft = $host->getMountedAction();

        expect($draft->getRecord(withDefault: false))->toBeInstanceOf(Atelier::class);

        $host->unmountAction();

        expect($draft->getRecord(withDefault: false))->toBeNull();

        $host = $this->createLiveComponent(AtelierResolvingHost::class)->mountAction('draft', $arguments)->component();
        $draft = $host->getMountedAction();
        $host->callMountedAction();

        expect($draft->getRecord(withDefault: false))->toBeNull()
            ->and($host->getMountedAction()->getName())->toBe('inspect');
    });
});

describe("a schema component's record", function (): void {
    it('runs on the record its frame was mounted with', function (): void {
        $this->seed(new Product('Lamp'), $vase = new Product('Vase'), new Product('Desk'));
        $context = ['recordKey' => (string) $vase->id, 'schemaComponent' => 'form.items.1'];

        $tester = $this->createLiveComponent(PositionalItemsHost::class)->call('mountAction', ['name' => 'remove', 'context' => $context]);

        expect($tester->component()->getMountedAction()?->getContext())->toBe($context);

        $tester->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['Vase removed']);
    });

    it('refuses an item action whose position another record took, running nothing', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'), $desk = new Product('Desk'));
        $tester = $this->createLiveComponent(PositionalItemsHost::class)
            ->call('mountAction', ['name' => 'remove', 'context' => ['schemaComponent' => 'form.items.1', 'recordKey' => (string) $vase->id]]);

        expect(array_column($tester->component()->mountedActions, 'name'))->toBe(['remove']);

        $this->entityManager()->remove($this->entityManager()->find(Product::class, $lamp->id));
        $this->entityManager()->flush();
        $tester->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($tester->component()->mountedActions)->toBe([])
            ->and($this->reload($vase))->toBeRecord(name: 'Vase')
            ->and($this->reload($desk))->toBeRecord(name: 'Desk');
    });

    it("refuses a modal's item action whose section record was replaced, running nothing", function (string $section): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'));
        $tester = $this->createLiveComponent(PositionalItemsHost::class)
            ->mountAction('review')
            ->call('mountAction', ['name' => 'remove', 'context' => ['schemaComponent' => "mountedActionSchema0.{$section}", 'recordKey' => (string) $lamp->id]]);

        expect(array_column($tester->component()->mountedActions, 'name'))->toBe(['review', 'remove']);

        $this->entityManager()->remove($this->entityManager()->find(Product::class, $lamp->id));
        $this->entityManager()->flush();
        $tester->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($tester->component()->mountedActions)->toBe([])
            ->and($this->reload($vase))->toBeRecord(name: 'Vase');
    })->with([
        'a section answering one object' => ['featured'],
        'a section answering a new object on each read' => ['copied'],
        'an action whose record() answers null, over such a section' => ['unanswered'],
    ]);

    it("refuses a modal's item action whose section record the confirming request replaced", function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'));
        $client = $this::getContainer()->get('test.client');

        $root = $this->createLiveComponent(PositionalItemsHost::class, client: $client)
            ->mountAction('review')
            ->call('mountAction', ['name' => 'remove', 'context' => ['schemaComponent' => 'mountedActionSchema0.featured', 'recordKey' => (string) $lamp->id]])
            ->render()
            ->crawler();

        $client->request('POST', $root->filter('[data-live-url-value]')->attr('data-live-url-value') . '/callMountedAction', ['data' => json_encode(['props' => $this::liveProps($root), 'updated' => ['mountedActionsData.0.drop' => 'now'], 'args' => ['arguments' => []]], JSON_THROW_ON_ERROR)], server: ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        expect($client->getResponse()->getStatusCode())->toBe(200)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($this->reload($vase))->toBeRecord(name: 'Vase');
    });

    it('runs an action with a record of its own on that record, though its button was drawn for another', function (): void {
        $this->seed($alpha = new Product('Alpha'), $beta = new Product('Beta'));

        $tester = $this->createLiveComponent(PositionalItemsHost::class)
            ->set('data.product', (string) $beta->id)
            ->call('mountAction', ['name' => 'preview', 'context' => ['schemaComponent' => 'picker.product', 'recordKey' => (string) $alpha->id]]);

        expect($tester->component()->getMountedAction()?->getContext()['recordKey'] ?? null)->toBe((string) $beta->id);

        $tester->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['Beta removed']);
    });

    it("runs a modal's item action whose closure reads the stack it is being resolved into", function (string $name, string $removed): void {
        $this->seed(new Product('Lamp'), new Product('Vase'));
        $context = ['recordKey' => (string) ($removed === 'Lamp' ? 1 : 2), 'schemaComponent' => "mountedActionSchema0.{$name}"];

        $tester = $this->createLiveComponent(PositionalItemsHost::class)
            ->mountAction('consult', ['section' => $name])
            ->call('mountAction', ['name' => $name, 'context' => $context]);

        expect($tester->component()->getMountedAction()?->getContext())->toBe($context);

        $tester->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(["{$removed} removed"]);
    })->with([
        'record()' => ['byRecord', 'Vase'],
        'schema()' => ['bySchema', 'Lamp'],
        'visible()' => ['byVisibility', 'Lamp'],
    ]);

    it('opens the modal of an action whose record() asks whether it has a schema, running nothing', function (): void {
        $this->seed($lamp = new Product('Lamp'));

        $tester = $this->createLiveComponent(PositionalItemsHost::class)
            ->mountAction('inquire')
            ->call('mountAction', ['name' => 'asking', 'context' => ['schemaComponent' => 'mountedActionSchema0.asking', 'recordKey' => (string) $lamp->id]]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and(array_column($tester->component()->mountedActions, 'name'))->toBe(['inquire', 'asking']);
    });

    it('compares the key of a frame that carries a table flag besides its schema component', function (): void {
        $this->seed($lamp = new Product('Lamp'), new Product('Vase'));

        $this->createLiveComponent(PositionalItemsHost::class)
            ->call('mountAction', ['name' => 'remove', 'context' => ['table' => true, 'schemaComponent' => 'form.items.1', 'recordKey' => (string) $lamp->id]])
            ->assertActionNotMounted();
    });
});

describe('a table host', function (): void {
    it("binds a grouped row action's record to its group", function (): void {
        $this->seed($product = new Product('Lamp'));

        $tester = $this->createLiveComponent(StockedProductTable::class)->mountAction(TestAction::make('rename')->table($product));

        expect($tester->component()->getMountedAction()->getRootGroup()->getRecord())->toBeInstanceOf(Product::class)->toBeRecord(name: 'Lamp');

        $tester->callMountedAction();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['rename: Lamp']);
    });

    it('mounts nothing for a record key the table does not hold or that is not a string or an int', function (mixed $recordKey): void {
        $this->seed($line = new OrderLine(order: 7, line: 2));

        $this->createLiveComponent(OrderLineTable::class)
            ->call('mountAction', ['name' => 'delete', 'context' => ['table' => true, 'recordKey' => $recordKey]])
            ->assertActionNotMounted()
            ->mountAction(TestAction::make('delete')->table($line))
            ->assertActionMounted(TestAction::make('delete')->table($line));
    })->with([
        'a key no row has' => ['9~9'],
        'a list' => [['7', '2']],
    ]);

    it('mounts nothing for a boolean record key, though it casts to the key of a row', function (): void {
        $this->seed($product = new Product('Lamp'));

        $this->createLiveComponent(ProductTable::class)
            ->call('mountAction', ['name' => 'delete', 'context' => ['table' => true, 'recordKey' => true]])
            ->assertActionNotMounted()
            ->mountAction(TestAction::make('delete')->table($product))
            ->assertActionMounted(TestAction::make('delete')->table($product));
    });

    it('mounts nothing for a record or column action named without its record, and runs no closure of it', function (string $host, object $record, string $name): void {
        $this->seed($record);

        $this->createLiveComponent($host)
            ->call('mountAction', ['name' => $name, 'context' => ['table' => true]])
            ->assertActionNotMounted()
            ->call('callMountedAction')
            ->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    })->with([
        'a record action' => fn(): array => [DeletingProductTable::class, new Product('Lamp'), 'keep'],
        'a column action' => fn(): array => [ClickableCellsLarderJarTable::class, new LarderJar('Plum'), 'restack'],
    ]);

    it('fails the tester on a bulk variant addressed without bulk(), since its name is the row action', function (): void {
        $this->seed($lamp = new Product('Lamp'), $vase = new Product('Vase'));

        $tester = $this->createLiveComponent(DeletingProductTable::class)->selectTableRecords([$lamp, $vase]);

        expect(static fn() => $tester->callAction(TestAction::make(DeleteBulkAction::class)->table()))
            ->toThrow(AssertionFailedError::class, 'an action with name [delete] is visible');
        expect($this->entityManager()->getRepository(Product::class)->count())->toBe(2);
    });

    it('refuses the action of a column its user may not see', function (): void {
        $this->seed($jar = new LarderJar('Plum'));

        $restack = fn(User $user): Testable => $this->createLiveComponent(AdminColumnLarderJarTable::class)
            ->actingAs($user)
            ->call('mountAction', ['name' => 'restack', 'context' => ['table' => true, 'recordKey' => (string) $jar->id]]);

        $restack(new User('ada@example.com', ['ROLE_ADMIN']));

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['restack Plum']);

        $restack(new User('bob@example.com'))->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('refuses the action of a column hidden for the record it names', function (): void {
        $this->seed($plum = new LarderJar('Plum'), $pear = new LarderJar('Pear'));

        $restack = fn(LarderJar $jar): Testable => $this->createLiveComponent(RecordHiddenColumnLarderJarTable::class)
            ->actingAs(new User('ada@example.com'))
            ->call('mountAction', ['name' => 'restack', 'context' => ['table' => true, 'recordKey' => (string) $jar->id]]);

        $restack($plum)->assertActionNotMounted();

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

        $restack($pear);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['restack Pear']);
    });

    it('still mounts a header action that shares its name with a record action', function (): void {
        $this->seed(new Product('Lamp'));

        $this->createLiveComponent(SharedNameProductTable::class)
            ->callAction(TestAction::make('clear')->table());

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['header clear']);
    });

    it('refuses a record key on a table action that is no record action', function (string $host, array $props, string $name, array $context, string $hook): void {
        $this->seed($product = new Product('Lamp'));

        $this->createLiveComponent($host, $props)->call('mountAction', ['name' => $name, 'context' => $context]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([$hook]);

        $this->createLiveComponent($host, $props)->call('mountAction', ['name' => $name, 'context' => [...$context, 'recordKey' => (string) $product->id]]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    })->with([
        'a header action' => [InjectingProductTable::class, [], 'stock', ['table' => true], 'stock ' . Product::class . ' null'],
        'a toolbar action' => [ActionSetsProductTable::class, ['setup' => 'bulkOnly'], 'export', ['table' => true], 'export'],
        'a bulk action' => [InjectingProductTable::class, [], 'tally', ['table' => true, 'bulk' => true], 'tally , queried as 0 and 0'],
    ]);

    it('resolves a bulk name through the bulk actions, and nothing for a name neither list holds', function (): void {
        $this->createLiveComponent(DeletingProductTable::class)
            ->call('mountAction', ['name' => 'nowhere', 'context' => ['table' => true, 'bulk' => true]])
            ->assertActionNotMounted()
            ->mountAction(TestAction::make('handBuilt')->table()->bulk())
            ->assertActionMounted(TestAction::make('handBuilt')->table()->bulk());
    });

    it("shows a row a mounted action wrote, whatever way the run ends, though the run read the rows first", function (array $arguments): void {
        $this->seed(new Product('Lamp'));

        $tester = $this->createLiveComponent(StockedProductTable::class)->callAction(TestAction::make('restock')->table(), arguments: $arguments);

        expect($tester->render()->crawler()->filter(TablesSelectors::TEXT_COLUMN)->each(static fn($cell): string => $cell->text()))->toBe(['Lamp', 'Restocked']);
    })->with([
        'a success' => [[]],
        'a failure' => [['outcome' => 'failure']],
        'a halt' => [['outcome' => 'halt']],
        'a cancel' => [['outcome' => 'cancel']],
    ]);
});

describe('host defaults', function (): void {
    it('links only the action its URL hook answers for, unless the action opens a modal or has a URL of its own', function (bool $answersEveryAction, string $deleteSelector): void {
        $crawler = $this->createLiveComponent(MemoDefaultsHost::class, ['answersEveryAction' => $answersEveryAction])->render()->crawler();

        expect($crawler->filter('a[href="' . ($answersEveryAction ? MemoDefaultsHost::EVERY_ACTION_URL : MemoDefaultsHost::EDIT_URL) . '"]')->text())->toContain('Edit')
            ->and($crawler->filter($deleteSelector)->reduce(static fn($trigger): bool => str_contains($trigger->text(), 'Delete'))->count())->toBe(1)
            ->and($crawler->filter('button')->reduce(static fn($button): bool => str_contains($button->text(), 'Review'))->count())->toBe(1)
            ->and($crawler->filter('a[href="/visit"]')->text())->toContain('Visit');
    })->with([
        'a hook answering for its edit action' => [false, 'button[data-action]'],
        'a hook answering for every action' => [true, 'a[href="' . MemoDefaultsHost::EVERY_ACTION_URL . '"]'],
    ]);

    it('redirects after a run to the URL its hooks answer for its success or its failure', function (string $name, string $url): void {
        $this->createLiveComponent(MemoDefaultsHost::class)->callAction($name)->assertRedirect($url);
    })->with([
        'a success' => ['archive', '/memos/archived'],
        'a failure' => ['restore', '/memos/not-restored'],
    ]);

    it('hands an action that declares none the record, title, form, record class and label its hooks answer', function (): void {
        $tester = $this->createLiveComponent(MemoDefaultsHost::class);

        $triggers = $tester->render()->crawler()->filter('button');

        expect($triggers->reduce(static fn($button): bool => str_contains($button->text(), 'New memo entry'))->count())->toBe(1)
            ->and($triggers->reduce(static fn($button): bool => mb_trim($button->text()) === 'New memo')->count())->toBe(1);

        $tester->mountAction('view')->assertSchemaStateSet(['subject' => 'Ledger']);

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN)->text())->toContain('View the ledger');
    });
});

describe('a final host without schemas', function (): void {
    it('analyzes clean at level max in the context of a final action and table host that holds no schemas', function (): void {
        $project = WorkerDirectory::path() . '/storage/phpstan-actions';
        $root = dirname(__DIR__, 4);
        new Filesystem()->mkdir($project);
        file_put_contents($project . '/FinalActionHost.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace SylamentTests\PhpstanActions;

            use Sylament\Actions\Concerns\HasActions;
            use Sylament\Actions\Contracts\InteractsWithActions;
            use Sylament\Tables\Concerns\HasTable;
            use Sylament\Tables\Contracts\InteractsWithTable;
            use Sylament\Tables\Table;
            use Symfony\UX\LiveComponent\DefaultActionTrait;

            final class FinalActionHost implements InteractsWithActions, InteractsWithTable
            {
                use DefaultActionTrait;
                use HasActions;
                use HasTable;

                public function table(Table $table): Table
                {
                    return $table;
                }
            }
            PHP);
        file_put_contents($project . '/phpstan.neon', "includes:\n    - {$root}/phpstan.neon.dist\n\nparameters:\n    tmpDir: {$project}/cache\n");

        $phpstan = new Process([PHP_BINARY, $root . '/vendor/bin/phpstan', 'analyze', '--no-progress', '--memory-limit=2G', '--configuration=' . $project . '/phpstan.neon', $project . '/FinalActionHost.php', $root . '/packages/actions/src/Concerns/HasActions.php'], $root, timeout: 240);
        $phpstan->run();

        expect($phpstan->getOutput() . $phpstan->getErrorOutput())->toContain('[OK] No errors')
            ->and($phpstan->getExitCode())->toBe(0);
    });

    it('analyzes clean at level max in the context of a final action host that holds no table either', function (): void {
        $project = WorkerDirectory::path() . '/storage/phpstan-actions-tableless';
        $root = dirname(__DIR__, 4);
        new Filesystem()->mkdir($project);
        file_put_contents($project . '/FinalTablelessActionHost.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace SylamentTests\PhpstanActionsTableless;

            use Sylament\Actions\Action;
            use Sylament\Actions\Concerns\HasActions;
            use Sylament\Actions\Contracts\InteractsWithActions;
            use Symfony\UX\LiveComponent\DefaultActionTrait;

            final class FinalTablelessActionHost implements InteractsWithActions
            {
                use DefaultActionTrait;
                use HasActions;

                public function publishAction(): Action
                {
                    return Action::make('publish');
                }
            }
            PHP);
        file_put_contents($project . '/phpstan.neon', "includes:\n    - {$root}/phpstan.neon.dist\n\nparameters:\n    tmpDir: {$project}/cache\n");

        $phpstan = new Process([PHP_BINARY, $root . '/vendor/bin/phpstan', 'analyze', '--no-progress', '--memory-limit=2G', '--configuration=' . $project . '/phpstan.neon', $project . '/FinalTablelessActionHost.php', $root . '/packages/actions/src/Concerns/HasActions.php'], $root, timeout: 240);
        $phpstan->run();

        expect($phpstan->getOutput() . $phpstan->getErrorOutput())->toContain('[OK] No errors')
            ->and($phpstan->getExitCode())->toBe(0);
    });
});

describe('modals', function (): void {
    it('opens a modal for an action whose only content is its form, and answers that nothing opens while nothing is mounted', function (): void {
        $tester = $this->createLiveComponent(SchemaDeclarationHost::class);

        expect($tester->component()->mountedActionShouldOpenModal())->toBeFalse()
            ->and($tester->render()->crawler()->filter(Selectors::MOUNTED_MODAL)->count())->toBe(0);

        $tester->mountAction('listed')->assertActionMounted('listed');

        expect($tester->render()->crawler()->filter(Selectors::mountedModal(0) . Selectors::OPEN . ' ' . SchemasSelectors::boundTo('mountedActionsData.0.title'))->count())->toBe(1)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });
});

describe('authorization', function (): void {
    beforeEach(function (): void {
        $this->admin = new User('ada@example.com', ['ROLE_ADMIN']);
        $this->user = new User('bob@example.com');
        $this->propsOf = static fn(Testable $tester): array => json_decode((string) $tester->render()->crawler()->filter('[data-live-props-value]')->first()->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR);
        $this->mountedNames = fn(Testable $tester): array => array_column(($this->propsOf)($tester)['mountedActions'], 'name');
    });

    it('refuses a forged mount of an unauthorized action', function (string $name): void {
        $refused = $this->createLiveComponent(GuardedStackHost::class)->actingAs($this->user)->call('mountAction', ['name' => $name]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and(($this->mountedNames)($refused))->toBe([]);

        $this->createLiveComponent(GuardedStackHost::class)->actingAs($this->admin)->call('mountAction', ['name' => $name]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([$name]);
    })->with([
        'a hidden action' => ['publishNow'],
        'an action with a tooltip' => ['publishNowWithTooltip'],
        'an action with a notification' => ['publishNowWithNotification'],
    ]);

    it('refuses a forged call of an unauthorized action', function (): void {
        $this->createLiveComponent(GuardedStackHost::class)->actingAs($this->admin)->call('mountAction', ['name' => 'publishLater'])->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['publishLater']);

        $replayed = $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($this->admin)
            ->call('mountAction', ['name' => 'publishLater'])
            ->actingAs($this->user)
            ->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and(($this->mountedNames)($replayed))->toBe([]);
    });

    it('refuses an action under an unauthorized parent', function (): void {
        $granted = $this->createLiveComponent(GuardedStackHost::class)->actingAs($this->admin)->call('mountAction', ['name' => 'review'])->call('mountAction', ['name' => 'approve']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['approve mounted'])
            ->and(($this->mountedNames)($granted))->toBe(['review', 'approve']);

        $refused = $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($this->admin)
            ->call('mountAction', ['name' => 'review'])
            ->actingAs($this->user)
            ->call('mountAction', ['name' => 'approve']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and(($this->mountedNames)($refused))->toBe([]);
    });

    it('refuses a mounted stack once its user is no longer authorized', function (): void {
        $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($this->admin)
            ->call('mountAction', ['name' => 'review'])
            ->call('mountAction', ['name' => 'approve'])
            ->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['approve']);

        $replayed = $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($this->admin)
            ->call('mountAction', ['name' => 'review'])
            ->call('mountAction', ['name' => 'approve'])
            ->actingAs($this->user)
            ->call('callMountedAction');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and(($this->mountedNames)($replayed))->toBe([])
            ->and($replayed->render()->crawler()->filter(Selectors::MOUNTED_MODAL . Selectors::OPEN)->count())->toBe(0);
    });

    it('judges an authorization closure on the arguments the call merged', function (): void {
        $tester = $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($this->user)
            ->call('mountAction', ['name' => 'tune'])
            ->call('callMountedAction', ['arguments' => ['tone' => 'forged']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and(($this->mountedNames)($tester))->toBe(['tune']);

        $tester->call('callMountedAction', ['arguments' => ['tone' => 'loud']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['tune: loud'])
            ->and(($this->mountedNames)($tester))->toBe([]);
    });

    it("forgets a refused stack's schema before any state hook runs", function (): void {
        $tester = $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($this->admin)
            ->call('mountAction', ['name' => 'review'])
            ->set('mountedActionsData.0.note', 'Kept');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['note updated']);

        $tester->actingAs($this->user)->set('mountedActionsData.0.note', 'Forged');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and(($this->propsOf)($tester))->toMatchArray(['mountedActions' => [], 'mountedActionsData' => []]);
    });

    it('refuses a schema component method of a refused stack', function (): void {
        $tester = $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($this->admin)
            ->call('mountAction', ['name' => 'review'])
            ->call('callSchemaComponentMethod', ['componentKey' => 'mountedActionSchema0.greeter', 'method' => 'greet', 'arguments' => ['name' => 'Ada']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['greet: Ada']);

        $tester->actingAs($this->user)->call('callSchemaComponentMethod', ['componentKey' => 'mountedActionSchema0.greeter', 'method' => 'greet', 'arguments' => ['name' => 'Bob']]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($this->dispatchedBrowserEvents($tester, 'sy:schema-component-method-result'))->toBe([
                ['componentKey' => 'mountedActionSchema0.greeter', 'method' => 'greet', 'fileKey' => null, 'result' => null],
            ]);
    });

    it('refuses an upload into a refused stack', function (): void {
        $upload = static fn(Testable $tester): Testable => $tester->call(
            'uploadSchemaComponentFile',
            ['componentKey' => 'mountedActionSchema0.attachment', 'fileKey' => 'k1'],
            ['sylament_upload_k1' => new UploadedFile(__FILE__, 'note.txt', 'text/plain', test: true)],
        );

        $tester = $upload($this->createLiveComponent(GuardedStackHost::class)->actingAs($this->admin)->call('mountAction', ['name' => 'review']));

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['upload: k1 note.txt']);

        $upload($tester->actingAs($this->user));

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($this->dispatchedBrowserEvents($tester, 'sy:schema-component-method-result'))->toBe([
                ['componentKey' => 'mountedActionSchema0.attachment', 'method' => 'uploadSchemaComponentFile', 'fileKey' => 'k1', 'result' => null],
            ]);
    });
});
