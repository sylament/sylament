<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Support\Authorization\AccessDecisions;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Tests\Fixtures\Support\Authorization\AnsweringVoter;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Strategy\AccessDecisionStrategyInterface;
use Symfony\Component\Security\Core\Authorization\Strategy\AffirmativeStrategy;
use Symfony\Component\Security\Core\Authorization\Strategy\ConsensusStrategy;
use Symfony\Component\Security\Core\Authorization\Strategy\PriorityStrategy;
use Symfony\Component\Security\Core\Authorization\Strategy\UnanimousStrategy;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

it('narrows a bool and a null to a decision', function (?bool $answer, bool $isGranted): void {
    expect(AccessDecisions::narrow($answer, owner: 'the action [publish]')->isGranted)->toBe($isGranted);
})->with([
    'true' => [true, true],
    'false' => [false, false],
    'null, as denied' => [null, false],
]);

it('keeps a decided AccessDecision as given', function (): void {
    $denial = DenyResponse::make('locked', 'Locked');

    expect(AccessDecisions::narrow($denial, owner: 'the action [publish]'))->toBe($denial);
});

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

describe('abstention', function (): void {
    it('reads every vote abstaining as an abstention', function (AccessDecisionStrategyInterface $strategy): void {
        $decision = new AccessDecision();
        $manager = new AccessDecisionManager([new AnsweringVoter(VoterInterface::ACCESS_ABSTAIN), new AnsweringVoter(VoterInterface::ACCESS_ABSTAIN)], $strategy);

        $manager->decide(new NullToken(), ['viewAny'], Post::class, $decision);

        expect($decision->votes)->toHaveCount(2)
            ->and(AccessDecisions::abstained($decision))->toBeTrue();
    })->with([
        'affirmative' => [fn(): AccessDecisionStrategyInterface => new AffirmativeStrategy()],
        'consensus' => [fn(): AccessDecisionStrategyInterface => new ConsensusStrategy()],
        'priority' => [fn(): AccessDecisionStrategyInterface => new PriorityStrategy()],
        'unanimous' => [fn(): AccessDecisionStrategyInterface => new UnanimousStrategy()],
    ]);

    it('reads a decision with no vote as an abstention', function (): void {
        $decision = new AccessDecision();

        (new AccessDecisionManager([]))->decide(new NullToken(), ['viewAny'], Post::class, $decision);

        expect($decision->votes)->toBe([])
            ->and(AccessDecisions::abstained($decision))->toBeTrue();
    });

    it('reads an abstention the application allows as an abstention', function (): void {
        $decision = new AccessDecision();
        $manager = new AccessDecisionManager([new AnsweringVoter(VoterInterface::ACCESS_ABSTAIN)], new AffirmativeStrategy(allowIfAllAbstainDecisions: true));

        $manager->decide(new NullToken(), ['viewAny'], Post::class, $decision);

        expect($decision->isGranted)->toBeTrue()
            ->and(AccessDecisions::abstained($decision))->toBeTrue();
    });

    it('reads a decision no manager filled as answered', function (): void {
        $decision = new AccessDecision();
        $decision->isGranted = false;

        expect(AccessDecisions::abstained($decision))->toBeFalse();
    });

    it('reads a decision of another strategy as answered', function (): void {
        $strategy = new class implements AccessDecisionStrategyInterface {
            public function decide(Traversable $results, ?AccessDecision $accessDecision = null): bool
            {
                foreach ($results as $result) {
                    // consumes every vote, so each is recorded
                }

                return false;
            }
        };
        $decision = new AccessDecision();

        (new AccessDecisionManager([new AnsweringVoter(VoterInterface::ACCESS_ABSTAIN)], $strategy))->decide(new NullToken(), ['viewAny'], Post::class, $decision);

        expect($decision->strategy)->not->toBeNull()
            ->and($decision->votes)->toHaveCount(1)
            ->and(AccessDecisions::abstained($decision))->toBeFalse();
    });

    it('reads a granted or a denying vote as answered', function (int $answer): void {
        $decision = new AccessDecision();
        $manager = new AccessDecisionManager([new AnsweringVoter(VoterInterface::ACCESS_ABSTAIN), new AnsweringVoter($answer)], new UnanimousStrategy());

        $manager->decide(new NullToken(), ['viewAny'], Post::class, $decision);

        expect($decision->votes)->toHaveCount(2)
            ->and(AccessDecisions::abstained($decision))->toBeFalse();
    })->with([
        'granted' => [VoterInterface::ACCESS_GRANTED],
        'denied' => [VoterInterface::ACCESS_DENIED],
    ]);
});

it('builds a denial the firewall reads, carrying no voter reason', function (): void {
    $decision = new AccessDecision();
    $voter = new AnsweringVoter(VoterInterface::ACCESS_DENIED, reason: 'Only Ada may edit her posts.');
    $subject = new stdClass();

    (new AccessDecisionManager([$voter]))->decide(new NullToken(), ['update'], $subject, $decision);

    $denial = AccessDecisions::denial($decision, attribute: 'update', subject: $subject);
    $previous = $denial->getPrevious();

    expect($decision->getMessage())->toContain('Only Ada may edit her posts.')
        ->and($previous)->toBeInstanceOf(AccessDeniedException::class)
        ->and($denial->getStatusCode())->toBe(403);

    assert($previous instanceof AccessDeniedException);

    expect($previous->getAccessDecision())->toBe($decision)
        ->and($previous->getAttributes())->toBe(['update'])
        ->and($previous->getSubject())->toBe($subject)
        ->and($previous->getMessage())->not->toContain('Ada')
        ->and($denial->getMessage())->not->toContain('Ada');
});
