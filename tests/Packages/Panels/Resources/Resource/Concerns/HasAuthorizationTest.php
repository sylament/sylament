<?php

declare(strict_types=1);

use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Authorization\AllowedByDefault;
use Sylament\Tests\Fixtures\Entity\Atlas;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Entity\Folio;
use Sylament\Tests\Fixtures\Entity\Logbook;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\Authorization\DossierAbility;
use Sylament\Tests\Fixtures\Panels\Authorization\DossierChore;
use Sylament\Tests\Fixtures\Panels\Authorization\DossierVoter;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\SealedLogbooks\SealedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases\EditedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers\EditedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\EditedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\GuardedFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases\ListedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedLogbooks\ListedLogbookFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedLogbooks\ListedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\OverridingDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\SealingFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\UnguardedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\ViewedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\ViewedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\ViewedLogbookResource;
use Sylament\Tests\Fixtures\Support\Authorization\AnsweringVoter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Strategy\AccessDecisionStrategyInterface;
use Symfony\Component\Security\Core\Authorization\Strategy\AffirmativeStrategy;
use Symfony\Component\Security\Core\Authorization\Voter\RoleVoter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

beforeEach(function (): void {
    $this->editor = new User('ada', ['ROLE_EDITOR']);
    $this->auditor = new User('cy', ['ROLE_AUDITOR']);
    $this->stranger = new User('bob');

    $this->resource = fn(string $class): Resource => $this::getContainer()->get(ResourceRegistry::class)->get($class);

    $this->signIn = function (User $user): void {
        $this::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    };

    $this->inPanel = function (string $panelId): void {
        $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => $panelId]));
    };
});

it('asks each ability Filament asks on the record or its class', function (string $method, string $ability, bool $isAskedOfRecord): void {
    $dossiers = ($this->resource)(EditedDossierResource::class);
    $dossier = new Dossier('Draft', owner: 'ada');
    $checker = new class ($this::getContainer()->get('security.authorization_checker')) implements AuthorizationCheckerInterface {
        /**
         * @var list<array{mixed, mixed}>
         */
        public array $asked = [];

        public function __construct(private readonly AuthorizationCheckerInterface $checker) {}

        public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
        {
            $this->asked[] = [$attribute, $subject];

            return $this->checker->isGranted($attribute, $subject, $accessDecision);
        }
    };
    $dossiers->setAuthorizationChecker($checker);
    $ask = function (User $user) use ($dossiers, $dossier, $method, $isAskedOfRecord): bool {
        ($this->signIn)($user);

        return $isAskedOfRecord ? $dossiers->{$method}($dossier) : $dossiers->{$method}();
    };
    $subject = $isAskedOfRecord ? $dossier : Dossier::class;

    expect($ask($this->editor))->toBeTrue()
        ->and($ask($this->stranger))->toBeFalse()
        ->and($checker->asked)->toBe([[$ability, $subject], [$ability, $subject]]);
})->with([
    'viewAny through canAccess()' => ['canAccess', 'viewAny', false],
    'viewAny' => ['canViewAny', 'viewAny', false],
    'create' => ['canCreate', 'create', false],
    'update' => ['canEdit', 'update', true],
    'view' => ['canView', 'view', true],
    'delete' => ['canDelete', 'delete', true],
    'deleteAny' => ['canDeleteAny', 'deleteAny', false],
    'forceDelete' => ['canForceDelete', 'forceDelete', true],
    'forceDeleteAny' => ['canForceDeleteAny', 'forceDeleteAny', false],
    'reorder' => ['canReorder', 'reorder', false],
    'replicate' => ['canReplicate', 'replicate', true],
    'restore' => ['canRestore', 'restore', true],
    'restoreAny' => ['canRestoreAny', 'restoreAny', false],
]);

it('allows an ability no voter has an opinion on', function (): void {
    ($this->signIn)($this->stranger);

    expect(($this->resource)(ListedDossierFolioResource::class)->canDelete(new Folio('Margin', owner: 'ada')))->toBeTrue();
});

