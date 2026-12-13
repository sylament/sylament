<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Actions\FailingBeforeModalsHost;
use Sylament\Tests\Fixtures\Actions\ModalsOmittingHost;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Error\RuntimeError as TwigRuntimeError;

it('fails the request that mounts a modal action on a host whose template omits the Modals tag, naming the tag', function (): void {
    $tester = $this->createLiveComponent(ModalsOmittingHost::class);

    expect(fn() => $tester->mountAction('confirm'))
        ->toThrow(LogicException::class, ModalsOmittingHost::class . " mounted the [confirm] action, whose modal needs <twig:SylamentActions:Modals /> in the component's template.");
});

it('answers the refused mount with no state, so the browser keeps the stack it had and a later root action still runs', function (): void {
    $client = self::getContainer()->get('test.client');
    $client->disableReboot();

    $tester = $this->createLiveComponent(ModalsOmittingHost::class, client: $client);
    $propsOf = static fn(Crawler $crawler): array => json_decode((string) $crawler->filter('[data-live-props-value]')->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR);
    $before = $propsOf($tester->render()->crawler());

    try {
        $tester->mountAction('confirm');
    } catch (LogicException) {
    }

    expect($client->getResponse()->getStatusCode())->toBe(500)
        ->and($client->getCrawler()->filter('[data-live-props-value]'))->toHaveCount(0);

    $latest = $client->getCrawler();
    $browserProps = count($latest->filter('[data-live-props-value]')) > 0 ? $propsOf($latest) : $before;

    $client->request('POST', self::getContainer()->get('router')->generate('ux_live_component', [
        '_live_component' => 'Actions:ModalsOmittingHost',
        '_live_action' => 'mountAction',
    ]), ['data' => json_encode(['props' => $browserProps, 'args' => ['name' => 'quick']], JSON_THROW_ON_ERROR)]);

    expect($client->getResponse()->getStatusCode())->toBe(200)
        ->and(self::getContainer()->get(HookLog::class)->hooks)->toBe(['quick']);
});

it('reports the render error of a host that has the Modals tag, not a missing tag, when the render fails before the tag with a modal mounted', function (): void {
    $tester = $this->createLiveComponent(FailingBeforeModalsHost::class);

    try {
        $tester->mountAction('confirm');
    } catch (Throwable $throwable) {
    }

    expect($throwable ?? null)->toBeInstanceOf(TwigRuntimeError::class)
        ->and($throwable->getPrevious())->toBeInstanceOf(RuntimeException::class)
        ->and($throwable->getPrevious()->getMessage())->toBe('the real render error');
});
