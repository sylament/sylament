<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use LogicException;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Product;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A page that shows a garden and edits nothing: its one schema holds {@see DisplayOnlyComponent}s alone, laid out as
 * `$layout` names, and only the `bag` layout binds the schema to a property of the host.
 */
#[AsLiveComponent(name: 'Schemas:DisplayPage', template: '@Fixtures/schemas/DisplayPage.html.twig')]
class DisplayPage implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    #[LiveProp]
    public string $layout = 'plain';

    public function schemas(): array
    {
        return ['page'];
    }

    public function page(Schema $schema): Schema
    {
        $garden = new Garden('Kew');
        $garden->supplier = new Product('Acme');

        return $schema
            ->record($garden)
            ->statePath($this->layout === 'bag' ? 'data' : null)
            ->components(match ($this->layout) {
                'bag', 'plain' => [DisplayOnlyComponent::make('name'), DisplayOnlyComponent::make('supplier.name')],
                'group' => [Group::make([DisplayOnlyComponent::make('name')])->statePath('supplier')],
                'relationship' => [Section::make('Supplier')->relationship('supplier')->components([DisplayOnlyComponent::make('name')])],
                default => throw new LogicException("The page has no layout named {$this->layout}."),
            });
    }
}