it("answers a default allowance that keeps Symfony's denied decision", function (): void {
    ($this->signIn)($this->stranger);

    $response = ($this->resource)(ListedDossierFolioResource::class)->getDeleteAuthorizationResponse(new Folio('Margin', owner: 'ada'));

    expect($response)->toBeInstanceOf(AllowedByDefault::class)
        ->and($response->isGranted)->toBeTrue()
        ->and($response->decision?->isGranted)->toBeFalse()
        ->and($response->decision?->strategy)->toBe('affirmative');
});

it('denies it under checkPolicyExistence(false)', function (): void {
    ($this->signIn)($this->editor);

    $folios = ($this->resource)(GuardedFolioResource::class);

    expect($folios->canDelete(new Folio('Margin', owner: 'ada')))->toBeFalse()
        ->and($folios->canViewAny())->toBeTrue();
});

it('throws naming the ability and the class under strict authorization', function (): void {
    ($this->signIn)($this->editor);
    ($this->inPanel)('strict-authorization-desk');

    $folios = ($this->resource)(ListedDossierFolioResource::class);

    expect($folios->canViewAny())->toBeTrue()
        ->and(fn(): bool => $folios->canDelete(new Folio('Margin', owner: 'ada')))
        ->toThrow(LogicException::class, 'Strict authorization mode is enabled, but no voter answered the ability [delete] on [' . Folio::class . ']');
});

it('throws under strict authorization whatever checkPolicyExistence(false) answers', function (): void {
    ($this->signIn)($this->editor);
    ($this->inPanel)('strict-authorization-desk');

    expect(fn(): bool => ($this->resource)(GuardedFolioResource::class)->canDelete(new Folio('Margin', owner: 'ada')))
        ->toThrow(LogicException::class, 'Strict authorization mode is enabled, but no voter answered the ability [delete] on [' . Folio::class . ']');
});

it('asks an ability of another subject under its own switches', function (): void {
    ($this->signIn)($this->editor);

    $folios = ($this->resource)(ListedDossierFolioResource::class);

    expect($folios->getSubjectAuthorizationResponse('create', Dossier::class)->isGranted)->toBeTrue()
        ->and($folios->getSubjectAuthorizationResponse('update', new Dossier('Theirs', owner: 'cy'))->isGranted)->toBeFalse()
        ->and($folios->getSubjectAuthorizationResponse('create', Atlas::class))->toBeInstanceOf(AllowedByDefault::class)
        ->and(($this->resource)(GuardedFolioResource::class)->getSubjectAuthorizationResponse('create', Atlas::class)->isGranted)->toBeFalse()
        ->and(($this->resource)(UnguardedDossierResource::class)->getSubjectAuthorizationResponse('update', new Atlas('Coast', owner: 'cy'))->isGranted)->toBeTrue();
});

it('allows everything under skipAuthorization()', function (): void {
    ($this->signIn)($this->stranger);

    $dossiers = ($this->resource)(UnguardedDossierResource::class);

    expect($dossiers->canViewAny())->toBeTrue()
        ->and($dossiers->canEdit(new Dossier('Draft', owner: 'ada')))->toBeTrue();
});

it('refuses a switch its resource does not declare, writing nothing', function (): void {
    ($this->signIn)($this->stranger);

    expect(fn() => ListedDossierResource::skipAuthorization())
        ->toThrow(LogicException::class, ListedDossierResource::class . '::skipAuthorization() would write ' . Resource::class . '::$shouldSkipAuthorization')
        ->and(fn() => ListedDossierResource::checkPolicyExistence(false))
        ->toThrow(LogicException::class, ListedDossierResource::class . '::checkPolicyExistence() would write ' . Resource::class . '::$shouldCheckPolicyExistence')
        ->and(Resource::shouldSkipAuthorization())->toBeFalse()
        ->and(Resource::shouldCheckPolicyExistence())->toBeTrue();

    try {
        UnguardedDossierResource::skipAuthorization(false);
        $askedOnceDeclared = ($this->resource)(UnguardedDossierResource::class)->canViewAny();
    } finally {
        UnguardedDossierResource::skipAuthorization();
    }

    expect($askedOnceDeclared)->toBeFalse();
});

