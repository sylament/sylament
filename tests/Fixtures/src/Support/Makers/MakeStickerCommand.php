<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support\Makers;

use Sylament\Support\Commands\MakeViewComponentCommand;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * A view-component maker with nothing of its own, so a case reaches `CanManipulateFiles` and
 * `MakeViewComponentCommand` through the maker MakerBundle registers for it: its templates go under the
 * worker directory, never the fixture project's `templates/`.
 */
final class MakeStickerCommand extends MakeViewComponentCommand
{
    public function __construct(
        #[Autowire('%sylament_tests.worker_dir%/storage/makers/templates')]
        string $templatesDirectory,
    ) {
        parent::__construct($templatesDirectory);
    }

    public static function getCommandName(): string
    {
        return 'make:sylament-fixture-sticker';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a sticker';
    }

    protected function getComponentNamespace(): string
    {
        return 'Sylament\\Stickers';
    }

    protected function getComponentKind(): string
    {
        return 'sticker';
    }

    protected function getNameExample(): string
    {
        return 'Star';
    }

    protected function getClassStubPath(): string
    {
        return __DIR__ . '/Sticker.stub';
    }

    protected function getTemplateStubPath(): string
    {
        return __DIR__ . '/StickerTemplate.stub';
    }

    protected function getNextSteps(string $class, string $template): array
    {
        return [
            "Render {$class} from {$template}.",
        ];
    }
}
