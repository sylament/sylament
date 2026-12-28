<?php

declare(strict_types=1);

namespace Sylament\Forms\Components;

use Closure;
use LogicException;
use Sylament\Forms\Components\Concerns\CanBeAutocapitalized;
use Sylament\Forms\Components\Concerns\CanBeAutocompleted;
use Sylament\Forms\Components\Concerns\CanBeLengthConstrained;
use Sylament\Forms\Components\Concerns\CanBeReadOnly;
use Sylament\Forms\Components\Concerns\HasAffixes;
use Sylament\Forms\Components\Concerns\HasDatalistOptions;
use Sylament\Forms\Components\Concerns\HasExtraInputAttributes;
use Sylament\Forms\Components\Concerns\HasStep;
use Sylament\Forms\Components\TextInput\Actions\CopyAction;
use Sylament\Forms\Components\TextInput\Actions\HidePasswordAction;
use Sylament\Forms\Components\TextInput\Actions\ShowPasswordAction;
use Sylament\Schemas\Components\Concerns\CanStripCharactersFromState;
use Sylament\Schemas\Components\Concerns\CanTrimState;
use Sylament\Schemas\State\Casts\Contracts\StateCast;
use Sylament\Schemas\State\Casts\StripCharactersStateCast;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Constraints\Url;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

class TextInput extends Field implements Contracts\CanBeLengthConstrained, Contracts\HasAffixes
{
    use CanBeAutocapitalized;
    use CanBeAutocompleted;
    use CanBeLengthConstrained;
    use CanBeReadOnly;
    use CanStripCharactersFromState;
    use CanTrimState;
    use HasAffixes;
    use HasDatalistOptions;
    use HasExtraInputAttributes;
    use HasStep;

    protected string $template = '@SylamentForms/partials/TextInput/index.html.twig';

    protected bool|Closure $isEmail = false;

    protected bool|Closure $isInteger = false;

    protected bool|Closure $isNumeric = false;

    protected bool|Closure $isPassword = false;

    protected bool|Closure $isRevealable = false;

    protected bool|Closure $isCopyable = false;

    protected bool|Closure $isCurrentPassword = false;

    protected bool|Closure $isTel = false;

    protected bool|Closure $isUrl = false;

    protected int|float|string|Closure|null $maxValue = null;

    protected int|float|string|Closure|null $minValue = null;

    protected string|Closure|null $telRegex = null;

    protected string|Closure|null $type = null;

    private ?ConstraintValidatorInterface $userPasswordValidator = null;

    /**
     * @internal SecurityBundle's validator behind `currentPassword()`'s constraint, `null` in a kernel without it
     */
    #[Required]
    public function setUserPasswordValidator(
        #[Autowire(service: 'security.validator.user_password')]
        ?ConstraintValidatorInterface $userPasswordValidator = null,
    ): void {
        $this->userPasswordValidator = $userPasswordValidator;
    }

