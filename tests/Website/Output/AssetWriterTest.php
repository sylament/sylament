<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Example\RenderedExample;
use Sylament\Website\Output\AssetWriter;
use Sylament\Website\Page\Page;
use Sylament\Website\Panel\Importmap;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->compiler = dirname(__DIR__, 3) . '/apps/website';
    $this->out = WorkerDirectory::path() . '/website/asset-writer';
    new Filesystem()->remove($this->out);

    $this->writer = new AssetWriter(
        projectDir: $this->compiler,
        importmap: new Importmap($this->compiler . '/config/importmap.php'),
        assetMapper: $this->createStub(AssetMapperInterface::class),
    );
});

it('loads each controller on its own, registering live first and never the file upload', function (): void {
    $this->writer->writeAssets($this->out);

    $bootstrap = (string) file_get_contents("{$this->out}/public/sylament/bootstrap.js");
    preg_match('/^const eager = (\[.*?^\]);$/ms', $bootstrap, $eager);
    preg_match('/^const lazy = (.*?);$/ms', $bootstrap, $lazy);
    $eager = array_column(json_decode($eager[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR), 1, 0);
    $lazy = array_column(json_decode($lazy[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR), 1, 0);

    expect(Importmap::bareSpecifiersIn($bootstrap))->toBe(['@hotwired/stimulus'])
        ->and($bootstrap)->not->toMatch('#from\s*"/sylament/#')
        ->and($eager)->toHaveKey('sylament--forms--select', '/sylament/forms/controllers/select_controller.js')
        ->toHaveKey('sylament--support--core', '/sylament/support/controllers/core_controller.js')
        ->not->toHaveKey('live')
        ->not->toHaveKey('sylament--forms--file-upload')
        ->and($lazy)->not->toHaveKey('sylament--forms--file-upload')
        ->and($bootstrap)->not->toContain('file_upload_controller.js')
        ->and(array_filter([...array_keys($eager), ...array_keys($lazy)], static fn(string $identifier): bool => str_ends_with($identifier, '--live')))->toBe([])
        ->and($bootstrap)->toContain('import("/sylament/vendor/live_controller.js")')
        ->and(mb_strpos($bootstrap, 'application.register("live"'))->toBeInt()->toBeLessThan((int) mb_strpos($bootstrap, 'load(eager)'))
        ->and($bootstrap)->toContain('const load = (controllers) => live.then(() => Promise.allSettled(');
});

it('waits for every lazy controller with one observer that checks only what a mutation added and disconnects when none is left', function (): void {
    $this->writer->writeAssets($this->out);

    $bootstrap = (string) file_get_contents("{$this->out}/public/sylament/bootstrap.js");
    preg_match('/const observer = new MutationObserver\(\(records\) => \{.*?\n\s*\}\);/s', $bootstrap, $callback);

    expect(mb_substr_count($bootstrap, 'new MutationObserver('))->toBe(2)
        ->and($callback)->not->toBe([])
        ->and($bootstrap)->toContain('Array.from(record.addedNodes)')
        ->and($callback[0])->toContain('appears(records, selectorOf(identifier))')
        ->and($callback[0])->not->toContain('document.querySelector')
        ->and($callback[0])->toContain('waiting.delete(identifier)')
        ->and($callback[0])->toContain('if (waiting.size === 0) {')
        ->and($callback[0])->toContain('observer.disconnect()')
        ->and($bootstrap)->toContain('if (waiting.size > 0) {')
        ->and($bootstrap)->toContain('attributeFilter: ["data-controller"]');
});

it('wakes the backend once when the document holds a live root, swallowing a failure', function (): void {
    $this->writer->writeAssets($this->out);

    $bootstrap = (string) file_get_contents("{$this->out}/public/sylament/bootstrap.js");

    expect($bootstrap)->toContain('document.querySelector(\'[data-controller~="live"]\')')
        ->toContain('fetch("/_wake", { method: "POST", keepalive: true })')
        ->and(mb_substr_count($bootstrap, '/_wake'))->toBe(1)
        ->and($bootstrap)->toMatch('#fetch\("/_wake".*?\)\.catch\(#s');
});

it('clears the state a preview printed on the first model write of that preview, a write by a controller included', function (): void {
    $this->writer->writeAssets($this->out);

    $bootstrap = (string) file_get_contents("{$this->out}/public/sylament/bootstrap.js");

    expect($bootstrap)->toContain('document.addEventListener("live:connect", (event) => {')
        ->toContain('event.detail.component.on("model:set", () => event.target.querySelector(".sy-docs-state")?.replaceChildren());')
        ->not->toContain('document.addEventListener("input"');
});

it('keeps the live root of a framed page document', function (): void {
    $page = new Page(path: 'panels/pages', title: 'Pages', description: 'A page.', markdown: '', tags: [], bodyLine: 1);
    $document = '<!DOCTYPE html><html><head><meta charset="UTF-8"><script type="importmap">{"imports":{}}</script></head>'
        . '<body><div id="docs_panels_pages_1" data-controller="live sylament--panels--sidebar"></div></body></html>';

    $this->writer->writeFrame($page, 1, new RenderedExample(html: $document, framed: true, code: '', language: 'php'), $this->out);

    expect((string) file_get_contents($this->out . '/public/docs-frames/panels/pages/1.html'))
        ->toContain('data-controller="live sylament--panels--sidebar"');
});

it("applies the page's theme in a framed document with a classic script between the panel's theme script and the bootstrap module", function (): void {
    $page = new Page(path: 'panels/pages', title: 'Pages', description: 'A page.', markdown: '', tags: [], bodyLine: 1);
    $document = '<!DOCTYPE html><html><head><meta charset="UTF-8"><script type="importmap">{"imports":{}}</script>'
        . '<script data-default-mode="system">/* panel theme */</script></head><body></body></html>';

    $this->writer->writeFrame($page, 1, new RenderedExample(html: $document, framed: true, code: '', language: 'php'), $this->out);

    $frame = (string) file_get_contents($this->out . '/public/docs-frames/panels/pages/1.html');

    expect($frame)->toMatch('#/\* panel theme \*/</script>\s*<script>[^<]*frameElement\?\.ownerDocument\.documentElement;[^<]*classList\.toggle\("dark", themed\.dataset\.theme === "dark"\)[^<]*</script>\s*<script type="module" src="/sylament/bootstrap\.js"></script>\s*</head>#');
});

it('refuses to frame anything but a whole document', function (): void {
    $page = new Page(path: 'panels/pages', title: 'Pages', description: 'A page.', markdown: '', tags: [], bodyLine: 1);

    expect(fn() => $this->writer->writeFrame($page, 1, new RenderedExample(html: '<div></div>', framed: true, code: '', language: 'php'), $this->out))
        ->toThrow(LogicException::class, 'frames only a whole document');
});
