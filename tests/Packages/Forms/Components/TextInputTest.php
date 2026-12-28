<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Validation\RequiredValue;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\Lighthouse;
use Sylament\Tests\Fixtures\Entity\LighthouseLog;
use Sylament\Tests\Fixtures\Forms\CurrentPasswordForm;
use Sylament\Tests\Fixtures\Forms\Selectors;
use Sylament\Tests\Fixtures\Forms\TextInputForm;
use Sylament\Tests\Fixtures\Schemas\Record\CatalogueCard;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Constraints\Url;
use Twig\Error\RuntimeError;

use function Sylament\Support\filled;

describe('rendering', function (): void {
    it('renders its state as the value of its control, and an empty value while it has none', function (): void {
        expect($this->createLiveComponent(TextInputForm::class, ['data' => ['plain' => 'Hello']])->render()->crawler())
            ->toContainElement('input[name="plain"][value="Hello"]')
            ->toContainElement('input[name="email"][value=""]');
    });

    it('grays out its wrapper and disables its control while disabled', function (): void {
        expect($this->renderSchemaComponent(TextInput::make('code')->disabled()))
            ->toContainElement('.sy-fo-text-input' . SupportSelectors::DISABLED . ' input[name="code"][disabled]')
            ->and($this->renderSchemaComponent(TextInput::make('code')))
            ->toContainElement('.sy-fo-text-input:not(' . SupportSelectors::DISABLED . ') input[name="code"]:not([disabled])');
    });
});

describe('type', function (): void {
    it('renders the type its sugar asks for, the first in order when several do, and text when none does', function (Closure $field, string $type): void {
        expect($this->renderSchemaComponent($field()))->toContainElement("input[name=\"a\"][type=\"{$type}\"]");
    })->with([
        'plain' => [fn(): TextInput => TextInput::make('a'), 'text'],
        'email' => [fn(): TextInput => TextInput::make('a')->email(), 'email'],
        'numeric' => [fn(): TextInput => TextInput::make('a')->numeric(), 'number'],
        'integer' => [fn(): TextInput => TextInput::make('a')->integer(), 'number'],
        'password' => [fn(): TextInput => TextInput::make('a')->password(), 'password'],
        'tel' => [fn(): TextInput => TextInput::make('a')->tel(), 'tel'],
        'url' => [fn(): TextInput => TextInput::make('a')->url(), 'url'],
        'email before url' => [fn(): TextInput => TextInput::make('a')->url()->email(), 'email'],
        'an explicit type over a sugar' => [fn(): TextInput => TextInput::make('a')->email()->type('search'), 'search'],
        'a sugar whose condition resolves false' => [fn(): TextInput => TextInput::make('a')->email(static fn(): bool => false)->tel(static fn(): bool => false)->url(static fn(): bool => false), 'text'],
    ]);
});

describe('type sugar', function (): void {
    it('refuses a value its email or url sugar does not accept, and takes one it does', function (string $field, string $refused, string $constraint, string $accepted): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm([$field => $refused])
            ->call('save')
            ->assertHasFormErrors([$field => $constraint])
            ->fillForm([$field => $accepted])
            ->call('save')
            ->assertHasNoFormErrors([$field]);
    })->with([
        'email' => ['email', 'nope', Email::class, 'ada@example.com'],
        'an email with a doubled dot' => ['email', 'a..b@example.com', Email::class, 'a.b@example.com'],
        'an email starting with a dot' => ['email', '.ada@example.com', Email::class, 'ada@example.com'],
        'an email with a dot before the @' => ['email', 'ada.@example.com', Email::class, 'ada@example.com'],
        'url' => ['site', 'nope', Url::class, 'https://example.com'],
    ]);

    it('validates nothing for an email, tel or url sugar whose condition resolves false when the form is validated', function (): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['lazy' => 'nope', 'email' => 'nope'])
            ->call('save')
            ->assertHasFormErrors(['email'])
            ->assertHasNoFormErrors(['lazy']);
    });
});

