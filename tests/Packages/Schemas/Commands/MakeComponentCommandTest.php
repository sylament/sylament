<?php

declare(strict_types=1);

use Sylament\Schemas\Commands\MakeComponentCommand;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Text;
use Sylament\Support\DependencyInjection\ComponentResolver;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->source = $this->mapMakerNamespace();
    $this->templates = $this::makerProject() . '/templates';
    $this->tester = fn() => $this->makerTester(new MakeComponentCommand($this->templates));
});

it('writes a component class in App\Sylament\Schemas\Components, with its own make(), and its template under the templates directory', function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'InlineSection'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Schemas/Components/InlineSection.php"))->toContain(
        'namespace App\Sylament\Schemas\Components;',
        'use ' . Component::class . ';',
        'class InlineSection extends Component',
        "protected string \$template = 'sylament/schemas/components/inline-section.html.twig';",
        'public static function make(): static',
    )
        ->and((string) file_get_contents("{$this->templates}/sylament/schemas/components/inline-section.html.twig"))->toContain('component.getChildSchema')
        ->and($tester->getDisplay())->toContain('Success!', 'Add InlineSection::make()->components([...]) to a schema, then shape its markup in ' . "{$this->templates}/sylament/schemas/components/inline-section.html.twig");
});

it('takes a class name in a sub-namespace, which the template path follows', function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'Admin/Banner'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Schemas/Components/Admin/Banner.php"))->toContain('namespace App\Sylament\Schemas\Components\Admin;', "'sylament/schemas/components/admin/banner.html.twig'")
        ->and("{$this->templates}/sylament/schemas/components/admin/banner.html.twig")->toBeFile();
});

it('refuses an existing component and its template unless --force, before it writes anything', function (): void {
    $tester = ($this->tester)();
    $tester->execute(['name' => 'Callout'], ['interactive' => false]);

    expect(fn() => $tester->execute(['name' => 'Callout'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, "{$this->source}/Sylament/Schemas/Components/Callout.php, {$this->templates}/sylament/schemas/components/callout.html.twig already exist: run the command again with --force to overwrite them.");

    file_put_contents("{$this->templates}/sylament/schemas/components/callout.html.twig", 'edited');
    $tester->execute(['name' => 'Callout', '--force' => true], ['interactive' => false]);

    expect((string) file_get_contents("{$this->templates}/sylament/schemas/components/callout.html.twig"))->toContain('component.getChildSchema');
});

it('generates a component that renders unedited, wrapping its child schema', function (): void {
    ($this->tester)()->execute(['name' => 'RenderedSection'], ['interactive' => false]);
    $this::getContainer()->get('twig.loader.native_filesystem')->addPath($this->templates);

    $class = 'App\Sylament\Schemas\Components\RenderedSection';

    $registered = ComponentResolver::resolve();
    // The application's `App\` glob registers a generated class; the suite maps none.
    ComponentResolver::setInstance(new ComponentResolver());

    try {
        $crawler = $this->renderSchemaComponent($class::make()->id('wrapper')->components([Text::make('Inside')]));
    } finally {
        ComponentResolver::setInstance($registered);
    }

    expect($crawler)->toContainElement('div#wrapper', 'Inside');
});

it('writes the component class and the template that the custom components page shows', function (): void {
    ($this->tester)()->execute(['name' => 'Card'], ['interactive' => false]);

    $page = DocumentationFiles::repositoryRoot() . '/docs/public/schemas/custom-components';

    expect(file_get_contents("{$page}/card.php"))->toBe(file_get_contents("{$this->source}/Sylament/Schemas/Components/Card.php") . "\nreturn Card::class;\n")
        ->and(file_get_contents("{$page}/card-template.html.twig"))->toBe(file_get_contents("{$this->templates}/sylament/schemas/components/card.html.twig"));
});
