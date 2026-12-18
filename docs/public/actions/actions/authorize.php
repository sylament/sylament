<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, mixed>
 */
final class PostVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'publish'
            && (is_string($subject) || is_object($subject))
            && is_a($subject, Post::class, true);
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        $roles = $token->getUser()?->getRoles() ?? [];

        return in_array('ROLE_EDITOR', $roles, true);
    }
}

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->recordActions([
        Action::make('publish')
            ->authorize('publish'),
    ]);
