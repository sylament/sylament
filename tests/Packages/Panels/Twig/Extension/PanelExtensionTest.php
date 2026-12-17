<?php

declare(strict_types=1);

use Sylament\Panels\EventListener\LivePagePathListener;
use Symfony\Component\HttpFoundation\Request;

it("hands a partial the panel the page renders in, and nothing outside a panel", function (): void {
    $outside = $this::getContainer()->get('twig')->createTemplate("{{ sy_current_panel() is null ? 'none' : 'a panel' }}")->render();

    expect($this->visit('/render-hooks/hooked-page'))->toContainElement('p.fixture-current-panel', 'render-hooks')
        ->and($outside)->toBe('none');
});

it('hands a template the path of the page the request renders, the main request’s under a sub-request carrying none, and nothing outside a page', function (): void {
    $template = $this::getContainer()->get('twig')->createTemplate("{{ sy_current_page_path() ?? 'none' }}");
    $requests = $this::getContainer()->get('request_stack');
    $page = static function (string $path): Request {
        $request = Request::create($path);
        $request->attributes->set(LivePagePathListener::PAGE_PATH_ATTRIBUTE, $path);

        return $request;
    };

    $outside = $template->render();
    $requests->push($page('/gated-desk/ledger-page'));
    $main = $template->render();
    $requests->push(Request::create('/fragment'));
    $fragment = $template->render();
    $requests->push($page('/gated-desk/open-page'));

    expect([$outside, $main, $fragment, $template->render()])->toBe(['none', '/gated-desk/ledger-page', '/gated-desk/ledger-page', '/gated-desk/open-page']);
});
