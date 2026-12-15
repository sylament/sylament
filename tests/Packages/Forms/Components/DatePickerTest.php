<?php

declare(strict_types=1);

use Sylament\Forms\Components\DatePicker;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Tests\Fixtures\Forms\Record\StampedNote;
use Sylament\Tests\Fixtures\Schemas\Record\ManuscriptObjectKinds;

it('renders a date input with no step and reads its state as Y-m-d', function (): void {
    $host = $this->validatingRecordMappingHost();
    $schema = $host->mapping(DatePicker::make('publishedOn'));
    $host->data = ['publishedOn' => '2026-08-18'];

    expect($this->renderSchemaComponent(DatePicker::make('publishedOn')))->toContainElement('input[name="publishedOn"][type="date"]:not([step])')
        ->and($schema->getState())->toBe(['publishedOn' => '2026-08-18']);
});

it('widens a bound carrying a time to its whole day, the day its min or max attribute offers', function (Closure $field, string $attribute, string $inside, string $outside, string $message): void {
    $host = $this->validatingRecordMappingHost();
    $schema = $host->mapping($field());
    $host->data = ['publishedOn' => $inside];

    expect($this->renderSchemaComponent($field()))->toContainElement($attribute)
        ->and($host->validateSchema($schema))->toBeNull();

    $host->data = ['publishedOn' => $outside];

    expect(fn() => $host->validateSchema($schema))->toThrow(function (ValidationException $exception) use ($message): void {
        expect($exception->getErrors())->toBe(['data.publishedOn' => [$message]]);
    });
})->with([
    'minDate' => [fn(): DatePicker => DatePicker::make('publishedOn')->minDate('2026-01-01 08:00:00'), 'input[name="publishedOn"][min="2026-01-01"]', '2026-01-01', '2025-12-31', 'This value must be on or after 2026-01-01 00:00:00.'],
    'maxDate' => [fn(): DatePicker => DatePicker::make('publishedOn')->maxDate('2026-01-01 08:00:00'), 'input[name="publishedOn"][max="2026-01-01"]', '2026-01-01', '2026-01-02', 'This value must be on or before 2026-01-01 23:59:59.'],
    'a date object on another day in the default timezone' => [fn(): DatePicker => DatePicker::make('publishedOn')->minDate(new DateTimeImmutable('2026-01-01 23:00:00', new DateTimeZone('America/New_York'))), 'input[name="publishedOn"][min="2026-01-01"]', '2026-01-01', '2025-12-31', 'This value must be on or after 2026-01-01 00:00:00.'],
]);

it('shows and hands back the same day under any timezone(), because a date has no clock to move', function (string $timezone): void {
    $host = $this->validatingRecordMappingHost();
    $schema = $host->mapping(DatePicker::make('publishedAt')->timezone($timezone))->record(StampedNote::class);

    $schema->fill(new StampedNote('2026-01-02'));

    expect($host->data['publishedAt'])->toBe('2026-01-02')
        ->and($schema->getData()->publishedAt)->toBe('2026-01-02');

    $schema->fill(new StampedNote($schema->getData()->publishedAt));

    expect($schema->getData()->publishedAt)->toBe('2026-01-02');
})->with([
    'ahead of the default timezone' => ['Asia/Tokyo'],
    'behind the default timezone' => ['America/New_York'],
    'the default timezone' => ['UTC'],
]);

it('reads a day the user typed as that day, ahead of or behind the default timezone', function (string $timezone): void {
    $host = $this->validatingRecordMappingHost();
    $schema = $host->mapping(DatePicker::make('publishedAt')->timezone($timezone))->record(StampedNote::class);
    $host->data = ['publishedAt' => '2026-01-02'];

    expect($schema->getData()->publishedAt)->toBe('2026-01-02')
        ->and($schema->getState())->toBe(['publishedAt' => '2026-01-02']);
})->with([
    'ahead of the default timezone' => ['Asia/Tokyo'],
    'behind the default timezone' => ['America/New_York'],
]);

it('keeps the day of a date object at midnight of the default timezone under timezone()', function (): void {
    $host = $this->validatingRecordMappingHost();
    $schema = $host->mapping(DatePicker::make('immutableAt')->timezone('Asia/Tokyo'))->record(ManuscriptObjectKinds::class);
    $record = new ManuscriptObjectKinds();
    $record->immutableAt = new DateTimeImmutable('2026-01-02', new DateTimeZone(date_default_timezone_get()));

    $schema->fill($record);

    expect($host->data['immutableAt'])->toBe('2026-01-02')
        ->and($schema->getData()->immutableAt?->format('Y-m-d H:i:s'))->toBe('2026-01-02 00:00:00');
});

it('keeps the timezone() of a date-only control whose format spells an epoch, since an epoch has no calendar date of its own', function (): void {
    $host = $this->validatingRecordMappingHost();
    $schema = $host->mapping(DatePicker::make('publishedAt')->format('U')->timezone('America/New_York'))->record(StampedNote::class);
    $host->data = ['publishedAt' => '2026-01-02'];

    expect($schema->getData()->publishedAt)->toBe((string) new DateTimeImmutable('2026-01-02 00:00:00', new DateTimeZone('America/New_York'))->getTimestamp());
});
