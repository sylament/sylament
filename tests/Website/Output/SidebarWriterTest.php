<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Output\SidebarWriter;
use Sylament\Website\Page\Navigation;
use Sylament\Website\Page\NavigationGroup;
use Sylament\Website\Page\Page;
use Symfony\Component\Filesystem\Filesystem;

beforeEach(function (): void {
    $this->out = WorkerDirectory::path() . '/website/sidebar-writer';
    new Filesystem()->remove($this->out);

    $this->page = static fn(string $path): Page => new Page(path: $path, title: 'T', description: 'A page.', markdown: '', tags: [], bodyLine: 1);
    $this->written = fn(Navigation $navigation): mixed => (function () use ($navigation) {
        new SidebarWriter()->write($navigation, $this->out);

        return json_decode((string) file_get_contents($this->out . '/sidebar.json'), true, flags: JSON_THROW_ON_ERROR);
    })();
});

it('writes a page as its docs slug', function (): void {
    expect(($this->written)(new Navigation([($this->page)('forms/text-input')])))->toBe([['slug' => 'docs/forms/text-input']]);
});

it('drops a trailing /index from a package overview', function (): void {
    expect(($this->written)(new Navigation([($this->page)('forms/index')])))->toBe([['slug' => 'docs/forms']]);
});

it('writes the introduction as docs', function (): void {
    expect(($this->written)(new Navigation([($this->page)('index')])))->toBe([['slug' => 'docs']]);
});

it('writes a group as a collapsed label with its items, its package overview labeled Overview', function (): void {
    $navigation = new Navigation([new NavigationGroup('Forms', [($this->page)('forms/index'), ($this->page)('forms/text-input')])]);

    expect(($this->written)($navigation))->toBe([['label' => 'Forms', 'collapsed' => true, 'items' => [['slug' => 'docs/forms', 'label' => 'Overview'], ['slug' => 'docs/forms/text-input']]]]);
});

it('labels no deeper index page Overview', function (): void {
    $navigation = new Navigation([new NavigationGroup('Styling', [($this->page)('styling/themes/index')])]);

    expect(($this->written)($navigation))->toBe([['label' => 'Styling', 'collapsed' => true, 'items' => [['slug' => 'docs/styling/themes']]]]);
});

it('writes a subgroup as a collapsed label with its items inside its group', function (): void {
    $navigation = new Navigation([new NavigationGroup('Forms', [($this->page)('forms/index'), new NavigationGroup('Fields', [($this->page)('forms/fields')])])]);

    expect(($this->written)($navigation))->toBe([['label' => 'Forms', 'collapsed' => true, 'items' => [
        ['slug' => 'docs/forms', 'label' => 'Overview'],
        ['label' => 'Fields', 'collapsed' => true, 'items' => [['slug' => 'docs/forms/fields']]],
    ]]]);
});
