<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Output\PageWriter;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

beforeEach(function (): void {
    $root = WorkerDirectory::path() . '/website/compile-command';
    $this->source = $root . '/source';
    $this->build = $root . '/var/build';
    $this->filesystem = new Filesystem();
    $this->filesystem->remove([$this->source, $this->build]);
    $this->filesystem->mkdir($this->source);

    $this->compile = function (array $files, array $arguments = []) use ($root): Process {
        if (! isset($files['navigation.yaml'])) {
            $listed = array_map(
                static fn(string $path): string => '- ' . mb_substr($path, 0, -3) . "\n",
                array_values(array_filter(array_keys($files), static fn(string $path): bool => str_ends_with($path, '.md'))),
            );
            $files['navigation.yaml'] = $listed === [] ? "[]\n" : implode('', $listed);
        }

        foreach ([...DocsKernel::fixtures(), ...$files] as $path => $contents) {
            $this->filesystem->dumpFile("{$this->source}/{$path}", $contents);
        }

        $process = new Process([PHP_BINARY, 'apps/website/bin/docs', 'docs:compile', ...$arguments], dirname(__DIR__, 3), [
            'SYLAMENT_DOCS_SOURCE' => $this->source,
            'SYLAMENT_DOCS_VAR' => $root . '/var',
            'APP_ENV' => false,
            'XDEBUG_MODE' => 'off',
        ]);
        $process->setTimeout(300);
        $process->run();

        return $process;
    };

    $this->ids = function (string $html): array {
        preg_match_all('/\sid="([^"]*)"/', $html, $matches);

        return $matches[1];
    };
});

it('compiles one page of every kind with exit 0', function (): void {
    $process = ($this->compile)([
        'index.md' => "---\ntitle: Sylament\ndescription: Filament's packages for Symfony.\n---\n\nStart with [the kinds](forms/kinds.md).\n",
        'forms/kinds.md' => "---\ntitle: Kinds\ndescription: Every kind of example.\n---\n\n"
            . "<Example name=\"forms/kinds/schema\" />\n\n<Example name=\"forms/kinds/table\" />\n\n<Example name=\"forms/kinds/action\" />\n\n"
            . "<Example name=\"forms/kinds/settings\" />\n\n<Example name=\"forms/kinds/badge\" />\n",
        'forms/kinds/schema.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name')->label('Full name');\n",
        'forms/kinds/table.php' => "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->records(fn (): array => [['__key' => '1', 'name' => 'Lamp']])\n    ->columns([TextColumn::make('name')]);\n",
        'forms/kinds/action.php' => "<?php\n\nuse Sylament\\Actions\\Action;\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn Action::make('compose')->schema([TextInput::make('subject')]);\n",
        'forms/kinds/settings.php' => "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class CompileCommandTestSettings extends Page\n{\n}\n\nreturn CompileCommandTestSettings::class;\n",
        'forms/kinds/badge.html.twig' => "<twig:SylamentSupport:Badge color=\"success\">New</twig:SylamentSupport:Badge>\n",
    ]);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

    foreach ([
        'content/docs/index.md',
        'content/docs/forms/kinds.md',
        'public/sylament/support/styles/index.css',
        'public/sylament/support/styles/fonts.css',
        'public/sylament/support/utils/index.js',
        'public/sylament/forms/controllers/select_controller.js',
        'public/sylament/vendor/live_controller.js',
        'public/sylament/bootstrap.js',
        'public/docs-frames/forms/kinds/4.html',
        'public/llms.txt',
        'public/docs/index.md',
        'public/docs/forms/kinds.md',
        'head.json',
    ] as $file) {
        expect("{$this->build}/{$file}")->toBeFile();
    }

    $head = json_decode((string) file_get_contents("{$this->build}/head.json"), true, flags: JSON_THROW_ON_ERROR);
    $page = (string) file_get_contents("{$this->build}/content/docs/forms/kinds.md");

    expect($head[0])->toBe(['tag' => 'style', 'attrs' => [], 'content' => '@layer starlight, properties, theme, base, components, utilities;'])
        ->and($head[1]['tag'])->toBe('script')
        ->and($head[1]['attrs'])->toBe(['type' => 'importmap'])
        ->and($page)->toContain('id="docs_forms_kinds_1.name"')
        ->toContain('src="/docs-frames/forms/kinds/4.html"')
        ->toContain('data-controller="live')
        ->and(new Crawler($page)->filter('.sy-docs-preview > .sy-docs-row')->count())->toBe(1)
        ->and(mb_substr_count($page, 'sy-docs-notifications'))->toBe(1)
        ->and(new Crawler($page)->filter('.sy-docs-notifications [data-controller~="sylament--notifications--notifications"][data-action~="sy:notification@window->sylament--notifications--notifications#receive"]')->count())->toBe(1)
        ->and("{$this->build}/public/docs-frames/forms/kinds/5.html")->not->toBeFile()
        ->and((string) file_get_contents("{$this->build}/content/docs/index.md"))->toContain('[the kinds](/docs/forms/kinds/)')
        ->and(file_get_contents("{$this->build}/public/docs-frames/forms/kinds/4.html"))->toContain('data-controller="live')
        ->and(file_get_contents("{$this->build}/public/llms.txt"))->toContain('- [Kinds](https://sylament.com/docs/forms/kinds.md): Every kind of example.')
        ->and(file_get_contents("{$this->build}/public/docs/index.md"))->toContain('[the kinds](https://sylament.com/docs/forms/kinds.md)')
        ->and(file_get_contents("{$this->build}/public/docs/forms/kinds.md"))->toContain("```php\nuse Sylament\\Forms\\Components\\TextInput;\n\nTextInput::make('name')->label('Full name')\n```")
        ->not->toContain('sy-docs-preview');
});

