<?php

declare(strict_types=1);

use Sylament\Panels\Commands\MakePanelCommand;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->project = $this::makerProject();
    $this->tester = fn() => $this->makerTester(new MakePanelCommand($this->installCommandObject($this->project, panelRegistry: new PanelRegistry([]))));
});

it('writes the provider sylament:install --panels writes, with its discovery calls, for the id it is given', function (): void {
    $tester = ($this->tester)();

    $tester->execute(['id' => 'blog'], ['interactive' => false]);

    expect((string) file_get_contents("{$this->project}/src/Panels/BlogPanelProvider.php"))->toContain(
        'final class BlogPanelProvider extends PanelProvider',
        "->id('blog')",
        "->discoverResources(in: dirname(__DIR__) . '/Sylament/Resources', for: 'App\Sylament\Resources')",
        "->discoverPages(in: dirname(__DIR__) . '/Sylament/Pages', for: 'App\Sylament\Pages')",
    )
        ->and($tester->getDisplay())->toContain('Created src/Panels/BlogPanelProvider.php.', 'Success!');
});

it("fails on a provider that exists with the makers' collision message, and overwrites it with --force", function (): void {
    $tester = ($this->tester)();
    $tester->execute(['id' => 'blog'], ['interactive' => false]);
    file_put_contents("{$this->project}/src/Panels/BlogPanelProvider.php", '<?php // mine');

    expect(fn() => $tester->execute(['id' => 'blog'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'src/Panels/BlogPanelProvider.php already exists: run the command again with --force to overwrite it.')
        ->and(file_get_contents("{$this->project}/src/Panels/BlogPanelProvider.php"))->toBe('<?php // mine');

    $tester->execute(['id' => 'blog', '--force' => true], ['interactive' => false]);

    expect(file_get_contents("{$this->project}/src/Panels/BlogPanelProvider.php"))->toContain('final class BlogPanelProvider');
});

it('asks for the id when it is given none, and refuses one that is no id as a command failure', function (): void {
    $tester = ($this->tester)();
    $tester->setInputs(['shop']);

    $tester->execute([]);

    expect("{$this->project}/src/Panels/ShopPanelProvider.php")->toBeFile()
        ->and(fn() => ($this->tester)()->execute(['id' => '1blog'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'The ID must start with a letter, followed by letters, digits, dashes and underscores only.');
});

it('writes the provider the panel page shows for a panel beside the default one', function (): void {
    $default = new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            return $panel
                ->id('admin')
                ->default();
        }
    };
    $tester = $this->makerTester(new MakePanelCommand($this->installCommandObject($this->project, panelRegistry: new PanelRegistry([$default]))));

    $tester->execute(['id' => 'editorial'], ['interactive' => false]);

    expect(file_get_contents(DocumentationFiles::repositoryRoot() . '/docs/public/panels/panel/editorial-panel-provider.php'))
        ->toBe(file_get_contents("{$this->project}/src/Panels/EditorialPanelProvider.php") . "\nreturn EditorialPanelProvider::class;\n");
});
