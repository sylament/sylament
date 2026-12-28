<?php

declare(strict_types=1);

use Sylament\Panels\Auth\AccountEmails;
use Sylament\Panels\Auth\Notifications\NoticeOfEmailChangeRequest;
use Sylament\Panels\Auth\Notifications\ResetPassword;
use Sylament\Panels\Auth\Notifications\VerifyEmail;
use Sylament\Panels\Auth\Notifications\VerifyEmailChange;
use Sylament\Panels\Panel;
use Symfony\Bridge\Twig\Mime\BodyRenderer;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Markup;

beforeEach(function (): void {
    $this->emails = new AccountEmails($this::getContainer()->get(TranslatorInterface::class));
    $this->panel = Panel::make()->id('mails')->brandName('Acme');
    $this->link = 'https://example.com/account-desk/password-reset/reset?email=ada%40example.com&_expiration=1893456000&_hash=abc';
    $this->renderEmail = function (TemplatedEmail $email): TemplatedEmail {
        new BodyRenderer($this::getContainer()->get('twig'), localeSwitcher: $this::getContainer()->get(LocaleSwitcher::class))->render($email);

        return $email;
    };
});

it("writes each email's subject, lines and button", function (Closure $build, string $class, string $subject, string $button, array $lines): void {
    $email = $build($this->emails, $this->panel, $this->link);

    expect($email)->toBeInstanceOf($class)
        ->and($email->getSubject())->toBe($subject)
        ->and($email->getTo()[0]->getAddress())->toBe('ada@example.com');

    $html = new Crawler((string) ($this->renderEmail)($email)->getHtmlBody());

    expect($html->filter('a')->first()->text())->toBe($button)
        ->and($html->filter('a')->first()->attr('href'))->toBe($this->link)
        ->and($html->filter('body')->text())->toContain('Acme', 'Hello!', 'Regards,', ...$lines);
})->with([
    'reset password' => [
        fn(AccountEmails $emails, Panel $panel, string $url): TemplatedEmail => $emails->resetPassword($panel, 'ada@example.com', $url),
        ResetPassword::class,
        'Reset your password',
        'Reset Password',
        [
            'You are receiving this email because we received a password reset request for your account.',
            'This password reset link will expire in 60 minutes.',
            'If you did not request a password reset, no further action is required.',
        ],
    ],
    'verify email' => [
        fn(AccountEmails $emails, Panel $panel, string $url): TemplatedEmail => $emails->verifyEmail($panel, 'ada@example.com', $url),
        VerifyEmail::class,
        'Verify your email address',
        'Verify Email Address',
        ['Please click the button below to verify your email address.', 'If you did not create an account, no further action is required.'],
    ],
    'verify email change' => [
        fn(AccountEmails $emails, Panel $panel, string $url): TemplatedEmail => $emails->verifyEmailChange($panel, 'ada@example.com', $url),
        VerifyEmailChange::class,
        'Verify your email address',
        'Verify Email Address',
        ['Please click the button below to verify your email address.'],
    ],
    'notice of email change request' => [
        fn(AccountEmails $emails, Panel $panel, string $url): TemplatedEmail => $emails->noticeOfEmailChangeRequest($panel, 'ada@example.com', 'new@example.com', $url),
        NoticeOfEmailChangeRequest::class,
        'Your email address is being changed',
        'Block Email Change',
        [
            'We received a request to change the email address associated with your account. Your password was used to confirm this change.',
            'Once verified, the new email address on your account will be: new@example.com.',
            'You can block the change before it is verified by clicking the button below.',
            'If you did not make this request, please contact us immediately.',
        ],
    ],
]);

it('shows its link as text too, so a reader without HTML can follow it', function (): void {
    $email = ($this->renderEmail)($this->emails->resetPassword($this->panel, 'ada@example.com', $this->link));

    expect((string) $email->getTextBody())->toContain('Reset Password', $this->link)
        ->and((new Crawler((string) $email->getHtmlBody()))->filter('body')->text())
        ->toContain('If you\'re having trouble clicking the "Reset Password" button, copy and paste the URL below into your web browser: ' . $this->link);
});