it('leaves no duplicate id on a page with two same-named fields', function (): void {
    $process = ($this->compile)([
        'forms/two.md' => "---\ntitle: Two\ndescription: A page.\n---\n\n<Example name=\"forms/two/first\" />\n\n<Example name=\"forms/two/second\" />\n",
        'forms/two/first.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name');\n",
        'forms/two/second.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name')->label('Other name');\n",
    ]);

    $ids = ($this->ids)((string) file_get_contents("{$this->build}/content/docs/forms/two.md"));

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and($ids)->toContain('docs_forms_two_1.name', 'docs_forms_two_2.name')
        ->and(array_unique($ids))->toBe($ids);
});

it('leaves no duplicate id when one example shows twice on a page', function (): void {
    $process = ($this->compile)([
        'forms/twice.md' => "---\ntitle: Twice\ndescription: A page.\n---\n\n<Example name=\"forms/twice/name\" />\n\n<Example name=\"forms/twice/name\" />\n",
        'forms/twice/name.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name');\n",
    ]);

    $ids = ($this->ids)((string) file_get_contents("{$this->build}/content/docs/forms/twice.md"));

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and($ids)->toContain('docs_forms_twice_1.name', 'docs_forms_twice_2.name')
        ->and(array_unique($ids))->toBe($ids);
});

it('leaves no duplicate id on a page with two table examples filtering on one name', function (): void {
    $example = "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Filters\\SelectFilter;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->records(fn (): array => [['__key' => '1', 'name' => 'Lamp', 'shelf' => 'top']])\n    ->columns([TextColumn::make('name')])\n    ->filters([SelectFilter::make('shelf')->options(['top' => 'Top'])]);\n";
    $process = ($this->compile)([
        'tables/filters.md' => "---\ntitle: Filters\ndescription: A page.\n---\n\n<Example name=\"tables/filters/first\" />\n\n<Example name=\"tables/filters/second\" />\n",
        'tables/filters/first.php' => $example,
        'tables/filters/second.php' => $example,
    ]);

    $ids = ($this->ids)((string) file_get_contents("{$this->build}/content/docs/tables/filters.md"));

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and(array_filter($ids, static fn(string $id): bool => str_starts_with($id, 'tableFiltersForm.') && str_ends_with($id, '.shelf')))->toHaveCount(2)
        ->and($ids)->toContain('tableFiltersForm.docs_tables_filters_1.shelf.value', 'tableFiltersForm.docs_tables_filters_2.shelf.value')
        ->and(array_unique($ids))->toBe($ids);
});

