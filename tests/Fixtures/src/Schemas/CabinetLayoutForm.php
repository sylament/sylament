<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * An edit form over a stored {@see Cabinet} of whatever components a test gives it in {@see layOut()}, built anew on
 * every request as an application's are.
 */
#[AsLiveComponent(name: 'Schemas:CabinetLayoutForm', template: '@Fixtures/schemas/CabinetForm.html.twig')]
class CabinetLayoutForm implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var (Closure(self): array<Component>)|null
     */
    private static ?Closure $layout = null;

    /**
     * @var (Closure(array<string, mixed>): array<string, mixed>)|null
     */
    private static ?Closure $mutateDataBeforeFill = null;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    #[LiveProp]
    public int $cabinetId = 0;

    private ?Cabinet $cabinet = null;

    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /**
     * @param Closure(self): array<Component>                              $layout
     * @param (Closure(array<string, mixed>): array<string, mixed>)|null $mutateDataBeforeFill given what the record holds, as an edit page's hook is
     */
    public static function layOut(Closure $layout, ?Closure $mutateDataBeforeFill = null): void
    {
        self::$layout = $layout;
        self::$mutateDataBeforeFill = $mutateDataBeforeFill;
    }

    public function mount(int $cabinetId): void
    {
        $this->cabinetId = $cabinetId;
        $schema = $this->getSchema('form');

        $schema->fill(
            self::$mutateDataBeforeFill instanceof Closure
                ? (self::$mutateDataBeforeFill)($schema->getStateFromRecord($this->cabinet()))
                : $this->cabinet(),
        );
    }

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        $layout = self::$layout ?? throw new LogicException('Give the form its components with layOut() first.');

        return $schema->statePath('data')->record($this->cabinet())->components($layout($this));
    }

    #[LiveAction]
    public function save(): void
    {
        $schema = $this->getSchema('form');
        $schema->getData();
        $this->entityManager->flush();
        $schema->loadStateFromRelationships();
    }

    private function cabinet(): Cabinet
    {
        return $this->cabinet ??= $this->entityManager->find(Cabinet::class, $this->cabinetId) ?? throw new LogicException('The cabinet is not stored.');
    }
}
