<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages;

use DateTimeImmutable;
use LogicException;
use SensitiveParameter;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Auth\Concerns\CanSendEmailVerification;
use Sylament\Panels\Auth\Notifications\NoticeOfEmailChangeRequest;
use Sylament\Panels\Auth\Notifications\VerifyEmailChange;
use Sylament\Panels\Auth\PendingEmailChanges;
use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Sylament\Panels\Pages\Concerns\HasTopbar;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Panel;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Support\Enums\Operation;
use Sylament\Support\Exceptions\Halt;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Mapping\ClassMetadataInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

/**
 * The page a panel's `profile()` names, mounted at its own slug, on which signed-in users edit their own account.
 */
#[AsLiveComponent]
class EditProfile extends Page
{
    use CanSendEmailVerification;
    use HasTopbar;

    private const string PANEL_LAYOUT_TEMPLATE = '@SylamentPanels/partials/Page/form.html.twig';

    private const string SIMPLE_LAYOUT_TEMPLATE = '@SylamentPanels/partials/EditProfile/index.html.twig';

    protected static bool $isDiscovered = false;

    protected static bool $shouldRegisterNavigation = false;

    protected string $template = self::PANEL_LAYOUT_TEMPLATE;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    private ?AccountUsers $accountUsers = null;

    private ?AccountLimiter $accountLimiter = null;

    private ?AccountLinks $accountLinks = null;

    private ?PendingEmailChanges $pendingEmailChanges = null;

    /**
     * The address the user is stored with, while a save has written another onto the user itself.
     */
    private ?string $storedEmail = null;

    /**
     * @internal
     */
    #[Required]
    public function setAccountServices(AccountUsers $accountUsers, AccountLimiter $accountLimiter, AccountLinks $accountLinks, PendingEmailChanges $pendingEmailChanges): void
    {
        $this->accountUsers = $accountUsers;
        $this->accountLimiter = $accountLimiter;
        $this->accountLinks = $accountLinks;
        $this->pendingEmailChanges = $pendingEmailChanges;
    }

    public function isSimple(): bool
    {
        return $this->getPanel()->isProfilePageSimple();
    }

    public function getLayout(): string
    {
        return static::$layout === Page::LAYOUT && $this->isSimple() ? SimplePage::LAYOUT : static::$layout;
    }

    public function getTemplate(): string
    {
        return $this->template === self::PANEL_LAYOUT_TEMPLATE && $this->isSimple() ? self::SIMPLE_LAYOUT_TEMPLATE : $this->template;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLayoutData(): array
    {
        return [
            'hasTopbar' => $this->hasTopbar(),
            'maxContentWidth' => $this->getMaxContentWidth(),
        ];
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public static function getLabel(): string|TranslatableInterface
    {
        return static::$title ?? new TranslatableMessage('auth.pages.edit_profile.label', [], 'sylament-panels');
    }

    public function getTitle(): string|Markup
    {
        return $this->translateText(static::getLabel());
    }

    public static function getSlug(): string
    {
        return static::$slug ?? 'profile';
    }

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.profile');
    }

    /**
     * @throws AccessDeniedException for a guest
     * @throws LogicException        when no Doctrine manager holds the user
     */
    public function mount(): void
    {
        $this->fillForm();
    }

    /**
     * The signed-in user, whom the page reads and writes.
     *
     * @throws AccessDeniedException for a guest
     * @throws LogicException        when no Doctrine manager holds the user
     */
    public function getUser(): UserInterface
    {
        return $this->getAccountUsers()->getUser();
    }

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        $schema = $this->getSchema('form');
        $schema->fill($this->mutateFormDataBeforeFill($schema->getStateFromRecord($this->getUser())));

        $this->callHook('afterFill');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $data;
    }

