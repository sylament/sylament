<?php

declare(strict_types=1);

use Sylament\Forms\Commands\MakeFieldCommand;
use Sylament\Support\DependencyInjection\ComponentResolver;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Sylament\Tests\Fixtures\Forms\Selectors;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->source = $this->mapMakerNamespace();
    $this->templates = $this::makerProject() . '/templates';
    $this->tester = fn() => $this->makerTester(new MakeFieldCommand($this->templates));
});

it('writes a field class in App\Sylament\Forms\Components and its template under the templates directory, and names the next step', function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'RangeSlider'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Forms/Components/RangeSlider.php"))->toContain(
        'namespace App\Sylament\Forms\Components;',
        'use Sylament\Forms\Components\Field;',
        'class RangeSlider extends Field',
        "protected string \$template = 'sylament/forms/components/range-slider.html.twig';",
    )
        ->and((string) file_get_contents("{$this->templates}/sylament/forms/components/range-slider.html.twig"))->toContain('component.getFieldWrapperView', "'data-model': component.getDataModel")
        ->and($tester->getDisplay())->toContain('Success!', "Add RangeSlider::make('<property>') to a form schema, then shape its input in {$this->templates}/sylament/forms/components/range-slider.html.twig");
});

it('takes a class name in a sub-namespace, which the template path follows', function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'Admin\\Rating'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Forms/Components/Admin/Rating.php"))->toContain('namespace App\Sylament\Forms\Components\Admin;', "'sylament/forms/components/admin/rating.html.twig'")
        ->and("{$this->templates}/sylament/forms/components/admin/rating.html.twig")->toBeFile();
});

it('refuses an existing field and its template unless --force, before it writes anything', function (): void {
    $tester = ($this->tester)();
    $tester->execute(['name' => 'Gauge'], ['interactive' => false]);

    expect(fn() => $tester->execute(['name' => 'Gauge'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, "{$this->source}/Sylament/Forms/Components/Gauge.php, {$this->templates}/sylament/forms/components/gauge.html.twig already exist: run the command again with --force to overwrite them.");

    file_put_contents("{$this->templates}/sylament/forms/components/gauge.html.twig", 'edited');
    $tester->execute(['name' => 'Gauge', '--force' => true], ['interactive' => false]);

    expect((string) file_get_contents("{$this->templates}/sylament/forms/components/gauge.html.twig"))->toContain('component.getFieldWrapperView');
});

it('generates a field that renders unedited inside its wrapper, bound to its state', function (): void {
    $this->makerTester(new MakeFieldCommand($this->templates))->execute(['name' => 'RenderedRating'], ['interactive' => false]);
    $this::getContainer()->get('twig.loader.native_filesystem')->addPath($this->templates);

    $class = 'App\Sylament\Forms\Components\RenderedRating';
    $registered = ComponentResolver::resolve();
    // The application's `App\` glob registers a generated class; the suite maps none.
    ComponentResolver::setInstance(new ComponentResolver());

    try {
        $crawler = $this->renderSchemaComponent($class::make('score')->required()->helperText('Out of five'), ['score' => '4']);
    } finally {
        ComponentResolver::setInstance($registered);
    }

    expect($crawler)->toContainElement(Selectors::FIELD_WRAPPER . ' input[name="score"][value="4"][required][data-model][aria-describedby]');
});

it('generates a field whose input renders placeholder() and autofocus()', function (): void {
    $this->makerTester(new MakeFieldCommand($this->templates))->execute(['name' => 'HintedRating'], ['interactive' => false]);
    $this::getContainer()->get('twig.loader.native_filesystem')->addPath($this->templates);

    $class = 'App\Sylament\Forms\Components\HintedRating';
    $registered = ComponentResolver::resolve();
    ComponentResolver::setInstance(new ComponentResolver());

    try {
        $crawler = $this->renderSchemaComponent($class::make('score')->placeholder('Out of five')->autofocus(), ['score' => '4']);
    } finally {
        ComponentResolver::setInstance($registered);
    }

    $input = $crawler->filter('input[name="score"]');

    expect($input)->toHaveCount(1)
        ->and($input->attr('placeholder'))->toBe('Out of five')
        ->and($input->attr('autofocus'))->not->toBeNull();
});

it('generates a field whose extraAttributes() land once, on the field wrapper', function (): void {
    $this->makerTester(new MakeFieldCommand($this->templates))->execute(['name' => 'WrappedRating'], ['interactive' => false]);
    $this::getContainer()->get('twig.loader.native_filesystem')->addPath($this->templates);

    $class = 'App\Sylament\Forms\Components\WrappedRating';
    $registered = ComponentResolver::resolve();
    ComponentResolver::setInstance(new ComponentResolver());

    try {
        $crawler = $this->renderSchemaComponent($class::make('score')->extraAttributes(['data-x' => '1']), ['score' => '4']);
    } finally {
        ComponentResolver::setInstance($registered);
    }

    expect($crawler->filter('[data-x]'))->toHaveCount(1)
        ->and($crawler->filter(Selectors::FIELD_WRAPPER . '[data-x="1"]'))->toHaveCount(1);
});

it('writes the field class and the template that the custom fields page shows', function (): void {
    ($this->tester)()->execute(['name' => 'Rating'], ['interactive' => false]);

    $page = DocumentationFiles::repositoryRoot() . '/docs/public/forms/custom-fields';

    expect(file_get_contents("{$page}/rating.php"))->toBe(file_get_contents("{$this->source}/Sylament/Forms/Components/Rating.php") . "\nreturn Rating::class;\n")
        ->and(file_get_contents("{$page}/rating-template.html.twig"))->toBe(file_get_contents("{$this->templates}/sylament/forms/components/rating.html.twig"));
});
