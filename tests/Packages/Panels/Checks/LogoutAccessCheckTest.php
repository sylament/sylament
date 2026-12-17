<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LogoutAccessCheck;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\Security\Http\AccessMap;
use Symfony\Component\Security\Http\AccessMapInterface;

beforeEach(function (): void {
    $this->check = fn(string $panelId, AccessMapInterface ...$rules): array => array_values(array_filter(
        $this::securityFindings(new LogoutAccessCheck(), rules: array_values($rules)),
        static fn(Finding $finding): bool => str_contains($finding->message, sprintf('panel "%s"', $panelId)),
    ));
});

it("stays silent on the fixture's sign-in desk, whose logout path a rule above the desk's admits to any signed-in user", function (): void {
    expect(($this->check)('signin-desk'))->toBe([]);
});

it("warns of a logout URL the panel's rule covers, which a user that rule refuses cannot post to, and names the rule to add above it", function (): void {
    $findings = ($this->check)('signin-desk', $this::pathAccessRule('^/signin-desk', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('panel "signin-desk"', 'POST /signin-desk/logout', 'ROLE_ADMIN', 'cannot sign out')
        ->and($findings[0]->fix)->toContain('{ path: ^/signin-desk/logout$, roles: IS_AUTHENTICATED }');
});

it("judges the path the firewall signs out on, a route other than the panel's own", function (): void {
    $findings = ($this->check)('exit-desk', $this::pathAccessRule('^/exit-desk', 'ROLE_ADMIN'));

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->message)->toContain('POST /exit-desk/sign-out')
        ->and($findings[0]->message)->not->toContain('/exit-desk/logout')
        ->and($findings[0]->fix)->toContain('^/exit-desk/sign-out$');
});

it('stays silent where the firewall has no logout, since nobody signs out there', function (): void {
    expect(($this->check)('plain-desk', $this::pathAccessRule('^/plain-desk', 'ROLE_ADMIN')))->toBe([]);
});

it('stays silent on a rule that asks only for an authentication level, and on one an allow_if expression decides', function (): void {
    $expression = new class implements Stringable {
        public function __toString(): string
        {
            return 'is_granted("ROLE_ADMIN")';
        }
    };

    expect(($this->check)('signin-desk', $this::pathAccessRule('^/signin-desk', 'IS_AUTHENTICATED_FULLY')))->toBe([])
        ->and(($this->check)('signin-desk', $this::accessRule($expression, new PathRequestMatcher('^/signin-desk'))))->toBe([]);
});

it('stays silent on a rule that lists an authentication level beside a role, since a level any signed-in user holds grants it', function (): void {
    $rule = new AccessMap();
    $rule->add(new PathRequestMatcher('^/signin-desk'), ['IS_AUTHENTICATED', 'ROLE_ADMIN']);

    expect(($this->check)('signin-desk', $rule))->toBe([]);
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect($this::securityFindings(new LogoutAccessCheck(), withSecurity: false, rules: [$this::pathAccessRule('^/signin-desk', 'ROLE_ADMIN')]))->toBe([]);
});
