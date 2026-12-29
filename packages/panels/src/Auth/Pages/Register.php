<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMInvalidArgumentException;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use SensitiveParameter;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\Concerns\CanSendEmailVerification;
use Sylament\Panels\Auth\Concerns\HasUserClass;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\Auth\Events\Registered;
use Sylament\Panels\Pages\Concerns\RefusesUnmappedFormData;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Panel;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\RecordManager;
use Sylament\Support\Concerns\HasTemplateRenderer;
use Sylament\Support\Exceptions\Halt;
use Sylament\Support\Twig\Template;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Twig\Markup;

/**
 * The page a panel's `registration()` names: a form that makes a user of the firewall's own class, stores it and signs
 * it in on that firewall.
 */
#[AsLiveComponent]
class Register extends SimplePage
{
    use CanSendEmailVerification;
    use HasTemplateRenderer;
    use HasUserClass;
    use RefusesUnmappedFormData;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    protected string $template = '@SylamentPanels/partials/Register/index.html.twig';

    private CurrentUser $currentUser;

    private AccountLimiter $accountLimiter;

    private EventDispatcherInterface $eventDispatcher;

    private RequestStack $requestStack;

    private ?ManagerRegistry $managerRegistry = null;

    /**
     * @internal
     */
    #[Required]
    public function setRegistrationServices(
        CurrentUser $currentUser,
        AccountLimiter $accountLimiter,
        EventDispatcherInterface $eventDispatcher,
        RequestStack $requestStack,
        ?ManagerRegistry $managerRegistry = null,
    ): void {
        $this->currentUser = $currentUser;
        $this->accountLimiter = $accountLimiter;
        $this->eventDispatcher = $eventDispatcher;
        $this->requestStack = $requestStack;
        $this->managerRegistry = $managerRegistry;
    }

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.register');
    }

    public function mount(): void
    {
        $this->callHook('beforeFill');

        $this->getSchema('form')->fill();

        $this->callHook('afterFill');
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
            ->record($this->getUserClass())
            ->components([
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    /**
     * Registers the visitor and signs them in, and answers where they land; null leaves them on the page, past a limit
     * or after a hook halted.
     */
    #[LiveAction]
    public function register(): ?Response
    {
        $seconds = $this->accountLimiter->hitAddress('register', 2);

        if ($seconds !== null) {
            $this->getRateLimitedNotification($seconds)?->send();

            return null;
        }

        $email = $this->data['email'] ?? null;

        if (is_string($email) && $this->isRegisterRateLimited($email)) {
            return null;
        }

        try {
            $user = $this->getUserConnection()->transactional($this->storeUser(...));
        } catch (Halt) {
            return null;
        } catch (ValidationException $exception) {
            // Security: validated again on a later request, which counts as no attempt, the form would say whether an email is taken.
            $this->forgetValidatedSchema('form');

            throw $exception;
        }

        $this->eventDispatcher->dispatch(new Registered($user));

        $this->sendEmailVerificationNotification($user);

        try {
            $response = $this->signIn($user);
        } catch (AuthenticationException $exception) {
            // The firewall's user checker refused the new user, so the login page shows its message, as it shows a refused sign-in's.
            $this->requestStack->getSession()->set(SecurityRequestAttributes::AUTHENTICATION_ERROR, $exception);

            return new RedirectResponse($this->getPanel()->getLoginUrl() ?? $this->getPanel()->getUrl());
        }

        return $response ?? new RedirectResponse($this->getPanel()->getUrl());
    }

    public function getSubmitFormLiveComponentMethodName(): string
    {
        return 'register';
    }

    protected function getRateLimitedNotification(int $seconds): ?Notification
    {
        return Notification::make()
            ->title(new TranslatableMessage('auth.pages.register.notifications.throttled.title', [], 'sylament-panels'))
            ->body(new TranslatableMessage('auth.pages.register.notifications.throttled.body', ['seconds' => $seconds], 'sylament-panels'))
            ->danger();
    }

    protected function isRegisterRateLimited(string $email): bool
    {
        if (mb_trim($email) === '') {
            return false;
        }

        $seconds = $this->accountLimiter->hitSubject('register', $this->getUserClass(), $email, 2);

        if ($seconds === null) {
            return false;
        }

        $this->getRateLimitedNotification($seconds)?->send();

        return true;
    }

    /**
     * @param array<string, mixed> $data the validated form state, its password hashed
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeRegister(#[SensitiveParameter] array $data): array
    {
        return $data;
    }

    /**
     * The new user the form is mapped onto. The default builds the user class with no arguments; override it to build a
     * user whose constructor takes them, or to set what no field of the form holds.
     *
     * @param array<string, mixed> $data the form's state after mutateFormDataBeforeRegister(), its password hashed
     *
     * @throws LogicException when the default meets a user class whose constructor requires arguments
     */
    protected function makeUser(#[SensitiveParameter] array $data): object
    {
        return $this->getSchema('form')->getPropertyAccessor()->constructRecord(
            $this->getUserClass(),
            sprintf('a new user on the registration page [%s]', static::class),
            'override makeUser() to build it from the form data.',
        );
    }

    /**
     * Stores the user. A user whose assigned key still holds a blank string once `persist()` has run every prePersist
     * listener is refused before the flush, as a record of a create page is.
     *
     * @throws LogicException when the persisted user's assigned key is still blank
     */
    protected function handleRegistration(object $user): object
    {
        $entityManager = $this->getUserManager($user::class);
        $entityManager->persist($user);

        $form = $this->getSchema('form');

        if ($form->getAssociationReader()->withEntityManager($entityManager)->hasBlankAssignedIdentifier($user)) {
            try {
                $entityManager->detach($user);
            } catch (ORMInvalidArgumentException) {
                // Doctrine can neither detach nor remove a persisted entity whose identity hash is '': it stays scheduled, and nothing flushes after the refusal.
            }

            throw new LogicException(sprintf(
                'The registration page [%s] built a [%s] whose identifier is still blank after persist(), so it was not stored. Fill every identifier field in makeUser(), in handleRegistration() before calling the parent, or in a prePersist listener, or give it a field for a value the visitor may choose.%s',
                static::class,
                $user::class,
                $form->isRecordKeyValidated() ? '' : ' The schema switches the key rules off with validateRecordKey(false), so a key field it maps is not refused while blank; switch them back on to have the blank field refused under it.',
            ));
        }

        $entityManager->flush();

        return $user;
    }

    /**
     * Signs the new user in on the request's firewall. Override it to name another authenticator, or to sign nobody in.
     *
     * @return ?Response where the firewall sends a user who signed in; without one the user lands on the panel
     *
     * @throws AuthenticationException when the firewall's user checker refuses the user
     */
    protected function signIn(object $user): ?Response
    {
        return $this->currentUser->signIn($this->requireUser($user));
    }

    protected function getNameFormComponent(): Component
    {
        return TextInput::make('name')
            ->label(new TranslatableMessage('auth.pages.register.form.name.label', [], 'sylament-panels'))
            ->required()
            ->maxLength(255)
            ->autofocus();
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(new TranslatableMessage('auth.pages.register.form.email.label', [], 'sylament-panels'))
            ->email()
            ->notRegex('/[<>]/')
            ->required()
            ->maxLength(255)
            ->unique($this->getUserClass());
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(new TranslatableMessage('auth.pages.register.form.password.label', [], 'sylament-panels'))
            ->password()
            ->revealable($this->getPanel()->arePasswordsRevealable())
            ->required()
            // Security: a live request may write a number, whose digits every other rule here would accept.
            ->string()
            ->minLength(8)
            // Symfony's hashers refuse a longer password, counted in bytes.
            ->constraint(new Length(max: PasswordHasherInterface::MAX_PASSWORD_LENGTH, countUnit: Length::COUNT_BYTES))
            ->dehydrateStateUsing(fn(#[SensitiveParameter] string $state): string => $this->getAccountUsers()->hashPassword($this->getUserClass(), $state))
            ->same('passwordConfirmation');
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label(new TranslatableMessage('auth.pages.register.form.password_confirmation.label', [], 'sylament-panels'))
            ->password()
            ->revealable($this->getPanel()->arePasswordsRevealable())
            ->required()
            ->dehydrated(false);
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [
            $this->getRegisterFormAction(),
        ];
    }

    public function getRegisterFormAction(): Action
    {
        return Action::make('register')
            ->label(new TranslatableMessage('auth.pages.register.form.actions.register.label', [], 'sylament-panels'))
            ->submit($this->getSubmitFormLiveComponentMethodName());
    }

    protected function hasFullWidthFormActions(): bool
    {
        return true;
    }

    public function loginAction(): Action
    {
        return Action::make('login')
            ->link()
            ->label(new TranslatableMessage('auth.pages.register.actions.login.label', [], 'sylament-panels'))
            ->url($this->getPanel()->getLoginUrl());
    }

    public function getTitle(): string|Markup
    {
        return static::$title ?? new TranslatableMessage('auth.pages.register.title', [], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getHeading(): string|Markup|null
    {
        return $this->heading ?? new TranslatableMessage('auth.pages.register.heading', [], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getSubheading(): string|Markup|null
    {
        if ($this->subheading !== null || ! $this->getPanel()->hasLogin()) {
            return $this->subheading;
        }

        return $this->renderTemplate(new Template('@SylamentPanels/partials/Register/Subheading.html.twig', [
            'loginAction' => $this->getAction('login'),
        ]));
    }

    /**
     * Validates the form, maps it onto a new user and stores it, with every hook in Filament's order.
     */
    private function storeUser(): UserInterface
    {
        $schema = $this->getSchema('form');

        $this->callHook('beforeValidate');

        $state = $schema->getState();

        $this->callHook('afterValidate');

        $data = $this->mutateFormDataBeforeRegister($state);

        $this->refuseUnmappedFormData($schema, $state, $data, 'The registration page [%s] added [%s] in mutateFormDataBeforeRegister(), but no field of its form maps those paths, so the user would be stored without them. Map each with a field for a value the visitor may choose, or set it on the user in makeUser() or handleRegistration(): a visitor can write every field, a Hidden one included.');

        $this->callHook('beforeRegister');

        $user = $this->requireUser($this->handleRegistration($this->mapUser($schema, $data)));

        $this->callHook('afterRegister');

        return $user;
    }

    /**
     * The state mapped onto the user makeUser() builds, to which the form is bound for the mapping alone.
     *
     * @param array<string, mixed> $data
     */
    private function mapUser(Schema $schema, #[SensitiveParameter] array $data): object
    {
        $user = $this->makeUser($data);
        $binding = $schema->getRecord() ?? $schema->getRecordClass();

        try {
            return $schema->record($user)->getData($data);
        } finally {
            $schema->record($binding);
        }
    }

    private function requireUser(object $user): UserInterface
    {
        return $user instanceof UserInterface
            ? $user
            : throw new LogicException(sprintf('The registration page [%s] registered a [%s], which is no %s, so it cannot be signed in: answer a user from makeUser() and handleRegistration().', static::class, $user::class, UserInterface::class));
    }

    private function getUserConnection(): Connection
    {
        return $this->getUserManager($this->getUserClass())->getConnection();
    }

    /**
     * @param class-string $class
     */
    private function getUserManager(string $class): EntityManagerInterface
    {
        $managerRegistry = $this->managerRegistry
            ?? throw new LogicException('The registration page stores its users through Doctrine: install doctrine/doctrine-bundle and register it.');

        return RecordManager::of($managerRegistry, $class);
    }
}
