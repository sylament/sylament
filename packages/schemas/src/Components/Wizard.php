<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Concerns\HasLabel;
use Sylament\Schemas\Components\Wizard\Step;
use Sylament\Support\Components\Attributes\Exposed;
use Sylament\Support\Components\Concerns\CanBeContained;
use Sylament\Support\Enums\IconPosition;
use Sylament\Support\Exceptions\Halt;
use Sylament\Support\Twig\Template;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

class Wizard extends Component
{
    use CanBeContained;
    use HasLabel;

    protected string $template = '@SylamentSchemas/partials/Wizard/index.html.twig';

    protected string|Markup|Template|TranslatableInterface|Action|Closure|null $cancelAction = null;

    protected string|Markup|Template|TranslatableInterface|Action|Closure|null $submitAction = null;

    protected bool|Closure $isSkippable = false;

    protected string|Closure|null $stepQueryStringKey = null;

    protected Action|Closure|null $modifyNextActionUsing = null;

    protected Action|Closure|null $modifyPreviousActionUsing = null;

    protected int|Closure $startStep = 1;

    protected ?int $currentStepIndex = null;

    protected bool|Closure $isHeaderHidden = false;

    private ?RequestStack $requestStack = null;

    /**
     * @param array<Step>|Closure $steps
     */
    public static function make(array|Closure $steps = []): static
    {
        $wizard = static::newInstance();

        $wizard->steps($steps);

        $wizard->configure();

        return $wizard;
    }

    #[Required]
    public function setRequestStack(?RequestStack $requestStack = null): void
    {
        $this->requestStack = $requestStack;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->key(function (Wizard $component): string {
            $statePath = $component->getStatePath();
            $suffix = filled($statePath) ? "{$statePath}::wizard" : 'wizard';

            $label = $component->getLabel();

            $key = blank($label) ? $suffix : new AsciiSlugger()->slug((string) $label)->lower()->toString() . '::' . $suffix;

            return $component->getKeyNotTakenByAnEarlierWizard($key);
        }, isInheritable: false);

        $this->registerActions([
            fn(Wizard $component): Action => $component->getNextAction(),
            fn(Wizard $component): Action => $component->getPreviousAction(),
        ]);
    }

    #[Exposed]
    public function nextStep(int $currentStepIndex, ?string $currentStepKey = null): void
    {
        $steps = $this->getSteps();

        if (($currentStepIndex < 0) || ($currentStepIndex >= (count($steps) - 1))) {
            return;
        }

        $currentStep = $steps[$currentStepIndex];

        if (($currentStepKey !== null) && ($currentStep->getKey() !== $currentStepKey)) {
            return;
        }

        $nextAction = $this->getAction($this->getNextActionName());

        if (!$nextAction instanceof Action) {
            throw new LogicException(sprintf('The wizard "%s" has no "%s" action.', $this->getKey(), $this->getNextActionName()));
        }

        if ($nextAction->isDisabled() || ! $nextAction->isAuthorized()) {
            return;
        }

        $this->currentStepIndex($currentStepIndex);
        $nextStepKey = $steps[$currentStepIndex + 1]->getKey();
        $isSkippable = $this->isSkippable();

        if (!$isSkippable) {
            try {
                $currentStep->callBeforeValidation();
                $currentStep->getChildSchema()?->validate();
                $currentStep->callAfterValidation();
            } catch (Halt) {
                return;
            }
        }

        $steps = $this->getSteps();
        $stepKeys = array_map(static fn(Step $step): ?string => $step->getKey(), $steps);
        $currentStepIndex = array_search($currentStep->getKey(), $stepKeys, strict: true);
        $nextStepIndex = ($currentStepIndex === false)
            ? array_search($nextStepKey, $stepKeys, strict: true)
            : ($currentStepIndex + 1);

        if (($nextStepIndex === false) || (!isset($steps[$nextStepIndex]))) {
            return;
        }

        if (!$isSkippable) {
            $steps[$nextStepIndex]->getChildSchema()?->fillStateWithNull();
        }

        $this->currentStepIndex($nextStepIndex);

        $this->getLiveComponent()->dispatchBrowserEvent('sy:next-wizard-step', ['key' => $this->getKey()]);
    }

    #[Exposed]
    public function previousStep(int $currentStepIndex): void
    {
        if (($currentStepIndex < 1) || ($currentStepIndex >= count($this->getSteps()))) {
            return;
        }

        $this->currentStepIndex($currentStepIndex - 1);
    }

