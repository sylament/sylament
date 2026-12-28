<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages;

use LogicException;
use Sylament\Actions\Action;
use Sylament\Forms\Components\Checkbox;
use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Schema;
use Sylament\Support\Concerns\HasTemplateRenderer;
use Sylament\Support\Twig\Template;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Twig\Markup;

/**
 * The page a panel's `login()` names: a form that posts natively to `form_login`'s own check path under its default
 * field names, so SecurityBundle judges the credentials, throttles, remembers and saves the target path. It reads the
 * last failure and username from the session, as the recipe's login template does.
 */
#[AsLiveComponent]
class Login extends SimplePage
{
    use HasTemplateRenderer;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    protected string $template = '@SylamentPanels/partials/Login/index.html.twig';

    private ?CurrentUser $currentUser = null;

    private ?string $failure = null;

    #[Required]
    public function setCurrentUser(CurrentUser $currentUser): void
    {
        $this->currentUser = $currentUser;
    }

    public function mount(): void
    {
        $error = $this->getCurrentUser()->getLastAuthenticationError();

        if ($error instanceof AuthenticationException) {
            $this->failure = $error instanceof BadCredentialsException
                ? new TranslatableMessage('auth.pages.login.messages.failed', [], 'sylament-panels')->trans($this->getTranslator())
                : $this->getTranslator()->trans($error->getMessageKey(), $error->getMessageData(), 'security');
        }

        $this->getSchema('form')->fill(['_username' => $this->getCurrentUser()->getLastUsername()]);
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
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ]);
    }

    public function registerAction(): Action
    {
        return Action::make('register')
            ->link()
            ->label(new TranslatableMessage('auth.pages.login.actions.register.label', [], 'sylament-panels'))
            ->url($this->getPanel()->getRegistrationUrl());
    }

    public function getTitle(): string|Markup
    {
        return static::$title ?? new TranslatableMessage('auth.pages.login.title', [], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getHeading(): string|Markup|null
    {
        return $this->heading ?? new TranslatableMessage('auth.pages.login.heading', [], 'sylament-panels')->trans($this->getTranslator());
    }

    public function getSubheading(): string|Markup|null
    {
        if ($this->subheading !== null || ! $this->getPanel()->hasRegistration()) {
            return $this->subheading;
        }

        return $this->renderTemplate(new Template('@SylamentPanels/partials/Login/Subheading.html.twig', [
            'registerAction' => $this->getAction('register'),
        ]));
    }

    public function getErrorsForSchemaStatePath(?string $path): array
    {
        $errors = parent::getErrorsForSchemaStatePath($path);

        return $path === 'data._username' && $this->failure !== null ? [...$errors, $this->failure] : $errors;
    }

    /**
     * Where the form posts: the page's own route as a path, so it stays on the host and scheme the visitor reached it by, and `form_login` takes it before routing reaches the page.
     */
    public function getFormAction(): string
    {
        return $this->getPanel()->route('auth.login', absolute: false);
    }

    public function getSubmitLabel(): string
    {
        return new TranslatableMessage('auth.pages.login.form.actions.authenticate.label', [], 'sylament-panels')->trans($this->getTranslator());
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('_username')
            ->name('_username')
            ->label(new TranslatableMessage('auth.pages.login.form.email.label', [], 'sylament-panels'))
            ->email()
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('_password')
            ->name('_password')
            ->label(new TranslatableMessage('auth.pages.login.form.password.label', [], 'sylament-panels'))
            ->hint($this->getPanel()->hasPasswordReset()
                ? new Template('@SylamentPanels/partials/Login/PasswordHint.html.twig', ['url' => $this->getPanel()->getRequestPasswordResetUrl()])
                : null)
            ->password()
            ->revealable($this->getPanel()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required();
    }

    protected function getRememberFormComponent(): Component
    {
        return Checkbox::make('_remember_me')
            ->name('_remember_me')
            ->label(new TranslatableMessage('auth.pages.login.form.remember.label', [], 'sylament-panels'))
            ->visible(fn(): bool => $this->getCurrentUser()->hasRememberMe());
    }

    private function getCurrentUser(): CurrentUser
    {
        return $this->currentUser ?? throw new LogicException(sprintf('%s needs the %s service: register the class as a service with autowiring, as the bundle does for the login page.', static::class, CurrentUser::class));
    }
}
