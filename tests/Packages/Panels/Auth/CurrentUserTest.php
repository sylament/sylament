<?php

declare(strict_types=1);

use Sylament\Panels\AvatarProviders\Contracts\AvatarProvider;
use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\AccountDesk\RequestWork;
use Sylament\Tests\Fixtures\Panels\SignInDesk\CurrentUserProbe;
use Sylament\Tests\Fixtures\Panels\SignInDesk\NamedUser;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Twig\Markup;

beforeEach(function (): void {
    $this->currentUser = $this::getContainer()->get(CurrentUserProbe::class)->currentUser;
});

it("names a user by getSylamentName(), else its identifier, reducing a Markup name to its text", function (): void {
    $currentUser = $this->currentUser;

    expect($currentUser->getName(new NamedUser('jane@example.com', 'Jane Doe')))->toBe('Jane Doe')
        ->and($currentUser->getName(new NamedUser('jane@example.com', new Markup('<b>Jane</b> &amp; Co', 'UTF-8'))))->toBe('Jane & Co')
        ->and($currentUser->getName(new User('ada')))->toBe('ada');
});

it("takes a user's own avatar URL before the default provider", function (): void {
    $currentUser = $this->currentUser;
    $panel = Panel::make();

    expect($currentUser->getAvatarUrl(new NamedUser('jane@example.com', 'Jane', '/avatars/jane.png'), $panel))->toBe('/avatars/jane.png')
        ->and($currentUser->getAvatarUrl(new NamedUser('jane@example.com', 'Jane', 'data:image/png;base64,AAAA'), $panel))->toBe('data:image/png;base64,AAAA')
        ->and($currentUser->getAvatarUrl(new NamedUser('jane@example.com', 'Jane Doe'), $panel))->toContain('https://ui-avatars.com/api/?name=J+D&')
        ->and($currentUser->getAvatarUrl(new User('ada'), $panel))->toContain('?name=A&');
});

it('refuses a default avatar provider that is no tagged service, naming the contract', function (): void {
    $panel = Panel::make()->id('avatars')->defaultAvatarProvider(stdClass::class);

    expect(fn(): string => $this->currentUser->getAvatarUrl(new User('ada'), $panel))
        ->toThrow(LogicException::class, 'The default avatar provider "stdClass" of panel "avatars" is no ' . AvatarProvider::class . ' service');
});

it("reads whether the request's firewall has remember-me, and nothing without a request", function (): void {
    $currentUser = $this->currentUser;
    $stack = $this::getContainer()->get('request_stack');

    expect($currentUser->hasRememberMe())->toBeFalse();

    $stack->push(Request::create('/signin-desk/login'));
    expect($currentUser->hasRememberMe())->toBeTrue();
    $stack->pop();

    $stack->push(Request::create('/elsewhere'));
    expect($currentUser->hasRememberMe())->toBeFalse();
});

it("signs a user in on the request's firewall", function (): void {
    $this->seed($ada = new Account('ada@example.com', 'hash', 'Ada'));
    $client = $this::getContainer()->get('test.client');
    $client->catchExceptions(false);
    $this::getContainer()->get(RequestWork::class)->work = function () use ($ada): ?RedirectResponse {
        expect(fn() => $this->currentUser->signIn(new Account('pending@example.com', 'hash', 'Pending')))->toThrow(CustomUserMessageAccountStatusException::class);

        return $this->currentUser->signIn($ada);
    };

    $client->request('GET', '/account-desk/login');

    expect($client->getResponse()->isRedirect('http://localhost/account-desk'))->toBeTrue();

    $client->followRedirect();

    expect($client->getResponse()->getStatusCode())->toBe(200);
});
