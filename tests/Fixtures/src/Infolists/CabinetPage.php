<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A page that shows a stored {@see Cabinet} in whatever entries a test gives it in {@see layOut()}, built anew on every
 * request as an application's are, with the modals of their actions.
 */
#[AsLiveComponent(name: 'Infolists:CabinetPage', template: '@Fixtures/infolists/CabinetPage.html.twig')]
class CabinetPage implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    /**
     * @var (Closure(): array<Component>)|null
     */
    private static ?Closure $layout = null;

    #[LiveProp]
    public int $cabinetId = 0;

    private ?Cabinet $cabinet = null;

    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /**
     * @param Closure(): array<Component> $layout
     */
    public static function layOut(Closure $layout): void
    {
        self::$layout = $layout;
    }

    public function schemas(): array
    {
        return ['card'];
    }

    public function card(Schema $schema): Schema
    {
        $layout = self::$layout ?? throw new LogicException('Give the page its entries with layOut() first.');

        return $schema->record($this->cabinet())->components($layout());
    }

    private function cabinet(): Cabinet
    {
        return $this->cabinet ??= $this->entityManager->find(Cabinet::class, $this->cabinetId) ?? throw new LogicException('The cabinet is not stored.');
    }
}
