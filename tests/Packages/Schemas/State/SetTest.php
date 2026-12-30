<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\State\Casts\BooleanStateCast;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\RecordMappingHost;
use Sylament\Tests\Fixtures\Schemas\WriterForm;

it('writes the field a path leads to through that field, so the host holds the value it stores', function (): void {
    $tester = $this->createLiveComponent(WriterForm::class)
        ->fillForm(['cast' => 'go'])
        ->assertFormSet(['subscribed' => true]);

    expect($tester->component()->data['subscribed'])->toBe(1);
});

it('writes the value a closure answers, and answers it', function (): void {
    $this->createLiveComponent(WriterForm::class)
        ->fillForm(['evaluated' => 'go'])
        ->assertFormSet(['target' => 'From a closure', 'echo' => 'From a closure']);
});

it('runs the update hooks of the field it writes only when asked, and never those of the component around it', function (): void {
    $tester = $this->createLiveComponent(WriterForm::class)
        ->fillForm(['quiet' => 'go'])
        ->assertFormSet(['target' => 'Quiet']);

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);

    $tester->fillForm(['loud' => 'go'])->assertFormSet(['box' => ['inner' => 'Loud']]);

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['inner']);
});

it('writes a path no field owns on the host', function (): void {
    $this->createLiveComponent(WriterForm::class)
        ->fillForm(['stray' => 'go'])
        ->assertFormSet(['extra' => 'Written']);
});

it('writes a path inside its own component on the host as it is, unless told to search that component too', function (): void {
    $tester = $this->createLiveComponent(WriterForm::class)
        ->fillForm(['settings' => ['trigger' => 'go'], 'options' => ['trigger' => 'go']]);

    expect($tester->component()->data['settings']['flag'])->toBeFalse()
        ->and($tester->component()->data['options']['flag'])->toBe(0);
});

it('writes what fields lie beneath a path as it does without the component that only displays there', function (Closure $components, array $data): void {
    $host = new RecordMappingHost();
    $host->mapping(TextInput::make('writer'), ...$components())->fill(['meta' => ['code' => '4711']]);

    $host->getSchema()->getComponentByStatePath('data.writer')->makeSetUtility()('meta', ['code' => 'New']);

    expect($host->data)->toBe($data);
})->with([
    'none' => [static fn(): array => [TextInput::make('meta.code')], ['meta' => ['code' => 'New'], 'writer' => null]],
    'one before them' => [static fn(): array => [DisplayOnlyComponent::make('meta'), TextInput::make('meta.code')], ['meta' => ['code' => 'New'], 'writer' => null]],
    'one after them' => [static fn(): array => [TextInput::make('meta.code'), DisplayOnlyComponent::make('meta')], ['meta' => ['code' => 'New'], 'writer' => null]],
    'one around them' => [static fn(): array => [DisplayOnlyComponent::make('meta')->components([TextInput::make('code')])], ['meta' => ['code' => 'New'], 'writer' => null]],
    'one before those a closure chooses' => [static fn(): array => [DisplayOnlyComponent::make('meta'), Section::make()->components(static fn(): array => [TextInput::make('meta.code')])], ['meta' => ['code' => 'New'], 'writer' => null]],
    'a layout of displays before them' => [static fn(): array => [Group::make([DisplayOnlyComponent::make('note')])->statePath('meta'), TextInput::make('meta.code')], ['meta' => ['code' => 'New'], 'writer' => null]],
]);

it('writes the field of a path a component before it only displays, and nothing at a path one alone displays', function (): void {
    $host = new RecordMappingHost();
    $host->mapping(
        DisplayOnlyComponent::make('flag'),
        TextInput::make('flag')->stateCast(new BooleanStateCast(isStoredAsInt: true)),
        DisplayOnlyComponent::make('note'),
        $writer = TextInput::make('writer'),
    );
    $host->getSchema()->fill();

    $writer->makeSetUtility()('flag', true);
    $writer->makeSetUtility()('note', 'Written');

    expect($host->data)->toBe(['flag' => 1, 'writer' => null]);
});
