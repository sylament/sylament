<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Contact\ContactInbox;
use Sylament\Forms\Components\Textarea;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class FeedbackForm implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function __construct(
        private readonly ContactInbox $inbox,
    ) {}

    public function mount(): void
    {
        $this->getSchema('form')->fill();
    }

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Textarea::make('feedback')
                    ->required(),
            ]);
    }

    #[LiveAction]
    public function submit(): void
    {
        $schema = $this->getSchema('form');

        $this->inbox->receive($schema->getState());

        $schema->fill();
        $schema->dispatchClientSideStateReset();
    }
}

return FeedbackForm::class;
