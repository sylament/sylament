<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Sylament\Forms\Components\Hidden;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * An edit form over a stored {@see Cabinet} that shows a code the user may not change: the `locked` layout shows it
 * instead of a field where the cabinet's own details say so, the `drawers` layout beside a field of each drawer.
 */
#[AsLiveComponent(name: 'Schemas:CabinetForm', template: '@Fixtures/schemas/CabinetForm.html.twig')]
class CabinetForm implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    #[LiveProp]
    public int $cabinetId = 0;

    #[LiveProp]
    public string $layout = 'locked';

    private ?Cabinet $cabinet = null;

    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    public function mount(int $cabinetId, string $layout): void
    {
        $this->cabinetId = $cabinetId;
        $this->layout = $layout;
        $this->getSchema('form')->fill($this->cabinet());
    }

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->record($this->cabinet())
            ->components(match ($this->layout) {
                'locked' => [
                    Hidden::make('details.access'),
                    Group::make(static fn(?array $state): array => ($state['access'] ?? null) === 'locked'
                        ? [DisplayOnlyComponent::make('code')]
                        : [TextInput::make('code')])->statePath('details'),
                ],
                'drawers' => [
                    Repeater::make('drawers')->relationship()->components([
                        TextInput::make('label'),
                        Group::make([TextInput::make('color'), DisplayOnlyComponent::make('code')])->statePath('details'),
                    ]),
                ],
                default => throw new LogicException("The form has no layout named {$this->layout}."),
            });
    }

    #[LiveAction]
    public function save(): void
    {
        $this->getSchema('form')->getData();
        $this->entityManager->flush();
    }

    private function cabinet(): Cabinet
    {
        return $this->cabinet ??= $this->entityManager->find(Cabinet::class, $this->cabinetId) ?? throw new LogicException('The cabinet is not stored.');
    }
}
