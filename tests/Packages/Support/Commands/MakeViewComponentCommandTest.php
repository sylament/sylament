<?php

declare(strict_types=1);

use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;

it("writes the class where Composer's PSR-4 map loads it and its template under the templates directory, named after the class's namespace", function (): void {
    $source = $this->mapMakerNamespace();
    $tester = $this->registeredMakerTester('make:sylament-fixture-sticker');

    $tester->execute(['name' => 'Star'], ['interactive' => false]);

    $class = (string) file_get_contents("{$source}/Sylament/Stickers/Star.php");
    $template = $this::makerProject() . '/templates/sylament/stickers/star.html.twig';

    expect($class)->toContain('namespace App\Sylament\Stickers;', 'final class Star', "public string \$template = 'sylament/stickers/star.html.twig';")
        ->and($template)->toBeFile()
        ->and($tester->getDisplay())->toContain('Success!', 'Render Star from ' . $template);
});

it('takes a class name in a sub-namespace, whichever slash it is written with', function (string $name): void {
    $source = $this->mapMakerNamespace();

    $this->registeredMakerTester('make:sylament-fixture-sticker')->execute(['name' => $name], ['interactive' => false]);

    expect("{$source}/Sylament/Stickers/Admin/Gold.php")->toBeFile()
        ->and((string) file_get_contents("{$source}/Sylament/Stickers/Admin/Gold.php"))->toContain('namespace App\Sylament\Stickers\Admin;', "'sylament/stickers/admin/gold.html.twig'")
        ->and($this::makerProject() . '/templates/sylament/stickers/admin/gold.html.twig')->toBeFile();
})->with(['a forward slash' => ['Admin/Gold'], 'a backslash' => ['Admin\\Gold']]);

it('refuses a name that is no class name before it writes anything', function (string $name): void {
    $source = $this->mapMakerNamespace();
    $tester = $this->registeredMakerTester('make:sylament-fixture-sticker');

    expect(fn() => $tester->execute(['name' => $name], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, 'The sticker name must be a class name, optionally in a sub-namespace, such as "Star".')
        ->and("{$source}/Sylament")->not->toBeDirectory();
})->with(['a path segment with a dash' => ['gold-star'], 'a leading digit' => ['1Star'], 'an empty segment' => ['Admin//Star'], 'a trailing newline' => ["Star\n"]]);

it('refuses a name PHP cannot declare beside its stub, before it writes anything, and suggests another', function (string $name, string $message): void {
    $source = $this->mapMakerNamespace();
    $tester = $this->registeredMakerTester('make:sylament-fixture-sticker');

    expect(fn() => $tester->execute(['name' => $name], ['interactive' => false]))
        ->toThrow(RuntimeCommandException::class, $message)
        ->and("{$source}/Sylament")->not->toBeDirectory()
        ->and($this::makerProject() . '/templates/sylament')->not->toBeDirectory();
})->with([
    'the name its stub imports' => ['Admin\\viewComponent', 'The sticker cannot be named "ViewComponent": the class it extends has that name. Choose another, such as "Star".'],
    'a reserved word' => ['class', 'The sticker cannot be named "Class": PHP reserves that word. Choose another, such as "Star".'],
    "a reserved word MakerBundle's list lacks" => ['Never', 'The sticker cannot be named "Never": PHP reserves that word. Choose another, such as "Star".'],
]);