it("names the panel's brand in the header, a Markup one by its text", function (): void {
    $panel = Panel::make()->id('mails')->brandName(new Markup('<b>Acme</b> &amp; Co', 'UTF-8'));

    $email = $this->emails->resetPassword($panel, 'ada@example.com', $this->link);

    // Messenger serializes the context, so a Markup name is in it as text, like every other value.
    expect($email->getContext()['brandName'])->toBe('Acme & Co')
        ->and(array_filter($email->getContext(), static fn(mixed $value): bool => !is_scalar($value) && $value !== null))->toBe([])
        ->and((new Crawler((string) ($this->renderEmail)($email)->getHtmlBody()))->filter('body')->text())->toContain('Acme & Co');
});

it("says its document's language and direction", function (string $locale, string $lang, string $dir): void {
    $email = $this::getContainer()->get(LocaleSwitcher::class)
        ->runWithLocale($locale, fn() => $this->emails->verifyEmail($this->panel, 'ada@example.com', $this->link));

    $html = new Crawler((string) ($this->renderEmail)($email)->getHtmlBody());

    expect($html->filter('html')->attr('lang'))->toBe($lang)
        ->and($html->filter('html')->attr('dir'))->toBe($dir);
})->with([
    'a region' => ['pt_BR', 'pt-BR', 'ltr'],
    'right to left' => ['ar', 'ar', 'rtl'],
]);

it('takes its recipient as an address alone, never a name with one', function (): void {
    expect(fn() => $this->emails->verifyEmail($this->panel, 'Ada <mallory@example.com>', $this->link))
        ->toThrow(RfcComplianceException::class);
});

it('is written in the locale of the request that asked for it', function (): void {
    $switcher = $this::getContainer()->get(LocaleSwitcher::class);

    $email = $switcher->runWithLocale('sk', fn() => $this->emails->resetPassword($this->panel, 'ada@example.com', $this->link));

    expect($email->getLocale())->toBe('sk')
        ->and($email->getSubject())->toBe('Obnovenie hesla');

    $html = new Crawler((string) ($this->renderEmail)($email)->getHtmlBody());

    expect($html->filter('a')->first()->text())->toBe('Obnoviť heslo')
        ->and($html->filter('body')->text())->toContain('Žiadosť o obnovenie hesla pre váš účet.')
        ->and($switcher->getLocale())->toBe('en');
});

it("survives Messenger's serialization", function (): void {
    $email = $this->emails->noticeOfEmailChangeRequest($this->panel, 'ada@example.com', 'new@example.com', $this->link);

    $restored = unserialize(serialize($email));

    expect($restored)->toBeInstanceOf(NoticeOfEmailChangeRequest::class);

    $html = new Crawler((string) ($this->renderEmail)($restored)->getHtmlBody());

    expect($html->filter('a')->first()->attr('href'))->toBe($this->link)
        ->and($html->filter('body')->text())->toContain('new@example.com');
});

it("takes an application's override of its template", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    $email = ($this->renderEmail)($this->emails->verifyEmailChange($this->panel, 'ada@example.com', $this->link));

    $html = new Crawler((string) $email->getHtmlBody());

    expect($html->filter('body')->text())->toContain('Only the new address opens this link.', 'Regards,')
        ->and($html->filter('a')->first()->text())->toBe('Confirm the new address');
});

it('draws an override of its brand only on a panel with one', function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);
    $text = fn(Panel $panel): string => (new Crawler((string) ($this->renderEmail)($this->emails->verifyEmailChange($panel, 'ada@example.com', $this->link))->getHtmlBody()))->filter('body')->text();

    expect($text($this->panel))->toContain('Sent by Acme')
        ->and($text(Panel::make()->id('mails')->brandName('')))->not->toContain('Sent by');
});
