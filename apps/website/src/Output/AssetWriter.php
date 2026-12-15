<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use Composer\InstalledVersions;
use LogicException;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Page\Page;
use Sylament\Website\Panel\DocsPanelProvider;
use Sylament\Website\Panel\Importmap;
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

    /**
     * Never registered: the server refuses uploads, so these previews keep their native input.
     */
    private const array FRAME_THEME = ['tag' => 'script', 'attrs' => [], 'content' => '{ const themed = window.frameElement?.ownerDocument.documentElement; if (themed?.hasAttribute("data-theme")) { document.documentElement.classList.toggle("dark", themed.dataset.theme === "dark"); } }'];

    private const array NATIVE_CONTROLLERS = ['sylament--forms--file-upload'];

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
        $this->filesystem->dumpFile($out . '/public' . DocsPanelProvider::BOOTSTRAP, $this->bootstrap());
        $this->filesystem->dumpFile("{$out}/head.json", json_encode(
            array_map(static fn(array $entry): array => array_replace($entry, ['attrs' => (object) $entry['attrs']]), $this->head(self::STARLIGHT_LAYERS)),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ) . "\n");
    }

    public function writeFrame(Page $page, int $number, RenderedExample $example, string $out): void
    {
        $html = $example->html ?? throw new LogicException(sprintf('%s.md frames example %d, which has no preview.', $page->path, $number));

        if (! str_starts_with(mb_ltrim($html), '<!DOCTYPE')) {
            throw new LogicException(sprintf('%s.md frames only a whole document, but example %d is a fragment.', $page->path, $number));
        }

        $this->filesystem->dumpFile($out . '/public' . self::frameUrl($page, $number), $this->framePage($html));
    }

    /**
     * A page renders its whole document: its own stylesheets point at the copies, and its empty
     * importmap gives way to the head contract's. A classic script after the panel's own theme script
     * applies the page's theme before the first paint, which the deferred bootstrap module cannot.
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
            ['<meta charset="UTF-8">' . "\n" . $this->tags([$head[0], $head[1]]), $this->tags([self::FRAME_THEME, $head[4]]) . "\n</head>"],
            $html,
        );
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
            ['tag' => 'script', 'attrs' => ['type' => 'module', 'src' => DocsPanelProvider::BOOTSTRAP]],
        ];
    }

    /**
     * @param list<array{tag: string, attrs: array<string, string>, content?: string}> $entries
     */
    private function tags(array $entries): string
    {
        return implode("\n", array_map(function (array $entry): string {
            $attributes = implode('', array_map(
                fn(string $name, string $value): string => " {$name}=\"{$this->escape($value)}\"",
                array_keys($entry['attrs']),
                $entry['attrs'],
            ));

            return $entry['tag'] === 'link'
                ? "<link{$attributes}>"
                : "<{$entry['tag']}{$attributes}>" . ($entry['content'] ?? '') . "</{$entry['tag']}>";
        }, $entries));
    }

    /**
     * Starts Stimulus, registers UX's `live` controller, then every Sylament controller under the
     * identifier StimulusBundle gives it, except the file upload's, whose preview keeps its native input
     * because the server accepts no upload: each one loads on its own, so a library that fails to load
     * stops only the controller importing it, and a `lazy` one loads once its element is on the page, found by one observer that checks only the nodes a mutation added and disconnects when none is left waiting. A
     * document holding a live root wakes the backend once, so the first click rarely meets a cold
     * container. Then it follows Starlight's theme, which a frame reads from the page that embeds it, and
     * clears the state a submit printed in a preview at the first write to that preview's model, which a field's
     * input and a controller's `component.set()` both make, though only the first fires a DOM event.
     */
    private function bootstrap(): string
    {
        $eager = [];
        $lazy = [];

        foreach ($this->controllers() as [$identifier, $url, $isLazy]) {
            if ($isLazy) {
                $lazy[] = [$identifier, $url];
            } else {
                $eager[] = [$identifier, $url];
            }
        }

        $json = static fn(array $controllers): string => json_encode($controllers, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return <<<JS
            import { Application } from "@hotwired/stimulus";

            const application = Application.start();

            const eager = {$json($eager)};

            const lazy = {$json($lazy)};

            const live = import("/sylament/vendor/live_controller.js")
                .then((module) => application.register("live", module.default))
                .catch((reason) => console.error("Sylament could not load the live controller.", reason));

            const load = (controllers) => live.then(() => Promise.allSettled(
                controllers.map(([identifier, url]) => import(url).then((module) => application.register(identifier, module.default))),
            )).then((results) => results.forEach((result, index) => {
                if (result.status === "rejected") {
                    console.error(`Sylament could not load the \${controllers[index][0]} controller.`, result.reason);
                }
            }));

            load(eager);

            const selectorOf = (identifier) => '[data-controller~="' + identifier + '"]';
            const waiting = new Map();

            for (const [identifier, url] of lazy) {
                if (document.querySelector(selectorOf(identifier)) !== null) {
                    load([[identifier, url]]);
                } else {
                    waiting.set(identifier, url);
                }
            }

            const appears = (records, selector) => records.some((record) => record.type === "attributes"
                ? record.target.matches(selector)
                : Array.from(record.addedNodes).some((node) => node instanceof Element && (node.matches(selector) || node.querySelector(selector) !== null)));

            if (waiting.size > 0) {
                const observer = new MutationObserver((records) => {
                    for (const [identifier, url] of waiting) {
                        if (appears(records, selectorOf(identifier))) {
                            waiting.delete(identifier);
                            load([[identifier, url]]);
                        }
                    }

                    if (waiting.size === 0) {
                        observer.disconnect();
                    }
                });

                observer.observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ["data-controller"] });
            }

            if (document.querySelector('[data-controller~="live"]') !== null) {
                fetch("/_wake", { method: "POST", keepalive: true }).catch(() => {});
            }

            const themed = window.frameElement?.ownerDocument.documentElement ?? document.documentElement;
            const followTheme = () => {
                if (themed.hasAttribute("data-theme")) {
                    document.documentElement.classList.toggle("dark", themed.dataset.theme === "dark");
                }
            };

            followTheme();
            new MutationObserver(followTheme).observe(themed, { attributes: true, attributeFilter: ["data-theme"] });

            document.addEventListener("live:connect", (event) => {
                event.detail.component.on("model:set", () => event.target.querySelector(".sy-docs-state")?.replaceChildren());
            });

            JS;
    }

    /**
     * Read from each package's `symfony.controllers`, the list StimulusBundle registers, less the
     * controllers that stay unregistered.
     *
     * @return list<array{string, string, bool}> each controller's identifier, copied URL and whether it loads lazily, by identifier
     */
    private function controllers(): array
    {
        $controllers = [];

        foreach (array_keys($this->distDirectories()) as $package) {
            $manifest = "{$this->repositoryRoot}/packages/{$package}/assets/package.json";
            $source = file_get_contents($manifest) ?: throw new LogicException(sprintf('Could not read %s.', $manifest));
            $manifestData = json_decode($source, true, flags: JSON_THROW_ON_ERROR);
            $symfony = is_array($manifestData) ? $manifestData['symfony'] ?? null : null;
            $declared = is_array($symfony) ? $symfony['controllers'] ?? null : null;

            if (! is_array($declared)) {
                throw new LogicException(sprintf('%s declares no symfony.controllers map.', $manifest));
            }

            foreach ($declared as $name => $controller) {
                if (in_array("sylament--{$package}--{$name}", self::NATIVE_CONTROLLERS, true)) {
                    continue;
                }

                $main = is_array($controller) ? $controller['main'] ?? null : null;

                if (! is_array($controller) || ! is_string($main) || ! str_starts_with($main, 'dist/') || ! is_file("{$this->repositoryRoot}/packages/{$package}/assets/{$main}")) {
                    throw new LogicException(sprintf('%s declares the controller %s with no built dist/ file: run pnpm build.', $manifest, $name));
                }

                $controllers[] = [
                    "sylament--{$package}--{$name}",
                    "/sylament/{$package}/" . mb_substr($main, mb_strlen('dist/')),
                    ($controller['fetch'] ?? 'eager') === 'lazy',
                ];
            }
        }

        usort($controllers, static fn(array $first, array $second): int => $first[0] <=> $second[0]);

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
