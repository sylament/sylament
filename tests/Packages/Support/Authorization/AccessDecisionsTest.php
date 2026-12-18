<?php

declare(strict_types=1);

use Sylament\Support\Authorization\AccessDecisions;
use Sylament\Support\Authorization\DenyResponse;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

it('narrows a bool, a null and a decided AccessDecision to a decision', function (mixed $answer, bool $isGranted): void {
    $decision = AccessDecisions::narrow($answer, owner: 'the action [publish]');

    expect($decision->isGranted)->toBe($isGranted)
        ->and($decision)->toBeInstanceOf($answer instanceof DenyResponse ? DenyResponse::class : AccessDecision::class);
})->with([
    'true' => [true, true],
    'false' => [false, false],
    'null, as denied' => [null, false],
    'a DenyResponse, as given' => [DenyResponse::make('locked', 'Locked'), false],
]);

it('refuses an answer that is no decision, naming its owner', function (Closure $answer): void {
    expect(fn(): AccessDecision => AccessDecisions::narrow($answer(), owner: 'the column [flagged]'))
        ->toThrow(LogicException::class, 'The authorization of the column [flagged] answered a [');
})->with([
    'an int' => [fn(): int => -1],
    'a Vote' => [fn(): Vote => new Vote()],
    'an undecided AccessDecision' => [fn(): AccessDecision => new AccessDecision()],
]);

it('asks the checker one ability on the subject with a fresh decision, and reads its answer when it fills none', function (): void {
    $checker = new class implements AuthorizationCheckerInterface {
        /**
         * @var list<array{mixed, mixed, ?AccessDecision, bool}>
         */
        public array $asked = [];

        public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
        {
            $this->asked[] = [$attribute, $subject, $accessDecision, isset($accessDecision->isGranted)];

            return $attribute === 'publish';
        }
    };
    $subject = new stdClass();

    $granted = AccessDecisions::ask($checker, 'publish', $subject);
    $denied = AccessDecisions::ask($checker, 'archive', $subject);

    expect($granted->isGranted)->toBeTrue()
        ->and($denied->isGranted)->toBeFalse()
        ->and($checker->asked)->toBe([['publish', $subject, $granted, false], ['archive', $subject, $denied, false]])
        ->and($granted)->not->toBe($denied);
});