    public function goToStep(string $step): void
    {
        foreach ($this->getSteps() as $index => $wizardStep) {
            if ($wizardStep->getKey() !== $step) {
                continue;
            }

            if ((!$this->isSkippable()) && ($index > $this->getCurrentStepIndex())) {
                return;
            }

            $this->currentStepIndex($index);

            $this->getLiveComponent()->dispatchBrowserEvent('sy:go-to-wizard-step', [
                'key' => $this->getKey(),
                'step' => $step,
            ]);

            return;
        }
    }

    public function getNextAction(): Action
    {
        $action = Action::make($this->getNextActionName())
            ->label(new TranslatableMessage('components.wizard.actions.next_step.label', [], 'sylament-schemas'))
            ->iconPosition(IconPosition::After)
            ->liveComponentClickHandlerEnabled(false)
            ->button();

        return $this->evaluate($this->modifyNextActionUsing, [
            'action' => $action,
        ]) ?? $action;
    }

    public function nextAction(?Closure $callback): static
    {
        $this->modifyNextActionUsing = $callback;

        return $this;
    }

    public function getNextActionName(): string
    {
        return 'next';
    }

    public function getPreviousAction(): Action
    {
        $action = Action::make($this->getPreviousActionName())
            ->label(new TranslatableMessage('components.wizard.actions.previous_step.label', [], 'sylament-schemas'))
            ->color('gray')
            ->liveComponentClickHandlerEnabled(false)
            ->button();

        return $this->evaluate($this->modifyPreviousActionUsing, [
            'action' => $action,
        ]) ?? $action;
    }

    public function previousAction(?Closure $callback): static
    {
        $this->modifyPreviousActionUsing = $callback;

        return $this;
    }

    public function getPreviousActionName(): string
    {
        return 'previous';
    }

    /**
     * @param array<Step>|Closure $steps
     */
    public function steps(array|Closure $steps): static
    {
        $this->components($steps);

        return $this;
    }

    public function startOnStep(int|Closure $startStep): static
    {
        $this->startStep = $startStep;

        return $this;
    }

    public function cancelAction(string|Markup|Template|TranslatableInterface|Action|Closure|null $action): static
    {
        $this->cancelAction = $action;

        return $this;
    }

    public function submitAction(string|Markup|Template|TranslatableInterface|Action|Closure|null $action): static
    {
        $this->submitAction = $action;

        return $this;
    }

    public function skippable(bool|Closure $condition = true): static
    {
        $this->isSkippable = $condition;

        return $this;
    }

    public function persistStepInQueryString(string|Closure|null $key = 'step'): static
    {
        $this->stepQueryStringKey = $key;

        return $this;
    }

    public function hiddenHeader(bool|Closure $condition = true): static
    {
        $this->isHeaderHidden = $condition;

        return $this;
    }

    public function getCancelAction(): string|Markup|Action|null
    {
        return $this->translateSlot($this->evaluate($this->cancelAction));
    }

    public function getSubmitAction(): string|Markup|Action|null
    {
        return $this->translateSlot($this->evaluate($this->submitAction));
    }

    /**
     * The visible steps, in render order — the list every index in this component's
     * API (`nextStep()`, `getStartStep()`, the header) is an index into.
     *
     * @return list<Step>
     */
    public function getSteps(): array
    {
        return array_values(array_filter(
            $this->getChildSchema()?->getComponents(withActions: false, withHidden: false) ?? [],
            static fn(Component|Action|ActionGroup $component): bool => $component instanceof Step,
        ));
    }

    public function getStartStep(): int
    {
        $queryStringKey = $this->getStepQueryStringKey();

        if (filled($queryStringKey)) {
            $queryStringStep = $this->requestStack?->getMainRequest()?->query->all()[$queryStringKey] ?? null;

            if (is_string($queryStringStep)) {
                foreach ($this->getSteps() as $index => $step) {
                    if ($step->getKey() !== $queryStringStep) {
                        continue;
                    }

                    return $index + 1;
                }
            }
        }

        $startStep = $this->evaluate($this->startStep);

        return (($startStep >= 1) && ($startStep <= count($this->getSteps()))) ? $startStep : 1;
    }