    public function type(string|Closure|null $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function email(bool|Closure $condition = true): static
    {
        $this->isEmail = $condition;

        return $this;
    }

    public function integer(bool|Closure $condition = true): static
    {
        $this->isInteger = $condition;
        $this->numeric($condition);
        $this->step(static fn(TextInput $component): ?int => $component->isInteger() ? 1 : null);

        return $this;
    }

    public function maxValue(int|float|string|Closure|null $value): static
    {
        $this->maxValue = $value;

        return $this;
    }

    public function minValue(int|float|string|Closure|null $value): static
    {
        $this->minValue = $value;

        return $this;
    }

    public function numeric(bool|Closure $condition = true): static
    {
        $this->isNumeric = $condition;
        $this->step(static fn(TextInput $component): ?string => $component->isNumeric() ? 'any' : null);

        return $this;
    }

    public function password(bool|Closure $condition = true): static
    {
        $this->isPassword = $condition;

        return $this;
    }

    public function revealable(bool|Closure $condition = true): static
    {
        $this->isRevealable = $condition;
        $this->suffixActions([
            ShowPasswordAction::make()->visible($condition),
            HidePasswordAction::make()->visible($condition),
        ]);

        return $this;
    }

    public function copyable(
        bool|Closure $condition = true,
        string|TranslatableInterface|Closure|null $copyMessage = null,
        int|Closure|null $copyMessageDuration = null,
    ): static {
        $this->isCopyable = $condition;
        $this->suffixAction(
            CopyAction::make()
                ->copyMessage($copyMessage)
                ->copyMessageDuration($copyMessageDuration)
                ->visible($condition),
        );

        return $this;
    }

    public function currentPassword(bool|Closure $condition = true): static
    {
        $this->isCurrentPassword = $condition;

        return $this;
    }

    /**
     * Also writes the shared `regex()` slot, so `->tel()->regex('/…/')` keeps the
     * later call and `->regex('/…/')->tel()` keeps the tel pattern — Filament's own
     * behavior, which only looked like a `tel()` decision while no `regex()` existed
     * to collide with.
     */
    public function tel(bool|Closure $condition = true): static
    {
        $this->isTel = $condition;

        $this->regex(fn(): ?string => $this->isTel() ? $this->getTelRegex() : null);

        return $this;
    }

    public function telRegex(string|Closure|null $regex): static
    {
        $this->telRegex = $regex;

        return $this;
    }

    public function url(bool|Closure $condition = true): static
    {
        $this->isUrl = $condition;

        return $this;
    }

    public function getMaxValue(): int|float|string|null
    {
        return $this->evaluate($this->maxValue);
    }

    public function getMinValue(): int|float|string|null
    {
        return $this->evaluate($this->minValue);
    }

    public function getType(): string
    {
        if ($type = $this->evaluate($this->type)) {
            return $type;
        }

        if ($this->isEmail()) {
            return 'email';
        }

        if ($this->isNumeric()) {
            return 'number';
        }

        if ($this->isPassword()) {
            return 'password';
        }

        if ($this->isTel()) {
            return 'tel';
        }

        if ($this->isUrl()) {
            return 'url';
        }

        return 'text';
    }

    public function getTelRegex(): string
    {
        return $this->evaluate($this->telRegex) ?? '/^[+]*[(]{0,1}\d{1,4}[)]{0,1}[-\s\.\/0-9]*$/';
    }

    public function getInputMode(): ?string
    {
        if ($this->isInteger()) {
            return 'numeric';
        }

        return $this->isNumeric() ? 'decimal' : null;
    }

    public function isEmail(): bool
    {
        return (bool) $this->evaluate($this->isEmail);
    }

    public function isInteger(): bool
    {
        return (bool) $this->evaluate($this->isInteger);
    }

    public function isNumeric(): bool
    {
        return (bool) $this->evaluate($this->isNumeric);
    }

    public function isPassword(): bool
    {
        return (bool) $this->evaluate($this->isPassword);
    }

    /**
     * @internal
     */
    public function isFilledFromRecord(): bool
    {
        return ! $this->isPassword();
    }

    public function isDehydrated(): bool
    {
        // The field never shows the password its record stores, so one left blank means the stored one stays.
        if ($this->isDehydrated === null && $this->isPasswordOfRecord() && blank($this->getRawState())) {
            return false;
        }

        return parent::isDehydrated();
    }

    protected function isRequiredByRecord(): bool
    {
        // A record that takes no null has its password already, which a blank field leaves alone.
        if ($this->isPasswordOfRecord() && ($this->isDehydrated === null || ! $this->isDehydrated())) {
            return false;
        }

        return parent::isRequiredByRecord();
    }

    private function isPasswordOfRecord(): bool
    {
        return $this->isPassword() && is_object($this->getRecord());
    }

    public function isPasswordRevealable(): bool
    {
        if (!$this->evaluate($this->isRevealable)) {
            return false;
        }

        return $this->isPassword() ?: throw new LogicException("The text input [{$this->getStatePath()}] is not a [password()], so it cannot be [revealable()].");
    }

    public function isCopyable(): bool
    {
        return (bool) $this->evaluate($this->isCopyable);
    }

    public function isTel(): bool
    {
        return (bool) $this->evaluate($this->isTel);
    }

    public function isUrl(): bool
    {
        return (bool) $this->evaluate($this->isUrl);
    }

    /**
     * Makes an address with a dot first, last or doubled before its `@` one the constraint refuses in every mode, because
     * the browser's pattern, its default, accepts the three and a mailer sends to none of them.
     */
    private static function spoilUndeliverableAddress(string $address): string
    {
        return preg_match('/^\.|\.\.|\.@/', $address) === 1 ? $address . ' ' : $address;
    }

    /**
     * @return list<Constraint>
     */
    protected function buildValidationConstraints(): array
    {
        $constraints = parent::buildValidationConstraints();

        if ($this->isEmail()) {
            $constraints[] = new Email(normalizer: self::spoilUndeliverableAddress(...));
        }

        if ($this->isNumeric()) {
            $constraints[] = new Type('numeric');
        }

        if ($this->isInteger()) {
            $constraints[] = new Regex('/^[+-]?\d+$/');
        }

        if ($this->isUrl()) {
            $constraints[] = new Url();
        }

        if (filled($minValue = $this->getMinValue())) {
            $constraints[] = new GreaterThanOrEqual($minValue);
        }

        if (filled($maxValue = $this->getMaxValue())) {
            $constraints[] = new LessThanOrEqual($maxValue);
        }

        if ($this->evaluate($this->isCurrentPassword)) {
            if (! $this->userPasswordValidator instanceof ConstraintValidatorInterface) {
                throw new LogicException("currentPassword() needs symfony/security-bundle, which registers the validator that checks the signed-in user's password, and a firewall whose user it checks.");
            }

            $constraints[] = new UserPassword();
        }

        return $constraints;
    }

    public function mutateStateForValidation(mixed $state): mixed
    {
        $state = parent::mutateStateForValidation($this->trimState($this->stripCharactersFromState($state)));

        // Security: Symfony's validator throws for a current password that is no string, which a client can write.
        return $this->evaluate($this->isCurrentPassword) && ! is_string($state) ? null : $state;
    }

    public function mutatesStateForValidation(): bool
    {
        return parent::mutatesStateForValidation() || $this->hasStripCharacters() || $this->isTrimmed() || $this->evaluate($this->isCurrentPassword);
    }

    /**
     * Filament's asymmetry, kept: `trim()` reaches the saved value from here, while
     * `stripCharacters()` reaches it through the state cast below — and neither
     * reaches the raw bag the browser wrote.
     */
    public function mutateDehydratedState(mixed $state): mixed
    {
        return parent::mutateDehydratedState($this->trimState($state));
    }

    public function mutatesDehydratedState(): bool
    {
        return parent::mutatesDehydratedState() || $this->isTrimmed();
    }

    /**
     * @return array<StateCast>
     */
    public function getDefaultStateCasts(): array
    {
        return [
            ...parent::getDefaultStateCasts(),
            ...($this->hasStripCharacters() ? [new StripCharactersStateCast(array_values($this->getStripCharacters()))] : []),
        ];
    }
}
