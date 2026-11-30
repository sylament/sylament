<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use Composer\InstalledVersions;
use LogicException;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Page\Page;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

/**
 * Writes what a preview needs to run: Sylament's dist files, UX's live controller, the bootstrap module,
 * the head contract Starlight adds to every page, and the documents framed examples are shown in.
 */
final class AssetWriter
{
    /**
     * Starlight's layer first: it declares its own later, and would otherwise override Sylament's previews.
     */
    private const string STARLIGHT_LAYERS = 'starlight, properties, theme, base, components, utilities';

    private const string SYLAMENT_LAYERS = 'properties, theme, base, components, utilities';

    private const string BOOTSTRAP = '/sylament/bootstrap.js';

    private readonly string $repositoryRoot;

    /**
     * @var array<string, string>|null each dist file's AssetMapper URL, mapped to its copy's
     */
    private ?array $copiedUrls = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
        private readonly Importmap $importmap,
        private readonly AssetMapperInterface $assetMapper,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
        $this->repositoryRoot = dirname($projectDir, 2);
    }

    public static function frameUrl(Page $page, int $number): string
    {
        return "/docs-frames/{$page->path}/{$number}.html";
    }

    public function writeAssets(string $out): void
    {
        foreach ($this->distDirectories() as $package => $dist) {
            $this->filesystem->mirror($dist, "{$out}/public/sylament/{$package}");
        }

        $this->filesystem->copy($this->liveController(), "{$out}/public/sylament/vendor/live_controller.js");
        $this->filesystem->dumpFile($out . '/public' . self::BOOTSTRAP, $this->bootstrap());
        $this->filesystem->dumpFile("{$out}/head.json", json_encode(
            array_map(static fn (array $entry): array => array_replace($entry, ['attrs' => (object) $entry['attrs']]), $this->head(self::STARLIGHT_LAYERS)),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ) . "\n");
    }

    public function writeFrame(Page $page, int $number, RenderedExample $example, string $out): void
    {
        $html = Html::stripLiveController($example->html);

        $this->filesystem->dumpFile($out . '/public' . self::frameUrl($page, $number), str_starts_with(mb_ltrim($html), '<!DOCTYPE')
            ? $this->framePage($html)
            : $this->frameFragment($page, $html));
    }

    /**
     * A page renders its whole document: its own stylesheets point at the copies, and its empty
     * importmap gives way to the head contract's.
     */
    private function framePage(string $html): string
    {
        $head = $this->head(self::SYLAMENT_LAYERS);
        $html = strtr($html, $this->copiedUrls());

        if (preg_match('#(?:href|src)="(/assets/[^"]*)"#', $html, $unmapped) === 1) {
            throw new LogicException(sprintf('The page links %s, which is no copied dist file.', $unmapped[1]));
        }

        foreach (['<meta charset="UTF-8">', '<script type="importmap">', '</head>'] as $marker) {
            if (mb_substr_count($html, $marker) !== 1) {
                throw new LogicException(sprintf('The panel document holds %s %d times, not once.', $marker, mb_substr_count($html, $marker)));
            }
        }

        $html = preg_replace('#<script type="importmap">.*?</script>#s', '', $html) ?? throw new LogicException('Could not drop the panel importmap.');

        return str_replace(
            ['<meta charset="UTF-8">', '</head>'],
            ['<meta charset="UTF-8">' . "\n" . $this->tags([$head[0], $head[1]]), $this->tags([$head[4]]) . "\n</head>"],
            $html,
        );
    }

    private function frameFragment(Page $page, string $html): string
    {
        return <<<HTML
            <!DOCTYPE html>
            <html lang="en">
            <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>{$this->escape($page->title)}</title>
            {$this->tags($this->head(self::SYLAMENT_LAYERS))}
            </head>
            <body style="font-family: var(--sy-font)">
            {$html}
            </body>
            </html>

            HTML;
    }

    /**
     * The head contract, in its order: the layer statement, the importmap, Sylament's stylesheets, then
     * the bootstrap module.
     *
     * @return list<array{tag: string, attrs: array<string, string>, content?: string}>
     */
    private function head(string $layers): array
    {
        return [
            ['tag' => 'style', 'attrs' => [], 'content' => "@layer {$layers};"],
            ['tag' => 'script', 'attrs' => ['type' => 'importmap'], 'content' => json_encode(['imports' => $this->importmap->entries()], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)],
            ['tag' => 'link', 'attrs' => ['rel' => 'stylesheet', 'href' => '/sylament/support/styles/index.css']],
            ['tag' => 'link', 'attrs' => ['rel' => 'stylesheet', 'href' => '/sylament/support/styles/fonts.css']],
            ['tag' => 'script', 'attrs' => ['type' => 'module', 'src' => self::BOOTSTRAP]],
        ];
    }

    /**
     * @param list<array{tag: string, attrs: array<string, string>, content?: string}> $entries
     */
    private function tags(array $entries): string
    {
        return implode("\n", array_map(function (array $entry): string {
            $attributes = implode('', array_map(
                fn (string $name, string $value): string => " {$name}=\"{$this->escape($value)}\"",
                array_keys($entry['attrs']),
                $entry['attrs'],
            ));

            return $entry['tag'] === 'link'
                ? "<link{$attributes}>"
                : "<{$entry['tag']}{$attributes}>" . ($entry['content'] ?? '') . "</{$entry['tag']}>";
        }, $entries));
    }

    /**
     * Starts Stimulus with every Sylament controller, under the identifier StimulusBundle gives it, and
     * never UX's `live` controller; then follows Starlight's theme, which a frame reads from the page
     * that embeds it.
     */
    private function bootstrap(): string
    {
        $imports = [];
        $registrations = [];

        foreach ($this->controllers() as $index => [$identifier, $url]) {
            $imports[] = "import controller{$index} from \"{$url}\";\n";
            $registrations[] = "application.register(\"{$identifier}\", controller{$index});\n";
        }

        return 'import { Application } from "@hotwired/stimulus";' . "\n" . implode('', $imports) . <<<'JS'

            const application = Application.start();

            JS . implode('', $registrations) . <<<'JS'

            const themed = window.frameElement?.ownerDocument.documentElement ?? document.documentElement;
            const followTheme = () => {
                if (themed.hasAttribute("data-theme")) {
                    document.documentElement.classList.toggle("dark", themed.dataset.theme === "dark");
                }
            };

            followTheme();
            new MutationObserver(followTheme).observe(themed, { attributes: true, attributeFilter: ["data-theme"] });

            JS;
    }

    /**
     * @return list<array{string, string}> each controller's identifier and copied URL, by identifier
     */
    private function controllers(): array
    {
        $controllers = [];

        foreach ($this->distDirectories() as $package => $dist) {
            foreach (new Finder()->files()->in("{$dist}/controllers")->depth(0)->name('*_controller.js') as $file) {
                $name = mb_substr($file->getFilename(), 0, -mb_strlen('_controller.js'));
                $controllers[] = ['sylament--' . $package . '--' . str_replace('_', '-', $name), "/sylament/{$package}/controllers/{$file->getFilename()}"];
            }
        }

        usort($controllers, static fn (array $first, array $second): int => $first[0] <=> $second[0]);

        return $controllers;
    }

    /**
     * @return array<string, string> each package's dist directory, by package
     */
    private function distDirectories(): array
    {
        $directories = [];

        foreach (glob($this->repositoryRoot . '/packages/*/assets/dist', GLOB_ONLYDIR) ?: [] as $dist) {
            $directories[basename(dirname($dist, 2))] = $dist;
        }

        if (! isset($directories['support'])) {
            throw new LogicException(sprintf('No packages/support/assets/dist under %s: run pnpm build.', $this->repositoryRoot));
        }

        return $directories;
    }

    /**
     * @return array<string, string>
     */
    private function copiedUrls(): array
    {
        if ($this->copiedUrls !== null) {
            return $this->copiedUrls;
        }

        $this->copiedUrls = [];

        foreach ($this->distDirectories() as $package => $dist) {
            foreach (new Finder()->files()->in($dist) as $file) {
                $logicalPath = "@sylament/{$package}/{$file->getRelativePathname()}";
                $publicPath = $this->assetMapper->getPublicPath($logicalPath);

                if ($publicPath !== null) {
                    $this->copiedUrls[$publicPath] = "/sylament/{$package}/{$file->getRelativePathname()}";
                }
            }
        }

        return $this->copiedUrls;
    }

    private function liveController(): string
    {
        $package = InstalledVersions::getInstallPath('symfony/ux-live-component') ?? throw new LogicException('symfony/ux-live-component is not installed.');

        return $package . '/assets/dist/live_controller.js';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