describe('numeric', function (): void {
    it('renders a number input taking decimals, or whole numbers when integer, and a text input when its condition resolves false', function (Closure $field, string $selector): void {
        expect($this->renderSchemaComponent($field()))->toContainElement($selector);
    })->with([
        'plain' => [fn(): TextInput => TextInput::make('a'), 'input[name="a"][type="text"]:not([step]):not([inputmode])'],
        'numeric' => [fn(): TextInput => TextInput::make('a')->numeric(), 'input[name="a"][type="number"][step="any"][inputmode="decimal"]'],
        'integer' => [fn(): TextInput => TextInput::make('a')->integer(), 'input[name="a"][type="number"][step="1"][inputmode="numeric"]'],
        'numeric resolving false' => [fn(): TextInput => TextInput::make('a')->numeric(static fn(): bool => false), 'input[name="a"][type="text"]:not([step]):not([inputmode])'],
        'integer resolving false' => [fn(): TextInput => TextInput::make('a')->integer(static fn(): bool => false), 'input[name="a"][type="text"]:not([step]):not([inputmode])'],
    ]);

    it('refuses a value that is not a number', function (): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['price' => 'abc'])
            ->call('save')
            ->assertHasFormErrors(['price' => Type::class]);
    });
});

describe('integer', function (): void {
    it('takes a whole number, signed or not, however long', function (string $value): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['age' => $value])
            ->call('save')
            ->assertHasNoFormErrors(['age']);
    })->with([
        'unsigned' => ['5'],
        'negative' => ['-5'],
        'positive' => ['+5'],
        'past the largest integer' => ['99999999999999999999'],
    ]);

    it('refuses a decimal and a padded number with its pattern alone', function (string $value): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['age' => $value])
            ->call('save')
            ->assertHasFormErrors(['age' => Regex::class])
            ->assertHasNoFormErrors(['age' => Type::class]);
    })->with([
        'a decimal' => ['5.5'],
        'a padded number' => [' 5 '],
    ]);

    it('refuses prose with both the numeric check and its pattern', function (): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['age' => 'abc'])
            ->call('save')
            ->assertHasFormErrors(['age' => Type::class])
            ->assertHasFormErrors(['age' => Regex::class]);
    });
});

describe('tel', function (): void {
    it('takes a phone number and refuses prose', function (): void {
        $tester = $this->createLiveComponent(TextInputForm::class);

        foreach (['+420 123 456 789', '(123)456-7890', '1234567890'] as $number) {
            $tester->fillForm(['phone' => $number])->call('save')->assertHasNoFormErrors(['phone']);
        }

        $tester->fillForm(['phone' => 'abc'])->call('save')->assertHasFormErrors(['phone' => Regex::class]);
    });

    it('validates with its own pattern when given one', function (): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['custom_phone' => '+420 123'])
            ->call('save')
            ->assertHasFormErrors(['custom_phone' => Regex::class])
            ->fillForm(['custom_phone' => '420123'])
            ->call('save')
            ->assertHasNoFormErrors(['custom_phone']);
    });

    it('shares one pattern with regex(), so the later of the two calls decides it', function (string $field, string $accepted, string $refused): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm([$field => $accepted])
            ->call('save')
            ->assertHasNoFormErrors([$field])
            ->fillForm([$field => $refused])
            ->call('save')
            ->assertHasFormErrors([$field => Regex::class]);
    })->with([
        'regex() after tel()' => ['phone_then_regex', 'xxx', '123'],
        'tel() after regex()' => ['regex_then_phone', '123', 'xxx'],
    ]);
});

describe('validation arms', function (): void {
    it('reports its length, its pattern, its own constraint, its type and its bounds in that order', function (): void {
        $render = $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['ordered' => 'ab'])
            ->call('save')
            ->render()->crawler();

        expect($render->filter(Selectors::FIELD_WRAPPER)->reduce(static fn(Crawler $wrapper): bool => $wrapper->filter('input[name="ordered"]')->count() > 0)
            ->filter(Selectors::ERROR_MESSAGE)->each(static fn(Crawler $message): string => $message->text()))->toBe([
                'This value is too short. It should have 5 characters or more.',
                'This value is not valid.',
                'Pick another value.',
                'This value is not a valid email address.',
                'This value should be less than or equal to 0.',
            ]);
    });

    it('reports only that it is required while it is empty', function (): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['ordered' => ''])
            ->call('save')
            ->assertHasFormErrors(['ordered' => RequiredValue::class])
            ->assertHasNoFormErrors(['ordered' => Email::class]);
    });
});

