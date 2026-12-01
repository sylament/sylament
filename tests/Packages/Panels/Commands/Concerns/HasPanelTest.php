<?php

declare(strict_types=1);

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Commands\MakePageCommand;
use Sylament\Panels\Commands\MakeRelationManagerCommand;
use Sylament\Panels\Commands\MakeResourceCommand;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->source = $this->mapMakerNamespace();
    $this->provider = static fn (string $id, bool $default = false, array $pages = [], array $resources = []): PanelProvider => new class ($id, $default, $pages, $resources) extends PanelProvider {
        /**
         * @param array<string, string> $pages each namespace => its directory
         * @param array<string, string> $resources each namespace => its directory
         */
        public function __construct(private readonly string $id, private readonly bool $default, private readonly array $pages, private readonly array $resources)
        {
        }

        public function panel(Panel $panel): Panel
        {
            $panel->id($this->id)->path($this->id);

            if ($this->default) {
                $panel->default();
            }

            foreach ($this->pages as $namespace => $directory) {
                $panel->discoverPages(in: $directory, for: $namespace);
            }

            foreach ($this->resources as $namespace => $directory) {
                $panel->discoverResources(in: $directory, for: $namespace);
            }

            return $panel;
        }
    };
    $this->tester = fn (PanelRegistry $registry) => $this->makerTester(new MakePageCommand($registry, $this::getContainer()->get(ManagerRegistry::class), $this::makerProject() . '/templates'));
});

