<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Poster;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A form over a stored {@see Poster}, with a field for its title and whatever a test gives it in {@see layOut()}, filled once and saved by
 * {@see save()}, or by what a test gives it in {@see saveWith()}. A {@see PosterChild} is drawn beside it once
 * `showsChild` is set.
 */
#[AsLiveComponent(name: 'Infolists:PosterPage', template: '@Fixtures/infolists/PosterPage.html.twig')]
class PosterPage implements InteractsWithActions, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas;

    /**
     * @var (Closure(self): array<Component>)|null
     */
    private static ?Closure $layout = null;

    /**
     * @var (Closure(): Poster)|null
     */
    private static ?Closure $newPoster = null;

    /**
     * @var (Closure(self, Schema): mixed)|null
     */
    private static ?Closure $save = null;

    #[LiveProp]
    public bool $showsChild = false;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    #[LiveProp(writable: true)]
    public string $search = '';

    /**
     * A query string writes it, though no update can.
     */
    #[LiveProp(url: true)]
    public string $seeded = '';

    #[LiveProp(writable: ['image'])]
    public PosterDraft $draft;

    #[LiveProp(writable: ['cover'])]
    public ?Poster $bound = null;

    private ?Poster $poster = null;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
        $this->draft = new PosterDraft();
    }

    /**
     * @param Closure(self): array<Component> $layout
     * @param (Closure(): Poster)|null $newPoster makes the record of a page that creates one, anew on every request
     */
    public static function layOut(Closure $layout, ?Closure $newPoster = null): void
    {
        self::$layout = $layout;
        self::$newPoster = $newPoster;
        self::$save = null;
    }

    /**
     * @param Closure(self, Schema): mixed $save
     */
    public static function saveWith(Closure $save): void
    {
        self::$save = $save;
    }

    public function mount(): void
    {
        $this->getSchema('card')->fill($this->poster());
    }

    public function schemas(): array
    {
        return ['card'];
    }

    public function card(Schema $schema): Schema
    {
        $layout = self::$layout ?? throw new LogicException('Give the page its components with layOut() first.');

        return $schema->statePath('data')->record($this->poster())->components([TextInput::make('title'), ...$layout($this)]);
    }

    #[LiveAction]
    public function refresh(): void {}

    #[LiveAction]
    public function save(): void
    {
        $schema = $this->getSchema('card');

        if (self::$save instanceof Closure) {
            (self::$save)($this, $schema);

            return;
        }

        $schema->getData();
        $this->entityManager->flush();
        $schema->loadStateFromRelationships();
    }

    public function entityManager(): EntityManagerInterface
    {
        return $this->entityManager;
    }

    public function poster(): Poster
    {
        return $this->poster ??= self::$newPoster instanceof Closure ? (self::$newPoster)() : $this->entityManager->getRepository(Poster::class)->findOneBy([], ['id' => 'ASC']) ?? throw new LogicException('No poster is stored.');
    }
}
