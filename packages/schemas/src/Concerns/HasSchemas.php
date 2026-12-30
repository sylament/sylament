<?php

declare(strict_types=1);

namespace Sylament\Schemas\Concerns;

use JsonException;
use LogicException;
use ReflectionAttribute;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use RuntimeException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\AcceptsUploadedFiles;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\PropertyAccessor;
use Sylament\Schemas\Validation\PasswordChecks;
use Sylament\Schemas\Validation\PresenceGate;
use Sylament\Schemas\Validation\RecordKeyGuard;
use Sylament\Support\Components\Attributes\Exposed;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\Attribute\PreDehydrate;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use TypeError;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

trait HasSchemas
{
    use ComponentToolsTrait;

    /**
     * The prefix every schema component of this host stamps its live-component
     * key with — a `LiveProp` so the same ids come back on a re-render.
     */
    #[LiveProp]
    public ?string $schemasHostId = null;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp]
    public array $oldState = [];

    /**
     * @var list<string>
     */
    #[LiveProp]
    public array $validatedSchemas = [];

    /**
     * @var array<string, Schema>
     */
    protected array $cachedSchemas = [];

    /**
     * @internal state of `validateSchema()`
     *
     * @var array<string, array<string, list<string>>>
     */
    protected array $schemaValidationErrors = [];

    /**
     * The class of each constraint behind {@see $schemaValidationErrors}, filed under the
     * same schema identity and state path.
     *
     * @internal state of `validateSchema()`
     *
     * @var array<string, array<string, list<class-string<Constraint>>>>
     */
    protected array $schemaValidationErrorConstraints = [];

    /**
     * @internal the service `setSchemaStateValidator()` injects
     */
    protected ?ValidatorInterface $schemaStateValidator = null;

    /**
     * @internal machinery state, of this request alone
     */
    protected bool $hasMappedRecord = false;

    #[Required]
    public function setSchemaStateValidator(ValidatorInterface $validator): void
    {
        $this->schemaStateValidator = $validator;
    }

    public function schemas(): array
    {
        return [
            'schema',
        ];
    }

    public function getDefaultTestingSchemaName(): ?string
    {
        return array_first($this->schemas());
    }

    /**
     * The names the host builds on every request: what it re-walks at dehydrate and revalidates after hydrate.
     * A host whose body is built outside `schemas()` adds its names here, as Filament reaches them through
     * `$discoveredSchemaNames`.
     *
     * @internal
     *
     * @return array<string>
     */
    protected function getHydratedSchemaNames(): array
    {
        return $this->schemas();
    }

    public function getSchemasHostId(): string
    {
        return $this->schemasHostId ??= bin2hex(random_bytes(4));
    }

    public function getSchema(string $name = 'schema'): Schema
    {
        $cachedSchema = $this->cachedSchemas[$name] ?? null;
        if ($cachedSchema instanceof Schema) {
            return $cachedSchema;
        }

        $method = match (true) {
            method_exists($this, $name) => $name,
            method_exists($this, "{$name}Schema") => "{$name}Schema",
            default => throw new RuntimeException("Schema {$name} does not exist on component " . $this::class . " — expected a {$name}() or {$name}Schema() method."),
        };

        $schema = $this->{$method}($this->makeSchema());
        if (!$schema instanceof Schema) {
            throw new RuntimeException('Schema must be an instance of ' . Schema::class);
        }

        return $this->cachedSchemas[$name] = $schema->key($name);
    }

    public function cacheSchema(string $name, ?Schema $schema): ?Schema
    {
        if ($schema instanceof Schema) {
            return $this->cachedSchemas[$name] = $schema->key($name);
        }

        unset($this->cachedSchemas[$name]);

        return null;
    }

    public function hasCachedSchema(string $name): bool
    {
        return array_key_exists($name, $this->cachedSchemas);
    }

    public function resolveSchemaByName(string $name): ?Schema
    {
        if ($this->hasCachedSchema($name)) {
            return $this->getSchema($name);
        }

        $methodName = match (true) {
            method_exists($this, $name) => $name,
            method_exists($this, "{$name}Schema") => "{$name}Schema",
            default => null,
        };

        // A name the host builds on every request is cached under this spelling anyway, so neither refusal below guards it.
        $isHydrated = $methodName !== null && in_array($name, $this->getHydratedSchemaNames(), true);

        if ($methodName === null || method_exists(InteractsWithSchemas::class, $methodName) || (! $isHydrated && ! $this->isSchemaReachable($name))) {
            return null;
        }

        $methodReflection = new ReflectionMethod($this, $methodName);

        // Security: PHP finds a method whatever the case of its name, so another spelling would pass a check of the name.
        if (! $isHydrated && $methodReflection->getName() !== $methodName) {
            return null;
        }

        $firstParameter = $methodReflection->getParameters()[0] ?? null;

        if ($firstParameter === null) {
            $returnType = $methodReflection->getReturnType();

            if (!$returnType instanceof ReflectionNamedType || !is_a($returnType->getName(), Schema::class, allow_string: true)) {
                return null;
            }
        } else {
            if ($methodReflection->getNumberOfRequiredParameters() > 1) {
                return null;
            }

            $parameterType = $firstParameter->getType();

            if (!$parameterType instanceof ReflectionNamedType) {
                return null;
            }

            $parameterTypeName = $parameterType->getName();

            if (!class_exists($parameterTypeName) || !is_a($parameterTypeName, Schema::class, allow_string: true)) {
                return null;
            }
        }

        return $this->getSchema($name);
    }

    /**
     * Whether a client may name this schema before the host has built it; a host whose method only feeds its modals
     * answers false for it. A name the host builds on every request is reachable all the same.
     *
     * @internal
     */
    protected function isSchemaReachable(string $name): bool
    {
        return true;
    }

    public function getSchemaComponent(string $key, bool $withHidden = false): Component|Action|ActionGroup|null
    {
        $dotPosition = mb_strpos($key, '.');

        if ($dotPosition === false) {
            return null;
        }

        $schemaName = mb_substr($key, 0, $dotPosition);

        return $this->resolveSchemaByName($schemaName)?->getComponent($key, withHidden: $withHidden, isAbsoluteKey: true);
    }

    /**
     * @param array<mixed> $arguments
     */
    #[LiveAction]
    public function callSchemaComponentMethod(
        #[LiveArg] string $componentKey,
        #[LiveArg] string $method,
        #[LiveArg] array $arguments = [],
    ): void {
        // Security: callable from the browser. The schema name is resolved through
        // resolveSchemaByName()'s reflection gate (never getSchema()), and only public
        // #[Exposed] methods on the resolved component are called.
        $result = null;
        $component = $this->getSchemaComponent($componentKey);
        if ($component !== null && method_exists($component, $method)) {
            $reflection = new ReflectionMethod($component, $method);
            if (
                $reflection->isPublic()
                && $reflection->getAttributes(Exposed::class, ReflectionAttribute::IS_INSTANCEOF) !== []
                && $this->argumentsMatchSignature($reflection, $arguments)
            ) {
                try {
                    $result = $component->{$method}(...$arguments);
                } catch (TypeError) {
                    $result = null;
                }
            }
        }

        $this->dispatchSchemaComponentMethodResult($componentKey, $method, $result);
    }

    #[LiveAction]
    public function uploadSchemaComponentFile(
        #[LiveArg] string $componentKey,
        #[LiveArg] string $fileKey,
        Request $request,
    ): void {
        // Security: callable from the browser. The component is resolved through the same gate
        // callSchemaComponentMethod() uses, only an AcceptsUploadedFiles implementor is handed a
        // file, the file key is shape-checked before it names a state key or a multipart part, and
        // the file is the one part the browser attached under that key — nothing is taken from
        // browser-supplied arguments.
        $result = null;
        $component = $this->getSchemaComponent($componentKey);

        if ($component instanceof AcceptsUploadedFiles && preg_match('/^[A-Za-z0-9-]{1,64}$/D', $fileKey) === 1) {
            $file = $request->files->get('sylament_upload_' . $fileKey);

            if ($file instanceof UploadedFile) {
                $result = $component->acceptUploadedFile($fileKey, $file);
            }
        }

        $this->dispatchSchemaComponentMethodResult($componentKey, 'uploadSchemaComponentFile', $result, $fileKey);
    }

    /**
     * The one exit both browser-callable seams take: the result rides back as the
     * `sy:schema-component-method-result` event, carrying the file key that tells
     * concurrent uploads to one component apart (`null` for every non-upload call).
     */
    private function dispatchSchemaComponentMethodResult(
        string $componentKey,
        string $method,
        mixed $result,
        ?string $fileKey = null,
    ): void {
        try {
            json_encode($result, JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new LogicException(sprintf('The method "%s" on schema component "%s" returned a value that is not JSON-serializable; a browser-callable method must.', $method, $componentKey), $jsonException->getCode(), previous: $jsonException);
        }

        $this->dispatchBrowserEvent('sy:schema-component-method-result', [
            'componentKey' => $componentKey, 'method' => $method, 'fileKey' => $fileKey, 'result' => $result,
        ]);
    }

    /**
     * @param array<mixed> $arguments
     */
    private function argumentsMatchSignature(ReflectionMethod $reflection, array $arguments): bool
    {
        $parameterNames = array_map(
            static fn(ReflectionParameter $parameter): string => $parameter->getName(),
            $reflection->getParameters(),
        );

        foreach (array_keys($arguments) as $key) {
            if (!is_string($key) || !in_array($key, $parameterNames, true)) {
                return false;
            }
        }

        foreach ($reflection->getParameters() as $parameter) {
            if ($parameter->isDefaultValueAvailable() || $parameter->isVariadic()) {
                continue;
            }

            if (!array_key_exists($parameter->getName(), $arguments)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Fill the default schema. Multi-schema hosts fill each explicitly via
     * `getSchema($name)->fill(...)`.
     *
     * @param object|array<string, mixed>|null $state
     */
    public function fill(object|array|null $state = null): static
    {
        $this->getSchema()->fill($state);

        return $this;
    }

    /**
     * @return array<string, Schema>
     */
    public function getCachedSchemas(): array
    {
        foreach ($this->getHydratedSchemaNames() as $name) {
            if (!array_key_exists((string) $name, $this->cachedSchemas)) {
                $this->getSchema($name);
            }
        }

        return $this->cachedSchemas;
    }

    public function getOldSchemaState(?string $path): mixed
    {
        if ($path === null) {
            return null;
        }

        return $this->oldState[$path] ?? null;
    }

    #[PreDehydrate]
    public function persistOldState(): void
    {
        foreach ($this->getCachedSchemas() as $schema) {
            foreach ($schema->getFlatStateComponents() as $component) {
                if (!$component->isStateBound()) {
                    continue;
                }

                $this->createMissingStateContainers($schema->getPropertyAccessor(), $component);
            }
        }

        $oldState = [];

        foreach ($this->getCachedSchemas() as $schema) {
            $isBoundToArray = filled($schema->getStatePath());

            foreach ($schema->getFlatStateComponents() as $component) {
                // The closures of a layout may show a field for its value next, which is no update of the layout.
                $mayHoldState = $isBoundToArray && $component->choosesChildComponents() && $component->getRawState() !== null;

                if ($component->isStateBound() || $mayHoldState) {
                    $oldState[(string) $component->getStatePath()] = $component->getRawState();
                }
            }
        }

        $this->oldState = $oldState;
    }

    /**
     * Start every missing or `null` level the component's state path crosses below
     * an array as `[]`, because UX's hydrator drops a client write below such a
     * level. Each level is a key of the component's own path but its last, of an
     * ancestor component's path or of the root schema's, or an item schema's whole
     * key, below the absolute path of what holds it. An item whose key holds a dot
     * starts none, since no dotted path reaches it.
     */
    private function createMissingStateContainers(PropertyAccessor $propertyAccessor, Component $component): void
    {
        $keys = explode('.', (string) $component->getStatePath(isAbsolute: false));
        array_pop($keys);
        $schema = $component->getContainer();
        $relativePaths = [[(string) $schema->getStatePath(), $keys]];

        while (($parentComponent = $schema->getParentComponent()) instanceof Component) {
            $itemKey = $schema->getStatePath(isAbsolute: false);

            if (str_contains((string) $itemKey, '.')) {
                return;
            }

            if (filled($itemKey)) {
                $relativePaths[] = [(string) $parentComponent->getStatePath(), [$itemKey]];
            }

            $schema = $parentComponent->getContainer();

            if (filled($parentPath = $parentComponent->getStatePath(isAbsolute: false))) {
                $relativePaths[] = [(string) $schema->getStatePath(), explode('.', $parentPath)];
            }
        }

        if (filled($rootPath = $schema->getStatePath(isAbsolute: false))) {
            $relativePaths[] = ['', explode('.', $rootPath)];
        }

        foreach (array_reverse($relativePaths) as [$path, $keys]) {
            foreach ($keys as $key) {
                if ($path !== '') {
                    if (!is_array($propertyAccessor->get($this, $path))) {
                        return;
                    }

                    if ($propertyAccessor->get($this, "{$path}.{$key}") === null) {
                        $propertyAccessor->set($this, "{$path}.{$key}", []);
                    }
                }

                $path = ($path === '') ? $key : "{$path}.{$key}";
            }
        }
    }

    #[PostHydrate(priority: -10)]
    public function callAfterSchemaStateUpdated(): void
    {
        $updatedComponents = [];

        foreach ($this->getCachedSchemas() as $schema) {
            foreach ($schema->getFlatStateComponents() as $component) {
                if (!$component->isStateBound()) {
                    continue;
                }

                if ($this->getOldSchemaState($component->getStatePath()) === $component->getRawState()) {
                    continue;
                }

                $updatedComponents[] = $component;
            }
        }

        foreach ($updatedComponents as $component) {
            $component->callAfterStateUpdatedHooks();
        }
    }

    #[PostHydrate(priority: -20)]
    public function revalidateValidatedSchemas(): void
    {
        foreach ($this->validatedSchemas as $schemaKey) {
            if ($this->hasCachedSchema($schemaKey) || in_array($schemaKey, $this->getHydratedSchemaNames(), true)) {
                $this->validateSchema($this->getSchema($schemaKey), shouldThrow: false);

                continue;
            }

            $component = $this->getSchemaComponent($schemaKey);
            $childSchema = $component instanceof Component ? $component->getChildSchema() : null;

            if ($childSchema instanceof Schema) {
                $this->validateSchema($childSchema, shouldThrow: false);

                continue;
            }

            $this->clearSchemaValidation($schemaKey);
        }
    }

    public function validateSchema(Schema $schema, bool $shouldThrow = true): void
    {
        $schemaKey = $this->getSchemaValidationKey($schema);

        $validator = $this->schemaStateValidator
            ?? throw new LogicException('No validator injected into ' . static::class . ' — the container calls setSchemaStateValidator(); a host built with `new` must inject one itself.');

        $errors = [];
        $errorConstraints = [];
        $constraintsByPath = $schema->getValidationConstraints();

        $state = [];

        foreach (array_keys($constraintsByPath) as $path) {
            $state[$path] = $schema->getPropertyAccessor()->get($this, $path);
        }

        $state = $schema->mutateStateForValidation($state);

        foreach ($constraintsByPath as $path => $constraints) {
            $value = $state[$path];
            // Security: a password is checked by a submit alone, because the silent pass runs on every live request, outside whatever limits the submit, and would answer each guess.
            $violations = $validator->validate($value, PresenceGate::apply($value, $shouldThrow ? $constraints : PasswordChecks::without($constraints)));

            foreach ($violations as $violation) {
                $errors[$path][] = (string) $violation->getMessage();
                $this->collectErrorConstraint($errorConstraints, $path, $violation);
            }
        }

        if ($schema->isRoot()) {
            $this->clearNestedSchemaValidation($schemaKey);
        }

        if ($errors === []) {
            $this->forgetSchemaValidationErrors($schemaKey);

            if ($shouldThrow) {
                $this->forgetValidatedSchema($schemaKey);
            }

            return;
        }

        $this->schemaValidationErrors[$schemaKey] = $errors;
        $this->schemaValidationErrorConstraints[$schemaKey] = $errorConstraints;

        if (!$shouldThrow) {
            return;
        }

        if (!in_array($schemaKey, $this->validatedSchemas, true)) {
            $this->validatedSchemas[] = $schemaKey;
        }

        if (isset($this->liveResponder)) {
            $this->dispatchBrowserEvent('sy:form-validation-error', ['schemaKey' => $schemaKey]);
        }

        throw new ValidationException($errors);
    }

    /**
     * The identity a schema's errors and stickiness are filed under: a root schema keeps its
     * key, the name the host registered it as unless the host re-keys it after caching (a
     * table's filters form), while a component's child schema takes that
     * component's absolute key, which the sticky pass resolves back through
     * {@see getSchemaComponent()} and which can never collide with a root name.
     */
    private function getSchemaValidationKey(Schema $schema): string
    {
        $key = $schema->getParentComponent()?->getKey() ?? $schema->getKey();

        return !blank($key)
            ? $key
            : throw new LogicException("Cannot validate a schema without a key — register it through getSchema()/cacheSchema() so it is keyed, or validate a keyed component's child schema.");
    }

    /**
     * A root schema's pass supersedes every pass over a component nested inside it, so its
     * identities are dropped rather than left to re-validate and repeat the same message.
     */
    private function clearNestedSchemaValidation(string $rootKey): void
    {
        $prefix = $rootKey . '.';

        $this->validatedSchemas = array_values(array_filter(
            $this->validatedSchemas,
            static fn(string $key): bool => !str_starts_with($key, $prefix),
        ));

        foreach (array_keys($this->schemaValidationErrors) as $key) {
            if (str_starts_with($key, $prefix)) {
                $this->forgetSchemaValidationErrors($key);
            }
        }
    }

    private function forgetSchemaValidationErrors(string $schemaKey): void
    {
        unset($this->schemaValidationErrors[$schemaKey], $this->schemaValidationErrorConstraints[$schemaKey]);
    }

    /**
     * Every path a violation lands on gets its entry, so a merge replaces a path's
     * classes wherever it replaces its messages; a violation built without a constraint
     * has no class to keep.
     *
     * @param array<string, list<class-string<Constraint>>> $errorConstraints
     */
    private function collectErrorConstraint(array &$errorConstraints, string $path, ConstraintViolationInterface $violation): void
    {
        $errorConstraints[$path] ??= [];
        $constraint = $violation->getConstraint();

        if (!$constraint instanceof Constraint) {
            return;
        }

        if (!in_array($constraint::class, $errorConstraints[$path], true)) {
            $errorConstraints[$path][] = $constraint::class;
        }
    }

    /**
     * Security: whether a form wrote onto a record in this request, so that a record may hold what a client sent.
     *
     * @internal
     */
    public function hasMappedRecord(): bool
    {
        return $this->hasMappedRecord;
    }

    public function validateSchemaRecord(Schema $schema, object $record): void
    {
        // Before anything can return or throw: the record has been written already.
        $this->hasMappedRecord = true;

        if (!$this->schemaStateValidator instanceof ValidatorInterface) {
            return;
        }

        $schemaKey = $this->getSchemaValidationKey($schema);

        $reader = $schema->getAssociationReader();

        $violations = $this->schemaStateValidator->validate($record, RecordKeyGuard::constraint($reader->revertIdentifierChanges($record)));
        $violations->addAll($this->schemaStateValidator->validate($record));

        if (count($violations) === 0 && $schema->isRecordKeyValidated()) {
            $violations = $this->schemaStateValidator->validate($record, RecordKeyGuard::constraint($this->getMappedBlankIdentifier($schema, $reader->findBlankAssignedIdentifiers($record))));

            if (count($violations) === 0) {
                $violations = $this->schemaStateValidator->validate($record, RecordKeyGuard::constraint($this->getMappedTakenIdentifiers($schema, $reader->findTakenIdentifiers($record))));
            }
        }

        if (count($violations) === 0) {
            return;
        }

        $translator = $schema->getRecordViolationPathTranslator();
        $rootPath = (string) $schema->getStatePath();

        $errors = [];
        $errorConstraints = [];

        foreach ($violations as $violation) {
            $path = $translator->translateToErrorPath($violation->getPropertyPath()) ?? $rootPath;
            $message = (string) $violation->getMessage();

            if (!in_array($message, $errors[$path] ?? [], true)) {
                $errors[$path][] = $message;
            }

            $this->collectErrorConstraint($errorConstraints, $path, $violation);
        }

        $this->schemaValidationErrors[$schemaKey] = [
            ...$this->schemaValidationErrors[$schemaKey] ?? [],
            ...$errors,
        ];
        $this->schemaValidationErrorConstraints[$schemaKey] = [
            ...$this->schemaValidationErrorConstraints[$schemaKey] ?? [],
            ...$errorConstraints,
        ];

        if (!in_array($schemaKey, $this->validatedSchemas, true)) {
            $this->validatedSchemas[] = $schemaKey;
        }

        throw new ValidationException($errors);
    }

    /**
     * The first blank-key candidate a component of the schema maps, or none.
     *
     * @param array<string, string> $candidates the refusal, keyed by each candidate field in the order the rule picks from
     *
     * @return array<string, string>
     */
    private function getMappedBlankIdentifier(Schema $schema, array $candidates): array
    {
        if ($candidates === []) {
            return [];
        }

        $translator = $schema->getRecordViolationPathTranslator();
        $field = array_find_key($candidates, static fn(string $message, string $field): bool => $translator->translate($field) !== null);

        return $field === null ? [] : [$field => $candidates[$field]];
    }

    /**
     * Each taken record's candidates a component of the schema maps or, where it
     * maps none of a record's, that record's first: a record's candidates share
     * the property path up to their last segment, and a candidate that
     * translates only to the record's own path, through the component mapping
     * the record, is not mapped.
     *
     * @param array<string, string> $candidates the refusal, keyed by each candidate field, a taken record's together in identifier order
     *
     * @return array<string, string>
     */
    private function getMappedTakenIdentifiers(Schema $schema, array $candidates): array
    {
        if ($candidates === []) {
            return [];
        }

        $translator = $schema->getRecordViolationPathTranslator();
        $byRecord = [];

        foreach ($candidates as $field => $message) {
            $separator = mb_strrpos($field, '.');
            $byRecord[$separator === false ? '' : mb_substr($field, 0, $separator)][$field] = $message;
        }

        $refusals = [];

        foreach ($byRecord as $prefix => $recordCandidates) {
            $own = $prefix === '' ? null : $translator->translate($prefix);
            $mapped = array_filter($recordCandidates, static fn(string $field): bool => ($translation = $translator->translate($field)) !== null && $translation !== $own, ARRAY_FILTER_USE_KEY);
            $refusals = [...$refusals, ...($mapped === [] ? array_slice($recordCandidates, 0, 1, true) : $mapped)];
        }

        return $refusals;
    }

    /**
     * @return list<string>
     */
    public function getErrorsForSchemaStatePath(?string $path): array
    {
        if ($path === null) {
            return [];
        }

        $messages = [];

        foreach ($this->schemaValidationErrors as $schemaErrors) {
            $messages = [...$messages, ...($schemaErrors[$path] ?? [])];
        }

        return array_values(array_unique($messages));
    }

    /**
     * @return list<class-string<Constraint>>
     */
    public function getErrorConstraintsForSchemaStatePath(?string $path): array
    {
        if ($path === null) {
            return [];
        }

        $constraints = [];

        foreach ($this->schemaValidationErrorConstraints as $schemaErrorConstraints) {
            $constraints = [...$constraints, ...($schemaErrorConstraints[$path] ?? [])];
        }

        return array_values(array_unique($constraints));
    }

    public function clearSchemaValidation(?string $schemaKey = null): void
    {
        if ($schemaKey === null) {
            $this->validatedSchemas = [];
            $this->schemaValidationErrors = [];
            $this->schemaValidationErrorConstraints = [];

            return;
        }

        $this->forgetValidatedSchema($schemaKey);
        $this->forgetSchemaValidationErrors($schemaKey);

        $this->clearNestedSchemaValidation($schemaKey);
    }

    /**
     * Leaves a refused schema's errors to this response alone, so no later request validates it again until its next
     * submit: a host that limits its submits calls it, because the silent pass answers outside the limit.
     *
     * @internal
     */
    protected function forgetValidatedSchema(string $schemaKey): void
    {
        $this->validatedSchemas = array_values(array_diff($this->validatedSchemas, [$schemaKey]));
    }

    public function makeSchema(): Schema
    {
        return Schema::make($this);
    }
}
