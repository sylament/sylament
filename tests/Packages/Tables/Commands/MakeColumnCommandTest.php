<?php

declare(strict_types=1);

use Sylament\Support\DependencyInjection\ComponentResolver;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Commands\MakeColumnCommand;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Sylament\Tests\Fixtures\Forms\PlainSuit;
use Sylament\Tests\Fixtures\Tables\SwatchTone;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->source = $this->mapMakerNamespace();
    $this->templates = $this::makerProject() . '/templates';
    $this->tester = fn() => $this->makerTester(new MakeColumnCommand($this->templates));
});

it('writes a column class in App\Sylament\Tables\Columns and its template under the templates directory, and names the next step', function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'StatusSwitcherColumn'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Tables/Columns/StatusSwitcherColumn.php"))->toContain(
        'namespace App\Sylament\Tables\Columns;',
        'use ' . Column::class . ';',
        'class StatusSwitcherColumn extends Column',
        "protected string \$template = 'sylament/tables/columns/status-switcher-column.html.twig';",
    )
        ->and((string) file_get_contents("{$this->templates}/sylament/tables/columns/status-switcher-column.html.twig"))->toContain('component.getState')
        ->and($tester->getDisplay())->toContain('Success!', "Add StatusSwitcherColumn::make('<property>') to a table's columns, then shape its cell in {$this->templates}/sylament/tables/columns/status-switcher-column.html.twig");
});

it('takes a class name in a sub-namespace, which the template path follows', function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'Admin\\Shout'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Tables/Columns/Admin/Shout.php"))->toContain('namespace App\Sylament\Tables\Columns\Admin;', "'sylament/tables/columns/admin/shout.html.twig'")
        ->and("{$this->templates}/sylament/tables/columns/admin/shout.html.twig")->toBeFile();
});

it('refuses an existing column and its template unless --force, before it writes anything', function (): void {
    $tester = ($this->tester)();
    $tester->execute(['name' => 'Dial'], ['interactive' => false]);

    expect(fn() => $tester->execute(['name' => 'Dial'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, "{$this->source}/Sylament/Tables/Columns/Dial.php, {$this->templates}/sylament/tables/columns/dial.html.twig already exist: run the command again with --force to overwrite them.");

    file_put_contents("{$this->templates}/sylament/tables/columns/dial.html.twig", 'edited');
    $tester->execute(['name' => 'Dial', '--force' => true], ['interactive' => false]);

    expect((string) file_get_contents("{$this->templates}/sylament/tables/columns/dial.html.twig"))->toContain('component.getState');
});

it("generates a column that renders unedited, printing its state: a backed enum's value, a pure enum's name and a date as a date, never the object", function (mixed $state, string $printed): void {
    ($this->tester)()->execute(['name' => 'RenderedTone'], ['interactive' => false]);
    $this::getContainer()->get('twig.loader.native_filesystem')->addPath($this->templates);

    $class = 'App\Sylament\Tables\Columns\RenderedTone';
    $registered = ComponentResolver::resolve();
    // The application's `App\` glob registers a generated class; the suite maps none.
    ComponentResolver::setInstance(new ComponentResolver());

    try {
        $crawler = $this->renderViewComponent($class::make('tone')->state($state));
    } finally {
        ComponentResolver::setInstance($registered);
    }

    expect($crawler)->toContainElement('div', $printed);
})->with([
    'a backed enum' => [SwatchTone::BrandBlue, 'brand-blue'],
    'a pure enum' => [PlainSuit::Hearts, 'Hearts'],
    'a date' => [new DateTimeImmutable('2024-03-05 12:00:00'), 'March 5, 2024 12:00'],
    'a scalar' => ['orbit', 'orbit'],
]);

it('writes the column class and the template that the custom columns page shows', function (): void {
    ($this->tester)()->execute(['name' => 'ProgressColumn'], ['interactive' => false]);

    $page = DocumentationFiles::repositoryRoot() . '/docs/public/tables/custom-columns';

    expect(file_get_contents("{$page}/progress-column.php"))->toBe(file_get_contents("{$this->source}/Sylament/Tables/Columns/ProgressColumn.php") . "\nreturn ProgressColumn::class;\n")
        ->and(file_get_contents("{$page}/progress-column-template.html.twig"))->toBe(file_get_contents("{$this->templates}/sylament/tables/columns/progress-column.html.twig"));
});
