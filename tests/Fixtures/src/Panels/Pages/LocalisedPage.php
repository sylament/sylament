<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Actions\Action;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page whose body is one text, the `locale.greeting` message of the panels fixtures, and whose header's `greet` action records that
 * message, translated as it runs, into the {@see HookLog}.
 */
#[AsLiveComponent]
final class LocalisedPage extends Page
{
    private TranslatorInterface $translator;

    private HookLog $hookLog;

    #[Required]
    public function setLocalisedPageServices(TranslatorInterface $translator, HookLog $hookLog): void
    {
        $this->translator = $translator;
        $this->hookLog = $hookLog;
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('greet')->action(function (): void {
                $this->hookLog->record($this->translator->trans('locale.greeting', [], 'fixtures-panels'));
            }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([Text::make(new TranslatableMessage('locale.greeting', [], 'fixtures-panels'))]);
    }
}
