<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Sylament\Infolists\Commands\MakeEntryCommand;
use Sylament\Infolists\Components\Entry;
use Sylament\Support\DependencyInjection\ComponentResolver;
use Sylament\Tests\Fixtures\Forms\PlainSuit;
use Sylament\Tests\Fixtures\Infolists\Selectors;
use Sylament\Tests\Fixtures\Tables\SwatchTone;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->source = $this->mapMakerNamespace();
    $this->templates = $this::makerProject() . '/templates';
    $this->tester = fn() => $this->makerTester(new MakeEntryCommand($this->templates));
});

it('writes an entry class in App\Sylament\Infolists\Components and its template under the templates directory, and names the next step', function (): void {
    $tester = ($this->tester)();

    $tester->execute(['name' => 'StatusSwitcherEntry'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Infolists/Components/StatusSwitcherEntry.php"))->toContain(
        'namespace App\Sylament\Infolists\Components;',
        'use ' . Entry::class . ';',
        'class StatusSwitcherEntry extends Entry',
        "protected string \$template = 'sylament/infolists/components/status-switcher-entry.html.twig';",
    )
        ->and($tester->getDisplay())->toContain('Success!', "Add StatusSwitcherEntry::make('<property>') to an infolist's components, then shape what it shows in {$this->templates}/sylament/infolists/components/status-switcher-entry.html.twig");
});

it('takes a class name in a sub-namespace, which the template path follows', function (): void {
    ($this->tester)()->execute(['name' => 'Admin\\Shout'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->source}/Sylament/Infolists/Components/Admin/Shout.php"))->toContain('namespace App\Sylament\Infolists\Components\Admin;', "'sylament/infolists/components/admin/shout.html.twig'")
        ->and("{$this->templates}/sylament/infolists/components/admin/shout.html.twig")->toBeFile();
});

it('refuses an existing entry and its template unless --force, before it writes anything', function (): void {
    $tester = ($this->tester)();
    $tester->execute(['name' => 'Dial'], ['interactive' => false]);

    expect(fn() => $tester->execute(['name' => 'Dial'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, "{$this->source}/Sylament/Infolists/Components/Dial.php, {$this->templates}/sylament/infolists/components/dial.html.twig already exist: run the command again with --force to overwrite them.");

    file_put_contents("{$this->templates}/sylament/infolists/components/dial.html.twig", 'edited');
    $tester->execute(['name' => 'Dial', '--force' => true], ['interactive' => false]);

    expect((string) file_get_contents("{$this->templates}/sylament/infolists/components/dial.html.twig"))->toContain('component.getState');
});

it("generates an entry that renders unedited inside its wrapper, showing the record's value and taking its extra attributes", function (mixed $state, string $printed): void {
    ($this->tester)()->execute(['name' => 'RenderedToneEntry'], ['interactive' => false]);
    $this::getContainer()->get('twig.loader.native_filesystem')->addPath($this->templates);

    $class = 'App\Sylament\Infolists\Components\RenderedToneEntry';
    $registered = ComponentResolver::resolve();
    // The application's `App\` glob registers a generated class; the suite maps none.
    ComponentResolver::setInstance(new ComponentResolver());

    try {
        $render = $this->renderEntry($class::make('tone')->extraAttributes(['data-tone' => 'yes']), ['tone' => $state]);
    } finally {
        ComponentResolver::setInstance($registered);
    }

    expect($render)->toContainElement(Selectors::LABEL, 'Tone')
        ->toContainElement(Selectors::content() . ' [data-tone="yes"]', $printed);
})->with([
    'a scalar' => ['orbit', 'orbit'],
    'a backed enum' => [SwatchTone::BrandBlue, 'brand-blue'],
    'a pure enum' => [PlainSuit::Hearts, 'Hearts'],
    'a date' => [new DateTimeImmutable('2024-03-05 12:00:00'), 'March 5, 2024 12:00'],
    'an array' => [['oak', ['ash']], '["oak",["ash"]]'],
    'a collection' => [new ArrayCollection(['oak']), '["oak"]'],
    'a list with bytes that are no UTF-8' => [["a\xB1"], '["a\ufffd"]'],
    'a list JSON cannot hold' => [[PlainSuit::Hearts], 'This list holds a value JSON cannot print.'],
]);