it("takes Symfony's answer when a decorated checker ignores the decision", function (): void {
    ($this->signIn)($this->stranger);

    $folios = ($this->resource)(ListedDossierFolioResource::class);
    $folio = new Folio('Margin', owner: 'ada');
    $allowedByDefault = $folios->canDelete($folio);

    $folios->setAuthorizationChecker(new readonly class ($this::getContainer()->get('security.authorization_checker')) implements AuthorizationCheckerInterface {
        public function __construct(private AuthorizationCheckerInterface $checker) {}

        public function isGranted(mixed $attribute, mixed $subject = null, ?AccessDecision $accessDecision = null): bool
        {
            return $this->checker->isGranted($attribute, $subject);
        }
    });

    expect($allowedByDefault)->toBeTrue()
        ->and($folios->canDelete($folio))->toBeFalse();
});

it("takes Symfony's answer under a custom strategy", function (): void {
    $tokens = new TokenStorage();
    $tokens->setToken(new UsernamePasswordToken($this->stranger, 'main', $this->stranger->getRoles()));
    $folios = ($this->resource)(ListedDossierFolioResource::class);
    $folio = new Folio('Margin', owner: 'ada');
    $consumesEveryVote = new class implements AccessDecisionStrategyInterface {
        public function decide(Traversable $results, ?AccessDecision $accessDecision = null): bool
        {
            foreach ($results as $result) {
                // consumes every vote, so each is recorded
            }

            return false;
        }
    };

    $folios->setAuthorizationChecker(new AuthorizationChecker($tokens, new AccessDecisionManager([new AnsweringVoter(VoterInterface::ACCESS_ABSTAIN)], new AffirmativeStrategy())));
    $underAffirmative = $folios->canDelete($folio);

    $folios->setAuthorizationChecker(new AuthorizationChecker($tokens, new AccessDecisionManager([new AnsweringVoter(VoterInterface::ACCESS_ABSTAIN)], $consumesEveryVote)));

    expect($underAffirmative)->toBeTrue()
        ->and($folios->canDelete($folio))->toBeFalse();
});

it('reads a voter that asks the checker inside itself as answered', function (): void {
    $tokens = new TokenStorage();
    $tokens->setToken(new UsernamePasswordToken(new User('ada', ['ROLE_ADMIN']), 'main', ['ROLE_ADMIN']));
    $asking = new class implements VoterInterface {
        public ?AuthorizationCheckerInterface $checker = null;

        public function vote(TokenInterface $token, mixed $subject, array $attributes, ?Vote $vote = null): int
        {
            if (in_array('delete', $attributes, true)) {
                $this->checker?->isGranted('ROLE_ADMIN');
            }

            return self::ACCESS_ABSTAIN;
        }
    };
    $checker = new AuthorizationChecker($tokens, new AccessDecisionManager([$asking, new RoleVoter()]));
    $folios = ($this->resource)(ListedDossierFolioResource::class);
    $folio = new Folio('Margin', owner: 'ada');

    $folios->setAuthorizationChecker($checker);
    $withoutTheInnerQuestion = $folios->canDelete($folio);
    $asking->checker = $checker;

    expect($withoutTheInnerQuestion)->toBeTrue()
        ->and($folios->canDelete($folio))->toBeFalse();
});

it('honors a can*() override that denies', function (string $method, bool $isAskedOfRecord): void {
    ($this->signIn)($this->editor);

    $answer = fn(string $resourceClass, string $title): bool => ($isAskedOfRecord
        ? ($this->resource)($resourceClass)->{$method}(new Dossier($title, owner: 'ada'))
        : ($this->resource)($resourceClass)->{$method}())->isGranted;

    expect($answer(EditedDossierResource::class, OverridingDossierResource::SEALED))->toBeTrue()
        ->and($answer(OverridingDossierResource::class, OverridingDossierResource::SEALED))->toBeFalse()
        ->and($answer(OverridingDossierResource::class, 'Draft'))->toBe($isAskedOfRecord);
})->with([
    'canViewAny()' => ['getViewAnyAuthorizationResponse', false],
    'canCreate()' => ['getCreateAuthorizationResponse', false],
    'canEdit()' => ['getEditAuthorizationResponse', true],
    'canView()' => ['getViewAuthorizationResponse', true],
    'canDelete()' => ['getDeleteAuthorizationResponse', true],
    'canDeleteAny()' => ['getDeleteAnyAuthorizationResponse', false],
    'canForceDelete()' => ['getForceDeleteAuthorizationResponse', true],
    'canForceDeleteAny()' => ['getForceDeleteAnyAuthorizationResponse', false],
    'canReorder()' => ['getReorderAuthorizationResponse', false],
    'canReplicate()' => ['getReplicateAuthorizationResponse', true],
    'canRestore()' => ['getRestoreAuthorizationResponse', true],
    'canRestoreAny()' => ['getRestoreAnyAuthorizationResponse', false],
]);