describe('a UtilityInjection tag', function (): void {
    beforeEach(function (): void {
        $this->utilityInjection = "sets:\n  field:\n    title: Names a field's closure can take\n    names:\n      - name: state\n        type: mixed\n        description: The state, after its casts.\n      - name: record\n        type: 'object|array|null'\n        description: The record, or null.\n"
            . "extras:\n  'Select::getSearchResultsUsing':\n    class: Sylament\\Forms\\Components\\Select\n    names:\n      - name: search\n        type: string\n        description: The text typed into the search box.\n";
        $this->field = "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name');\n";
        $this->page = static fn(string $tag): string => "---\ntitle: Pick\ndescription: A page.\n---\n\n<Example name=\"forms/pick/first\" />\n\n{$tag}\n\n<Example name=\"forms/pick/second\" />\n";
    });

    it('shows the names between two examples keyed by their own place on the page, in the site page and the Markdown copy', function (): void {
        $process = ($this->compile)([
            'utility-injection.yaml' => $this->utilityInjection,
            'forms/pick.md' => ($this->page)('<UtilityInjection set="field" extras="Select::getSearchResultsUsing" />'),
            'forms/pick/first.php' => $this->field,
            'forms/pick/second.php' => $this->field,
        ]);

        $page = (string) file_get_contents("{$this->build}/content/docs/forms/pick.md");
        $copy = (string) file_get_contents("{$this->build}/public/docs/forms/pick.md");

        expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
            ->and(($this->ids)($page))->toContain('docs_forms_pick_1.name', 'docs_forms_pick_3.name')
            ->and($page)->toContain('<summary>Names the closure of <code>getSearchResultsUsing()</code> can take</summary>')
            ->and($page)->toContain('<tr><td><code>$search</code></td><td><code>string</code></td><td>The text typed into the search box.</td></tr>')
            ->and(mb_strpos($page, '$search'))->toBeLessThan((int) mb_strpos($page, '$state'))
            ->and($copy)->toContain("Names the closure of `getSearchResultsUsing()` can take:\n\n| Name | Type | Description |\n| --- | --- | --- |\n| `\$search` | `string` | The text typed into the search box. |\n| `\$state` | `mixed` | The state, after its casts. |\n| `\$record` | `object\\|array\\|null` | The record, or null. |");
    });

    it('fails at its line naming a set or extras the data file does not define', function (string $tag, string $message): void {
        $process = ($this->compile)([
            'utility-injection.yaml' => $this->utilityInjection,
            'forms/pick.md' => ($this->page)($tag),
            'forms/pick/first.php' => $this->field,
            'forms/pick/second.php' => $this->field,
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('forms/pick.md:8: ' . $message);
    })->with([
        'an unknown set' => ['<UtilityInjection set="fields" />', 'unknown utility injection set "fields"; utility-injection.yaml defines field'],
        'an unknown extras' => ['<UtilityInjection set="field" extras="Select::getSearchResultUsing" />', 'unknown utility injection extras "Select::getSearchResultUsing"; utility-injection.yaml defines Select::getSearchResultsUsing'],
    ]);
});

it('ends a parse error in an example as one path:line message, never a fatal', function (): void {
    $process = ($this->compile)([
        'forms/bad.md' => "---\ntitle: Bad\ndescription: A page.\n---\n\n<Example name=\"forms/bad/x\" />\n",
        'forms/bad/x.php' => "<?php\n\nnamespace App;\n\nclass Broken\n{\n    public function x( {\n}\n",
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('forms/bad/x.php:7: ')
        ->not->toContain('Fatal error')
        ->not->toContain('Stack trace');
});

it('fails naming path and line for an unknown tag', function (): void {
    $process = ($this->compile)([
        'forms/bad.md' => "---\ntitle: Bad\ndescription: A page.\n---\n\n<Exampel name=\"forms/bad/x\" />\n",
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('forms/bad.md:6: unknown tag <Exampel>')
        ->and("{$this->build}/content/docs/forms/bad.md")->not->toBeFile();
});

it('fails naming the example file when it throws', function (): void {
    $this->filesystem->dumpFile("{$this->build}/content/docs/kept.md", 'An earlier compile.');

    $process = ($this->compile)([
        'forms/bad.md' => "---\ntitle: Bad\ndescription: A page.\n---\n\n<Example name=\"forms/bad/boom\" />\n",
        'forms/bad/boom.php' => "<?php\n\nthrow new RuntimeException('boom in {$this->source}/forms/bad/boom.php');\n",
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('forms/bad.md:6: forms/bad/boom: boom in forms/bad/boom.php')
        ->not->toContain($this->source)
        ->and("{$this->build}/content/docs/forms/bad.md")->not->toBeFile()
        ->and("{$this->build}/content/docs/kept.md")->toBeFile();
});

it('fails naming the page example file when it throws as it loads', function (): void {
    $this->filesystem->dumpFile("{$this->build}/content/docs/kept.md", 'An earlier compile.');

    $process = ($this->compile)([
        'panels/boom.md' => "---\ntitle: Boom\ndescription: A page.\n---\n\n<Example name=\"panels/boom/page\" />\n",
        'panels/boom/page.php' => "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\nthrow new RuntimeException('boom in {$this->source}/panels/boom/page.php');\n\n#[AsLiveComponent]\nfinal class CompileCommandTestBoomPage extends Page\n{\n}\n\nreturn CompileCommandTestBoomPage::class;\n",
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('panels/boom/page.php:6: boom in panels/boom/page.php')
        ->not->toContain($this->source)
        ->not->toContain('#0 ')
        ->and("{$this->build}/content/docs/kept.md")->toBeFile();
});

it('fails naming the line of an example that does not parse', function (): void {
    $process = ($this->compile)([
        'forms/bad.md' => "---\ntitle: Bad\ndescription: A page.\n---\n\n<Example name=\"forms/bad/broken\" />\n",
        'forms/bad/broken.php' => "<?php\n\nreturn TextInput::make('name')\n    ->label(;\n",
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('forms/bad/broken.php:4: Syntax error')
        ->not->toContain('#0 ');
});

it('writes the output skeleton for a source with no pages', function (): void {
    $process = ($this->compile)([]);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and("{$this->build}/content/docs")->toBeDirectory()
        ->and("{$this->build}/public/sylament/bootstrap.js")->toBeFile()
        ->and("{$this->build}/head.json")->toBeFile();
});

it('refuses an explicit --out holding something else and deletes nothing', function (): void {
    $out = dirname($this->build) . '/foreign';
    $this->filesystem->remove($out);
    $this->filesystem->dumpFile("{$out}/sentinel.txt", 'Mine.');

    $process = ($this->compile)(['index.md' => "---\ntitle: Home\ndescription: A page.\n---\n\nHi.\n"], ['--out', $out]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain($out)
        ->and("{$out}/sentinel.txt")->toBeFile()
        ->and("{$out}/head.json")->not->toBeFile();
});

it('replaces an explicit --out that holds an earlier build', function (): void {
    $out = dirname($this->build) . '/earlier';
    $this->filesystem->remove($out);
    $this->filesystem->dumpFile("{$out}/head.json", '[]');
    $this->filesystem->dumpFile("{$out}/stale.txt", 'Old.');

    $process = ($this->compile)(['index.md' => "---\ntitle: Home\ndescription: A page.\n---\n\nHi.\n"], ['--out', $out]);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and("{$out}/stale.txt")->not->toBeFile()
        ->and("{$out}/content/docs/index.md")->toBeFile();
});

it('leaves no build directory behind on --check', function (): void {
    $process = ($this->compile)(['index.md' => "---\ntitle: Home\ndescription: A page.\n---\n\nHi.\n"], ['--check']);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and($this->build)->not->toBeDirectory()
        ->and(glob(dirname($this->build) . '/.*-*') ?: [])->toBe([]);
});

it('refuses an explicit --out holding only a VCS directory', function (): void {
    $out = dirname($this->build) . '/vcs';
    $this->filesystem->remove($out);
    $this->filesystem->dumpFile("{$out}/.git/HEAD", 'ref: refs/heads/main');

    $process = ($this->compile)(['index.md' => "---\ntitle: Home\ndescription: A page.\n---\n\nHi.\n"], ['--out', $out]);

    expect($process->getExitCode())->toBe(1)
        ->and("{$out}/.git/HEAD")->toBeFile();
});

it('writes the example class map', function (): void {
    $process = ($this->compile)([
        'index.md' => "---\ntitle: Sylament\ndescription: A page.\n---\n\n<Example name=\"pages/map\" />\n",
        'pages/map.php' => "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class CompileCommandTestMapPage extends Page\n{\n}\n\nreturn CompileCommandTestMapPage::class;\n",
    ]);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

    $map = require "{$this->build}/example-classes.php";

    expect($map)->toBeArray()->toHaveKey('compilecommandtestmappage');

    foreach (array_keys($map) as $key) {
        expect($key)->toBe(mb_strtolower((string) $key));
    }
});

it('fails naming an example file outside fixtures/ that no tag names', function (string $file, string $contents): void {
    $process = ($this->compile)([
        'actions/testing.md' => "---\ntitle: Testing\ndescription: A page.\n---\n\n<Example name=\"actions/testing/calling\" no-preview />\n",
        'actions/testing/calling.php' => "<?php\n\nreturn 'calling';\n",
        $file => $contents,
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain($file . ':1: no <Example> tag names this file')
        ->and("{$this->build}/example-classes.php")->not->toBeFile();
})->with([
    'a test class' => ['actions/testing/orphan-probe.php', "<?php\n\nuse Symfony\\Bundle\\FrameworkBundle\\Test\\KernelTestCase;\n\nfinal class CompileCommandTestOrphanProbeTest extends KernelTestCase\n{\n}\n\nreturn CompileCommandTestOrphanProbeTest::class;\n"],
    'a template' => ['actions/testing/orphan.html.twig', "<twig:SylamentSupport:Badge>New</twig:SylamentSupport:Badge>\n"],
]);

it('fails naming a class under fixtures/ that extends a dev-only class', function (): void {
    $process = ($this->compile)([
        'index.md' => "---\ntitle: Home\ndescription: A page.\n---\n\nHi.\n",
        'fixtures/Tests/CompileCommandTestFixtureKernelTest.php' => "<?php\n\nnamespace App\\Tests;\n\nuse Symfony\\Bundle\\FrameworkBundle\\Test\\KernelTestCase;\n\nfinal class CompileCommandTestFixtureKernelTest extends KernelTestCase\n{\n}\n",
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('fixtures/Tests/CompileCommandTestFixtureKernelTest.php:1: the class App\Tests\CompileCommandTestFixtureKernelTest extends a PHPUnit TestCase, which the production image does not install')
        ->and("{$this->build}/example-classes.php")->not->toBeFile();
});

it('compiles a file under fixtures/ that no tag names', function (): void {
    $process = ($this->compile)([
        'index.md' => "---\ntitle: Home\ndescription: A page.\n---\n\nHi.\n",
        'fixtures/Enum/Shelf.php' => "<?php\n\nnamespace App\\Enum;\n\nenum Shelf: string\n{\n    case Top = 'top';\n}\n",
    ]);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and(require "{$this->build}/example-classes.php")->toHaveKey('app\enum\shelf');
});

it('keeps live roots in the docs tree and writes no frame for an action', function (): void {
    $out = dirname($this->build) . '/docs-tree';
    $this->filesystem->remove($out);

    $process = new Process([PHP_BINARY, 'apps/website/bin/docs', 'docs:compile', '--out', $out], dirname(__DIR__, 3), [
        'SYLAMENT_DOCS_VAR' => dirname($this->build),
        'APP_ENV' => false,
        'XDEBUG_MODE' => 'off',
    ]);
    $process->setTimeout(300);
    $process->run();

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and("{$out}/public/docs-frames/actions")->not->toBeDirectory();

    $modals = (string) file_get_contents("{$out}/content/docs/actions/modals.md");
    $pages = (string) file_get_contents("{$out}/content/docs/panels/pages.md");

    expect($modals)->toContain('data-live-name-value="Docs:ActionExample"')
        ->toContain('sy-docs-notifications')
        ->not->toContain('<iframe')
        ->and($pages)->toContain('<iframe')
        ->not->toContain('sy-docs-notifications');
});

it('renders a schema example inside a live Docs:SchemaExample root, with a submit button when asked', function (): void {
    $process = ($this->compile)([
        'index.md' => "---\ntitle: Sylament\ndescription: A page.\n---\n\n<Example name=\"forms/live/plain\" />\n\n<Example name=\"forms/live/plain\" submit />\n",
        'forms/live/plain.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('name')->required();\n",
    ], ['--out', dirname($this->build) . '/schema-tree']);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

    $page = new Crawler((string) file_get_contents(dirname($this->build) . '/schema-tree/content/docs/index.md'));
    $roots = $page->filter('[data-live-name-value="Docs:SchemaExample"]');

    expect($roots->count())->toBe(2)
        ->and($page->filter('button[data-live-action-param="submit"]')->count())->toBe(1)
        ->and(($this->ids)($page->html()))->toBe(array_unique(($this->ids)($page->html())));
});

it('shows a no-preview example as its code alone and never runs it', function (): void {
    $process = ($this->compile)([
        'index.md' => "---\ntitle: Sylament\ndescription: A page.\n---\n\n<Example name=\"forms/code/unrunnable\" no-preview />\n",
        'forms/code/unrunnable.php' => "<?php\n\nuse App\\Docs\\Missing;\n\nreturn Missing::make('name');\n",
    ], ['--out', dirname($this->build) . '/code-tree']);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput())
        ->and((string) file_get_contents(dirname($this->build) . '/code-tree/content/docs/index.md'))
        ->toContain("```php\nuse App\\Docs\\Missing;\n\nMissing::make('name')\n```")
        ->not->toContain('sy-docs-preview');
});

it('writes llms.txt in navigation order with one heading per group, and sidebar.json beside head.json', function (): void {
    $process = ($this->compile)([
        'index.md' => "---\ntitle: Sylament\ndescription: The start.\n---\n\nHello.\n",
        'forms/index.md' => "---\ntitle: Forms\ndescription: The forms package.\n---\n\nForms.\n",
        'forms/text-input.md' => "---\ntitle: Text input\ndescription: A single-line field.\n---\n\nText.\n",
        'tables/columns.md' => "---\ntitle: Columns\ndescription: Table columns.\n---\n\nColumns.\n",
        'navigation.yaml' => "- index\n- label: Tables\n  pages:\n    - tables/columns\n- label: Forms\n  pages:\n    - forms/index\n    - forms/text-input\n",
    ]);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

    $llms = (string) file_get_contents("{$this->build}/public/llms.txt");
    $sidebar = json_decode((string) file_get_contents("{$this->build}/sidebar.json"), true, flags: JSON_THROW_ON_ERROR);

    expect($llms)->toStartWith("# Sylament\n\n> Sylament is a server-driven UI framework for Symfony: you describe forms, tables, actions and admin panels as PHP objects, and it renders them with Twig and keeps them live with Symfony UX Live Components.\n\n" . PageWriter::PRE_RELEASE_NOTICE . " Each entry links its page as Markdown, with every example's code in place of its live preview. A page's own URL serves the same Markdown to a request that sends `Accept: text/markdown`, as does that URL with `.md` in place of its trailing slash.\n\n## Docs\n\n- [Sylament](https://sylament.com/docs/index.md): The start.\n\n## Tables\n\n- [Columns](https://sylament.com/docs/tables/columns.md): Table columns.\n\n## Forms\n\n- [Forms](https://sylament.com/docs/forms/index.md): The forms package.\n- [Text input](https://sylament.com/docs/forms/text-input.md): A single-line field.\n")
        ->and($sidebar)->toBe([
            ['slug' => 'docs'],
            ['label' => 'Tables', 'collapsed' => true, 'items' => [['slug' => 'docs/tables/columns']]],
            ['label' => 'Forms', 'collapsed' => true, 'items' => [['slug' => 'docs/forms', 'label' => 'Overview'], ['slug' => 'docs/forms/text-input']]],
        ]);
});

it('fails naming the page when the navigation lacks a page file', function (): void {
    $process = ($this->compile)([
        'index.md' => "---\ntitle: Home\ndescription: A page.\n---\n\nHi.\n",
        'forms/textarea.md' => "---\ntitle: Textarea\ndescription: A page.\n---\n\nHi.\n",
        'navigation.yaml' => "- index\n",
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain('navigation.yaml:1: the page [forms/textarea] is not listed');
});

describe('a record-bound or resource example', function (): void {
    beforeEach(function (): void {
        $this->postSelect = "<?php\n\nuse Sylament\\Forms\\Components\\Select;\n\nreturn Select::make('author')\n    ->relationship('author', 'name')\n    ->preload();\n";
        $this->resource = "<?php\n\nnamespace App\\Sylament\\Resources\\Posts;\n\nuse App\\Entity\\Post;\nuse Sylament\\Forms\\Components\\Select;\nuse Sylament\\Panels\\Resources\\Resource;\nuse Sylament\\Schemas\\Schema;\n\nfinal class CompileCommandTestPostResource extends Resource\n{\n    protected static ?string \$recordClass = Post::class;\n\n    public function form(Schema \$schema): Schema\n    {\n        return \$schema\n            ->components([\n                Select::make('tags')\n                    ->relationship('tags', 'name')\n                    ->multiple()\n                    ->preload(),\n            ]);\n    }\n}\n\nreturn CompileCommandTestPostResource::class;\n";
    });

    it("renders a record example bound to its entity and a resource example's form", function (): void {
        $process = ($this->compile)([
            'forms/posts.md' => "---\ntitle: Posts\ndescription: A page.\n---\n\n<Example name=\"forms/posts/author\" record=\"Post\" />\n\n<Example name=\"forms/posts/resource\" />\n",
            'forms/posts/author.php' => $this->postSelect,
            'forms/posts/resource.php' => $this->resource,
        ]);

        expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

        $roots = new Crawler((string) file_get_contents("{$this->build}/content/docs/forms/posts.md"))->filter('[data-live-name-value="Docs:SchemaExample"]');
        $options = static fn(Crawler $root): array => array_column($root->filter('option[value]:not([value=""])')->each(static fn(Crawler $option): array => [(string) $option->attr('value'), $option->text()]), 1, 0);

        expect($roots->count())->toBe(2)
            ->and($options($roots->eq(0)))->toBe(['1' => 'Ada Lovelace', '3' => 'Alan Turing', '2' => 'Grace Hopper', '4' => 'Katherine Johnson'])
            ->and($options($roots->eq(1)))->toBe(['4' => 'doctrine', '1' => 'php', '2' => 'symfony', '5' => 'testing', '3' => 'twig']);
    });

    it('fails naming the fixture entities for a record that is none of them', function (): void {
        $process = ($this->compile)([
            'forms/posts.md' => "---\ntitle: Posts\ndescription: A page.\n---\n\n<Example name=\"forms/posts/author\" record=\"Nope\" />\n",
            'forms/posts/author.php' => $this->postSelect,
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('forms/posts.md:6: the record "Nope" is no entity of fixtures/Entity/');
    });

    it('fails for a record on an action example', function (): void {
        $process = ($this->compile)([
            'forms/posts.md' => "---\ntitle: Posts\ndescription: A page.\n---\n\n<Example name=\"forms/posts/publish\" record=\"Post\" />\n",
            'forms/posts/publish.php' => "<?php\n\nuse Sylament\\Actions\\Action;\n\nreturn Action::make('publish');\n",
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('forms/posts.md:6: the action example "forms/posts/publish" cannot take record: only a schema or table example binds one');
    });

    it('fails for submit on a resource example', function (): void {
        $process = ($this->compile)([
            'forms/posts.md' => "---\ntitle: Posts\ndescription: A page.\n---\n\n<Example name=\"forms/posts/resource\" submit />\n",
            'forms/posts/resource.php' => $this->resource,
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('forms/posts.md:6: the resource example "forms/posts/resource" cannot take submit: its page saves the record');
    });
});

it('fails for submit on every kind of example but a schema', function (string $kind, string $contents): void {
    $process = ($this->compile)([
        'forms/kinds.md' => "---\ntitle: Kinds\ndescription: A page.\n---\n\n<Example name=\"forms/kinds/{$kind}\" submit />\n",
        "forms/kinds/{$kind}." . ($kind === 'twig' ? 'html.twig' : 'php') => $contents,
    ]);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getErrorOutput())->toContain(sprintf('forms/kinds.md:6: the %s example "forms/kinds/%s" cannot take submit: only a schema example shows one', $kind, $kind));
})->with([
    'a table' => ['table', "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->records(fn (): array => [['__key' => '1', 'name' => 'Lamp']])\n    ->columns([TextColumn::make('name')]);\n"],
    'an action' => ['action', "<?php\n\nuse Sylament\\Actions\\Action;\n\nreturn Action::make('compose');\n"],
    'a page' => ['page', "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class CompileCommandTestSubmitPage extends Page\n{\n}\n\nreturn CompileCommandTestSubmitPage::class;\n"],
    'a template' => ['twig', "<twig:SylamentSupport:Badge>New</twig:SylamentSupport:Badge>\n"],
]);

describe('a relationship example', function (): void {
    beforeEach(function (): void {
        $this->tagsTable = "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->columns([\n        TextColumn::make('name'),\n    ]);\n";
    });

    it("renders a table of the first record's association, many-to-many or one-to-many", function (): void {
        $process = ($this->compile)([
            'tables/relationships.md' => "---\ntitle: Relationships\ndescription: A page.\n---\n\n<Example name=\"tables/relationships/tags\" relationship=\"Post.tags\" />\n\n<Example name=\"tables/relationships/posts\" relationship=\"Author.posts\" />\n",
            'tables/relationships/tags.php' => $this->tagsTable,
            'tables/relationships/posts.php' => "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->columns([\n        TextColumn::make('title'),\n    ]);\n",
        ]);

        expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

        $roots = new Crawler((string) file_get_contents("{$this->build}/content/docs/tables/relationships.md"))->filter('[data-live-name-value="Docs:TableExample"]');
        $cells = static fn(Crawler $root): array => $root->filter(TablesSelectors::ROW . ' ' . TablesSelectors::TEXT_ITEM)->each(static fn(Crawler $cell): string => $cell->text());

        expect($roots->count())->toBe(2)
            ->and($cells($roots->eq(0)))->toBe(['php', 'symfony'])
            ->and($cells($roots->eq(1)))->toBe(['Getting started with Symfony', 'Modern PHP features', 'Dependency injection explained']);
    });

    it('fails for a relationship on a schema example', function (): void {
        $process = ($this->compile)([
            'forms/posts.md' => "---\ntitle: Posts\ndescription: A page.\n---\n\n<Example name=\"forms/posts/title\" relationship=\"Post.tags\" />\n",
            'forms/posts/title.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('title');\n",
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('forms/posts.md:6: the schema example "forms/posts/title" cannot take relationship: only a table example lists one');
    });

    it('fails at the tag for a relationship the docs entity manager does not map', function (string $relationship, string $message): void {
        $process = ($this->compile)([
            'tables/relationships.md' => "---\ntitle: Relationships\ndescription: A page.\n---\n\n<Example name=\"tables/relationships/tags\" relationship=\"{$relationship}\" />\n",
            'tables/relationships/tags.php' => $this->tagsTable,
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain("tables/relationships.md:6: {$message}");
    })->with([
        'an unknown entity' => ['Nope.tags', 'the relationship "Nope.tags" names no entity of fixtures/Entity/'],
        'an unknown association' => ['Post.nope', 'the relationship "Post.nope" names no to-many association of ' . Post::class],
    ]);
});

it('serves each page example with a preview in a panel of its own, and a no-preview one in none', function (): void {
    $process = ($this->compile)([
        'panels/pages.md' => "---\ntitle: Pages\ndescription: A page.\n---\n\n<Example name=\"panels/pages/notes\" />\n\n<Example name=\"panels/pages/archive\" />\n\n<Example name=\"panels/pages/drafts\" no-preview />\n",
        'panels/pages/notes.php' => (string) file_get_contents(dirname(__DIR__, 3) . '/docs/public/panels/pages/notes.php'),
        'panels/pages/archive.php' => "<?php\n\nnamespace App\\Panels\\Pages;\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class CompileCommandTestArchive extends Page\n{\n    protected static ?string \$slug = 'archive';\n}\n\nreturn CompileCommandTestArchive::class;\n",
        'panels/pages/drafts.php' => "<?php\n\nnamespace App\\Panels\\Pages;\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class CompileCommandTestDrafts extends Page\n{\n    protected static ?string \$slug = 'drafts';\n\n    protected static ?string \$navigationLabel = 'Drafts';\n}\n\nreturn CompileCommandTestDrafts::class;\n",
    ]);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

    $frame = (string) file_get_contents("{$this->build}/public/docs-frames/panels/pages/1.html");
    $router = new Process([PHP_BINARY, 'apps/website/bin/docs', 'debug:router', '--format=json'], dirname(__DIR__, 3), [
        'SYLAMENT_DOCS_SOURCE' => $this->source,
        'SYLAMENT_DOCS_VAR' => dirname($this->build),
        'APP_ENV' => false,
        'XDEBUG_MODE' => 'off',
    ]);
    $router->mustRun();

    $paths = array_column(json_decode($router->getOutput(), true, flags: JSON_THROW_ON_ERROR), 'path');

    expect(new Crawler($frame)->filter('a[href="/docs-preview/panels/pages/notes/notes"]')->count())->toBeGreaterThan(0)
        ->and($frame)->not->toContain('/docs-preview/panels/pages/archive')
        ->not->toContain('/docs-preview/panels/pages/drafts')
        ->not->toContain('Drafts')
        ->and("{$this->build}/public/docs-frames/panels/pages/2.html")->toBeFile()
        ->and($paths)->toContain('/docs-preview/panels/pages/notes/notes', '/docs-preview/panels/pages/archive/archive')
        ->not->toContain('/docs-preview/panels/pages/drafts/drafts');
});

describe('a resource example framed through page', function (): void {
    beforeEach(function (): void {
        $this->posts = <<<'PHP'
            <?php

            namespace App\Sylament\Resources\Posts;

            use App\Entity\Post;
            use Sylament\Forms\Components\TextInput;
            use Sylament\Panels\Resources\Pages\EditRecord;
            use Sylament\Panels\Resources\Pages\ListRecords;
            use Sylament\Panels\Resources\RelationManagers\RelationManager;
            use Sylament\Panels\Resources\Resource;
            use Sylament\Schemas\Schema;
            use Sylament\Tables\Columns\TextColumn;
            use Sylament\Tables\Table;
            use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

            final class CompileCommandTestFramedPostResource extends Resource
            {
                protected static ?string $recordClass = Post::class;

                protected static ?string $slug = 'posts';

                public function form(Schema $schema): Schema
                {
                    return $schema->components([TextInput::make('title')]);
                }

                public function table(Table $table): Table
                {
                    return $table->columns([TextColumn::make('title')]);
                }

                public function getPages(): array
                {
                    return [
                        'index' => CompileCommandTestListPosts::route('/'),
                        'edit' => CompileCommandTestEditPost::route('/{record}/edit'),
                    ];
                }

                public function getRelations(): array
                {
                    return [CompileCommandTestTagsRelationManager::class];
                }
            }

            #[AsLiveComponent]
            final class CompileCommandTestListPosts extends ListRecords
            {
                protected static string $resource = CompileCommandTestFramedPostResource::class;
            }

            #[AsLiveComponent]
            final class CompileCommandTestEditPost extends EditRecord
            {
                protected static string $resource = CompileCommandTestFramedPostResource::class;
            }

            #[AsLiveComponent]
            final class CompileCommandTestTagsRelationManager extends RelationManager
            {
                protected static string $relationship = 'tags';

                public function table(Table $table): Table
                {
                    return $table->columns([TextColumn::make('name')]);
                }
            }

            return CompileCommandTestFramedPostResource::class;
            PHP;
    });

    it("frames the resource's list, and its edit page on the first record with the relation manager", function (): void {
        $process = ($this->compile)([
            'panels/resources.md' => "---\ntitle: Resources\ndescription: A page.\n---\n\n<Example name=\"panels/resources/posts\" page=\"index\" />\n\n<Example name=\"panels/resources/posts\" page=\"edit\" />\n",
            'panels/resources/posts.php' => $this->posts,
        ]);

        expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

        $list = new Crawler((string) file_get_contents("{$this->build}/public/docs-frames/panels/resources/1.html"));
        $edit = new Crawler((string) file_get_contents("{$this->build}/public/docs-frames/panels/resources/2.html"));

        expect($list->filter('[data-live-name-value="App:Sylament:Resources:Posts:CompileCommandTestListPosts"] td')->each(static fn(Crawler $cell): string => $cell->text()))->toContain('Getting started with Symfony', 'Twig templates in depth')
            ->and($edit->filter('input[id$="title"]')->attr('value'))->toBe('Getting started with Symfony')
            ->and($edit->filter('[data-live-name-value="App:Sylament:Resources:Posts:CompileCommandTestTagsRelationManager"] td')->each(static fn(Crawler $cell): string => $cell->text()))->toBe(['php', 'symfony'])
            ->and((string) file_get_contents("{$this->build}/content/docs/panels/resources.md"))->toContain('src="/docs-frames/panels/resources/2.html"');
    });

    it('fails at the tag for a page the resource does not declare', function (): void {
        $process = ($this->compile)([
            'panels/resources.md' => "---\ntitle: Resources\ndescription: A page.\n---\n\n<Example name=\"panels/resources/posts\" page=\"view\" />\n",
            'panels/resources/posts.php' => $this->posts,
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('panels/resources.md:6: the resource App\Sylament\Resources\Posts\CompileCommandTestFramedPostResource has no page "view": its pages are index, edit');
    });

    it('fails at the tag for page on an example that is no resource', function (): void {
        $process = ($this->compile)([
            'forms/posts.md' => "---\ntitle: Posts\ndescription: A page.\n---\n\n<Example name=\"forms/posts/title\" page=\"edit\" />\n",
            'forms/posts/title.php' => "<?php\n\nuse Sylament\\Forms\\Components\\TextInput;\n\nreturn TextInput::make('title');\n",
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('forms/posts.md:6: the schema example "forms/posts/title" cannot take page: only a resource example frames one of its pages');
    });

    it('fails at the tag for an example that returns a resource page', function (): void {
        $process = ($this->compile)([
            'panels/resources.md' => "---\ntitle: Resources\ndescription: A page.\n---\n\n<Example name=\"panels/resources/edit-post\" />\n",
            'panels/resources/edit-post.php' => str_replace('return CompileCommandTestFramedPostResource::class;', 'return CompileCommandTestEditPost::class;', $this->posts),
        ]);

        expect($process->getExitCode())->toBe(1)
            ->and($process->getErrorOutput())->toContain('panels/resources.md:6: the example "panels/resources/edit-post" returns the resource page App\Sylament\Resources\Posts\CompileCommandTestEditPost, which its resource routes: return the resource and name the page with page="<key>"');
    });
});
