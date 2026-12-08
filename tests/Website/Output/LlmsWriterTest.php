<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Output\LlmsWriter;
use Sylament\Website\Page\FieldFeatures;
use Sylament\Website\Page\Page;
use Sylament\Website\Page\PageParser;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/llms-writer/source';
    $this->out = WorkerDirectory::path() . '/website/llms-writer/out';
    $this->filesystem = new Filesystem();
    $this->filesystem->remove([$this->sourceRoot, $this->out]);

    $this->page = function (string $path, string $source): Page {
        $this->filesystem->dumpFile("{$this->sourceRoot}/{$path}.md", $source);

        return new PageParser()->parse($this->sourceRoot, "{$path}.md");
    };
    $this->written = fn(string $path): string => (string) file_get_contents("{$this->out}/public/docs/{$path}.md");
});

it("writes a field page's feature tags as a line of relative links per row, between the description and the body", function (): void {
    $page = ($this->page)('forms/textarea', "---\ntitle: Textarea\ndescription: A multi-line field.\ncomponent: Sylament\\Forms\\Components\\Textarea\n---\n\nBody.\n");

    new LlmsWriter()->writePage($page, [], $this->out);

    $lines = array_map(static fn(array $row): string => $row['label'] . ': ' . implode(', ', array_map(
        static fn(array $tag): string => "[{$tag['label']}](" . basename($tag['target']) . ')',
        $row['tags'],
    )) . "\n\n", FieldFeatures::rows(Textarea::class));

    expect(($this->written)('forms/textarea'))->toBe("# Textarea\n\nA multi-line field.\n\n" . implode('', $lines) . "Body.\n");
});

it('writes no feature tags for a page that names no component', function (): void {
    $page = ($this->page)('forms/x', "---\ntitle: X\ndescription: A page.\n---\n\nBody.\n");

    new LlmsWriter()->writePage($page, [], $this->out);

    expect(($this->written)('forms/x'))->toBe("# X\n\nA page.\n\nBody.\n");
});