it('ignores a can*() override that allows what the voters deny', function (): void {
    ($this->signIn)($this->editor);

    $dossiers = ($this->resource)(OverridingDossierResource::class);
    $foreign = new Dossier('Draft', owner: 'cy');

    expect($dossiers->canView($foreign))->toBeTrue()
        ->and($dossiers->getViewAuthorizationResponse($foreign)->isGranted)->toBeFalse()
        ->and($dossiers->canDelete($foreign))->toBeTrue()
        ->and($dossiers->getDeleteAuthorizationResponse($foreign)->isGranted)->toBeFalse();
});

it('reduces an enum ability to its value or name', function (): void {
    $dossiers = ($this->resource)(EditedDossierResource::class);
    $dossier = new Dossier('Draft', owner: 'ada');

    ($this->signIn)($this->editor);
    $asOwner = [$dossiers->can(DossierAbility::Archive, $dossier), $dossiers->can(DossierChore::archive, $dossier)];

    ($this->signIn)($this->stranger);
    $asStranger = [$dossiers->can(DossierAbility::Archive, $dossier), $dossiers->can(DossierChore::archive, $dossier)];

    expect($asOwner)->toBe([true, true])
        ->and($asStranger)->toBe([false, false]);
});

it('throws for a resource built outside the container', function (): void {
    ($this->signIn)($this->editor);

    $handedAChecker = new EditedDossierResource();
    $handedAChecker->setAuthorizationChecker($this::getContainer()->get('security.authorization_checker'));

    expect(fn(): bool => new EditedDossierResource()->canViewAny())
        ->toThrow(LogicException::class, 'The resource [' . EditedDossierResource::class . '] was built outside the container')
        ->and(fn(): bool => $handedAChecker->canViewAny())
        ->toThrow(LogicException::class, 'The resource [' . EditedDossierResource::class . '] was built outside the container')
        ->and(fn(): AccessDecision => $handedAChecker->getRecordAccessResponse(new Dossier('Draft', owner: 'ada')))
        ->toThrow(LogicException::class, 'The resource [' . EditedDossierResource::class . '] was built outside the container');
});

it("throws the firewall's denial from authorize*()", function (): void {
    ($this->signIn)($this->stranger);

    $dossiers = ($this->resource)(EditedDossierResource::class);
    $dossier = new Dossier('Draft', owner: 'ada');
    $denialOf = static function (Closure $authorize): AccessDeniedHttpException {
        try {
            $authorize();
        } catch (AccessDeniedHttpException $denial) {
            return $denial;
        }

        throw new RuntimeException('No denial was thrown.');
    };

    $edit = $denialOf(fn() => $dossiers->authorizeEdit($dossier));
    $refused = $edit->getPrevious();

    expect($refused)->toBeInstanceOf(AccessDeniedException::class)
        ->and($refused?->getAttributes())->toBe(['update'])
        ->and($refused?->getSubject())->toBe($dossier)
        ->and($refused?->getAccessDecision()?->isGranted)->toBeFalse()
        ->and($refused?->getAccessDecision()?->getMessage())->toContain(DossierVoter::REASON)
        ->and($edit->getMessage())->toBe('Access Denied.')
        ->and($refused?->getMessage())->toBe('Access Denied.')
        ->and($denialOf(fn() => $dossiers->authorizeView($dossier))->getPrevious()?->getAttributes())->toBe(['view'])
        ->and($denialOf(fn() => $dossiers->authorizeViewAny())->getPrevious()?->getAttributes())->toBe(['viewAny'])
        ->and($denialOf(fn() => $dossiers->authorizeCreate())->getPrevious()?->getAttributes())->toBe(['create'])
        ->and($denialOf(fn() => $dossiers->authorize(DossierAbility::Archive, $dossier))->getPrevious()?->getAttributes())->toBe(['archive']);

    ($this->signIn)($this->editor);

    expect($dossiers->authorize('update', $dossier)->isGranted)->toBeTrue();
});

