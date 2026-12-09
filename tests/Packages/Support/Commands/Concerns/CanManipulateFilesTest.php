<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;
use Sylament\Support\Commands\Concerns\CanManipulateFiles;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Component\Filesystem\Filesystem;

it('writes none of the files when one exists, and names each existing one', function (): void {
    $source = $this->mapMakerNamespace();
    $classPath = "{$source}/Sylament/Stickers/Star.php";
    new Filesystem()->dumpFile($classPath, "<?php // mine\n");
    $tester = $this->registeredMakerTester('make:sylament-fixture-sticker');

    expect(fn() => $tester->execute(['name' => 'Star'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, "{$classPath} already exists: run the command again with --force to overwrite it.")
        ->and(file_get_contents($classPath))->toBe("<?php // mine\n")
        ->and($this::makerProject() . '/templates/sylament/stickers/star.html.twig')->not->toBeFile();
});

it('names every existing file in the plural and overwrites them all with --force', function (): void {
    $source = $this->mapMakerNamespace();
    $classPath = "{$source}/Sylament/Stickers/Star.php";
    $templatePath = $this::makerProject() . '/templates/sylament/stickers/star.html.twig';
    $tester = $this->registeredMakerTester('make:sylament-fixture-sticker');
    $tester->execute(['name' => 'Star'], ['interactive' => false]);
    file_put_contents($classPath, "<?php // edited\n");
    file_put_contents($templatePath, 'edited');

    expect(fn() => $tester->execute(['name' => 'Star'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, "{$classPath}, {$templatePath} already exist: run the command again with --force to overwrite them.");

    $tester->execute(['name' => 'Star', '--force' => true], ['interactive' => false]);

    expect(file_get_contents($classPath))->toContain('final class Star')
        ->and(file_get_contents($templatePath))->toContain('sticker');
});

it('puts a class under the longest PSR-4 prefix that covers it', function (): void {
    $this->mapMakerNamespace();
    $stickers = $this->mapMakerNamespace('App\\Sylament\\Stickers\\', $this::makerProject() . '/stickers');

    $this->registeredMakerTester('make:sylament-fixture-sticker')->execute(['name' => 'Star'], ['interactive' => false]);

    expect("{$stickers}/Star.php")->toBeFile()
        ->and($this::makerProject() . '/src/Sylament/Stickers/Star.php')->not->toBeFile();
});

it('refuses to write when no PSR-4 prefix covers the class, rather than guess a directory', function (): void {
    $tester = $this->registeredMakerTester('make:sylament-fixture-sticker');

    expect(fn() => $tester->execute(['name' => 'Star'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, 'No PSR-4 prefix of composer.json covers App\Sylament\Stickers\Star, so the command cannot tell where its file goes.')
        ->and($this::makerProject() . '/templates/sylament/stickers/star.html.twig')->not->toBeFile();
});

it('renders the imports sorted and once each, and refuses two classes that would be imported under one name', function (): void {
    $host = new class {
        use CanManipulateFiles;

        /**
         * @param list<string> $classes
         */
        public function uses(array $classes): string
        {
            return $this->renderUses($classes);
        }
    };

    expect($host->uses([TextInput::class, 'App\Entity\Invoice', TextInput::class]))->toBe("use App\\Entity\\Invoice;\nuse Sylament\\Forms\\Components\\TextInput;")
        ->and(fn(): string => $host->uses(['App\Entity\Select', Select::class]))
        ->toThrow(RuntimeCommandException::class, 'App\Entity\Select and Sylament\Forms\Components\Select would both be imported as Select: rename one of them, since the generated file cannot import both.');
});

it("collapses the dot segments of a directory Composer's loaders answer, as text and never through a symlink", function (): void {
    $this->mapMakerNamespace('App\\', $this::makerProject() . '/composer/../src/./nested/..');
    $tester = $this->registeredMakerTester('make:sylament-fixture-sticker');

    $tester->execute(['name' => 'Star'], ['interactive' => false]);

    expect($this::makerProject() . '/src/Sylament/Stickers/Star.php')->toBeFile()
        ->and(fn() => $tester->execute(['name' => 'Star'], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, $this::makerProject() . '/src/Sylament/Stickers/Star.php, ' . $this::makerProject() . '/templates/sylament/stickers/star.html.twig already exist');
});
