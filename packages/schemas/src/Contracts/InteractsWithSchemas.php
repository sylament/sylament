<?php

declare(strict_types=1);

namespace Sylament\Schemas\Contracts;

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Schema;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraint;

interface InteractsWithSchemas
{
    /**
     * @return array<string>
     */
    public function schemas(): array;

    public function getSchema(string $name): Schema;

    /**
     * The schema the testing helpers test when a call names none and no action is mounted.
     */
    public function getDefaultTestingSchemaName(): ?string;

    /**
     * The identity every schema component of this host prefixes its
     * live-component key with — minted on first read and carried across
     * renders, so a child mounted from a schema keeps the same id. It stands
     * in for Livewire's component id, which UX LiveComponent never exposes to
     * the component itself.
     */
    public function getSchemasHostId(): string;

    /**
     * Resolve a schema by name the way a browser-supplied `schemaComponent`
     * key must: a cached schema wins; otherwise a `<name>()` / `<name>Schema()`
     * method is accepted only after a reflection gate — it may not be a member
     * this interface declares, and its first parameter (its only required one),
     * or failing that its return type, must be a {@see Schema}; unless the
     * host builds it on every request, it must be spelled as declared and not
     * withheld by the host (a list page's `form()`, which only feeds its
     * modals) — and a name the gate refuses answers `null` rather than throwing. **Never resolve a
     * browser-supplied name through {@see getSchema()} instead**: it invokes
     * any same-named single-argument host method, which from a `#[LiveArg]`
     * would be arbitrary method invocation — this reflection gate is what
     * stands between the two. What the gate admits beyond real schema
     * builders, exactly as Filament's does: a host's own parameterless
     * `Schema`-returning getter, invoked and keyed under the browser's name
     * for that request.
     */
    public function resolveSchemaByName(string $name): ?Schema;

    /**
     * Resolve a component, action or action group anywhere across this
     * host's schemas by an absolute `<schemaName>.<key>` address (no `.` in
     * `$key` answers `null`). The schema name is resolved through
     * {@see resolveSchemaByName()}.
     */
    public function getSchemaComponent(string $key, bool $withHidden = false): Component|Action|ActionGroup|null;

    /**
     * Dispatch a browser event on the host's own root, riding the next
     * render — the Sylament translation of Filament's
     * `$this->getLivewire()->dispatch(...)`, which Livewire's component type
     * carries implicitly and ours has to declare explicitly. A Sylament-only
     * contract member: there is no Filament source, because Livewire returns
     * values from an action and UX LiveComponent cannot. A host built with
     * `new` rather than resolved from the container has no injected responder
     * and throws when this is called; every real (container-built) host has
     * one.
     *
     * @param array<mixed> $payload
     */
    public function dispatchBrowserEvent(string $eventName, array $payload = []): void;

    /**
     * The generic browser-callable seam behind the JS select and, later,
     * Wizard and Tabs. Resolves `$componentKey` through
     * {@see getSchemaComponent()}, then calls `$method` only when it exists
     * on the resolved component, carries the
     * `Sylament\Support\Components\Attributes\Exposed`
     * attribute, and the supplied `$arguments` match its signature (every
     * key names a parameter, every parameter without a default is present) —
     * otherwise the result is `null`, never a throw or a 500, including when
     * a resolved argument is of the wrong type. The result always travels
     * back as the browser event `sy:schema-component-method-result`
     * with payload `{componentKey, method, fileKey, result}` — `fileKey` is
     * `null` for everything but {@see uploadSchemaComponentFile()} — never as
     * this method's own return value. A result that is not JSON-serializable
     * throws a `LogicException` naming the method and the component key: a
     * browser-callable method returning one is a programmer error, and the
     * seam is where it should surface.
     *
     * @param array<mixed> $arguments
     */
    public function callSchemaComponentMethod(string $componentKey, string $method, array $arguments = []): void;

    /**
     * The seam's file arm: hand the browser's multipart part named
     * `sylament_upload_<fileKey>` to the schema component `$componentKey`
     * names, when that component implements
     * {@see \Sylament\Schemas\Components\Contracts\AcceptsUploadedFiles}. A
     * separate action because a `#[LiveAction]`'s arguments are JSON and a
     * file is not — the bytes ride the same live request as a real multipart
     * part, so nothing about the file is taken from browser-supplied
     * arguments. `$fileKey` must match `^[A-Za-z0-9-]{1,64}$` before it names
     * a part; a refused key, a component that is not an implementor, a hidden
     * component and a missing part all answer `null` rather than throwing.
     * The result travels back on the same event as
     * {@see callSchemaComponentMethod()}, carrying `$fileKey` so a browser
     * with several uploads in flight to one component can match each result
     * to its own file.
     */
    public function uploadSchemaComponentFile(string $componentKey, string $fileKey, Request $request): void;

    public function makeSchema(): Schema;

    /**
     * Register a schema instance under a name, or unset it by passing null.
     * The registered instance is keyed with `->key($name)`, exactly as the
     * `{$name}()` / `{$name}Schema()` discovery path keys what it builds.
     */
    public function cacheSchema(string $name, ?Schema $schema): ?Schema;

    /**
     * Whether a schema is already registered under this name. Deliberately does
     * not trigger discovery: callers use it to tell a cache-only schema (a
     * mounted action's, minted server-side) from a method-declared one.
     */
    public function hasCachedSchema(string $name): bool;

    /**
     * The pre-change raw state snapshotted for the given absolute state path at
     * the end of the previous render, used by the `afterStateUpdated` diff.
     */
    public function getOldSchemaState(?string $path): mixed;

    /**
     * Run the validator over the schema's collected constraints against the raw
     * live state. Failures fill the error bag; on the submit path (default) a
     * failure also records the schema identity sticky, announces
     * `sy:form-validation-error` to the browser and throws, while success clears
     * both. The silent path only rewrites the bag section. The identity is the
     * schema's own key for a root schema and the owning component's absolute
     * key for a component's child schema, so validating one step of a wizard
     * cannot overwrite the whole form's bag.
     */
    public function validateSchema(Schema $schema, bool $shouldThrow = true): void;

    /**
     * Run the validator over the record a schema has just mapped, folding each
     * violation into the same error bag under the state path that owns it — the
     * schema's own path for a violation no declared path claims — recording the
     * schema key sticky and throwing when any exist. A host holding no validator
     * (one built outside the container) skips the run rather than refusing to
     * map at all.
     */
    public function validateSchemaRecord(Schema $schema, object $record): void;

    /**
     * Security: whether a schema has mapped its state onto a record in this request.
     *
     * @internal
     */
    public function hasMappedRecord(): bool;

    /**
     * All bag messages recorded for an absolute state path; null returns none.
     *
     * @return list<string>
     */
    public function getErrorsForSchemaStatePath(?string $path): array;

    /**
     * The class of every constraint whose violation the bag records for an absolute state
     * path, beside {@see getErrorsForSchemaStatePath()}'s messages; null returns none.
     *
     * @return list<class-string<Constraint>>
     */
    public function getErrorConstraintsForSchemaStatePath(?string $path): array;

    /**
     * Drop one schema's stickiness and bag section, or all of both when the key
     * is null.
     */
    public function clearSchemaValidation(?string $schemaKey = null): void;
}