describe('record ladder', function (): void {
    it('passes the ladder on a granted view, whatever update answers', function (): void {
        ($this->signIn)($this->auditor);
        $auditorsView = ($this->resource)(EditedDossierResource::class)->getRecordAccessResponse(new Dossier('Draft', owner: 'ada'));

        ($this->signIn)($this->editor);
        $ownersAtlas = ($this->resource)(EditedAtlasResource::class)->getRecordAccessResponse(new Atlas('Coast', owner: 'ada'));

        expect($auditorsView->isGranted)->toBeTrue()
            ->and($ownersAtlas->isGranted)->toBeTrue()
            ->and($ownersAtlas)->not->toBeInstanceOf(AllowedByDefault::class);
    });

    it('passes the ladder on a granted update beside an abstained view', function (): void {
        ($this->signIn)($this->editor);

        $response = ($this->resource)(EditedLogbookResource::class)->getRecordAccessResponse(new Logbook('Voyage', owner: 'ada'));

        expect($response->isGranted)->toBeTrue()
            ->and($response)->not->toBeInstanceOf(AllowedByDefault::class);
    });

    it('passes the ladder on a granted update beside a denied view', function (): void {
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken($this->stranger, 'main', $this->stranger->getRoles()));
        $editsWithoutViewing = new class implements VoterInterface {
            public function vote(TokenInterface $token, mixed $subject, array $attributes, ?Vote $vote = null): int
            {
                return match (true) {
                    ! $subject instanceof Dossier => self::ACCESS_ABSTAIN,
                    in_array('view', $attributes, true) => self::ACCESS_DENIED,
                    in_array('update', $attributes, true) => self::ACCESS_GRANTED,
                    default => self::ACCESS_ABSTAIN,
                };
            }
        };
        $dossiers = ($this->resource)(EditedDossierResource::class);
        $dossiers->setAuthorizationChecker(new AuthorizationChecker($tokens, new AccessDecisionManager([$editsWithoutViewing])));

        $response = $dossiers->getRecordAccessResponse(new Dossier('Draft', owner: 'ada'));

        expect($response->isGranted)->toBeTrue()
            ->and($response)->not->toBeInstanceOf(AllowedByDefault::class);
    });

    it('fails the ladder on a denied update beside an abstained view, whatever pages the resource has', function (string $resourceClass): void {
        ($this->signIn)($this->stranger);

        expect(($this->resource)($resourceClass)->getRecordAccessResponse(new Logbook('Voyage', owner: 'ada'))->isGranted)->toBeFalse();
    })->with([
        'a list page alone' => [ListedLogbookResource::class],
        'an edit page' => [EditedLogbookResource::class],
        'a view page and an edit page' => [ViewedLogbookResource::class],
    ]);

    it('fails the ladder on a denied view beside an abstained update, whatever pages the resource has', function (string $resourceClass): void {
        ($this->signIn)($this->stranger);

        expect(($this->resource)($resourceClass)->getRecordAccessResponse(new Atlas('Coast', owner: 'ada'))->isGranted)->toBeFalse();
    })->with([
        'a list page alone' => [ListedAtlasResource::class],
        'an edit page' => [EditedAtlasResource::class],
        'a view page and an edit page' => [ViewedAtlasResource::class],
    ]);

    it('fails the ladder when both are denied', function (): void {
        ($this->signIn)($this->stranger);

        expect(($this->resource)(ViewedDossierResource::class)->getRecordAccessResponse(new Dossier('Draft', owner: 'ada'))->isGranted)->toBeFalse();
    });

    it('defers to the default when both abstain', function (): void {
        ($this->signIn)($this->editor);
        $folio = new Folio('Margin', owner: 'ada');

        $lax = ($this->resource)(ListedDossierFolioResource::class)->getRecordAccessResponse($folio);
        $guarded = ($this->resource)(GuardedFolioResource::class)->getRecordAccessResponse($folio);

        ($this->inPanel)('strict-authorization-desk');

        expect($lax)->toBeInstanceOf(AllowedByDefault::class)
            ->and($lax->isGranted)->toBeTrue()
            ->and($guarded->isGranted)->toBeFalse()
            ->and(fn(): AccessDecision => ($this->resource)(ListedDossierFolioResource::class)->getRecordAccessResponse($folio))
            ->toThrow(LogicException::class, 'no voter answered the abilities [view] or [update] on [' . Folio::class . ']');
    });

    it("fails the ladder on a rung its resource's override denies where the voters abstain, without strict's throw", function (): void {
        ($this->signIn)($this->editor);
        $sealed = new Folio(SealingFolioResource::SEALED, owner: 'ada');
        $draft = new Folio('Margin', owner: 'ada');

        $sealedResponse = ($this->resource)(SealingFolioResource::class)->getRecordAccessResponse($sealed);
        $draftResponse = ($this->resource)(SealingFolioResource::class)->getRecordAccessResponse($draft);

        ($this->inPanel)('strict-authorization-desk');

        expect($sealedResponse->isGranted)->toBeFalse()
            ->and($draftResponse)->toBeInstanceOf(AllowedByDefault::class)
            ->and(($this->resource)(SealingFolioResource::class)->getRecordAccessResponse($sealed)->isGranted)->toBeFalse();
    });

    it("fails the ladder under skipAuthorization() on a record its resource's canView() and canEdit() overrides both refuse", function (): void {
        ($this->signIn)($this->stranger);
        $logbooks = ($this->resource)(SealedLogbookResource::class);

        expect($logbooks->getRecordAccessResponse(new Logbook(SealedLogbookResource::SEALED, owner: 'ada'))->isGranted)->toBeFalse()
            ->and($logbooks->getRecordAccessResponse(new Logbook('Voyage', owner: 'ada'))->isGranted)->toBeTrue();
    });

    it('refuses a record chain at the first link that fails, nearest first', function (): void {
        $dossiers = ($this->resource)(ListedDossierResource::class);
        $logbooks = ($this->resource)(ListedLogbookResource::class);
        $folios = ($this->resource)(ListedLogbookFolioResource::class);
        $chain = static fn(Dossier $dossier, Logbook $logbook): array => [
            ['parameter' => 'dossier', 'resource' => $dossiers, 'record' => $dossier],
            ['parameter' => 'logbook', 'resource' => $logbooks, 'record' => $logbook],
        ];
        $refusedSubject = static function (Closure $authorize): mixed {
            try {
                $authorize();
            } catch (AccessDeniedHttpException $denial) {
                return $denial->getPrevious() instanceof AccessDeniedException ? $denial->getPrevious()->getSubject() : null;
            }

            throw new RuntimeException('No denial was thrown.');
        };
        $ownDossier = new Dossier('Mine', owner: 'ada');
        $ownLogbook = new Logbook('Mine', owner: 'ada');
        $othersDossier = new Dossier('Theirs', owner: 'cy');
        $othersLogbook = new Logbook('Theirs', owner: 'cy');

        ($this->signIn)($this->editor);

        expect($folios->authorizeRecordChain($chain($ownDossier, $ownLogbook)))->toBeNull()
            ->and($refusedSubject(fn() => $folios->authorizeRecordChain($chain($othersDossier, $ownLogbook))))->toBe($othersDossier)
            ->and($refusedSubject(fn() => $folios->authorizeRecordChain($chain($othersDossier, $othersLogbook))))->toBe($othersLogbook);

        ($this->signIn)(new User('ada'));

        expect($refusedSubject(fn() => $folios->authorizeRecordChain($chain($ownDossier, $ownLogbook))))->toBe(Dossier::class);
    });
});
