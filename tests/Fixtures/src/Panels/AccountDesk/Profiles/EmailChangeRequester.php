<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles;

use DateTimeImmutable;
use LogicException;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\PendingEmailChanges;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\HttpKernel\Attribute\AsController;

/**
 * Asks for a change of an account's address as a panel's profile page does, and answers the link that completes it and
 * the one that blocks it.
 */
#[AsController]
final readonly class EmailChangeRequester
{
    public function __construct(
        private PanelRegistry $panels,
        private AccountLinks $links,
        private PendingEmailChanges $pendingEmailChanges,
        #[Autowire('%kernel.secret%')]
        private string $secret,
    ) {}

    /**
     * @return array{change: string, block: string}
     */
    public function request(Account $account, string $newEmail, string $panelId = 'account-desk'): array
    {
        $panel = $this->getPanel($panelId);
        $change = $panel->getVerifyEmailChangeUrl($account, $newEmail);
        $fingerprint = $this->links->getFingerprint($change);
        $this->pendingEmailChanges->add($fingerprint, new DateTimeImmutable('+1 hour'));

        return ['change' => $change, 'block' => $panel->getBlockEmailChangeVerificationUrl($account, $newEmail, $fingerprint)];
    }

    /**
     * The two links as they were signed two hours ago, so they have expired.
     *
     * @return array{change: string, block: string}
     */
    public function requestTwoHoursAgo(Account $account, string $newEmail): array
    {
        $panel = $this->getPanel('account-desk');
        $links = new AccountLinks(new UriSigner($this->secret, clock: new MockClock('-2 hours')));

        return [
            'change' => $links->sign($panel->route('auth.email-change-verification.verify', ['email' => $newEmail]), (string) $account->id, $account->email),
            'block' => $links->sign($panel->route('auth.email-change-verification.block-verification', ['email' => $newEmail, 'verification' => 'fingerprint']), (string) $account->id),
        ];
    }

    private function getPanel(string $id): Panel
    {
        return $this->panels->get($id) ?? throw new LogicException(sprintf('The fixture kernel has no panel [%s].', $id));
    }
}
