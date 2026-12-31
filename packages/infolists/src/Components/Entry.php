<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Sylament\Infolists\Components\Concerns\HasExtraEntryWrapperAttributes;
use Sylament\Infolists\Components\Concerns\HasHelperText;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Concerns\CanOpenUrl;
use Sylament\Schemas\Components\Concerns\HasHint;
use Sylament\Schemas\Components\Concerns\HasLabel;
use Sylament\Schemas\Components\Concerns\HasName;
use Sylament\Schemas\Components\Concerns\HasSlotSchemas;
use Sylament\Support\Components\Concerns\HasAlignment;
use Sylament\Support\Components\Concerns\HasPlaceholder;
use Sylament\Support\Components\Concerns\HasRelatedRecord;
use Sylament\Support\Components\Concerns\HasStateTooltip;
use Symfony\Contracts\Service\Attribute\Required;
use Twig\Environment;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;
use function Symfony\Component\String\u;

class Entry extends Component
{
    use CanOpenUrl;
    use HasAlignment;
    use HasExtraEntryWrapperAttributes;
    use HasHelperText;
    use HasHint;
    use HasLabel {
        getLabel as getBaseLabel;
    }
    use HasName;
    use HasPlaceholder;
    use HasRelatedRecord;
    use HasSlotSchemas;
    use HasStateTooltip;

    /**
     * @internal the service `setManagerRegistry()` injects, null where the application maps no record with Doctrine
     */
    protected ?ManagerRegistry $managerRegistry = null;

    private bool $isRendering = false;

    /**
     * What {@see readState()} answers during a render.
     *
     * @var array{mixed, list<object|null>}|null
     */
    private ?array $renderedState = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpHint();
    }

    /**
     * @internal
     */
    #[Required]
    public function setManagerRegistry(?ManagerRegistry $managerRegistry = null): void
    {
        $this->managerRegistry = $managerRegistry;
    }

    public static function make(?string $name = null): static
    {
        $name ??= static::getDefaultName();

        if (blank($name)) {
            throw new LogicException(sprintf('Entry of class [%s] must have a unique name, passed to the [make()] method.', static::class));
        }

        $entry = static::newInstance();

        $entry->name($name);
        $entry->statePath($name);

        $entry->configure();

        return $entry;
    }

    public static function getDefaultName(): ?string
    {
        return null;
    }

    public function state(mixed $state): static
    {
        $this->renderedState = null;

        return $this->constantState($state);
    }

    public function getStateUsing(mixed $callback): static
    {
        return $this->state($callback);
    }

    public function getState(): mixed
    {
        return $this->readState()[0];
    }

    /**
     * @return list<object|null>
     */
    protected function getRelatedRecords(): array
    {
        return $this->readState()[1];
    }

    /**
     * One render draws one read of the state, so each value stays beside its own record and a query runs once; the next
     * render reads anew, so what an action changed shows in the response that changed it.
     */
    public function render(Environment $twig): ?string
    {
        if ($this->isRendering) {
            return parent::render($twig);
        }

        $this->isRendering = true;

        try {
            return parent::render($twig);
        } finally {
            $this->isRendering = false;
            $this->renderedState = null;
        }
    }

    /**
     * A clone taken during a render is drawn by a render of its own.
     */
    public function __clone(): void
    {
        $this->isRendering = false;
        $this->renderedState = null;
    }

    /**
     * @return array{mixed, list<object|null>}
     */
    private function readState(): array
    {
        return $this->isRendering
            ? $this->renderedState ??= $this->getConstantStateWithRelatedRecords()
            : $this->getConstantStateWithRelatedRecords();
    }

    /**
     * An entry shows a record and holds nothing of the form around it, so its value is neither sent to the browser nor saved.
     */
    public function isStateBound(): bool
    {
        return false;
    }

    public function isDehydrated(): bool
    {
        return false;
    }

    /**
     * A form's fill hydrates no entry. A hook that ran there would change what the page shows until the next request,
     * which fills nothing.
     */
    public function callAfterStateHydrated(): static
    {
        return $this;
    }

    public function getLabel(): string|Markup|null
    {
        if (filled($label = $this->getBaseLabel())) {
            return $label;
        }

        $name = $this->getName();

        if ($name === null) {
            return null;
        }

        $label = (string) u($name)->afterLast('.')->kebab()->replace('-', ' ')->title();

        return $this->shouldTranslateLabel ? $this->getTranslator()->trans($label) : $label;
    }

    /**
     * @internal
     */
    protected function describeForFormatting(): string
    {
        return sprintf('entry [%s]', $this->getName());
    }
}
