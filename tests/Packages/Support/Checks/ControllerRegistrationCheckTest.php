<?php

declare(strict_types=1);

use Sylament\Support\Checks\ControllerRegistrationCheck;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Infrastructure\WorkerDirectory;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-controllers';
    $this->writeCheckProject($this->project);
    $this->packages = [
        'sylament/forms' => ['type' => 'symfony-bundle'],
        'acme/fake-plugin' => ['type' => 'symfony-bundle', 'requires' => ['sylament/forms']],
        'symfony/ux-live-component' => [],
    ];
    $this->declare = function (string $package, array $controllers): void {
        $this->dumpProjectFiles($this->project, ["vendor/{$package}/assets/package.json" => json_encode(['symfony' => ['controllers' => $controllers]], JSON_THROW_ON_ERROR)]);
    };
    $this->register = function (array $controllers): void {
        $this->dumpProjectFiles($this->project, ['assets/controllers.json' => json_encode(['controllers' => $controllers, 'entrypoints' => []], JSON_THROW_ON_ERROR)]);
    };
    $this->check = fn(): array => $this::findings(new ControllerRegistrationCheck(), $this->project, $this->packages);
    $enabled = ['enabled' => true, 'fetch' => 'eager'];
    $this->enabled = $enabled;
});

it('reports the controllers a Sylament package declares and controllers.json lacks as one error naming them and the repair', function (): void {
    ($this->declare)('sylament/forms', ['select' => $this->enabled, 'file-upload' => $this->enabled, 'repeater' => $this->enabled]);
    ($this->register)(['@sylament/forms' => ['repeater' => $this->enabled]]);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('select, file-upload controllers of sylament/forms')
        ->and($findings[0]->fix)->toContain('sylament:install', 'composer update "sylament/*"');
});

it("reports a controller a plugin declares and controllers.json lacks as a warning, since sylament:install does not read plugins", function (): void {
    ($this->declare)('acme/fake-plugin', ['ticker' => $this->enabled]);
    ($this->register)([]);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('ticker controller of acme/fake-plugin')
        ->and($findings[0]->fix)->toContain('"symfony-ux" keyword', '"@acme/fake-plugin"');
});

it('reports a missing controller of symfony/ux-live-component as an error, since the install adds it too', function (): void {
    ($this->declare)('symfony/ux-live-component', ['live' => $this->enabled]);
    ($this->register)([]);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('live controller of symfony/ux-live-component')
        ->and($findings[0]->fix)->toContain('composer update symfony/ux-live-component');
});

it('reports a controller that controllers.json sets to disabled and the package declares enabled, an error for a Sylament package and a warning for a plugin', function (string $package, Severity $severity, string $fix): void {
    ($this->declare)($package, ['select' => $this->enabled, 'repeater' => $this->enabled]);
    ($this->register)(["@{$package}" => ['select' => ['enabled' => false, 'fetch' => 'eager'], 'repeater' => $this->enabled]]);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe($severity)
        ->and($findings[0]->message)->toContain('"enabled" to false', "select controller of {$package}")
        ->and($findings[0]->fix)->toContain($fix);
})->with([
    'a Sylament package' => ['sylament/forms', Severity::Error, 'sylament:install keeps'],
    'a plugin' => ['acme/fake-plugin', Severity::Warning, 'sylament:install keeps'],
]);

it('leaves out a controller the package declares disabled and finds nothing when every enabled one is registered', function (): void {
    ($this->declare)('sylament/forms', ['select' => $this->enabled, 'mercure' => ['enabled' => false, 'fetch' => 'eager']]);
    ($this->register)(['@sylament/forms' => ['select' => $this->enabled]]);

    expect(($this->check)())->toBe([]);
});

it('reports a missing controllers.json once, counting the controllers the packages declare, and finds nothing when none is declared', function (): void {
    ($this->declare)('sylament/forms', ['select' => $this->enabled, 'file-upload' => $this->enabled]);
    ($this->declare)('acme/fake-plugin', ['ticker' => $this->enabled]);
    unlink("{$this->project}/assets/controllers.json");

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('assets/controllers.json is missing', 'none of the 3 controllers');

    unlink("{$this->project}/vendor/sylament/forms/assets/package.json");
    unlink("{$this->project}/vendor/acme/fake-plugin/assets/package.json");

    expect(($this->check)())->toBe([]);
});

it('leaves a package whose package.json is no valid JSON unchecked, and checks the others', function (): void {
    ($this->declare)('sylament/forms', ['select' => $this->enabled]);
    $this->dumpProjectFiles($this->project, ['vendor/acme/fake-plugin/assets/package.json' => '{"symfony": ']);
    ($this->register)([]);

    $findings = ($this->check)();

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('select controller of sylament/forms');
});
