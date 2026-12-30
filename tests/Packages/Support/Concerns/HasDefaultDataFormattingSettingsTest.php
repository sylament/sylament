<?php

declare(strict_types=1);

use Sylament\Infolists\Components\TextEntry;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Infolists\Selectors as InfolistsSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;

it("formats a money cell in the table's default currency, US dollars until one is set", function (): void {
    $table = Table::make(new class implements InteractsWithTable {
        use HasTable;
    })->defaultNumberLocale('en_US');
    $column = TextColumn::make('price')->money()->table($table)->record(['price' => 1234.5]);

    expect($this->renderViewComponent($column))->toContainElement(TablesSelectors::TEXT_ITEM, '$1,234.50')
        ->and($this->renderViewComponent($column->table($table->defaultCurrency('eur'))))->toContainElement(TablesSelectors::TEXT_ITEM, '€1,234.50');
});

it('formats a date, date-time and time cell by the default display formats', function (): void {
    $table = Table::make(new class implements InteractsWithTable {
        use HasTable;
    });
    $record = ['published' => '2024-01-05 13:04:05'];

    expect($this->renderViewComponent(TextColumn::make('published')->date()->table($table)->record($record)))->toContainElement(TablesSelectors::TEXT_ITEM, 'Jan 5, 2024')
        ->and($this->renderViewComponent(TextColumn::make('published')->dateTime()->table($table)->record($record)))->toContainElement(TablesSelectors::TEXT_ITEM, 'Jan 5, 2024 13:04:05')
        ->and($this->renderViewComponent(TextColumn::make('published')->time()->table($table)->record($record)))->toContainElement(TablesSelectors::TEXT_ITEM, '13:04:05');
});

it('formats a date, date-time and time cell by the display formats the table sets', function (): void {
    $table = Table::make(new class implements InteractsWithTable {
        use HasTable;
    })->defaultDateDisplayFormat('Y-m-d')->defaultDateTimeDisplayFormat('Y-m-d H:i')->defaultTimeDisplayFormat('g:i A');
    $record = ['published' => '2024-01-05 13:04:05'];

    expect($this->renderViewComponent(TextColumn::make('published')->date()->table($table)->record($record)))->toContainElement(TablesSelectors::TEXT_ITEM, '2024-01-05')
        ->and($this->renderViewComponent(TextColumn::make('published')->dateTime()->table($table)->record($record)))->toContainElement(TablesSelectors::TEXT_ITEM, '2024-01-05 13:04')
        ->and($this->renderViewComponent(TextColumn::make('published')->time()->table($table)->record($record)))->toContainElement(TablesSelectors::TEXT_ITEM, '1:04 PM');
});

it("formats numbers in the table's number locale, and in the process locale until one is set", function (): void {
    $processLocale = Locale::getDefault();
    Locale::setDefault('de_DE');

    try {
        $table = Table::make(new class implements InteractsWithTable {
            use HasTable;
        });
        $column = TextColumn::make('plays')->numeric()->table($table)->record(['plays' => 1234.5]);

        expect($this->renderViewComponent($column))->toContainElement(TablesSelectors::TEXT_ITEM, '1.234,5')
            ->and($this->renderViewComponent($column->table($table->defaultNumberLocale('en_US'))))->toContainElement(TablesSelectors::TEXT_ITEM, '1,234.5');
    } finally {
        Locale::setDefault($processLocale);
    }
});

describe('a nested schema', function (): void {
    it("answers what the schema around it was told, the root's own call beating a configureUsing() default", function (string $setter, string $getter, string $configured, string $told): void {
        Schema::configureUsing(static fn(Schema $schema): Schema => $schema->{$setter}($configured));
        $schema = Schema::make()->{$setter}($told)->components([Section::make()->components([Group::make([])])]);
        $section = $schema->getComponents()[0]->getChildSchema();

        expect($section->{$getter}())->toBe($told)
            ->and($section->getComponents()[0]->getChildSchema()->{$getter}())->toBe($told);
    })->with([
        'currency' => ['defaultCurrency', 'getDefaultCurrency', 'eur', 'gbp'],
        'date format' => ['defaultDateDisplayFormat', 'getDefaultDateDisplayFormat', 'd.m.Y', 'Y/m/d'],
        'date-time format' => ['defaultDateTimeDisplayFormat', 'getDefaultDateTimeDisplayFormat', 'd.m.Y H:i', 'Y/m/d H:i'],
        'time format' => ['defaultTimeDisplayFormat', 'getDefaultTimeDisplayFormat', 'G:i', 'g:i A'],
        'number locale' => ['defaultNumberLocale', 'getDefaultNumberLocale', 'de_DE', 'sk_SK'],
    ]);

    it("formats an entry inside a section in the root's currency, or in the configureUsing() one where the root sets none", function (): void {
        Schema::configureUsing(static fn(Schema $schema): Schema => $schema->defaultCurrency('eur')->defaultNumberLocale('en_US'));
        $section = static fn(): array => [Section::make()->components([TextEntry::make('price')->money()])];

        expect($this->renderViewComponent(Schema::make()->record(['price' => 12])->defaultCurrency('gbp')->components($section())))
            ->toContainElement(InfolistsSelectors::TEXT_ITEM, '£12.00')
            ->and($this->renderViewComponent(Schema::make()->record(['price' => 12])->components($section())))
            ->toContainElement(InfolistsSelectors::TEXT_ITEM, '€12.00');
    });

    it('answers a configureUsing() default that no schema overrode', function (): void {
        Schema::configureUsing(static fn(Schema $schema): Schema => $schema->defaultCurrency('eur'));
        $schema = Schema::make()->components([Section::make()->components([])]);

        expect($schema->getComponents()[0]->getChildSchema()->getDefaultCurrency())->toBe('eur');
    });

    it('answers for itself and below it what a schema handed to a component was told', function (): void {
        $inner = Schema::make()->defaultCurrency('chf')->components([Group::make([])]);
        $schema = Schema::make()->defaultCurrency('gbp')->components([Section::make()->components($inner)]);
        $section = $schema->getComponents()[0]->getChildSchema();

        expect($section->getDefaultCurrency())->toBe('chf')
            ->and($section->getComponents()[0]->getChildSchema()->getDefaultCurrency())->toBe('chf');
    });

    it('answers the shipped defaults when nothing sets any', function (): void {
        $nested = Schema::make()->components([Section::make()->components([])])->getComponents()[0]->getChildSchema();

        expect([
            $nested->getDefaultCurrency(),
            $nested->getDefaultDateDisplayFormat(),
            $nested->getDefaultDateTimeDisplayFormat(),
            $nested->getDefaultTimeDisplayFormat(),
            $nested->getDefaultNumberLocale(),
        ])->toBe(['usd', 'M j, Y', 'M j, Y H:i:s', 'H:i:s', null]);
    });
});
