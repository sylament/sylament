<?php

declare(strict_types=1);

use Sylament\Panels\Auth\Pages\PasswordReset\RequestPasswordReset;
use Sylament\Panels\Auth\Pages\PasswordReset\ResetPassword;
use Sylament\Panels\Auth\Pages\Register;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Symfony\Component\HttpFoundation\RedirectResponse;

beforeEach(function (): void {
    $this->client = $this::getContainer()->get('test.client');
    $this->desk = $this::getContainer()->get(PanelRegistry::class)->get('account-desk');
    $this->ada = new Account('ada@example.com', password_hash('secret', PASSWORD_BCRYPT, ['cost' => 4]), 'Ada');
    $this->seed($this->ada);
});

it('sends a signed-in visitor on to the panel and shows a guest the page', function (Closure $link, string $page): void {
    $url = $link($this->desk, $this->ada);
    $guestPage = $this->client->request('GET', $url);

    expect($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($guestPage->filter(Selectors::SIMPLE_PAGE)->attr('data-live-name-value'))->toBe($page);

    $this->client->loginUser($this->ada, 'account_desk');
    $this->client->request('GET', $url);

    expect($this->client->getResponse()->isRedirect('http://localhost/account-desk'))->toBeTrue();
})->with([
    'the registration page' => [static fn(Panel $panel): ?string => $panel->getRegistrationUrl(), Register::getComponentName()],
    'the page asking for a reset link' => [static fn(Panel $panel): ?string => $panel->getRequestPasswordResetUrl(), RequestPasswordReset::getComponentName()],
    'the page setting a new password' => [static fn(Panel $panel, Account $user): string => $panel->getResetPasswordUrl($user), ResetPassword::getComponentName()],
]);

it('shows the page to a visitor the firewall only remembers', function (): void {
    $this->client->submit($this->client->request('GET', '/account-desk/login')->filter(Selectors::LOGIN_FORM)->form([
        '_username' => 'ada@example.com',
        '_password' => 'secret',
        '_remember_me' => true,
    ]));
    $this->client->getCookieJar()->expire('MOCKSESSID');

    $page = $this->client->request('GET', '/account-desk/register');

    expect($this->client->getResponse()->getStatusCode())->toBe(200)
        ->and($page->filter(Selectors::SIMPLE_PAGE)->attr('data-live-name-value'))->toBe(Register::getComponentName());
});

it('answers the redirect a page throws while it mounts as a redirect, not as an error', function (): void {
    $this->client->request('GET', '/account-desk/password-reset/reset?email=ada@example.com');

    expect($this->client->getResponse())->toBeInstanceOf(RedirectResponse::class)
        ->and($this->client->getResponse()->isRedirect('http://localhost/account-desk/password-reset/request'))->toBeTrue();
});
