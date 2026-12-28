<?php

declare(strict_types=1);

use Sylament\Panels\Checks\LoginThrottlingCheck;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;

beforeEach(function (): void {
    $this->check = fn(string $panelId, ?Security $security = null): array => array_values(array_filter(
        $this::securityFindings(new LoginThrottlingCheck(), security: $security),
        static fn(Finding $finding): bool => str_contains($finding->message, sprintf('Panel "%s"', $panelId)),
    ));
});

it('warns of a login panel whose firewall throttles nothing', function (): void {
    $findings = ($this->check)('account-desk');

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Warning)
        ->and($findings[0]->message)->toContain('account_desk', 'login_throttling')
        ->and($findings[0]->fix)->toContain('login_throttling', '"account_desk"');
});

it('stays silent on a firewall that throttles its sign-ins', function (): void {
    // The fixture kernel throttles no firewall, so this one is handed over in the kernel's place.
    $map = new class {
        public function getFirewallConfig(Request $request): FirewallConfig
        {
            return new FirewallConfig('throttled', 'checker', authenticators: ['form_login', 'login_throttling']);
        }
    };

    expect(($this->check)('account-desk', new Security(new ServiceLocator(['security.firewall.map' => static fn(): object => $map]))))->toBe([]);
});

it('finds nothing in a panel without login()', function (): void {
    expect(($this->check)('gated-desk'))->toBe([]);
});

it('finds nothing when the container holds no SecurityBundle services', function (): void {
    expect($this::securityFindings(new LoginThrottlingCheck(), withSecurity: false))->toBe([]);
});
