<?php

declare(strict_types=1);

use Sylament\Panels\Checks\CatalogueFormatCheck;
use Sylament\Panels\Checks\Severity;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-catalogues';
    $this->packages = [
        'sylament/actions' => ['type' => 'symfony-bundle'],
        'acme/fake-plugin' => ['type' => 'symfony-bundle', 'requires' => ['sylament/forms']],
        'acme/other' => ['type' => 'symfony-bundle'],
    ];
    $this->dumpProjectFiles($this->project, [
        'vendor/sylament/actions/translations/sylament-actions+intl-icu.en.yaml' => "create:\n    label: 'New {label}'\n",
        'vendor/sylament/actions/translations/validators.en.yaml' => "'Too short.': 'Too short.'\n",
        'vendor/acme/fake-plugin/translations/acme-fake+intl-icu.en.yaml' => "ticker:\n    label: 'Ticker {name}'\n",
        'vendor/acme/other/translations/acme-other+intl-icu.en.yaml' => "label: 'Other'\n",
    ]);
    $this->check = fn (?array $parameters = null): array => array_values([...new CatalogueFormatCheck(new ParameterBag($parameters ?? ['translator.default_path' => $this->project . '/translations']))->check($this::checkContext($this->project, $this->packages, new PanelRegistry([])))]);
});

it('reports an application catalogue that overrides a Sylament domain without +intl-icu as an error naming the rename', function (): void {
    $this->dumpProjectFiles($this->project, ['translations/sylament-actions.sk.yaml' => "create:\n    label: 'Vytvoriť {label}'\n"]);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('translations/sylament-actions.sk.yaml', '"sylament-actions"', 'sylament/actions', '+intl-icu')
        ->and($findings[0]->fix)->toBe('Rename it to translations/sylament-actions+intl-icu.sk.yaml.');
});

it("reports the same override of a plugin's ICU domain as a warning, since the plugin is a third party's", function (): void {
    $this->dumpProjectFiles($this->project, ['translations/acme-fake.sk.yaml' => "ticker:\n    label: 'Tikač {name}'\n"]);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('acme/fake-plugin')
        ->and($findings[0]->fix)->toBe('Rename it to translations/acme-fake+intl-icu.sk.yaml.');
});

it('finds nothing in a catalogue that is named +intl-icu, belongs to no shipped ICU domain, or is a validators catalogue', function (): void {
    $this->dumpProjectFiles($this->project, [
        'translations/sylament-actions+intl-icu.sk.yaml' => "create:\n    label: 'Vytvoriť {label}'\n",
        'translations/validators.sk.yaml' => "'Too short.': 'Príliš krátke.'\n",
        'translations/messages.sk.yaml' => "greeting: 'Ahoj'\n",
        'translations/acme-other.sk.yaml' => "label: 'Iné'\n",
    ]);

    expect(($this->check)())->toBe([]);
});

it('finds nothing when the translator is off or the application has no translations directory', function (): void {
    $this->dumpProjectFiles($this->project, ['translations/sylament-actions.sk.yaml' => "create:\n    label: 'Vytvoriť {label}'\n"]);

    expect(($this->check)([]))->toBe([])
        ->and(($this->check)(['translator.default_path' => $this->project . '/missing']))->toBe([]);
});