describe('value bounds', function (): void {
    it('renders its bounds on the control', function (): void {
        expect($this->renderSchemaComponent(TextInput::make('price')->numeric()->minValue(1)->maxValue(10)))
            ->toContainElement('input[name="price"][min="1"][max="10"]');
    });

    it('compares a submitted number by its magnitude', function (string $value, ?string $constraint): void {
        $tester = $this->createLiveComponent(TextInputForm::class)->fillForm(['price' => $value])->call('save');

        $constraint === null ? $tester->assertHasNoFormErrors(['price']) : $tester->assertHasFormErrors(['price' => $constraint]);
    })->with([
        'within' => ['7', null],
        'above the maximum' => ['70', LessThanOrEqual::class],
        'below the minimum' => ['0', GreaterThanOrEqual::class],
        'prose' => ['abc', LessThanOrEqual::class],
    ]);

    it('builds no bound that resolves blank, and keeps a zero bound', function (): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['quantity' => '5', 'delta' => '-1'])
            ->call('save')
            ->assertHasNoFormErrors(['quantity'])
            ->assertHasFormErrors(['delta' => GreaterThanOrEqual::class]);
    });

    it('reports no bound against a cleared input, and only that a required one is required', function (): void {
        $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['price' => '', 'amount' => ''])
            ->call('save')
            ->assertHasNoFormErrors(['price'])
            ->assertHasFormErrors(['amount' => RequiredValue::class])
            ->assertHasNoFormErrors(['amount' => GreaterThanOrEqual::class]);
    });
});

describe('currentPassword()', function (): void {
    it("checks the signed-in user's password only when asked", function (): void {
        $classes = static fn(TextInput $field): array => array_map(get_class(...), $field->getValidationConstraints());

        expect($classes(TextInput::make('current')->password()->currentPassword()))->toContain(UserPassword::class)
            ->and($classes(TextInput::make('current')->password()))->not->toContain(UserPassword::class);
    });

    it('is checked by a submit alone, so no later live update says whether a guess is right', function (string $field): void {
        $user = new Account('ada@example.com', password_hash('secret', PASSWORD_BCRYPT, ['cost' => 4]), 'Ada');
        $this->seed($user);
        $form = $this->createLiveComponent(CurrentPasswordForm::class)->actingAs($user);
        $errors = static fn(): array => $form->render()->crawler()->filter(Selectors::ERROR_MESSAGE)->each(static fn(Crawler $message): string => $message->text());

        $form->set("data.{$field}", 'guessed')->call('save');

        expect($errors())->toBe(['This value should not be blank.', "This value should be the user's current password."]);

        foreach (['guessed again', 'secret'] as $password) {
            $form->set("data.{$field}", $password);

            expect($errors())->toBe(['This value should not be blank.']);
        }

        $form->set('data.title', 'Lamp')->set("data.{$field}", 'guessed')->call('save');

        expect($errors())->toBe(["This value should be the user's current password."]);
    })->with(['through currentPassword()' => ['current'], 'through a constraint of its own' => ['nested']]);

    it('reads a value that is no string as no password', function (mixed $written): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(TextInput::make('current')->password()->currentPassword());
        $host->data = ['current' => $written];

        expect(fn() => $host->validateSchema($schema))->toThrow(function (ValidationException $exception): void {
            expect($exception->getErrors())->toBe(['data.current' => ["This value should be the user's current password."]]);
        });
    })->with(['a list' => [['secret', 'x']], 'a number' => [12345678]]);
});

