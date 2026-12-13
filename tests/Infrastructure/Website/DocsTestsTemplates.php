<?php

declare(strict_types=1);

namespace Sylament\Tests\Infrastructure\Website;

use App\Twig\Components\ContactForm;
use App\Twig\Components\PostCleanup;
use App\Twig\Components\PostLanguage;
use App\Twig\Components\PostPublisher;
use App\Twig\Components\PostReviewTable;
use App\Twig\Components\PostTable;
use ReflectionClass;
use RuntimeException;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Website\Example\ExampleClassLoader;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The template of each Live Component under `App\Twig\Components\` the examples declare, written where
 * Symfony Flex's recipe default looks it up (`components/<Name>.html.twig`): the docs template example
 * that renders it, or else one that renders what the testing helpers read. A panel page or a relation
 * manager brings its own.
 */
final class DocsTestsTemplates
{
    private const string PREFIX = 'App\Twig\Components\\';

    /**
     * Each component a docs template example renders => that example, under the docs source root.
     *
     * @var array<class-string, string>
     */
    public const array EXAMPLES = [
        ContactForm::class => 'live-components/schemas/template.html.twig',
        PostCleanup::class => 'live-components/actions/arguments-template.html.twig',
        PostLanguage::class => 'actions/testing/post-language-template.html.twig',
        PostPublisher::class => 'live-components/actions/template.html.twig',
        PostReviewTable::class => 'live-components/tables/hosting-template.html.twig',
        PostTable::class => 'live-components/tables/template.html.twig',
    ];

    /**
     * Replaces `$directory`'s templates with one per component, read from the registered example classes.
     */
    public static function write(string $directory, string $sourceRoot): void
    {
        $filesystem = new Filesystem();
        $filesystem->remove($directory);

        foreach (ExampleClassLoader::exportMap() as ['class' => $class, 'abstract' => $abstract]) {
            if ($abstract || ! str_starts_with($class, self::PREFIX) || new ReflectionClass($class)->getAttributes(AsLiveComponent::class) === []) {
                continue;
            }

            $name = str_replace('\\', '/', mb_substr($class, mb_strlen(self::PREFIX)));
            $filesystem->dumpFile("{$directory}/components/{$name}.html.twig", self::template($class, $sourceRoot));
        }
    }

    /**
     * @param class-string $class
     */
    private static function template(string $class, string $sourceRoot): string
    {
        if (isset(self::EXAMPLES[$class])) {
            $file = "{$sourceRoot}/" . self::EXAMPLES[$class];

            return file_get_contents($file) ?: throw new RuntimeException(sprintf('The template example %s of %s does not exist.', $file, $class));
        }

        return implode("\n", array_filter([
            '<div {{ attributes }}>',
            is_subclass_of($class, InteractsWithSchemas::class) ? '    {% for schema in this.schemas() %}{{ sy_render_schema(schema) }}{% endfor %}' : null,
            is_subclass_of($class, InteractsWithTable::class) ? '    {{ sy_render_table() }}' : null,
            is_subclass_of($class, InteractsWithActions::class) ? '    <twig:SylamentActions:Modals />' : null,
            '</div>',
        ])) . "\n";
    }
}