it('asks for the install command when no panel exists, and names the panels when --panel names none of them', function (): void {
    $empty = ($this->tester)(new PanelRegistry([]));
    $some = ($this->tester)(new PanelRegistry([($this->provider)('blog')]));

    expect(fn () => $empty->execute(['name' => 'Settings'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'Sylament has not been installed yet: run `php bin/console sylament:install --panels`.')
        ->and(fn () => $some->execute(['name' => 'Settings', '--panel' => 'shop'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'No panel has the ID "shop"; the panels are: blog.');
});

it("takes the only panel, else the default one, and fails when several exist and none is the default", function (): void {
    $only = ($this->tester)(new PanelRegistry([($this->provider)('blog')]));
    $several = ($this->tester)(new PanelRegistry([($this->provider)('blog'), ($this->provider)('shop', default: true)]));
    $noDefault = ($this->tester)(new PanelRegistry([($this->provider)('blog'), ($this->provider)('shop')]));

    $only->execute(['name' => 'Settings'], ['interactive' => false]);
    $several->execute(['name' => 'Billing'], ['interactive' => false]);

    expect("{$this->source}/Sylament/Pages/Settings.php")->toBeFile()
        ->and("{$this->source}/Sylament/Pages/Billing.php")->toBeFile()
        ->and(fn () => $noDefault->execute(['name' => 'Other'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'Several panels exist and none is the default, so pass --panel with one of: blog, shop.');
});

it('offers the panels with the default one preselected when several exist', function (): void {
    $tester = ($this->tester)(new PanelRegistry([($this->provider)('blog'), ($this->provider)('shop', default: true)]));
    $tester->setInputs(['', 'no']);

    $tester->execute(['name' => 'Settings']);

    expect($tester->getDisplay())->toContain('Which panel would you like to create this in?', '[shop]');
});

it("puts a page of a non-default panel in a directory of its id when the panel discovers none, and leaves the default panel's directory without one", function (): void {
    $tester = ($this->tester)(new PanelRegistry([($this->provider)('blog', default: true), ($this->provider)('shop-front')]));

    $tester->execute(['name' => 'Settings', '--panel' => 'shop-front'], ['interactive' => false]);
    $tester->execute(['name' => 'Settings', '--panel' => 'blog'], ['interactive' => false]);

    expect("{$this->source}/Sylament/ShopFront/Pages/Settings.php")->toBeFile()
        ->and("{$this->source}/Sylament/Pages/Settings.php")->toBeFile();
});

it('asks which of the namespaces a panel discovers a custom page goes in, and takes the first without a prompt', function (): void {
    $directories = ['App\Pages\Front' => $this::makerProject() . '/front', 'App\Pages\Back' => $this::makerProject() . '/back'];
    $tester = ($this->tester)(new PanelRegistry([($this->provider)('blog', default: true, pages: $directories)]));

    $tester->setInputs(['no', 'App\Pages\Back']);
    $tester->execute(['name' => 'Settings']);

    $asked = $tester->getDisplay();
    $tester->execute(['name' => 'Billing'], ['interactive' => false]);

    expect($this::makerProject() . '/back/Settings.php')->toBeFile()
        ->and($this::makerProject() . '/front/Billing.php')->toBeFile()
        ->and($asked)->toContain('Which namespace would you like to create the page in?');
});

it('leaves out a namespace a panel discovers inside vendor, which a plugin contributes', function (): void {
    $registry = new PanelRegistry([($this->provider)('blog', default: true, pages: ['Acme\Pages' => dirname(__DIR__, 5) . '/vendor/acme/pages', 'App\Pages' => $this::makerProject() . '/own'])]);

    ($this->tester)($registry)->execute(['name' => 'Settings'], ['interactive' => false]);

    expect($this::makerProject() . '/own/Settings.php')->toBeFile();
});

it('collapses the dot segments of a directory a panel discovers', function (): void {
    $registry = new PanelRegistry([($this->provider)('blog', default: true, pages: ['App\Pages' => $this::makerProject() . '/inner/../own/./nested/..'])]);

    ($this->tester)($registry)->execute(['name' => 'Settings'], ['interactive' => false]);

    expect($this::makerProject() . '/own/Settings.php')->toBeFile();
});

it("picks among the namespaces a panel discovers resources in by --resource-namespace in any letter case, and refuses one it does not discover", function (): void {
    $directories = ['App\Resources\Front' => $this::makerProject() . '/front', 'App\Resources\Back' => $this::makerProject() . '/back'];
    $maker = $this->makerTester(new MakeResourceCommand(new PanelRegistry([($this->provider)('blog', default: true, resources: $directories)]), $this::getContainer()->get(ManagerRegistry::class)));
    $arguments = ['model' => 'Atelier', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity'];

    $maker->execute([...$arguments, '--resource-namespace' => 'app\resources\back'], ['interactive' => false]);

    expect($this::makerProject() . '/back/Ateliers/AtelierResource.php')->toBeFile()
        ->and(fn () => $maker->execute([...$arguments, '--resource-namespace' => 'App\Elsewhere'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'The "blog" panel does not discover resources in App\Elsewhere; it discovers them in: App\Resources\Front, App\Resources\Back.');
});

it('writes a namespace it is told to when the panel discovers none, where Composer maps it', function (): void {
    $maker = $this->makerTester(new MakeResourceCommand(new PanelRegistry([($this->provider)('blog', default: true)]), $this::getContainer()->get(ManagerRegistry::class)));

    $maker->execute(['model' => 'Atelier', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity', '--resource-namespace' => 'App\Custom'], ['interactive' => false]);

    expect("{$this->source}/Custom/Ateliers/AtelierResource.php")->toBeFile();
});

it('finds a resource of the same name in the namespace --resource-namespace names, rather than the first that holds one', function (): void {
    $registry = new PanelRegistry([($this->provider)('blog', default: true, resources: ['App\ResolveOne\Resources' => "{$this->source}/ResolveOne/Resources", 'App\ResolveTwo\Resources' => "{$this->source}/ResolveTwo/Resources"])]);
    $resources = $this->makerTester(new MakeResourceCommand($registry, $this::getContainer()->get(ManagerRegistry::class)));
    $managers = $this->makerTester(new MakeRelationManagerCommand($registry, $this::getContainer()->get(ManagerRegistry::class)));
    $arguments = ['model' => 'Atelier', '--model-namespace' => 'Sylament\Tests\Fixtures\Entity'];

    $resources->execute([...$arguments, '--resource-namespace' => 'App\ResolveOne\Resources'], ['interactive' => false]);
    $resources->execute([...$arguments, '--resource-namespace' => 'App\ResolveTwo\Resources'], ['interactive' => false]);

    $managers->execute(['resource' => 'AtelierResource', 'relationship' => 'apprentices', 'recordTitleAttribute' => 'id', '--resource-namespace' => 'App\ResolveTwo\Resources'], ['interactive' => false]);

    expect("{$this->source}/ResolveTwo/Resources/Ateliers/RelationManagers/ApprenticesRelationManager.php")->toBeFile()
        ->and("{$this->source}/ResolveOne/Resources/Ateliers/RelationManagers")->not->toBeDirectory();
});
