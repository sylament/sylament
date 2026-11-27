<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Schemas\Components\View;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Schemas\Record\Memo;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A form editing a {@see Memo} whose one component is a custom template reading the context a schema component's
 * template receives.
 */
#[AsLiveComponent(name: 'Schemas:TemplateContextForm', template: '@Fixtures/schemas/TemplateContextForm.html.twig')]
class TemplateContextForm implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = ['title' => 'Draft', 'count' => 3];

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->record(new Memo('Minutes'))
            ->operation('edit')
            ->statePath('data')
            ->components([
                View::make('@Fixtures/schemas/view-context.html.twig'),
            ]);
    }
}
