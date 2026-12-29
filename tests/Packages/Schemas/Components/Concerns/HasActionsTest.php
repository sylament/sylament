<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\Testing\Testable;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Text;
use Sylament\Tests\Fixtures\Actions\Authorization\GuardedStackHost;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Schemas\HookLog;

describe('registration', function (): void {
    it('answers its main action by a blank name, stamped with itself, before anything else read its actions', function (): void {
        $text = Text::make('Total')->action($open = Action::make('open'));

        expect($text->getAction())->toBe($open)
            ->and($open->getSchemaComponent())->toBe($text);
    });

    it('finds each action it registers by name, stamped with itself, and keeps them when its main action is cleared', function (): void {
        $text = Text::make('Total')
            ->registerActions([Action::make('edit')])
            ->action(Action::make('open'))
            ->action(null);

        expect($text->getAction())->toBeNull()
            ->and($text->getAction('edit')?->getSchemaComponent())->toBe($text)
            ->and($text->getAction('open')?->getSchemaComponent())->toBe($text)
            ->and($text->getAction('missing'))->toBeNull();
    });

    it('stamps a group it prepares with itself, so the actions of the group answer it', function (): void {
        $text = Text::make('Total');

        $text->prepareActionGroup(ActionGroup::make([$export = Action::make('export')]));

        expect($export->getSchemaComponent())->toBe($text);
    });

    it('stamps a main action it was given after its actions were read', function (): void {
        $text = Text::make('Total');
        $text->getActions();

        expect($text->action(Action::make('open'))->getAction()?->getSchemaComponent())->toBe($text);
    });
});

describe('an action shared between components', function (): void {
    it('gives each component an object of its own, bound to it, for an action a closure returns to both', function (): void {
        $shared = Action::make('edit');
        $first = Text::make('First')->registerActions([static fn(): Action => $shared]);
        $second = Text::make('Second')->registerActions([static fn(): Action => $shared]);

        $firstAction = $first->getAction('edit');
        $secondAction = $second->getAction('edit');

        expect($firstAction)->not->toBe($secondAction)
            ->and($firstAction?->getSchemaComponent())->toBe($first)
            ->and($secondAction?->getSchemaComponent())->toBe($second);
    });

    it('binds the main action two components were given to the one asked for it', function (): void {
        $shared = Action::make('open');
        $first = Text::make('First')->action($shared);
        $second = Text::make('Second')->action($shared);

        expect($first->getAction()?->getSchemaComponent())->toBe($first)
            ->and($second->getAction()?->getSchemaComponent())->toBe($second)
            ->and($first->getAction()?->getSchemaComponent())->toBe($first);
    });

    it('gives each component a group of its own for one group prepared for both', function (): void {
        $group = ActionGroup::make([Action::make('export')]);
        $first = Text::make('First');
        $second = Text::make('Second');

        $firstGroup = $first->prepareActionGroup($group);
        $secondGroup = $second->prepareActionGroup($group);

        expect($firstGroup->getFlatActions()['export']->getSchemaComponent())->toBe($first)
            ->and($secondGroup->getFlatActions()['export']->getSchemaComponent())->toBe($second);
    });
});

describe('a clone', function (): void {
    it('holds its main action and the registered one as one object of its own', function (): void {
        $original = Text::make('Total')->action($open = Action::make('open'));
        $original->getActions();

        $clone = $original->getClone();

        expect($clone->getAction())->toBe($clone->getAction('open'))
            ->and($clone->getAction())->not->toBe($open)
            ->and($clone->getAction()?->getSchemaComponent())->toBe($clone)
            ->and($open->getSchemaComponent())->toBe($original);
    });

    it('holds affix actions of its own, though the original had read its own', function (): void {
        $original = TextInput::make('code')->prefixAction(Action::make('clear'))->suffixAction(Action::make('copy'));
        $original->getActions();

        $clone = $original->getClone();

        expect($clone->getAction('clear')?->getSchemaComponent())->toBe($clone)
            ->and($clone->getAction('copy')?->getSchemaComponent())->toBe($clone)
            ->and($original->getAction('copy')?->getSchemaComponent())->toBe($original);
    });

    it('binds the actions of the modal of its action to itself', function (): void {
        $original = Text::make('Total')->action(
            Action::make('edit')
                ->registerModalActions([Action::make('confirm')])
                ->extraModalFooterActions([Action::make('reset')]),
        );
        $original->getAction()?->getModalActions();

        $clone = $original->getClone();
        $action = $clone->getAction();

        expect($action?->getModalAction('confirm')?->getSchemaComponent())->toBe($clone)
            ->and($action?->getModalFooterActions()['reset']->getSchemaComponent())->toBe($clone);
    });
});

describe('modal actions', function (): void {
    it('descends into the modal actions of an action by a dotted or a listed path, and answers nothing for a miss on the way', function (): void {
        $text = Text::make('Total')->registerActions([
            Action::make('edit')->registerModalActions([Action::make('confirm')]),
        ]);

        expect($text->getAction('edit.confirm')?->getName())->toBe('confirm')
            ->and($text->getAction('edit.confirm')?->getSchemaComponent())->toBe($text)
            ->and($text->getAction(['edit', 'confirm'])?->getName())->toBe('confirm')
            ->and($text->getAction(['edit', 'confirm'])?->getSchemaComponent())->toBe($text)
            ->and($text->getAction('edit.missing'))->toBeNull()
            ->and($text->getAction('missing.confirm'))->toBeNull();
    });

    it("refuses a modal action reached through an unauthorized parent's name", function (): void {
        $forge = fn(User $user): Testable => $this->createLiveComponent(GuardedStackHost::class)
            ->actingAs($user)
            ->call('mountAction', ['name' => 'edit.confirm', 'context' => ['schemaComponent' => 'form.title']]);

        $forge(new User('ada@example.com', ['ROLE_ADMIN']));

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['confirm']);

        $forge(new User('bob@example.com'));

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });
});

describe('cache', function (): void {
    it('keeps the actions it read until it is cached again, the last of a name winning and a closure giving several or none', function (): void {
        $text = Text::make('Total')->registerActions([
            Action::make('edit')->label('First'),
            static fn(): array => [Action::make('copy'), Action::make('edit')->label('Second')],
            static fn(): null => null,
        ]);

        expect(array_keys($text->getActions()))->toBe(['edit', 'copy'])
            ->and($text->getAction('edit')?->getLabel())->toBe('Second');

        $text->registerActions([Action::make('print')]);

        expect($text->hasAction('print'))->toBeFalse()
            ->and(array_keys($text->cacheActions()))->toBe(['edit', 'copy', 'print'])
            ->and($text->hasAction('print'))->toBeTrue();
    });
});

describe('merging', function (): void {
    it("finds a field's prefix and suffix actions by name, an action it registers under the same name winning", function (): void {
        $field = TextInput::make('code')
            ->prefixAction($clear = Action::make('clear'))
            ->suffixAction(Action::make('copy'))
            ->registerActions([$registered = Action::make('copy')->label('Registered')]);

        expect($field->getAction('clear'))->toBe($clear)
            ->and($field->getAction('copy'))->toBe($registered);
    });

    it("finds a repeater's extra item actions by name, an action it registers under the same name winning", function (): void {
        $repeater = Repeater::make('lines')
            ->extraItemActions([$duplicate = Action::make('duplicate'), Action::make('copy')])
            ->registerActions([$registered = Action::make('copy')->label('Registered')]);

        expect($repeater->getAction('duplicate'))->toBe($duplicate)
            ->and($repeater->getAction('copy'))->toBe($registered);
    });
});
