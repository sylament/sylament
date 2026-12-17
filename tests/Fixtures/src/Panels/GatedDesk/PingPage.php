<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * A page whose body reads `not pinged` until its `ping` action prints who sent it: the signed-in user's
 * identifier, or `nobody`.
 */
abstract class PingPage extends Page
{
    #[LiveProp]
    public string $pinged = 'not pinged';

    private ?TokenStorageInterface $pingTokens = null;

    #[Required]
    public function setPingTokens(TokenStorageInterface $tokens): void
    {
        $this->pingTokens = $tokens;
    }

    #[LiveAction]
    public function ping(): void
    {
        $this->pinged = 'pinged by ' . ($this->pingTokens?->getToken()?->getUserIdentifier() ?? 'nobody');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([Text::make(fn(): string => $this->pinged)]);
    }
}
