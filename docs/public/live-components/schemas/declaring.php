<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Contact\ContactInbox;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class QuoteRequest implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $contactData = [];

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $projectData = [];

    public function __construct(
        private readonly ContactInbox $inbox,
    ) {}

    public function mount(): void
    {
        $this->getSchema('contact')->fill();
        $this->getSchema('project')->fill();
    }

    public function schemas(): array
    {
        return ['contact', 'project'];
    }

    public function contact(Schema $schema): Schema
    {
        return $schema
            ->statePath('contactData')
            ->components([
                TextInput::make('name'),
                TextInput::make('email'),
            ]);
    }

    public function project(Schema $schema): Schema
    {
        return $schema
            ->statePath('projectData')
            ->components([
                Textarea::make('brief'),
            ]);
    }

    #[LiveAction]
    public function submit(): void
    {
        $this->inbox->receive([
            ...$this->getSchema('contact')->getState(),
            ...$this->getSchema('project')->getState(),
        ]);
    }
}

return QuoteRequest::class;