    /**
     * The absolute key of the step the server renders active — the state the Stimulus
     * controller adopts on connect. Sylament-only: Filament resolves it client-side.
     */
    public function getStartStepKey(): ?string
    {
        return ($this->getSteps()[$this->getStartStep() - 1] ?? null)?->getKey();
    }

    public function getStepQueryStringKey(): ?string
    {
        return $this->evaluate($this->stepQueryStringKey);
    }

    public function isSkippable(): bool
    {
        return (bool) $this->evaluate($this->isSkippable);
    }

    public function isStepPersistedInQueryString(): bool
    {
        return filled($this->getStepQueryStringKey());
    }

    public function isHeaderHidden(): bool
    {
        return (bool) $this->evaluate($this->isHeaderHidden);
    }

    public function getCurrentStepIndex(): int
    {
        return $this->currentStepIndex ??= ($this->getStartStep() - 1);
    }

    protected function currentStepIndex(int $index): static
    {
        $this->currentStepIndex = $index;

        return $this;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getExtraTemplateData(): array
    {
        $cancelAction = $this->getCancelAction();
        $submitAction = $this->getSubmitAction();

        return [
            ...parent::getExtraTemplateData(),
            'steps' => $this->getSteps(),
            'startStep' => $this->getStartStep(),
            'wizardKey' => $this->getKey(),
            'schemaKey' => $this->getRootContainer()->getKey(),
            'id' => $this->getId(),
            'label' => $this->getLabel(),
            'isContained' => $this->isContained(),
            'isHeaderHidden' => $this->isHeaderHidden(),
            'isSkippable' => $this->isSkippable(),
            'stepQueryStringKey' => $this->getStepQueryStringKey(),
            'previousAction' => $this->getAction($this->getPreviousActionName()),
            'nextAction' => $this->getAction($this->getNextActionName()),
            'cancelActionComponent' => $cancelAction instanceof Action ? $cancelAction : null,
            'cancelActionHtml' => $this->renderSlotHtml($cancelAction),
            'submitActionComponent' => $submitAction instanceof Action ? $submitAction : null,
            'submitActionHtml' => $this->renderSlotHtml($submitAction),
        ];
    }

    /**
     * The key itself when no wizard before this one holds it, or else the first `{key}-{n}`
     * none holds, so a request, an event and an id each name one wizard. "Before" is read up
     * this wizard's ancestors: the components before each in its container, everything under
     * them, and each ancestor wizard; an ancestor's other child schemas are not searched.
     */
    private function getKeyNotTakenByAnEarlierWizard(string $key): string
    {
        $takenKeys = [];
        $component = $this;

        do {
            $container = $component->getContainer();

            foreach ($container->getComponents(withActions: false) as $sibling) {
                if ($sibling === $component) {
                    break;
                }

                if ($sibling instanceof self) {
                    $takenKeys[] = $sibling->getKey();
                }

                // The items of a repeatable entry are passed by: a wizard in one has the item's key before its own.
                foreach ($sibling->getStateChildSchemas() as $childSchema) {
                    foreach ($childSchema->getFlatStateComponents() as $descendant) {
                        if ($descendant instanceof self) {
                            $takenKeys[] = $descendant->getKey();
                        }
                    }
                }
            }

            $component = $container->getParentComponent();

            if ($component instanceof self) {
                $takenKeys[] = $component->getKey();
            }
        } while ($component instanceof Component);

        $containerInheritanceKey = $this->getContainer()->getInheritanceKey();
        $absolute = static fn(string $key): string => filled($containerInheritanceKey) ? "{$containerInheritanceKey}.{$key}" : $key;
        $candidate = $key;

        for ($ordinal = 2; in_array($absolute($candidate), $takenKeys, strict: true); $ordinal++) {
            $candidate = "{$key}-{$ordinal}";
        }

        return $candidate;
    }

    private function translateSlot(string|Markup|Template|TranslatableInterface|Action|null $slot): string|Markup|Action|null
    {
        return $slot instanceof Action ? $slot : $this->translateText($this->renderTemplate($slot));
    }

    /**
     * The half of a footer slot the template prints raw: a `Markup` as-is, a plain string
     * escaped, and nothing at all for an `Action` (which renders as a component instead).
     */
    private function renderSlotHtml(string|Markup|Action|null $action): ?Markup
    {
        return match (true) {
            $action instanceof Action, $action === null => null,
            $action instanceof Markup => $action,
            default => new Markup(htmlspecialchars($action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), 'UTF-8'),
        };
    }
}