describe('password', function (): void {
    it('shows nothing of a password its record stores, and leaves it stored while the field is blank', function (Closure $makeRecord, Closure $makeComponent, Closure $shown, Closure $stored): void {
        $record = $makeRecord();
        $this->seed($record);
        $record = $this->reload($record);
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping($makeComponent())->record($record)->fill($record);

        expect($shown($host->data))->toBeNull();

        $schema->getData();

        expect($stored($record))->toBe('$2y$stored');
    })->with([
        'a field of the form' => [
            static function (): Lighthouse {
                $lighthouse = new Lighthouse();
                $lighthouse->name = '$2y$stored';

                return $lighthouse;
            },
            static fn(): TextInput => TextInput::make('name')->password(),
            static fn(array $data): mixed => $data['name'],
            static fn(Lighthouse $lighthouse): string => $lighthouse->name,
        ],
        'a field its developer dehydrates only when filled' => [
            static function (): Lighthouse {
                $lighthouse = new Lighthouse();
                $lighthouse->name = '$2y$stored';

                return $lighthouse;
            },
            static fn(): TextInput => TextInput::make('name')->password()->dehydrated(static fn(?string $state): bool => filled($state)),
            static fn(array $data): mixed => $data['name'],
            static fn(Lighthouse $lighthouse): string => $lighthouse->name,
        ],
        'a field of a relationship group' => [
            static function (): Lighthouse {
                $lighthouse = new Lighthouse();
                $lighthouse->name = 'Fastnet';
                $lighthouse->setLog(new LighthouseLog());
                $lighthouse->getLog()->keeper = '$2y$stored';

                return $lighthouse;
            },
            static fn(): Group => Group::make([TextInput::make('keeper')->password()])->relationship('log'),
            static fn(array $data): mixed => $data['log']['keeper'],
            static fn(Lighthouse $lighthouse): string => $lighthouse->getLog()->keeper,
        ],
        'a field of a relationship repeater item' => [
            static function (): Larder {
                $larder = new Larder('Cellar');
                $larder->addJar(new LarderJar('$2y$stored'));

                return $larder;
            },
            static fn(): Repeater => Repeater::make('jars')->relationship()->components([TextInput::make('label')->password()]),
            static fn(array $data): mixed => array_first($data['jars'])['label'],
            static fn(Larder $larder): string => $larder->jars->first()->label,
        ],
    ]);

    it('writes the password the user typed over the stored one', function (): void {
        $card = new CatalogueCard();
        $card->title = '$2y$stored';
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(TextInput::make('title')->password())->record($card)->fill($card);
        $host->data['title'] = 'typed';

        expect($schema->getData()->title)->toBe('typed');
    });

    it('hands over a blank one where no record stores any, or where dehydrated() asks for it', function (TextInput $field, string|object $record): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping($field)->record($record)->fill();

        expect($schema->getState())->toBe(['title' => null]);
    })->with([
        'a form that creates its record' => fn(): array => [TextInput::make('title')->password(), CatalogueCard::class],
        'an edit form whose field is always dehydrated' => fn(): array => [TextInput::make('title')->password()->dehydrated(), new CatalogueCard()],
    ]);
});

describe('revealable', function (): void {
    it('renders a password control with a show and a hide button, bound to its controller', function (): void {
        expect($this->renderSchemaComponent(TextInput::make('secret')->password()->revealable()))
            ->toContainElement('[data-controller="sylament--forms--text-input"] input[name="secret"][type="password"].sy-revealable' . Selectors::TEXT_INPUT_TARGET)
            ->toContainButtons(SupportSelectors::SUFFIX_ACTIONS, ['Show password', 'Hide password']);
    });

    it('refuses to reveal a field that is not a password, naming the field', function (): void {
        expect(fn(): Crawler => $this->renderSchemaComponent(TextInput::make('secret')->revealable()))
            ->toThrow(RuntimeError::class, 'The text input [data.secret] is not a [password()], so it cannot be [revealable()].');
    });

    it('resets the inline suffix flag, so inlineSuffix() holds only when called after it', function (): void {
        $reset = $this->renderSchemaComponent(TextInput::make('secret')->password()->suffix('key')->inlineSuffix()->revealable());
        $kept = $this->renderSchemaComponent(TextInput::make('secret')->password()->suffix('key')->revealable()->inlineSuffix());

        expect($reset)
            ->toContainElement(SupportSelectors::SUFFIX)
            ->not->toContainElement(SupportSelectors::INLINE_SUFFIX)
            ->not->toContainElement('input[name="secret"]' . SupportSelectors::INPUT_HAS_INLINE_SUFFIX)
            ->and($kept)->toContainElement(SupportSelectors::INLINE_SUFFIX);
    });
});

