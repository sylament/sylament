<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LoginGuestAccessCheck;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Sylament\Tests\Fixtures\Panels\Checks\SecurityCheckContext;
use Symfony\Component\HttpFoundation\RequestMatcher\IpsRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\Security\Http\AccessMapInterface;

beforeEach(function (): void {
    $this->check = fn(string $panelId, AccessMapInterface ...$rules): array => array_values(array_filter(
        SecurityCheckContext::findings(new LoginGuestAccessCheck(), $this::getContainer(), rules: array_values($rules)),
        static fn(Finding $finding): bool => str_contains($finding->message, sprintf('panel "%s"', $panelId)),
    ));
});

it("reports no error in the fixture's own sign-in desk, whose login page a PUBLIC_ACCESS rule opens", function (): void {
    expect(array_filter(($this->check)('signin-desk'), static fn(Finding $finding): bool => $finding->severity === Severity::Error))->toBe([]);
});

it('finds nothing in a login panel no rule covers', function (): void {
    expect(($this->check)('plain-desk'))->toBe([]);
});

it('reports a login URL that a rule keeps from a guest, naming the rule it falls under and the rule to add', function (): void {
    $findings = ($this->check)('plain-desk', SecurityCheckContext::pathRule('^/plain-desk', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('panel "plain-desk"', '/plain-desk/login', 'ROLE_ADMIN', 'redirect')
        ->and($findings[0]->fix)->toContain('^/plain-desk/login(?:/|$)', 'PUBLIC_ACCESS');
});

it('judges the login slug the panel sets', function (): void {
    $findings = ($this->check)('slug-desk', SecurityCheckContext::pathRule('^/slug-desk', 'ROLE_SUPER'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('/slug-desk/sign-in', 'ROLE_SUPER');
});

it('judges the login URL the routes are imported with, under a prefix', function (): void {
    $this::bootKernel(['environment' => 'prefixed_panel_routes']);

    $findings = ($this->check)('signin-desk', SecurityCheckContext::pathRule('^/en/signin-desk', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('/en/signin-desk/login', 'ROLE_ADMIN')
        ->and($findings[0]->message)->not->toContain('"/signin-desk/login');
});

it('judges the login URL of each locale a localized import gives it', function (): void {
    $this::bootKernel(['environment' => 'localized_panel_routes']);

    $findings = ($this->check)('plain-desk', SecurityCheckContext::pathRule('^/(?:en|fr)/plain-desk', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(2)
        ->and($findings[0]->message . $findings[1]->message)->toContain('/en/plain-desk/login', '/fr/plain-desk/login');
});

it('warns of a PUBLIC_ACCESS rule that would open a route beside the login page too, and names the anchored rule', function (): void {
    $findings = ($this->check)('signin-desk');

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('panel "signin-desk"', '/signin-desk/login', 'would open /signin-desk/logins', 'ROLE_ADMIN')
        ->and($findings[0]->fix)->toContain('^/signin-desk/login(?:/|$)');
});

it('stays silent on a PUBLIC_ACCESS rule anchored to the login page and what is under it', function (): void {
    expect(($this->check)('plain-desk', SecurityCheckContext::pathRule('^/plain-desk/login(?:/|$)', 'PUBLIC_ACCESS'), SecurityCheckContext::pathRule('^/plain-desk', 'ROLE_USER')))->toBe([]);
});

it('stays silent on a panel a rule opens whole, whose login page no rule singles out', function (): void {
    expect(($this->check)('plain-desk', SecurityCheckContext::pathRule('^/plain-desk', 'PUBLIC_ACCESS')))->toBe([]);
});

it("probes as a client no ips rule names, so a localhost rule does not hide a remote guest's loop", function (): void {
    $findings = ($this->check)(
        'plain-desk',
        SecurityCheckContext::rule('PUBLIC_ACCESS', new PathRequestMatcher('^/plain-desk'), new IpsRequestMatcher(['127.0.0.1', '::1'])),
        SecurityCheckContext::pathRule('^/plain-desk', 'ROLE_ADMIN'),
    );

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error);
});

it('stays silent on a rule an allow_if expression decides, which a check cannot evaluate', function (): void {
    $expression = new class implements Stringable {
        public function __toString(): string
        {
            return 'is_granted("ROLE_ADMIN")';
        }
    };

    expect(($this->check)('plain-desk', SecurityCheckContext::rule($expression, new PathRequestMatcher('^/plain-desk/login'))))->toBe([]);
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect(SecurityCheckContext::findings(new LoginGuestAccessCheck(), $this::getContainer(), withSecurity: false, rules: [SecurityCheckContext::pathRule('^/plain-desk', 'ROLE_ADMIN')]))->toBe([]);
});
