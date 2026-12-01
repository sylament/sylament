<?php

declare(strict_types=1);

use Sylament\Website\Http\StatelessResponseSubscriber;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

it('strips a cookie any listener sets', function (): void {
    $response = new Response('ok');
    $response->headers->setCookie(Cookie::create('MOCKSESSID', 'abc'));
    $response->headers->setCookie(Cookie::create('other', 'value', path: '/docs', domain: 'sylament.com'));

    $kernel = new class implements HttpKernelInterface {
        public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = true): Response
        {
            return new Response();
        }
    };

    new StatelessResponseSubscriber()->onKernelResponse(new ResponseEvent($kernel, new Request(), HttpKernelInterface::MAIN_REQUEST, $response));

    expect($response->headers->getCookies())->toBe([]);
});
