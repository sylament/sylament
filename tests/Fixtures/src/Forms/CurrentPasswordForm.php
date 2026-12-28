<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Forms;

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\Sequentially;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A form asking for the signed-in user's password through `currentPassword()` and through a constraint of the form's
 * own, beside a required title that keeps it refused.
 */
#[AsLiveComponent(name: 'Forms:CurrentPasswordForm', template: '@Fixtures/forms/TextInputForm.html.twig')]
final class CurrentPasswordForm implements InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = ['title' => '', 'current' => '', 'nested' => ''];

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('title')->required(),
            TextInput::make('current')->currentPassword(),
            TextInput::make('nested')->constraint(new Sequentially([new UserPassword()])),
        ]);
    }

    #[LiveAction]
    public function save(): void
    {
        $this->getSchema('form')->getState();
    }
}
