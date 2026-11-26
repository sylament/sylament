<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Actions\Action;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page whose body is one text, `Not booted`, which a panel's boot callback may reconfigure;
 * its header's `locate` action records this page's URL in the panel it answers for into the
 * {@see HookLog}.
 */
#[AsLiveComponent]
final class BootedTextPage extends Page
{
    private UrlGeneratorInterface $urlGenerator;

    private HookLog $hookLog;

    #[Required]
    public function setUrlGenerator(UrlGeneratorInterface $urlGenerator): void
    {
        $this->urlGenerator = $urlGenerator;
    }

    #[Required]
    public function setHookLog(HookLog $hookLog): void
    {
        $this->hookLog = $hookLog;
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('locate')->action(function (): void {
                $this->hookLog->record($this->urlGenerator->generate(self::getRouteName($this->getPanel())));
            }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([Text::make('Not booted')]);
    }
}
