<?php

declare(strict_types=1);

use Doctrine\Persistence\ManagerRegistry;
use Sylament\Panels\Commands\MakePageCommand;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

beforeEach(function (): void {
    $this->source = $this->mapMakerNamespace();
    $this->provider = static fn (string $id, bool $default = false, array $pages = []): PanelProvider => new class ($id, $default, $pages) extends PanelProvider {
        /**
         * @param array<string, string> $pages each namespace => its directory
         */
        public function __construct(private readonly string $id, private readonly bool $default, private readonly array $pages)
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

            return $panel;
        }
    };
    $this->tester = fn (PanelRegistry $registry) => $this->makerTester(new MakePageCommand($registry, $this::getContainer()->get(ManagerRegistry::class), static::makerProject() . '/templates'));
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

it("picks among the namespaces a panel discovers by --resource-namespace in any letter case, asks when it is not given, and refuses one the panel does not discover", function (): void {
    $directories = ['App\Pages\Front' => static::makerProject() . '/front', 'App\Pages\Back' => static::makerProject() . '/back'];
    $registry = new PanelRegistry([($this->provider)('blog', default: true, pages: $directories)]);
    $tester = ($this->tester)($registry);

    $tester->execute(['name' => 'Settings', '--resource-namespace' => 'app\pages\back'], ['interactive' => false]);
    $tester->setInputs(['App\Pages\Front']);
    $tester->execute(['name' => 'Billing']);

    expect(static::makerProject() . '/back/Settings.php')->toBeFile()
        ->and(static::makerProject() . '/front/Billing.php')->toBeFile()
        ->and(fn () => $tester->execute(['name' => 'Other', '--resource-namespace' => 'App\Elsewhere'], ['interactive' => false]))->toThrow(RuntimeCommandException::class, 'The "blog" panel does not discover pages in App\Elsewhere; it discovers them in: App\Pages\Front, App\Pages\Back.');
});

it('leaves out a namespace a panel discovers inside vendor, which a plugin contributes', function (): void {
    $registry = new PanelRegistry([($this->provider)('blog', default: true, pages: ['Acme\Pages' => dirname(__DIR__, 5) . '/vendor/acme/pages', 'App\Pages' => static::makerProject() . '/own'])]);

    ($this->tester)($registry)->execute(['name' => 'Settings'], ['interactive' => false]);

    expect(static::makerProject() . '/own/Settings.php')->toBeFile();
});

it('writes a namespace it is told to when the panel discovers none, where Composer maps it', function (): void {
    $tester = ($this->tester)(new PanelRegistry([($this->provider)('blog', default: true)]));

    $tester->execute(['name' => 'Settings', '--resource-namespace' => 'App\Custom'], ['interactive' => false]);

    expect("{$this->source}/Custom/Settings.php")->toBeFile();
});