describe('copyable', function (): void {
    it('renders a copy button and an empty status region announcing the copy, bound to its controller, and neither on a field that does not copy', function (): void {
        $copyable = $this->renderSchemaComponent(TextInput::make('code')->copyable());
        $plain = $this->renderSchemaComponent(TextInput::make('code'));

        expect($copyable)
            ->toContainElement('.sy-fo-text-input[data-controller="sylament--forms--text-input"] input[name="code"]' . Selectors::TEXT_INPUT_TARGET)
            ->toContainElement('[role="status"][aria-live="polite"][data-sylament--forms--text-input-target="copyMessage"]:not([hidden])')
            ->toContainButtons(SupportSelectors::SUFFIX_ACTIONS, ['Copy'])
            ->and($copyable->filter('[role="status"]')->text())->toBe('')
            ->and($plain)
            ->toContainElement('.sy-fo-text-input:not([data-controller]) input[name="code"]:not(' . Selectors::TEXT_INPUT_TARGET . ')')
            ->not->toContainElement('[role="status"]');
    });

    it('resets the inline suffix flag, even when it is switched off', function (): void {
        $reset = $this->renderSchemaComponent(TextInput::make('code')->suffix('EUR')->inlineSuffix()->copyable());
        $off = $this->renderSchemaComponent(TextInput::make('code')->suffix('EUR')->inlineSuffix()->copyable(false));
        $kept = $this->renderSchemaComponent(TextInput::make('code')->suffix('EUR')->copyable()->inlineSuffix());

        expect($reset)
            ->toContainElement(SupportSelectors::SUFFIX)
            ->not->toContainElement(SupportSelectors::INLINE_SUFFIX)
            ->and($off)->not->toContainElement(SupportSelectors::INLINE_SUFFIX)
            ->and($kept)->toContainElement(SupportSelectors::INLINE_SUFFIX);
    });
});

describe('state hooks', function (): void {
    it('validates and saves its trimmed, stripped value and leaves what was typed, and saves an untouched field as typed', function (): void {
        $tester = $this->createLiveComponent(TextInputForm::class)
            ->fillForm(['slug' => ' a-b ', 'plain' => ' a-b '])
            ->call('save')
            ->assertHasNoFormErrors(['slug']);

        expect($tester->component()->getSchema('form')->getStateSnapshot())
            ->toHaveKey('slug', 'ab')
            ->toHaveKey('plain', ' a-b ')
            ->and($tester->component()->data)
            ->toHaveKey('slug', ' a-b ');
    });
});

describe('native constraints', function (): void {
    it('keeps its native required, bounds and lengths inside a collapsible section', function (): void {
        expect($this->renderSchemaComponent(Section::make('Details')->collapsible()->components([TextInput::make('n')->numeric()->required()->minValue(1)->maxValue(9)])))
            ->toContainElement('input[name="n"][required][min="1"][max="9"]')
            ->and($this->renderSchemaComponent(Section::make('Details')->collapsible()->components([TextInput::make('code')->minLength(2)->maxLength(5)])))
            ->toContainElement('input[name="code"][minlength="2"][maxlength="5"]');
    });
});

describe('template override', function (): void {
    it("renders an application's override of its control inside the content an application's wrapper override receives", function (): void {
        $this::bootKernel(['environment' => 'template_overrides']);

        expect($this->renderSchemaComponent(TextInput::make('email')))
            ->toContainElement(Selectors::CONTENT_COLUMN . ' ' . SupportSelectors::INPUT_WRAPPER . ' input[id="schema.email"]')
            ->toContainElement(Selectors::CONTENT_COLUMN . ' p.fixture-control-note', 'Use your work address.')
            ->toContainElement(Selectors::FIELD_WRAPPER . ' a.fixture-label-help', 'Help with Email');
    });

    it("hands an application's override of its control to a wrapper of the application's own", function (): void {
        $this::bootKernel(['environment' => 'template_overrides']);

        expect($this->renderSchemaComponent(TextInput::make('email')->fieldWrapperView('Forms:FramedFieldWrapper')))
            ->toContainElement('fieldset.fixture-framed-field-wrapper legend', 'Email')
            ->toContainElement('fieldset.fixture-framed-field-wrapper ' . SupportSelectors::INPUT_WRAPPER . ' input[id="schema.email"]')
            ->toContainElement('fieldset.fixture-framed-field-wrapper p.fixture-control-note', 'Use your work address.')
            ->not->toContainElement(Selectors::LABEL_COLUMN);
    });
});