    /**
     * @param array<string, mixed> $data the form's state, a new password in it hashed
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(#[SensitiveParameter] array $data): array
    {
        return $data;
    }

    /**
     * @return array<string>
     */
    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->record($this->getUser())
            ->operation(Operation::Edit->value)
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
            ]);
    }

    #[LiveAction]
    public function save(): ?Response
    {
        $users = $this->getAccountUsers();
        $user = $this->getUser();
        $secondsUntilAvailable = $this->countSave($user);

        if ($secondsUntilAvailable !== null) {
            $this->getRateLimitedNotification($secondsUntilAvailable)?->send();

            return null;
        }

        $schema = $this->getSchema('form');
        $emailForVerification = $user instanceof MustVerifyEmail ? $user->getEmailForVerification() : null;
        $this->storedEmail = $users->read($user, 'email');

        try {
            $this->callHook('beforeValidate');

            $state = $schema->getState(afterValidate: function (): void {
                $this->callHook('afterValidate');
                $this->callHook('beforeSave');
            });

            $data = $this->mutateFormDataBeforeSave($state);

            $this->refuseUnmappedFormData($schema, $state, $data);

            $holdsEmail = $this->getPanel()->hasEmailChangeVerification() && array_key_exists('email', $data);
            $newEmail = $data['email'] ?? null;

            if ($holdsEmail) {
                // Security: taken out before the form is mapped, so no override of handleRecordUpdate() stores an address nobody confirmed.
                unset($data['email']);

                if (is_string($newEmail)) {
                    $this->refuseInvalidEmail($schema, $user, $newEmail);
                }
            }

            $schema->getData($data);

            $hasNewEmail = $user instanceof MustVerifyEmail && $user->getEmailForVerification() !== $emailForVerification;

            if ($hasNewEmail) {
                $user->markEmailAsUnverified();
            }

            $this->handleRecordUpdate($user);

            if ($hasNewEmail) {
                // Security: a link for the old address, opened since this request read the user as unverified, marked the row verified, and the write above sees no change to undo there.
                $users->transaction($user, $user->markEmailAsUnverified(...));
            }

            if ($holdsEmail) {
                if (is_string($newEmail)) {
                    $this->sendEmailChangeVerification($user, $newEmail);
                }

                $this->data['email'] = $users->read($user, 'email');
            }

            $schema->loadStateFromRelationships();

            $this->callHook('afterSave');
        } catch (Halt) {
            return null;
        }

        $this->storedEmail = null;

        foreach (['password', 'passwordConfirmation', 'currentPassword'] as $field) {
            $this->data[$field] = null;
        }

        if ($hasNewEmail) {
            $this->sendEmailVerificationNotification($user);
        }

        $this->getSavedNotification()?->send();

        $redirectUrl = $this->getEmailVerificationPromptUrl($user) ?? $this->getRedirectUrl();

        return $redirectUrl === null ? null : new RedirectResponse($redirectUrl);
    }

    /**
     * Stores the user the form is mapped onto.
     */
    protected function handleRecordUpdate(object $user): object
    {
        $this->getAccountUsers()->save($user);

        return $user;
    }

    /**
     * Emails the new address a link that completes the change and the stored one a notice with a link that blocks it.
     */
    protected function sendEmailChangeVerification(UserInterface $user, string $newEmail): void
    {
        $storedEmail = (string) $this->getAccountUsers()->read($user, 'email');

        if ($newEmail === '' || $newEmail === $storedEmail) {
            return;
        }

        $links = $this->accountLinks ?? throw $this->missingAccountServices();
        $pendingEmailChanges = $this->pendingEmailChanges ?? throw $this->missingAccountServices();
        $mailer = $this->getAccountMailer();
        $emails = $this->getAccountEmails();
        $panel = $this->getPanel();

        $url = $panel->getVerifyEmailChangeUrl($user, $newEmail);
        $fingerprint = $links->getFingerprint($url);
        $blockUrl = $panel->getBlockEmailChangeVerificationUrl($user, $newEmail, $fingerprint);

        $pendingEmailChanges->add($fingerprint, new DateTimeImmutable('+' . AccountLinks::LIFETIME_MINUTES . ' minutes'));

        if ($storedEmail !== '') {
            $mailer->send(static fn(): NoticeOfEmailChangeRequest => $emails->noticeOfEmailChangeRequest($panel, $storedEmail, $newEmail, $blockUrl));
        }

        $mailer->send(static fn(): VerifyEmailChange => $emails->verifyEmailChange($panel, $newEmail, $url));

        $this->getEmailChangeVerificationSentNotification($newEmail)?->send();
    }

    protected function getSavedNotification(): ?Notification
    {
        $title = $this->translateText($this->getSavedNotificationTitle());

        if (blank($title)) {
            return null;
        }

        return Notification::make()
            ->success()
            ->title($title);
    }

    protected function getEmailChangeVerificationSentNotification(string $newEmail): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(new TranslatableMessage('auth.pages.edit_profile.notifications.email_change_verification_sent.title', [], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.pages.edit_profile.notifications.email_change_verification_sent.body', ['email' => htmlspecialchars($newEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')], 'sylament-panels'));
    }

    protected function getSavedNotificationTitle(): string|TranslatableInterface|null
    {
        return new TranslatableMessage('auth.pages.edit_profile.notifications.saved.title', [], 'sylament-panels');
    }

    protected function getRateLimitedNotification(int $seconds): ?Notification
    {
        return Notification::make()
            ->danger()
            ->title(new TranslatableMessage('auth.pages.edit_profile.notifications.throttled.title', ['seconds' => $seconds], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.pages.edit_profile.notifications.throttled.body', ['seconds' => $seconds], 'sylament-panels'));
    }

    protected function getRedirectUrl(): ?string
    {
        return null;
    }

    protected function getNameFormComponent(): Component
    {
        return TextInput::make('name')
            ->label(new TranslatableMessage('auth.pages.edit_profile.form.name.label', [], 'sylament-panels'))
            ->required()
            ->maxLength(255)
            ->autofocus();
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(new TranslatableMessage('auth.pages.edit_profile.form.email.label', [], 'sylament-panels'))
            ->email()
            ->notRegex('/[<>]/')
            ->required()
            ->maxLength(255)
            ->mutateStateForValidationUsing(self::readText(...))
            ->unique(ignoreRecord: true)
            ->live(debounce: 500);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(new TranslatableMessage('auth.pages.edit_profile.form.password.label', [], 'sylament-panels'))
            ->password()
            ->revealable($this->getPanel()->arePasswordsRevealable())
            ->string()
            ->minLength(8)
            ->constraint(new Length(max: PasswordHasherInterface::MAX_PASSWORD_LENGTH, countUnit: Length::COUNT_BYTES))
            ->autocomplete('new-password')
            ->dehydrateStateUsing(fn(#[SensitiveParameter] string $state): string => $this->getAccountUsers()->hashPassword($this->getUser()::class, $state))
            ->live(debounce: 500)
            ->same('passwordConfirmation');
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label(new TranslatableMessage('auth.pages.edit_profile.form.password_confirmation.label', [], 'sylament-panels'))
            ->password()
            ->autocomplete('new-password')
            ->revealable($this->getPanel()->arePasswordsRevealable())
            ->required()
            ->visible(static fn(Get $get): bool => filled($get('password')))
            ->dehydrated(false);
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        return TextInput::make('currentPassword')
            ->label(new TranslatableMessage('auth.pages.edit_profile.form.current_password.label', [], 'sylament-panels'))
            ->belowContent(new TranslatableMessage('auth.pages.edit_profile.form.current_password.below_content', [], 'sylament-panels'))
            ->password()
            ->autocomplete('current-password')
            ->mutateStateForValidationUsing(self::readText(...))
            ->currentPassword()
            ->revealable($this->getPanel()->arePasswordsRevealable())
            ->required()
            ->visible(fn(Get $get): bool => filled($get('password')) || $get('email') !== ($this->storedEmail ?? $this->getAccountUsers()->read($this->getUser(), 'email')))
            ->dehydrated(false);
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            $this->getCancelFormAction(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return Action::make('save')
            ->label(new TranslatableMessage('auth.pages.edit_profile.form.actions.save.label', [], 'sylament-panels'))
            ->submit($this->getSubmitFormLiveComponentMethodName());
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('back')
            ->label(new TranslatableMessage('auth.pages.edit_profile.actions.cancel.label', [], 'sylament-panels'))
            ->color('gray')
            ->url($this->getPanel()->getUrl());
    }

    /**
     * A list a request puts where a text belongs reads as no text, before a constraint queries it or checks it as a password, which throws for one.
     */
    private static function readText(#[SensitiveParameter] mixed $state): ?string
    {
        return is_string($state) ? $state : null;
    }

    /**
     * @return ?int the seconds to wait past the limit, else null
     */
    private function countSave(UserInterface $user): ?int
    {
        $limiter = $this->accountLimiter ?? throw $this->missingAccountServices();

        return $limiter->hitAddress('edit-profile', 5) ?? $limiter->hitUser('edit-profile', $user, 5);
    }

    private function getEmailVerificationPromptUrl(UserInterface $user): ?string
    {
        $panel = $this->getPanel();

        return $panel->isEmailVerificationRequired() && $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()
            ? $panel->getEmailVerificationPromptUrl()
            : null;
    }

    /**
     * @param array<string, mixed> $state the validated state the hook was handed
     * @param array<string, mixed> $data  the hook's answer
     *
     * @throws LogicException when the hook added a path no component of the form maps
     */
    private function refuseUnmappedFormData(Schema $schema, #[SensitiveParameter] array $state, #[SensitiveParameter] array $data): void
    {
        $paths = $schema->findUnmappedAdditions($state, $data);

        if ($paths === []) {
            return;
        }

        throw new LogicException(sprintf(
            'The profile page [%s] added [%s] in mutateFormDataBeforeSave(), but no component of its form maps those paths, so the save would drop them. Map each with a component — a Hidden one for a value the user should not type — or set it on the user in handleRecordUpdate().',
            static::class,
            implode(', ', $paths),
        ));
    }

    /**
     * Refuses a new address the user class's own constraints on `email` refuse, and files their messages as
     * `validateSchemaRecord()` files those of a mapped value.
     *
     * @throws ValidationException
     */
    private function refuseInvalidEmail(Schema $schema, UserInterface $user, string $email): void
    {
        $validator = $this->schemaStateValidator ?? throw $this->missingAccountServices();
        $metadata = $validator->getMetadataFor($user);

        // Asked first, because a validator with `property_metadata_existence_check` throws for a property without constraints.
        if (! $metadata instanceof ClassMetadataInterface || ! $metadata->hasPropertyMetadata('email')) {
            return;
        }

        $messages = [];
        $constraints = [];

        foreach ($validator->validatePropertyValue($user, 'email', $email) as $violation) {
            $messages[] = (string) $violation->getMessage();
            $constraint = $violation->getConstraint();

            if ($constraint instanceof Constraint) {
                $constraints[] = $constraint::class;
            }
        }

        if ($messages === []) {
            return;
        }

        $path = $schema->getRecordViolationPathTranslator()->translateToErrorPath('email') ?? (string) $schema->getStatePath();
        $errors = [$path => array_values(array_unique($messages))];

        $this->schemaValidationErrors['form'] = $errors;
        $this->schemaValidationErrorConstraints['form'] = [$path => array_values(array_unique($constraints))];
        $this->validatedSchemas = array_values(array_unique([...$this->validatedSchemas, 'form']));

        throw new ValidationException($errors);
    }

    private function getAccountUsers(): AccountUsers
    {
        return $this->accountUsers ?? throw $this->missingAccountServices();
    }

    private function missingAccountServices(): LogicException
    {
        return new LogicException(sprintf('%s has no account services: register the class as an autowired service, so its #[Required] setters run.', static::class));
    }
}
