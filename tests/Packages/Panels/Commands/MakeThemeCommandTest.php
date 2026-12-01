<?php

declare(strict_types=1);

use Sylament\Panels\Commands\InstalledPackageReader;
use Sylament\Panels\Commands\MakeThemeCommand;
use Sylament\Panels\PanelRegistry;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->project = $this::makerProject();
    $this->tester = fn (bool $hasTailwindBundle = false) => $this->makerTester(new MakeThemeCommand(
        $this::getContainer()->get(PanelRegistry::class),
        new InstalledPackageReader(),
        $this->project,
        "{$this->project}/templates",
        $hasTailwindBundle,
    ));
});

it("writes the theme source outside AssetMapper's paths, importing support's source entry and scanning the classes and templates, and prints how to compile and link it", function (): void {
    $tester = ($this->tester)();

    $tester->execute(['--panel' => 'admin'], ['interactive' => false]);

    $source = (string) file_get_contents("{$this->project}/tailwind/admin-theme.css");
    preg_match("/^@import '([^']+)';$/m", $source, $import);

    expect($import[1])->toMatch('#^(\.\./)+vendor/sylament/support/assets/src/styles/index\.css$#')
        ->and(realpath("{$this->project}/tailwind/{$import[1]}"))->toBe(dirname(__DIR__, 4) . '/packages/support/assets/src/styles/index.css')
        ->and($source)->toContain("@source '../src';\n@source '../templates';")
        ->and($tester->getDisplay())->toContain(
            'tailwindcss --input tailwind/admin-theme.css --output assets/styles/admin-theme.css --minify',
            "->theme('styles/admin-theme.css')",
            'src/Panels/AdminPanelProvider.php',
        )
        ->not->toContain('tailwind:build');
});

it("writes the source into AssetMapper's paths and prints the build line of symfonycasts/tailwind-bundle when the kernel runs it", function (): void {
    $tester = ($this->tester)(true);

    $tester->execute(['panel' => 'pages'], ['interactive' => false]);

    expect("{$this->project}/assets/styles/pages-theme.css")->toBeFile()
        ->and("{$this->project}/tailwind")->not->toBeDirectory()
        ->and($tester->getDisplay())->toContain('symfonycasts_tailwind.input_css', 'php bin/console tailwind:build assets/styles/pages-theme.css', "->theme('styles/pages-theme.css')")
        ->not->toContain('tailwindcss --input');
});

it('refuses an existing theme unless --force, and a panel that does not exist', function (): void {
    $tester = ($this->tester)();
    $tester->execute(['--panel' => 'admin'], ['interactive' => false]);

    expect(fn () => $tester->execute(['--panel' => 'admin'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, "{$this->project}/tailwind/admin-theme.css already exists: run the command again with --force to overwrite it.")
        ->and(fn () => $tester->execute(['--panel' => 'ghost'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'No panel has the ID "ghost"');

    $tester->execute(['--panel' => 'admin', '--force' => true], ['interactive' => false]);
});

it('asks which panel the theme is for when it is given none and several exist', function (): void {
    $tester = ($this->tester)();
    $tester->setInputs(['pages']);

    $tester->execute([]);

    expect("{$this->project}/tailwind/pages-theme.css")->toBeFile()
        ->and($tester->getDisplay())->toContain('Which panel would you like to create this in?');
});
