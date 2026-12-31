---
description: 'BaseFileUpload, the upload lifecycle from browser upload to stored path, and FileUpload, its FilePond field and controller, image editor and stylesheet'
ports:
  - vendor/filament/forms/resources/css/components/file-upload.css
  - vendor/filament/forms/resources/js/components/file-upload.js
  - vendor/filament/forms/src/Components/BaseFileUpload.php
  - vendor/filament/forms/src/Components/Concerns/HasUploadingMessage.php
  - vendor/filament/forms/src/Components/FileUpload.php
  - vendor/filament/schemas/src/Concerns/RestrictsFileUploadsToSchemaComponents.php
  - vendor/filament/forms/resources/js/utilities/field-accessibility.js
  - vendor/filament/forms/resources/js/index.js
owns:
  - packages/forms/assets/src/controllers/file_upload_controller.ts
  - packages/forms/assets/src/styles/components/file-upload.css
  - packages/forms/assets/src/styles/cropper.generated.css
  - packages/forms/assets/src/styles/filepond.generated.css
  - packages/forms/src/Components/BaseFileUpload.php
  - packages/forms/src/Components/FileUpload.php
  - packages/forms/templates/partials/FileUpload/
---
# FileUpload (forms)

The abstract [`Sylament\Forms\Components\BaseFileUpload`](../../../packages/forms/src/Components/BaseFileUpload.php) carries the whole upload lifecycle, and the shipped field [`Sylament\Forms\Components\FileUpload`](../../../packages/forms/src/Components/FileUpload.php) adds only what FilePond needs.
Filament splits the two the same way, putting the storage, validation and state work on the base and the render on the subclass, which is why most divergences below are properties of the lifecycle rather than of the control.

Neighbors own the pieces this file leans on.
The bytes live on [`TemporaryUploads`](temporary-uploads.md) between the upload and the save, and the token in raw state is what stands in for them; the minimum-size constraint Symfony has no counterpart for is [`MinFileSize`](can-be-validated.md), filed with the other first-party constraints.
The storage seam itself is support's [`FilesystemRegistry`](../support/filesystem-registry.md), and the browser reaches the field through schemas' [`uploadSchemaComponentFile()`](../schemas/interacts-with-schemas.md).

## Surface — `BaseFileUpload`

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`acceptUploadedFile(string $fileKey, UploadedFile $file): ?array`](../../../packages/forms/src/Components/BaseFileUpload.php) | — (Livewire's `_startUpload`/`_finishUpload` pair) | done | — | [diverges](#per-file-constraints-run-at-upload-time-collection-constraints-at-save) |
| [`hydrateFiles()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`hydrateFiles()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [semantics](#hydratefiles-is-not-a-security-boundary) |
| [`saveUploadedFiles()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`saveUploadedFiles()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | in progress | — | [detail](#a-disabled-field-still-stores-its-uploads-at-dehydration) · [diverges](#two-filament-defects-in-the-store-pass-are-not-ported) |
| [`callAfterStateHydrated()` / `callBeforeStateDehydrated()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`HasState`](../../../vendor/filament/schemas/src/Components/Concerns/HasState.php) | done | — | [diverges](#an-applications-hook-runs-beside-the-fields-own-hydration-and-dehydration-rather-than-replacing-it) |
| [`saveUploadedFile(TemporaryUploadedFile $file): ?string`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`saveUploadedFile()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [semantics](#the-store-step-moves-on-one-storage-and-streams-across-two) |
| [`getUploadedFiles(): ?array`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`getUploadedFiles()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#the-payload-is-rendered-not-fetched-so-getuploadedfiles-is-not-browser-callable) |
| [`getUploadedFile(string $file, string\|array\|null $storedFileNames): ?array`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`getUploadedFile()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`getUploadedFileUrl(string $file): ?string`](../../../packages/forms/src/Components/BaseFileUpload.php) | inline in [`getUploadedFile()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#visibility-defers-to-the-storage-and-a-private-file-never-falls-through-to-a-public-url) |
| [`removeUploadedFile(string $fileKey)`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`removeUploadedFile()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#the-tampering-gate-excludes-our-own-tokens) |
| [`deleteUploadedFile(string $fileKey): void`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`deleteUploadedFile()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#the-three-exposed-mutators-return-what-the-seam-can-serialize) |
| [`reorderUploadedFiles(array $fileKeys): void`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`reorderUploadedFiles()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#two-filament-defects-in-the-store-pass-are-not-ported) |
| [`getUploadedFileConstraints(): list<Constraint>`](../../../packages/forms/src/Components/BaseFileUpload.php) | part of [`getValidationRules()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#per-file-constraints-run-at-upload-time-collection-constraints-at-save) |
| [`buildValidationConstraints(): list<Constraint>`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`getValidationRules()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#per-file-constraints-run-at-upload-time-collection-constraints-at-save) |
| `ARRAY_VALIDATION_RULES` / `isArrayValidationRule()` | [`BaseFileUpload`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | skipped | — | [diverges](#per-file-constraints-run-at-upload-time-collection-constraints-at-save) |
| `dehydrateValidationRules()` | [`dehydrateValidationRules()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | skipped | — | [diverges](#the-filename-maps-path-needs-no-nullable-entry) |
| [`preventFilePathTampering()` / `shouldPreventFilePathTampering()` / `isFilePathAuthorized()` / `getOriginalFilePaths()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`BaseFileUpload`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#the-tampering-gate-reads-the-records-current-value) · [diverges](#a-callback-is-asked-about-the-path-as-the-storage-reads-it) |
| [`acceptedFileTypes()` / `getAcceptedFileTypes()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`acceptedFileTypes()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#the-arrayable-arm-of-acceptedfiletypes-becomes-iterable) |
| [`maxSize()` / `minSize()` / `getMaxSize()` / `getMinSize()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`maxSize()` / `minSize()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#per-file-constraints-run-at-upload-time-collection-constraints-at-save) |
| [`maxFiles()` / `minFiles()` / `getMaxFiles()` / `getMinFiles()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`maxFiles()` / `minFiles()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [semantics](#the-ceiling-on-browser-driven-writes) |
| [`maxParallelUploads()` / `getMaxParallelUploads()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`maxParallelUploads()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`multiple()` / `isMultiple()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`multiple()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`deletable()` / `downloadable()` / `openable()` / `reorderable()` / `pasteable()` / `previewable()` and their `is*()` getters](../../../packages/forms/src/Components/BaseFileUpload.php) | [`BaseFileUpload`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#the-user-facing-text-is-catalogue-messages) |
| [`directory()` / `getDirectory()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`directory()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`disk()` / `getDiskName()` / `getDisk()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`disk()` / `getDiskName()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#disk-names-a-flysystem-storage-and-there-is-no-publiclocal-swap) |
| [`visibility()` / `getVisibility()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`visibility()` / `getVisibility()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#visibility-defers-to-the-storage-and-a-private-file-never-falls-through-to-a-public-url) |
| `getCustomVisibility()` | [`getCustomVisibility()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | skipped | — | [diverges](#visibility-defers-to-the-storage-and-a-private-file-never-falls-through-to-a-public-url) |
| [`preserveFilenames()` / `shouldPreserveFilenames()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`preserveFilenames()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`moveFiles()` / `shouldMoveFiles()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`moveFiles()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [semantics](#the-store-step-moves-on-one-storage-and-streams-across-two) |
| [`storeFiles()` / `shouldStoreFiles()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`storeFiles()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [semantics](#storefilesfalse-hands-your-code-a-temporaryuploadedfile-per-upload) |
| [`fetchFileInformation()` / `shouldFetchFileInformation()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`fetchFileInformation()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`storeFileNamesIn()` / `getFileNamesStatePath()` / `storeFileName()` / `removeStoredFileName()` / `getStoredFileNames()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`BaseFileUpload`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [semantics](#the-filename-map-keeps-filaments-resolved-vs-raw-asymmetry) |
| [`getStateToDehydrate()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`getStateToDehydrate()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`getDefaultStateCasts()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`getDefaultStateCasts()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [file-upload-state-cast.md](../schemas/file-upload-state-cast.md) |
| [`imageAspectRatio()` / `getImageAspectRatio()` / `calculateAspectRatio()` / `normalizeAspectRatio()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`imageAspectRatio()`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [semantics](#imageaspectratio-validates-and-automaticallycropimagestoaspectratio-crops) |
| [`deleteUploadedFileUsing()` / `getUploadedFileUsing()` / `saveUploadedFileUsing()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`BaseFileUpload`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`getOpenableFileUrlUsing()` / `getDownloadableFileUrlUsing()` / `reorderUploadedFilesUsing()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`BaseFileUpload`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | — |
| [`getUploadedFileNameForStorageUsing()` / `getUploadedFileNameForStorage()`](../../../packages/forms/src/Components/BaseFileUpload.php) | [`BaseFileUpload`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | done | — | [diverges](#a-generator-that-names-nothing-throws) |
| [`getMaxUploadSize(): int`](../../../packages/forms/src/Components/BaseFileUpload.php) | — | done | — | [diverges](#the-client-side-size-ceiling-is-the-minimum-of-the-fields-and-phps) |
| [`setTemporaryUploads()` / `setFilesystemRegistry()` / `setValidator()` and their getters](../../../packages/forms/src/Components/BaseFileUpload.php) | — (Filament reaches `Storage::` and `Validator::` facades) | done | — | [diverges](#the-three-services-arrive-by-required-setter-not-by-facade) |
| `uploadingMessage()` / `HasUploadingMessage` | [`Concerns/HasUploadingMessage.php`](../../../vendor/filament/forms/src/Components/Concerns/HasUploadingMessage.php) | blocked | a form-processing channel | [detail](#uploadingmessage-has-no-render-site) |
| [`HasNestedRecursiveValidationConstraints`](../../../packages/forms/src/Components/Concerns/HasNestedRecursiveValidationConstraints.php) | [`Concerns/HasNestedRecursiveValidationRules.php`](../../../vendor/filament/forms/src/Components/Concerns/HasNestedRecursiveValidationRules.php) | done | — | [diverges](#per-file-constraints-run-at-upload-time-collection-constraints-at-save) · [diverges](can-be-validated.md#nested-constraints-land-as-one-all-where-laravel-keys-a-path) |
| `RestrictsFileUploadsToSchemaComponents` | [`schemas/…/RestrictsFileUploadsToSchemaComponents.php`](../../../vendor/filament/schemas/src/Concerns/RestrictsFileUploadsToSchemaComponents.php) | skipped | — | [diverges](#the-upload-action-is-closed-by-construction-so-there-is-nothing-to-restrict) |
| `enableDownload()` / `enableOpen()` / `enableReordering()` / `disablePreview()` / `moveFile()` / `storeFile()` | [`BaseFileUpload`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php) | skipped | — | [diverges](#deprecated-filament-members-are-not-ported) |

## Surface — `FileUpload`

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [The partial](../../../packages/forms/templates/partials/FileUpload/index.html.twig) and its Stimulus values | [`toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | [semantics](#the-dom-contract-is-the-controllers-only-input) · [diverges](#the-user-facing-text-is-catalogue-messages) · [diverges](#the-fields-description-reaches-fileponds-browse-input-through-a-stimulus-value) |
| [`getExtraTemplateData()`](../../../packages/forms/src/Components/FileUpload.php) | the `toEmbeddedHtml()` preamble | done | — | [diverges](#the-three-maps-are-object-cast-so-an-empty-one-serializes-as-) |
| [`avatar()` / `isAvatar()`](../../../packages/forms/src/Components/FileUpload.php) | [`avatar()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | — |
| [`image()`](../../../packages/forms/src/Components/FileUpload.php) | [`image()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | — |
| [`appendFiles()` / `shouldAppendFiles()`](../../../packages/forms/src/Components/FileUpload.php) | [`appendFiles()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | — |
| [`imagePreviewHeight()` / `getImagePreviewHeight()`](../../../packages/forms/src/Components/FileUpload.php) | [`imagePreviewHeight()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | — |
| [`itemPanelAspectRatio()` / `getItemPanelAspectRatio()`](../../../packages/forms/src/Components/FileUpload.php) | [`itemPanelAspectRatio()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | — |
| [`panelAspectRatio()` / `getPanelAspectRatio()`](../../../packages/forms/src/Components/FileUpload.php) | [`panelAspectRatio()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | — |
| [`panelLayout()` / `getPanelLayout()`](../../../packages/forms/src/Components/FileUpload.php) | [`panelLayout()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | — |
| [`loadingIndicatorPosition()` / `removeUploadedFileButtonPosition()` / `uploadButtonPosition()` / `uploadProgressIndicatorPosition()` and their getters](../../../packages/forms/src/Components/FileUpload.php) | [`FileUpload`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | — |
| [`mimeTypeMap()` / `getMimeTypeMap()`](../../../packages/forms/src/Components/FileUpload.php) | [`mimeTypeMap()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | [diverges](#the-controller-carries-no-mime-database) |
| `automaticallyCropImagesToAspectRatio()` / `automaticallyResizeImagesMode()` / `automaticallyResizeImagesToHeight()` / `automaticallyResizeImagesToWidth()` / `automaticallyUpscaleImagesWhenResizing()` and their getters | [`FileUpload`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | [semantics](#imageaspectratio-validates-and-automaticallycropimagestoaspectratio-crops) · [semantics](#a-strict-csp-needs-worker-src-blob) |
| `orientImagesFromExif()` / `shouldOrientImagesFromExif()` | [`FileUpload`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | [semantics](#exif-orientation-is-the-browsers-on-current-engines) |
| `imageEditor()` / `circleCropper()` / `editableSvgs()` / `confirmSvgEditing()` / `shouldConfirmSvgEditing()` / `automaticallyOpenImageEditorForAspectRatio()` / `imageEditorViewportWidth()` / `imageEditorViewportHeight()` / `imageEditorMode()` / `imageEditorEmptyFillColor()` / `imageEditorAspectRatioOptions()` / `getImageEditorActions()` and their getters | [`FileUpload`](../../../vendor/filament/forms/src/Components/FileUpload.php) | done | — | [diverges](#getimageeditoractions-carries-methods-and-params-not-alpine) · [diverges](#the-user-facing-text-is-catalogue-messages) · [semantics](#the-auto-open-tolerance-and-the-validators-rounding) · [semantics](#the-editor-re-adds-the-edited-file-as-a-new-upload) · [diverges](#imageeditoremptyfillcolor-takes-no-array) · [diverges](#the-circle-cropper-refuses-an-accept-list-without-png-at-render) · [diverges](#the-editor-is-a-dialog-island-not-an-overlay) · [diverges](#the-edited-files-extension-follows-its-type) · [diverges](#the-editor-reads-the-dimension-fixed-svg-not-the-original) |
| [`HasAlignment`](../support/has-alignment.md) | [`support/Concerns/HasAlignment.php`](../../../vendor/filament/support/src/Concerns/HasAlignment.php) | done | — | — |
| [`HasExtraInputAttributes`](has-extra-input-attributes.md) | [`Concerns/HasExtraInputAttributes.php`](../../../vendor/filament/forms/src/Components/Concerns/HasExtraInputAttributes.php) | done | — | — |
| `placeholder()` | [`Concerns/HasPlaceholder.php`](../../../vendor/filament/forms/src/Components/Concerns/HasPlaceholder.php) | done | — | [diverges](field.md#hasplaceholder-is-composed-on-the-base-field) |
| `loadingPlaceholder()` / `getLoadingPlaceholder()` and the async wrapper | [`Concerns/HasLoadingPlaceholder.php`](../../../vendor/filament/forms/src/Components/Concerns/HasLoadingPlaceholder.php) · [`FileUpload::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/FileUpload.php) | todo | — | [select.md](select.md#the-js-control-has-no-loading-placeholder) |
| `HasExtraAlpineAttributes` | [`support/Concerns/HasExtraAlpineAttributes.php`](../../../vendor/filament/support/src/Concerns/HasExtraAlpineAttributes.php) | skipped | — | [diverges](../support/component-attribute-bag.md#extra-alpine-attributes-are-not-ported) |
| `idleLabel()` / `imageCropAspectRatio()` / `imageResizeMode()` / `imageResizeTargetHeight()` / `imageResizeTargetWidth()` / `imageResizeUpscale()` / `orientImageFromExif()` / `imageEditorAspectRatios()` and their deprecated getters | [`FileUpload`](../../../vendor/filament/forms/src/Components/FileUpload.php) | skipped | — | [diverges](#deprecated-filament-members-are-not-ported) |
| `$publishedViewOverrideCheckPath` | [`FileUpload`](../../../vendor/filament/forms/src/Components/FileUpload.php) | skipped | — | [diverges](../support/view-component.md#render-returns-a-string-the-htmlable--embedded-view-machinery-is-dropped) |
| [`file-upload.css`](../../../packages/forms/assets/src/styles/components/file-upload.css) — the field and editor-dialog skin | [`components/file-upload.css`](../../../vendor/filament/forms/resources/css/components/file-upload.css) | done | — | [diverges](#the-filepond-base-stylesheet-is-redistributed-scoped-by-the-build) · [diverges](#filepond--label-action-takes-the-link-color-policy-not-vendors-hardcoded-shade) · [diverges](#the-download-and-open-action-anchors-are-the-ports-own) · [diverges](#the-dark-backdrop-arm-sits-in-an-variant-dark-block) · [diverges](#the-drop-label-keeps-one-important-the-opacity-filepond-writes-inline) |
| [`filepond.generated.css`](../../../packages/forms/assets/src/styles/filepond.generated.css) — FilePond's sheets, scoped by the build | [`index.js`](../../../vendor/filament/forms/resources/js/index.js), which imports them | done | — | [diverges](#the-filepond-base-stylesheet-is-redistributed-scoped-by-the-build) |
| [`cropper.generated.css`](../../../packages/forms/assets/src/styles/cropper.generated.css) — Cropper.js's sheet, scoped by the build | [`index.js`](../../../vendor/filament/forms/resources/js/index.js), which imports it | done | — | [diverges](#the-filepond-base-stylesheet-is-redistributed-scoped-by-the-build) |
| [`sylament--forms--file-upload`](../../../packages/forms/assets/src/controllers/file_upload_controller.ts) | [`components/file-upload.js`](../../../vendor/filament/forms/resources/js/components/file-upload.js) · [`utilities/field-accessibility.js`](../../../vendor/filament/forms/resources/js/utilities/field-accessibility.js) | in progress | — | [detail](#the-browse-input-filepond-builds-is-not-labeled-by-the-field) · [diverges](#the-file-upload-controller-imports-filepond-and-is-the-only-lazy-controller) · [semantics](#the-lazy-controller-adds-no-preload-step-because-fileponds-graph-is-flat) · [semantics](#without-a-live-host-the-controller-stays-inert) |
| [The lifecycle events `sy:file-upload-init`, `sy:file-upload-pre-connect` and `sy:file-upload-connect`](../../../packages/forms/assets/src/controllers/file_upload_controller.ts) | — (Filament's component has none; Symfony UX Chart.js's `chartjs:pre-connect` and `chartjs:connect`) | done | — | [semantics](../support/javascript-module.md#application-code-extends-a-wrapped-library-through-a-document-listener-in-its-entry) · [semantics](#the-lazy-controller-adds-no-preload-step-because-fileponds-graph-is-flat) |
| FilePond's interface text in the request's locale | [`file-upload.js`](../../../vendor/filament/forms/resources/js/components/file-upload.js) (`locales[locale]`) | todo | — | [detail](#filepond-speaks-english-in-every-locale) |

## Blocks

An application overrides a block in `templates/bundles/SylamentFormsBundle/partials/FileUpload/index.html.twig`, which extends `@!SylamentForms/partials/FileUpload/index.html.twig`.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `file_upload_control` | [`partials/FileUpload/index.html.twig`](../../../packages/forms/templates/partials/FileUpload/index.html.twig) | the upload group, with FilePond's input and its error message | `<div class="sy sy-fo-file-upload" role="group">` | yes; before the wrapper tag |
| `file_upload_editor` | [`partials/FileUpload/index.html.twig`](../../../packages/forms/templates/partials/FileUpload/index.html.twig) | the image editor (`imageEditor()`, `imageEditorMode()`, `imageEditorAspectRatioOptions()`, `circleCropper()`) | `<dialog class="sy-fo-file-upload-editor">`, inside `{% if hasImageEditor and not component.isDisabled %}` | yes; within `file_upload_control` |

## Contract

What application JavaScript touches; the Stimulus values are written by the partial alone and are Internal.

| Piece | Value |
| --- | --- |
| Identifier | `sylament--forms--file-upload`, on the upload group `<div class="sy sy-fo-file-upload">`, whose `id` is the field's |
| `sy:file-upload-init` | `{ FilePond }`, FilePond's module namespace, once per page before the first `FilePond.create()` and after the controller's own `registerPlugin()` of its eight plugins, so a plugin a listener registers reaches every pond |
| `sy:file-upload-pre-connect` | `{ options }`, the object `FilePond.create()` receives right after, so a listener mutates it in place; dispatched each time a pond is built, which is once the element is visible and again after a reconnect |
| `sy:file-upload-connect` | `{ instance }`, the pond just created on the field's input; a listener configures it within the same limit, never calling `setOptions()` on an option the controller keeps (below), and never destroys it, which the controller does on `disconnect()` |
| Dispatch | all three bubble from the controller's element, so `event.target` identifies the field, and the documented route is a document listener in the application's entry ([semantics](../support/javascript-module.md#application-code-extends-a-wrapped-library-through-a-document-listener-in-its-entry)) |
| Options a listener keeps | `server`, `files`, `beforeAddFile`, `oninit`, `imageEditEditor`, `fileValidateTypeDetectType` and `disabled`, the upload seam, the server's file list, the controller's callbacks and the field's disabled state, which the controller re-applies through `setOptions()` whenever its `disabled` value changes; a listener adds or changes any other option and never replaces these |

FilePond's own `FilePond:loaded` event is not part of the Contract.

## Details

### FilePond speaks English in every locale

Filament spreads FilePond's locale file for the application's locale, falling back to English, into `FilePond.create()` ([`file-upload.js`](../../../vendor/filament/forms/resources/js/components/file-upload.js), in its `FilePond.create()` call), so FilePond's own labels, progress and error texts follow the locale.
The port configures no FilePond locale ([controller](../../../packages/forms/assets/src/controllers/file_upload_controller.ts)), so FilePond's built-in interface stays English unless a placeholder replaces its idle label.
**Next step:** import FilePond's locale files in the controller and pass the one for the request's locale, falling back to English, as Filament's `locales[locale] ?? locales['en']` does.

### The browse input FilePond builds is not labeled by the field

Filament's `file-upload.js` reads the field input's `aria-labelledby` before `FilePond.create()` replaces it, and once FilePond has built its browse input it copies that value onto `.filepond--browser` ([`file-upload.js`](../../../vendor/filament/forms/resources/js/components/file-upload.js), in its `init()`), so the input is named by the field's label.
The port's template renders `aria-labelledby` on the field's input ([FileUpload partial](../../../packages/forms/templates/partials/FileUpload/index.html.twig)), and the controller's `#applyAccessibility()` writes only `aria-describedby` and `aria-invalid` onto `.filepond--browser` ([controller](../../../packages/forms/assets/src/controllers/file_upload_controller.ts)), so a screen reader names the browse input by FilePond's drop label instead of the field's.

**Next step:** read the field input's `aria-labelledby` before FilePond is created and set it on `.filepond--browser` in `#applyAccessibility()`, beside the two attributes it already writes.

### A disabled field still stores its uploads at dehydration

Filament's `beforeStateDehydrated` hook returns before `saveUploadedFiles()` when the field is disabled ([`BaseFileUpload.php`](../../../vendor/filament/forms/src/Components/BaseFileUpload.php)), so a disabled upload field writes nothing to its disk.
The port's `callBeforeStateDehydrated()` calls `saveUploadedFiles()` unconditionally, and a schema's `callBeforeStateDehydrated()` runs every non-hidden component's hook whether or not it is disabled ([`Concerns/HasState.php`](../../../packages/schemas/src/Concerns/HasState.php)), so a temporary token in the raw state of a field disabled at submit, by its own `disabled()` or by a nested container, or a replayed token, is stored.
Only a disabled root schema stops short, because its `getState()` returns `[]` before any hook runs ([can-be-disabled.md](../schemas/can-be-disabled.md)).
`acceptUploadedFile()` already refuses a new upload on a disabled field, so the gap is the store pass alone.
**Next step:** return early from the hook when `isDisabled()`, as Filament does, and pin a disabled field's token left unstored.

### `uploadingMessage()` has no render site

`HasUploadingMessage` renders on the **submit button**, through a `form-processing-started` event Filament's file-upload component dispatches and its form button listens for, a channel between the form and the surrounding action that support does not have.
The row is blocked on that channel rather than on anything about file uploads.

## Semantics

### The lazy controller adds no preload step, because FilePond's graph is flat

The controller is `fetch: lazy` and statically imports FilePond, its eight plugins, Cropper.js and `@sylament/support`; none of the ten libraries imports further, and the shared module is already in the page through the eager controllers that import it, so the browser fetches the controller and then the ten libraries in parallel, two levels deep.
A `modulepreload` the controller adds before its `import()` starts no request earlier than those static imports already do.
Only a preload printed in the page before the controller loads saves a round trip: at 100 ms of latency over HTTP/1.1, the first pond connected a median 331 ms after the controller's request without one and 224 ms with one.
Printing it from the FileUpload partial would need the importmap URLs resolved in PHP, so the controller keeps its static imports and nothing preloads them.
The rich editor's lazy controller keeps its preload step, because its graph is seven modules deep ([the editor's route](../../internals/assets.md#the-rich-editors-libraries)).

### Without a live host the controller stays inert

When no `[data-controller~="live"]` root sits above the element, [`resolveLiveHost()`](../support/javascript-module.md#resolvelivehost-throws-at-once-without-a-live-root-and-waits-at-most-2000-ms-for-its-connect) rejects with `NoLiveHostError`, and the controller disconnects the visibility observers it started, so it creates no FilePond instance and shows no error banner.
That is the path a static preview takes, where the markup is rendered with its live token removed.
Any other rejection, such as a live root that never connects, still shows `uploadErrorMessageValue`.

### The ceiling on browser-driven writes

This is the toolkit's first browser-writable file endpoint, so the ceiling is worth stating rather than leaving a reader to infer.
A client may add **one temporary file per accepted upload**, under a `fileKey` it mints itself; an upload under a key already in state replaces that entry and leaves the earlier file to the sweep.
Each file is bounded by the field's own `acceptedFileTypes()` and `maxSize()`, which run before anything is written, and by PHP's `upload_max_filesize` / `post_max_size`.
In **aggregate** the only bound is the 24-hour sweep [`TemporaryUploads::prune()`](temporary-uploads.md#the-sweep-rides-on-upload-traffic-and-races-itself-on-purpose) performs on every successful upload: `maxFiles()` is a save-time `Count`, not an upload-time gate, so a client that never submits the form can hold as many temporary files as it is willing to upload.
That is Filament parity, and it is why a storage quota, not `maxFiles()`, is what bounds the disk.

### `hydrateFiles()` is not a security boundary

It runs from `callAfterStateHydrated()`, so it only sees state that came off the record at form load; a path a live request later writes into the bag never passes through it.
Its job is to drop blanks and paths the storage does not hold (`fetchFileInformation(false)` skips the round trip), so a deleted file does not render as a broken item.
What authorizes a *submitted* path is [`preventFilePathTampering()`](#the-tampering-gate-reads-the-records-current-value), and nothing else.
Filament carries the same warning at the same place.

### The store step moves on one storage and streams across two

`saveUploadedFile()` moves the bytes only when `moveFiles()` is on **and** the field's storage is the same one the temporary store writes to — `move()` is a single-storage operation, so the names have to match.
Otherwise it opens a read stream on the temporary file and `writeStream()`s it onto the field's storage.
Either way the temporary file and its sidecar end up deleted; the deletes are idempotent, because `saveUploadedFiles()` deletes as well (Filament's placement, kept, so a custom `saveUploadedFileUsing` cannot leak the temporary file by forgetting to).
A storage failure is **not** swallowed: `UnableToWriteFile` and `UnableToMoveFile` propagate, because a file the user was told was saved must not vanish quietly.

Deleting the temporary file is what makes the store pass a **commit**, and it is the reason a state *read* must never reach the dehydration hooks: the pass can run only once per held file, and a second run resolves the same token against a temporary file that is gone, drops the entry, and leaves the field null.
A repeater item's per-render state snapshot would do exactly that to a nested file field if it ran the hooks, which is why it does not — [schema.md](../schemas/schema.md#getstatesnapshot-never-runs-the-beforestatedehydrated-hooks) carries the reasoning.

### `storeFiles(false)` hands your code a `TemporaryUploadedFile` per upload

With `storeFiles(false)` the store pass returns early, as in Filament, and `getStateToDehydrate()` resolves the value instead: each token goes through `TemporaryUploads::resolve()` against the field's own state path, giving one `TemporaryUploadedFile` per upload (one for a single field).
A string that is not a token, a path already on the storage, passes through, and a token that resolves to nothing is dropped, as the store pass drops it.
That method is the read a schema's `getState()`, `getData()`, an action's `$data` and the record write all take, so each of them receives the files.
Raw state and the render keep their tokens and nothing is written back, and the read deletes nothing, so a second read resolves again.
The temporary file lives until the sweep, and storing it is the application's job.
`TemporaryUploads` stays `@internal`: no page owes it, because the application only ever receives the file.

### The filename map keeps Filament's resolved-vs-raw asymmetry

`storeFileName()`, `removeStoredFileName()` and `getStoredFileNames()` address the sibling path through `makeGetUtility()` / `makeSetUtility()`, which resolve a relative path themselves, while `getFileNamesStatePath()` resolves it to the absolute path the dehydrated bag is keyed by.
That is Filament's shape and it is kept: the utilities need the relative form and the dehydration needs the absolute one.
Ours evaluates the declaration in all four places, where Filament reads the raw property in all four, so a closure-valued `storeFileNamesIn()` resolves here and is handed on unevaluated there.

### The DOM contract is the controller's only input

The partial renders the controller element with its full Stimulus value map and a `data-live-ignore` subtree for FilePond to build into.
That split is the whole contract: the element **morphs**, so every value is re-read after a live update — which is how `uploadedFiles` and `state` stay the server's truth, exactly as the [select's option map](select.md) does — while the pond subtree never does, because FilePond owns its DOM after `create()`.
A `disabled` flip therefore reaches the pond through its value and `setOptions()`, never through the `<input>`, whose attributes stop updating the moment FilePond adopts it.

The editor dialog is a second `data-live-ignore` island beside the pond container, so its chrome — the aspect-ratio buttons, the group titles, the footer — is first-render only and never reacts to a later live update.

### `imageAspectRatio()` validates and `automaticallyCropImagesToAspectRatio()` crops

Filament splits the ratio in two, and so do we.
`imageAspectRatio()` sets the value and reaches the browser through **no** Stimulus value of its own — it is a server-side `Image` constraint at upload time and nothing else.
The ratio FilePond crops to is `getAutomaticallyCropImagesAspectRatio()`'s, which reads the same value but returns `null` unless `automaticallyCropImagesToAspectRatio()` turned the flag on, and takes the first entry when the value is a list.
The deprecated `imageCropAspectRatio()` did both at once, so a migrating call becomes two: `imageAspectRatio($ratio)` **and** `automaticallyCropImagesToAspectRatio()`.

### The auto-open tolerance and the validator's rounding

Two rounding regimes meet on the same ratio, and the window between them is Filament's as much as ours.
The client skips the auto-open editor when the picked image is within `0.01` of the target ratio, while the server's `Image` constraint compares `round(w / h, 2)` against bounds Symfony also rounds to two decimals — so a 1.009 image passes the client and still fails `minRatio: 1.0`.
The window closes whenever `automaticallyCropImagesToAspectRatio()` is on as well, because the transform then crops to the ratio before the bytes are sent.

An aspect-ratio rule also buys a MIME rule: the `Image` constraint carries Symfony's `'image/*'` default set, so declaring a ratio enforces "sniffs as an image" too.

### The editor re-adds the edited file as a new upload

The image-edit plugin is loaded for its chrome, not for its contract.
It supplies the per-item edit button and the `EDIT_ITEM` route, and the `imageEditEditor` bridge hangs off that route — `open` calls the controller's `#loadEditor()`, `onconfirm` is a **no-op** (Filament's, verbatim), and `oncancel`/`onclose` both close the dialog.
The confirm-and-metadata contract a commercial editor would answer with `markup`/`filter`/`colors` metadata goes unused here exactly as it does in Filament.

Saving does the work instead.
Cropper's `getCroppedCanvas()` output — masked on a second canvas under `circleCropper()` — becomes a blob, the original pond item is removed with `removeFile(id, { revert: true })`, and a new `File` named `<name>-vN.<ext>` is `addFile()`d.
The edited file therefore re-enters at the top of the pipeline as an ordinary added file: validate, transform, `server.process`.
The schemas seam and the server need nothing new — an edit is just another upload.

What reaches `server.process` after a transform is not a `File`, though.
The transform plugin resolves its output as a `Blob` carrying a `name` and a `lastModified`, which FilePond types as `ActualFileObject` (`Blob & { name, lastModified }`) rather than `File` — so `#process()` wraps it into a real `File` before the seam, which attaches the upload through a `DataTransfer` and accepts nothing else.
A field with no crop or resize configured hands over the browser's own `File` untouched, which is why a field with no transform never needs the wrap and a transformed one throws without it.

`removeFile(id, { revert: true })` has two arms (`removeFile()` in `filepond.esm.js`) and both are already ours.
A file uploaded in this session is a processed item, so FilePond calls `server.revert` — our `removeUploadedFile`, which drops the temporary file and its sidecar.
A file loaded from the record is a `local` item, so it calls `server.remove` — our `deleteUploadedFile`, which disowns the state entry and leaves the stored file to the deleter closure, as a plain remove does.
Editing a stored file is therefore a replace, not a copy.

The swap needs a guard, because the pond subtree is `data-live-ignore` and the reconcile runs on every morph: `#editorSwapName` holds the new file's name from just before the remove until the re-added item starts processing, and `#reconcile()` returns early while it is set — so a morph landing between the remove and the add cannot rebuild `pond.files` from a state that does not yet describe the pond.
It is cleared at the top of `#process()`, on an `addFile()` rejection, by the `removefile` event when the re-added item is removed before it ever uploaded, and by `disconnect()`, which drops it with the rest of the editor's state so a reconnected controller starts unguarded.

One upstream override does nothing here.
image-edit installs a `SHOULD_REMOVE_ON_REVERT` filter, but FilePond 4.32.12's core has no site for it (`REVERT_ITEM_PROCESSING` decides removal from `instantUpload` and `isMockItem` alone), so the filter is inert and the ✕ button behaves as it does without image-edit.

### EXIF orientation is the browser's on current engines

`orientImagesFromExif()` ports with Filament's `true` default, and on every current browser it writes nothing at all.
The exif-orientation plugin probes the engine with a 2×1 JPEG carrying a 90° rotation tag and reads a file's orientation only when the engine did **not** auto-orient that probe; with `image-orientation: from-image` as the CSS default, no current engine fails it, so no `exif` metadata is written.
The transform plugin then sees `orientation: null`, its `getBitmap()` short-circuits (`null <= 1` is true), and it draws the already-oriented bitmap — the right result by a different route.
The plugin earns its keep only on a non-auto-orienting engine, where it is also what feeds image-resize's dimension swap.
So the default stays `true`: it costs nothing on a current engine and buys correctness on an old one.

### A strict CSP needs `worker-src blob:`

The transform plugin resizes on a Web Worker it builds at runtime from a stringified function and a `Blob` URL, so an application serving a strict Content-Security-Policy must allow `worker-src blob:` or the resize fails.
The worker path is taken only when a resize or a filter is configured — a crop is applied by drawing onto the canvas rather than pushed onto the worker's list, and with neither of the other two the plugin goes straight to `toBlob()` — so a field that merely uploads is unaffected.
This is upstream's shape, not a Sylament choice, and it is recorded beside the field's other platform requirements because the alternative is not shipping the transform at all.

## Divergences

### The file-upload controller imports FilePond and is the only lazy controller

Filament's `file-upload.js` is an Alpine component over FilePond that reaches Livewire's temporary-upload pipeline (`$wire.upload()`, `$wire.cancelUpload()`) and entangles the field's state.
Ours is [`file_upload_controller.ts`](../../../packages/forms/assets/src/controllers/file_upload_controller.ts), and its shape differs in these ways.

- **`fetch: lazy`, the only one in the toolkit.**
  The controller statically imports FilePond core, eight of its plugins and Cropper.js, ten modules the importmap serves from the libraries' own packages, and a field appears on few pages; every other Sylament controller is `eager`.
  StimulusBundle therefore fetches it, and with it those imports, only when a `data-controller="sylament--forms--file-upload"` element appears, which is exactly the trade that weight justifies.
  It adds no `modulepreload` step before its `import()` ([semantics](#the-lazy-controller-adds-no-preload-step-because-fileponds-graph-is-flat)).
  FilePond's and Cropper's scoped CSS is regenerated from the installed packages, while the application loads the latest JavaScript in each declared range, so a minor's CSS and JavaScript may differ by patch releases.
  A consuming app that copies another controller's `controllers.json` entry will make it eager by accident.
  Leaving the entry out fails total rather than partial: what remains is the bare `<input type="file">` the template renders under the label, with no `name` and no `data-model`, and nothing listening to it, so there is no drop zone, no preview, and a picked file never leaves the page.
- **Filament's own media-preview plugin is not ported**, and its stylesheet waits on it ([styles.md](styles.md#the-unported-stylesheets-wait-on-what-they-style)).
- **No `mime` package.**
  Ours resolves `mimeTypeMap[extension] || detectedType` and stops there ([diverges](#the-controller-carries-no-mime-database)).
- **Upload is one live round trip, so there is no byte progress and no true abort.**
  `uploadSchemaComponentFile()` posts the file as a multipart part of a live action; `fetch()` reports no upload progress, so `progress(false, 0, 0)` puts FilePond's indicator in indeterminate mode, and FilePond's abort can only mark the key canceled: when the request lands, the controller calls `removeUploadedFile` and *then* aborts the item.
- **The state is reconciled by hand.**
  Filament entangles `state` through Alpine and re-reads the server on every change; our pond subtree is `data-live-ignore`, so the controller re-reads the `state` and `uploadedFiles` Stimulus values after each morph and rebuilds `pond.files` only when the state JSON changed and holds no `sylament-file:` token.
  That is the twin of Filament's `$watch('state')`, keeping its token and last-state guards and adding two of its own: no upload in flight and no editor swap pending.
  The gate is keyed on **state** alone: `uploadedFiles` carries temporary URLs that can regenerate on every render, and keying on those would rebuild the pond continuously.
- **`disabled()` flows through an option, not a key bust.**
  Filament hashes `isDisabled()` into its `wire:key` so Livewire destroys and rebuilds the whole subtree; `disabledValueChanged()` calls `pond.setOptions({disabled})` instead.
- **The field's description reaches FilePond's browse input through a value.**
  FilePond's `oninit` and `accessibilityValueChanged()` write the `accessibility` value's `aria-describedby` and `aria-invalid` onto `.filepond--browser` and the description onto `.filepond--label-action`, where Filament's component observes a hidden `data-field-accessibility` element ([diverges](#the-fields-description-reaches-fileponds-browse-input-through-a-stimulus-value)).
- **The `<input>` is captured once.**
  `FilePond.create()` detaches the element it replaces, so `this.inputTarget` throws afterwards while `FilePond.destroy()` needs that same element (and restores it, which is what lets a later `connect()` find the target again).
  Everything downstream reads the captured reference.
- **The controller's texts are Stimulus values**, filled from the catalogue as its entry lists them ([diverges](#the-user-facing-text-is-catalogue-messages)).
  `The file could not be uploaded.` is Filament's; `The file could not be removed.`, `The file could not be loaded.` and `The files could not be reordered.` are ours, because Filament's `revert`/`remove` never call FilePond's `error` at all, its `load` hands FilePond whatever body a failed response carries, and its `reorderfiles` handler `await`s the server inside an event listener nothing catches, a silent failure every time.

Two shipped-type gaps are worked around in the file and will bite anyone upgrading FilePond: `initfile` is a real event (`initfile` in `filepond.esm.js`) missing from the `FilePondEvent` union, and `maxFileSize`/`minFileSize` are `Type.INT` options declared `string`, so the controller passes the byte ceiling as a decimal string, which FilePond parses back to exactly that integer.
The `error` event's first argument is `{main, sub}` for a validation failure and `{type, code, body}` for a transport one, so the message is composed defensively rather than rendered as Filament's `undefined: undefined`.

The following details in the same file are worth reading as a set, because each is a shape that reappears whenever a seam call or a FilePond option is added.
A canceled upload's key is consumed on **both** settle arms and the item is `abort()`ed rather than `error()`ed, so the canceled set cannot leak and a canceled item leaves no error chrome behind.
The two `void` seam calls carry rejection arms: a failed `reorderUploadedFiles` surfaces `The files could not be reordered.` and clears `#lastState`, the reconcile memo, so the next morph rebuilds the list in the server's order, and the cancel-time `removeUploadedFile` surfaces `The file could not be removed.`.
`FilePond.create()` runs inside `try/finally` so the `#initializing` re-entrance flag cannot stick after a throw, `maxFileSize` is passed only under `hasMaxFileSizeValue` (an absent value is not a zero ceiling), and `resolveLiveHost()`'s rejection, except `NoLiveHostError`, surfaces through the error banner instead of an unhandled promise rejection.
`#detectType` resolves `mimeTypeMap[extension] || detectedType` with `||`, not `??`, so a map entry deliberately set to the empty string falls through to the browser's detected type: that is Filament's operator, and the reason an empty entry is a "let the browser decide" instruction rather than a hard "no type".

### The field's description reaches FilePond's browse input through a Stimulus value

FilePond replaces the field's `<input type="file">` with a browse input of its own, so the attributes a template puts on the field's input never reach the control a user operates.
Filament renders `aria-describedby` and `aria-invalid` from `getAccessibilityAttributes()`, its extra input attributes winning, on a hidden `data-field-accessibility` element beside the component, which `field-accessibility.js` watches with a `MutationObserver` and copies onto `.filepond--browser`, and the description onto the `.filepond--label-action` Browse link (`FileUpload::toEmbeddedHtml()`, `file-upload.js`'s accessibility observer).
The port hands the same pair, the extra input attributes winning likewise, to the controller as its `accessibility` value on the morphed root, and the controller writes it onto the same two elements in FilePond's `oninit` and on every `accessibilityValueChanged()`, as `disabled` reaches the pond through its value ([semantics](#the-dom-contract-is-the-controllers-only-input)).
Filament's `data-preserve-filepond-description` arm prepends a description FilePond set on its browse input; FilePond sets none, so the port has nothing to keep.

### Per-file constraints run at upload time, collection constraints at save

Filament stores first and validates afterwards, splitting rules by **name** against a twelve-entry `ARRAY_VALIDATION_RULES` allow-list.
We split by **constraint class** and move the per-file half forward:

- `getUploadedFileConstraints()` — `File(mimeTypes:)` from `acceptedFileTypes()`, `File(maxSize: "{n}Ki")` from `maxSize()`, [`MinFileSize`](can-be-validated.md) from `minSize()`, an `Image` with both ratio bounds from `imageAspectRatio()` (several ratios become an `AtLeastOneOf`), plus every user constraint that is an `instanceof File`.
  `Image extends File`, so a user's own image constraint lands here too.
  Run by `acceptUploadedFile()` against the real `UploadedFile`, before a byte is written.
- `buildValidationConstraints()` — everything the parent contributes minus the `File` entries, plus `Count(min:, max:)` for `minFiles()`/`maxFiles()` and the tampering `Callback`.
  Run over the collection at save.

Two reasons, both forcing.
Symfony's `File` and `Image` validators need a local readable path, which a stored flysystem key is not, so they could not run at save at all.
And Filament's order orphans files on a failed submit and never re-runs size or MIME rules on a retry.
The signed token is what makes skipping save-time per-file validation safe: a token is proof that *this* field validated *this* file.

The split hangs off `buildValidationConstraints()`, never the public `getValidationConstraints()` — which is `applyValidationMessages(buildValidationConstraints())` and whose parent hook already emits the required constraint.
Overriding the getter would render `RequiredValue` twice and skip the message layer, which is why no shipped field overrides the getter and several override the hook.
`getUploadedFileConstraints()` returns through `applyValidationMessages()` too, so a field's own message overrides reach an upload refusal.

`HasNestedRecursiveValidationConstraints` is composed here, and it lands on the **collection** side of this split: what it emits is an `All`, a non-`File` constraint, so it runs at save over the whole set rather than per file at upload time.
`ARRAY_VALIDATION_RULES` and `isArrayValidationRule()` have nothing left to do.

### The tampering gate reads the record's current value

Filament reads Eloquent's `getOriginal()`.
There is no Doctrine twin worth reaching for, and none is needed: `Schema::getData()` calls `getState()` — and therefore `validate()`, where the gate's `Callback` runs — *before* it writes anything onto the record, so the record's **current** value is its original at gate time.
`getOriginalFilePaths()` has three arms, matching `getRecord(): object|array|null`: an object reads through schemas' `PropertyAccessor::getFromRecord()`, an **array record** is read by key (an array record supplies state and cannot be mapped, so its seed values are its originals), and anything else — no record, no such property, or an uninitialized one raising `AccessException` — authorizes **nothing**.
The gate fails closed exactly as Filament's does for a non-model.

It stays opt-in, with Filament's warning: without it, a stored path in the bag is client-controlled and is passed through to the storage untouched.

### A callback is asked about the path as the storage reads it

Filament hands `allowFilePathUsing` every path the record does not hold, so a check by prefix, `str_starts_with($file, 'shared/')`, admits `shared/../secret.png`, which a storage resolves to `secret.png`.
A check that denies a folder, `! str_starts_with($file, 'private/')`, is passed by `./private/x.png`, `/private/x.png` and `private\x.png` likewise.
Here the callback receives the path Flysystem's `WhitespacePathNormalizer` makes of it, as every operation of a storage does: `secret.png` and `private/x.png`.
A path that leaves the storage, or one with a control character, is refused without asking.
The path is judged so and never refused for its spelling, because the field stores such paths itself: `directory('gallery/')` makes `gallery//a.png`, which only the callback can vouch for in a repeater over an array column.
A callback that allows an absolute path or a URL therefore sees it without its leading or doubled slash.
A path the record already holds stays accepted.

### The tampering gate excludes our own tokens

Filament's predicate in `removeUploadedFile()` is a bare `is_string($file)`, because its temporary entries are objects.
Ours are token **strings**, and a freshly minted token is never among the record's original paths — so the unexcluded gate would refuse the user's own just-uploaded file: the pond would revert the item and the temporary file would leak until the sweep.
Both the mutator and the save-time `Callback` therefore skip `TemporaryUploads::isToken()` entries, which is safe because a token already proves this field validated this file.

### The three exposed mutators return what the seam can serialize

`removeUploadedFile()`, `deleteUploadedFile()` and `reorderUploadedFiles()` are `#[Exposed]`.
Our seam puts a method's result straight into a browser-event payload, so `deleteUploadedFile()` returns `void` where Filament returns `static` — a component object has no business travelling there.
`removeUploadedFile()` keeps its `string|TemporaryUploadedFile|null`, because the value object is `JsonSerializable` and serializes to its token.

### The payload is rendered, not fetched, so `getUploadedFiles()` is not browser-callable

Filament exposes it as a `#[Renderless]` Livewire method the JS awaits.
Our seam answers through a browser event and cannot return a value to an awaiting call, so the payload is rendered into the markup on every render and read back off the `uploadedFiles` Stimulus value — the same stance the [select](select.md) takes for its options: the server render is the truth.
`getUploadedFiles()` is public PHP and nothing more.

### Visibility defers to the storage, and a private file never falls through to a public URL

Filament infers `public`/`private` from the Laravel disk *name* (`'public'`), which has no flysystem referent.
Ours: `getVisibility(): ?string` returns the custom value or `null`; a write passes `visibility` only when it is set, so the storage's own configured default applies otherwise, and `setVisibility()` runs after the store only for a custom value (catching `UnableToSetVisibility`, since not every adapter has the notion).
`getCustomVisibility()` has nothing left to distinguish and is skipped.

The URL arm reads `getVisibility() ?? $storage->visibility($path)`, with an unreadable visibility read as **private**, and the private arm returns `null` rather than falling through to `publicUrl()` — otherwise a storage that cannot mint a temporary URL would hand the browser a public link to a file the user marked private.
Both `temporaryUrl()` and `publicUrl()` are guarded by `method_exists()`, since neither is on `FilesystemOperator`, and by their `UnableToGenerate*` exceptions.
Every URL leaves through [`sanitize_url()`](../support/helpers.md).
Those mechanics live in [`FilesystemRegistry::getFileUrl()`](../support/filesystem-registry.md#getfileurl-mints-the-browser-facing-url), which tables' [`ImageColumn`](../tables/image-column.md) calls as well, and `getUploadedFileUrl()` is a one-line delegate to it.

No serving route ships, which is a recorded gap: a private file on a local storage gets no URL at all — no thumbnail, no open, no download — until the storage is given a `temporary_url_generator`.

### `disk()` names a flysystem storage, and there is no `public`→`local` swap

`disk('public.storage')` names a storage service directly, through support's [`FilesystemRegistry`](../support/filesystem-registry.md); an unnamed disk falls back to `sylament.default_filesystem_disk`.
Filament's extra arm — a `default_filesystem_disk` of `'public'` with a `visibility('private')` field silently becoming the `'local'` disk — is Laravel-only and is not ported.
The storage is memoized per resolved **name** rather than per instance, since `disk()` may name a closure.

### The client-side size ceiling is the minimum of the field's and PHP's

`getMaxUploadSize()` — declared on the base, since it is the PHP ceiling and nothing FilePond-specific — is `(int) min(UploadedFile::getMaxFilesize(), PHP_INT_MAX)`, the narrowing being what keeps the `int` return type true at level max: the static is `int|float` and returns a float past `PHP_INT_MAX`.
The template's `maxFileSize` value is the minimum of that and `maxSize() * 1024`, in **bytes**, where Filament passes `"{maxSize}KB"` and nothing else.
The reason is that exceeding `post_max_size` empties `$_POST`, at which point the live request fails with a JSON parse error and an error overlay rather than a field message — so the browser has to refuse the file first.

`minSize()` keeps Filament's `"{n}KB"` string, which is FilePond's own unit spelling.

### `imageEditorEmptyFillColor` takes no array

Filament's property is `string | array | Closure | null` while the setter that writes it takes `string | Closure | null` and the getter that reads it returns `?string` — the array arm is reachable by no public member and would reach the browser as a JSON array the controller has no branch for.
Ours is `string|Closure|null` throughout, so the type says what the surface does.

### The circle cropper refuses an accept list without PNG at render

`hasCircleCropper()` throws an `InvalidArgumentException` when the cropper is on and `acceptedFileTypes()` is filled with a list admitting neither `image/png` nor `image/*`.
The editor's output is always a PNG, so such a field would let the picker through and then refuse every *edited* file client-side, on a message about the wrong type — the plugin validates the re-added file, whose type is `image/png` whatever the original was.
Filament has no such guard and fails the same silent way; a getter that throws is how the rest of this family already reports a misconfiguration (`shouldAutomaticallyOpenImageEditorForAspectRatio()` carries three of Filament's own), so the failure surfaces on the first render instead.
An empty or absent accept list admits everything and passes.

### `getImageEditorActions()` carries methods and params, not Alpine

Filament's entries are `label` / `iconHtml` / `alpineClickHandler`, the last a string of Alpine source (`editor.setDragMode('move')`) the markup drops into an `x-on:click`.
Ours are `label` / `icon` / `alias` / `method` / `params`: the partial binds each button through `stimulus_action(controller, action.method, 'click', action.params)`, so the same thirteen actions in the same three groups (`zoom`, `move`, `transform`) reach the controller as a method name plus a param map.
The vocabulary is fixed — `editorSetDragMode {mode}`, `editorZoom {ratio}`, `editorZoomTo {ratio}`, `editorMove {x, y}`, `editorRotate {degrees}`, `editorFlip {axis}` — and a consumer overriding the getter extends the toolbar within it, which is what the Alpine strings amount to.
`icon` is an icon name for the nine heroicons and a `Twig\Markup` for the four SVGs Filament ships as files of its own (`arrows-move`, `crop`, `flip-horizontal`, `flip-vertical`), inlined here as private constants because no bundle registers an icon set with ux-icons; `sy_generate_icon_html()` renders the `Markup` arm raw.

`getImageEditorAspectRatioOptionsForJs()` carries two deltas of its own.
It normalizes each ratio before calculating it, so `16/9` and `1.5` are accepted where Filament's — which calculates straight off the raw `x:y` string — drops them; the label keeps Filament's `str_replace('/', ':', …)` form, computed from the raw value.
And a numeric-only entry such as `'2'` becomes an **integer** array key at runtime, in this port and in Filament alike, which the declared `array<string, float|string>` does not say; it renders identically, so the docblock keeps Filament's shape rather than widening to `array-key`.

### The editor is a `<dialog>` island, not an overlay

Filament renders the editor as a `role="dialog"` div pinned with `fixed inset-0 z-50`, focus-trapped by `x-trap.noscroll`, closed by an Escape handler and backed by a decorative overlay div.
Ours is a native `<dialog>` the controller opens with `showModal()`, and every one of those four pieces is the platform's instead: the top layer replaces the z-index (and cannot be clipped by a transformed or overflow-hidden ancestor, which a `position: fixed` div can), the browser's own focus trap and inert background replace `x-trap`, the `cancel` event replaces the Escape handler, and `::backdrop` replaces the overlay div — which had no click handler in Filament either.
That is the mechanism support's [`Modal`](../support/modal.md) already runs on; the editor does not use `Modal` itself, because its client-side open path is a window event matched by id, its width presets and header/footer slots do not fit a full-viewport image-left/panel-right layout, and Filament likewise keeps the editor outside its own modal component — the editor is field chrome, not a modal.

The **island** is the second half of the divergence and it is forced by the morph: Cropper injects its `.cropper-container` DOM beside the `<img>`, and outside a `data-live-ignore` subtree UX Live's `beforeNodeMorphed` inserts the server's node *after* a client-added one rather than replacing it, duplicating the whole editor on every render.
Two costs, both recorded rather than fixed.
The dialog's static chrome is first-render only, so a closure-valued `imageEditorAspectRatioOptions()` cannot react to a sibling field's state — exactly as in Filament — and `disabled()` flipping on through a live update leaves the dialog in the DOM, because a live-ignored node is never removed; the controller's `disabled` gate is what refuses to open it (flipping off adds the dialog, since added nodes are not blocked).
And there is no body-scroll lock: support's modal has none either, so `noscroll`'s half of `x-trap` is the one piece of Filament's overlay with no replacement here.

Opening is ordered against the platform rather than against a timer.
The dialog is `showModal()`ed first and Cropper constructed on the image it contains, and `replace()` runs one `requestAnimationFrame` after the image is read — by which point the dialog has been laid out and the image container has a size to measure.
Filament reaches that point with a 200 ms `setTimeout` instead, which the port does not need: the crop box binds to real dimensions on the first open.

### The controller carries no mime database

`mimeTypeMap()` ships as the extension→MIME override it is, and it is the only thing standing in for the `mime` database Filament's controller imports.
One case degrades: a file the browser reports no type for, whose extension is not in the map, is handed to `fileValidateTypeDetectType` with nothing to go on.
The server-side `File(mimeTypes:)` constraint still refuses it, so the failure mode is a server-side refusal rather than a client-side one.

### The three maps are `(object)`-cast so an empty one serializes as `{}`

`getExtraTemplateData()` returns `uploadedFiles`, `stateMap` and `mimeTypeMap` cast to `stdClass`.
`StimulusAttributes::getFormattedValue()` JSON-encodes a non-scalar value, and PHP cannot tell an empty map from an empty list — so a bare `[]` would hand the controller's `Object` value an array.
That is not a cosmetic mismatch: Stimulus's `object` reader **throws** on an array, and the first read sits inside `#detectType`, whose synchronous throw the type plugin's promise chain turns into a refusal — so an uncast empty `mimeTypeMap()` would make every file on an `acceptedFileTypes()` field "of invalid type" client-side.
There is no in-repo precedent (`Select`'s option map is never empty-and-object), so this is a deliberate new one; the render test pins all three as `{}`.

The `transformImages` value is a plain boolean; no fourth map exists — the aspect-ratio options render as buttons.

The same encoding rule runs one level down on the `Array` side, which is why `getAcceptedFileTypes()` returns `array_values()` on both arms: a *keyed* iterable or array encodes as `{}`-shaped JSON, and Stimulus's `array` reader throws on it exactly as its `object` reader throws on a list.

`getExtraTemplateData()` must not use `filter_var()` anywhere in the `maxFileSize` expression: with no filter it returns a **string**, which `min()` would then compare as a string and Stimulus would emit into a `Number` value.

### An application's hook runs beside the field's own hydration and dehydration rather than replacing it

Filament registers `hydrateFiles()` and the store pass in `setUp()` as the field's own `afterStateHydrated()` and `beforeStateDehydrated()` closures, so an application's call to either setter, or to `formatStateUsing()`, which fills the same slot, assigns over them: a replaced hydration hook keeps a path the storage lacks, and a replaced dehydration hook hands the temporary upload token to the save as if it were a stored path, which then resolves to nothing once the sweep removes the temporary file.
The port registers nothing in the slots and overrides `callAfterStateHydrated()` and `callBeforeStateDehydrated()` instead, the way Filament's `TextInput::mutateStateForValidation()` carries its own work around the slot, so the slots belong to the application.
On hydration the application's closure runs first and `hydrateFiles()` after it, so a `formatStateUsing()` result is filtered like a record's value.
On dehydration `saveUploadedFiles()` runs first and writes the stored paths into the validated state, as Filament's `shouldUpdateValidatedStateAfter: true` does, and the application's closure then reads stored paths rather than tokens.
An application's `beforeStateDehydrated(null)` leaves the store pass running, where Filament's switches it off.

### Two Filament defects in the store pass are not ported

1. `saveUploadedFiles()` reads the raw `$this->isReorderable` property rather than calling `isReorderable()`, so a `reorderable(fn () => false)` closure is truthy as an object and the reorder hook fires regardless.
   Ours calls the getter.
2. The same method's `array_filter` drops every falsy stored path, so a legitimate path of `'0'` disappears.
   Ours drops only a `null` or blank return.

A third shape has no equivalent rather than being a defect: when `saveUploadedFileUsing` is nulled out, Filament deletes the temporary file and leaves the `TemporaryUploadedFile` **object** in state, which is then written to the record.
Ours deletes the file and drops the entry, since a token whose bytes have just been deleted is a dangling handle.

### A generator that names nothing throws

`getUploadedFileNameForStorage()` throws a `LogicException` when `getUploadedFileNameForStorageUsing()` was nulled out or returned a blank name, where Filament would carry the null into `storeAs()`.
Fail fast: a file about to be written needs a name, and the alternative is a file stored at the directory root under an empty name.

### The `Arrayable` arm of `acceptedFileTypes()` becomes `iterable`

Filament accepts `array|Arrayable|Closure` and unwraps the `Arrayable`.
There is no Symfony twin for that interface, so the signature is `iterable|Closure` and `getAcceptedFileTypes()` converts a `Traversable` with `iterator_to_array()`.
Every array call site is unchanged.

### The three services arrive by `#[Required]` setter, not by facade

Filament reaches `Storage::`, `Validator::` and Livewire's temporary-upload configuration through facades.
Ours takes `TemporaryUploads`, `FilesystemRegistry` and `ValidatorInterface` through `#[Required]` setters, which the container calls because every component is a registered, non-shared service.
A field built with `new` therefore cannot upload: the first two getters throw a `LogicException` naming the field and saying so, while `getValidator()` falls back to `Validation::createValidator()`, a dependency-free validator that keeps `getUploadedFileConstraints()` usable outside a container.

### The filename map's path needs no `nullable` entry

Filament's `dehydrateValidationRules()` adds `['nullable']` for the sibling filename path so Laravel's validator does not treat the key as absent-and-required.
Our runner validates only the paths a component **declares**, so an undeclared key is already unvalidated and the override has nothing to add.

### The upload action is closed by construction, so there is nothing to restrict

Filament's `RestrictsFileUploadsToSchemaComponents` exists because Livewire opens every property path to an upload.
Our [`uploadSchemaComponentFile()`](../schemas/interacts-with-schemas.md) resolves the component through `getSchemaComponent()`, checks it against the `AcceptsUploadedFiles` contract, and shape-checks the file key before it becomes a state key — there is no open path to restrict.

### Deprecated Filament members are not ported

Each of these members is tagged `@deprecated` upstream, and each notice names its replacement, which ships here.
On `BaseFileUpload`: `enableDownload()` → `downloadable()`, `enableOpen()` → `openable()`, `enableReordering()` → `reorderable()`, `disablePreview()` → `previewable()`, `moveFile()` → `moveFiles()` and `storeFile()` → `storeFiles()`.
On `FileUpload`: `idleLabel()` → `placeholder()`, `imageCropAspectRatio()` → `imageAspectRatio()` plus `automaticallyCropImagesToAspectRatio()`, `imageResizeMode()` → `automaticallyResizeImagesMode()`, `imageResizeTargetHeight()` → `automaticallyResizeImagesToHeight()`, `imageResizeTargetWidth()` → `automaticallyResizeImagesToWidth()`, `imageResizeUpscale()` → `automaticallyUpscaleImagesWhenResizing()`, `orientImageFromExif()` → `orientImagesFromExif()` and `imageEditorAspectRatios()` → `imageEditorAspectRatioOptions()`.
Their getters follow the same mapping, down to `getImageEditorAspectRatiosForJs()` → `getImageEditorAspectRatioOptionsForJs()`.
A migrating call breaks loudly as a missing method, and the fix is the spelling the notice names, per [the toolkit-wide rule](../renames.md#a-deprecated-filament-member-is-not-ported).

### The user-facing text is catalogue messages

Every text the field renders is a key of `sylament-forms` under `components.file_upload.*`, Filament's key paths and English: the two item action labels (`actions.download.label`, `actions.open.label`), and under `editor.*` the dialog's label, its field labels and units, the aspect-ratio group's title, each ratio button's `Set aspect ratio to {ratio}` title, the footer's actions, the toolbar labels, which serve as both `aria-label` and `title`, and the two SVG messages.
The SVG confirmation carries a real newline where Filament's single-quoted PHP leaves a literal backslash-n that renders as two characters.
The free-ratio option's label is an array key of `getImageEditorAspectRatioOptionsForJs()`, translated when the map is built, so each use of it, the button text, the title and the label param the controller matches the selected ratio on, is the same translated string.

The texts below have no Filament key and take port-added ones.
`components.file_upload.max_files_message` is an ICU plural over `count` that names the field's label as `label`, a `Markup` one read as its text (tags stripped, entities decoded), where Filament formats Laravel's core `validation.max.array`.
`components.file_upload.errors.{upload,remove,load,reorder}` are the controller's refusal texts, and `errors.type_undetected` carries a `__NAME__` token the controller replaces with the file's name.
The template hands all of them to the controller as Stimulus values, and the controller keeps no English default.
`The submitted file path is not authorized.` is an id in `validators.en.yaml`, which Filament's `validation.tampered_file_path` words differently.

`MAX_FILES_WARNING` is FilePond's own warning body, compared and never shown, and the `Expects  or` patch rewrites FilePond's own English error text.
FilePond's built-in interface text stays English, since no FilePond locale is configured.

### The edited file's extension follows its type

Filament renames only the SVG arm of the editor's output (`svg` → `png`) and otherwise keeps the source extension, so a circle-cropped `photo.jpg` comes back as `photo-v1.jpg` carrying PNG bytes.
The lie survives the whole pipeline: [`TemporaryUploads::store()`](../../../packages/forms/src/Uploads/TemporaryUploads.php) derives the on-disk extension from the **client** name while the sidecar records the **sniffed** type, and `getUploadedFileNameForStorage()` keeps the client extension in both arms — so parity would hold a `.jpg` in the temporary store, save a `.jpg` (or `photo-v1.jpg` under `preserveFilenames()`) and report `image/png` for it.
Livewire's store has the same shape, so Filament ships that mismatch too.

We rename at the origin instead, and after the encoder rather than before it.
The name follows the type the blob actually carries: `versionedName()` keeps the source extension when that extension already denotes the blob's type and writes the canonical one otherwise — `png`, `jpg` or `webp`, the only three a canvas encodes.
So a circle-cropped `photo.jpg` comes back as `photo-v1.png`, and the arm Filament's rule cannot reach is covered with it: `toBlob()` silently falls back to PNG for any type the engine cannot encode — `image/gif`, `image/bmp`, `image/tiff`, WebP where it is unsupported, or the empty type a stored item's `fetch()` may hand back — so keying the rename to the *requested* type would name PNG bytes `photo-v1.gif`, the same lie one source further along.
One expression, the server untouched, and the storage-side naming semantics intact.

A name carrying no dot at all is handled rather than mangled on the way through: `versionedName()` reads a missing dot as an empty extension and appends the one the blob earns, so `photo` cropped to PNG becomes `photo-v1.png`.
Filament's `slice(0, lastIndexOf('.'))` on `-1` drops the last character and its `split('.').pop()` returns the whole name, so the same file comes back as `phot-v1.photo`.

Everything else in `saveEditor()` ports verbatim, including three things worth not "fixing".
The circle mask is an ellipse inscribed in the crop box, so a non-square crop yields an oval rather than a circle — Filament's.
`toBlob()` is called with no quality argument, so a JPEG source re-encodes at the canvas default.
And the version bump matches `-v(\d+)` **unanchored**, so `report-v2-final.png` bumps the first match and becomes `report-v3-final.png` instead of gaining a `-v1` at the end — Filament's quirk, kept for parity.
The transform plugin's own rename-on-type-change (its `ExtensionMap`) is never reached, because `imageTransformOutputMimeType` is never set.

### The editor reads the dimension-fixed SVG, not the original

`#fixImageDimensions()` exists to give Cropper something to measure: an SVG sized only by its `viewBox` has an intrinsic ratio and no intrinsic size, so the function rewrites the markup with `width`/`height` in `pt` taken from the viewBox and hands the rewritten copy on.
Filament then reads the **original** into the `FileReader` that feeds the editor (`file-upload.js`'s editor callback), so the copy reaches only `editingFile`, the file the save is named and typed after — the rewrite never touches what the user sees.
Cropper is left measuring the browser's fallback for a ratio-only replaced element: 300×150 shrunk to the ratio.
Ours reads the fixed copy instead, so a viewBox-only SVG opens at its viewBox size and the crop box is dragged over the dimensions the saved file will have.
The function itself ports verbatim, its `pt` unit and its three-spelling `viewBox` probe included.

### The FilePond base stylesheet is redistributed scoped by the build

Filament imports `filepond/dist/filepond.min.css` and the image-preview plugin's CSS through a JS entry, so its compiled `dist/index.css` carries bare top-level `.filepond--*` selectors and three global `@keyframes` (`spin`, `shake`, `fall`) — only a cascade layer scopes them.
Sylament's stylesheet is page-wide in a host application, so shipping that verbatim would style a host app's own `filepond--*` markup and — worse — steal `@keyframes spin`, which support's loading indicator declares.
[The third-party-library rule](../../internals/styling.md#why-is-a-third-party-library-styled-under-a-sylament-class) forbids it, and FilePond exposes no class-prefix option (its `className` only adds a class to the root), so the base sheet is **regenerated** instead of imported.

`packages/support/assets/scripts/scope-vendor-css.mjs` runs in support's `build:css` chain — between `scope-preflight.mjs` and Tailwind — and writes `packages/forms/assets/src/styles/filepond.generated.css` from FilePond's base sheet and its image-preview and image-edit plugins' sheets, which forms' [`index.css`](../../../packages/forms/assets/src/styles/index.css) imports **first** so our skin, in the same layer, wins on order.
About the script:

- It resolves its sources through a `createRequire` rooted at **forms'** `package.json`, because `hoistPattern: []` keeps `filepond` in forms' workspace while `postcss` lives in support's — and pnpm builds forms *after* support, so a forms-side generator would not exist when support's Tailwind runs.
- Every rule takes the **descendant** variant only (`:where(.sy-fo-file-upload) .filepond--root`), not preflight's self+descendant pair: FilePond builds inside the wrapper we render, so the wrapper is always an ancestor and the self variant would double the output for nothing.
- The `@keyframes` (prefixed and unprefixed) are renamed `sy-fo-file-upload-*`, and the shorthand `animation:` / `-webkit-animation:` declarations that reference them are rewritten to match.
  Rules *inside* a `@keyframes` are left alone — a percentage selector is not an element selector, and scoping one produces invalid CSS the browser drops silently.
- The file is committed beside the stylesheets that import it, because a custom theme compiles forms' source from an install that has no `node_modules` to regenerate it from, and it carries a generated-file banner plus one MIT notice per source package, composed by the script's own `licenseBanner()` from each installed package's `package.json` and license file.
  CI's byte-stable build gate rebuilds it with support's committed `dist/styles/index.css` and fails on any difference.

The selector walker is a shared `scope-css.mjs` that `scope-preflight.mjs` uses too; preflight's two adaptations (map the `html, :host` rule onto the scope root with its `font-*` declarations dropped, drop `body`) are options to it rather than a second copy.

Cropper.js's stylesheet is the second generated vendor sheet: `scope-vendor-css.mjs` rewrites `cropperjs/dist/cropper.css` as forms' committed `cropper.generated.css`, every rule scoped under `.sy-fo-file-upload-editor` — the dialog's class rather than the field's, since Cropper's DOM only ever lives inside it.

### `.filepond--label-action` takes the link color policy, not vendor's hardcoded shade

`.filepond--label-action` — FilePond's "Browse" link — is `text-(--sy-text) hover:opacity-80 dark:text-(--sy-dark-text)` where vendor hardcodes `text-primary-700 hover:text-primary-600 …`; the link color policy sits on the pond container and supplies the slots, per [the color policies](../../internals/styling.md#why-does-a-policy-pick-the-shade-instead-of-the-stylesheet).

### The download and open action anchors are the port's own

The two action anchors are ours (`sy-fo-file-upload-download-action` / `-open-action` with an inner `-icon` span) rather than vendor's `filepond--download-icon` / `filepond--open-icon`: our JS builds those anchors, so there is no vendor class to select at all — [the third-party-library rule](../../internals/styling.md#why-is-a-third-party-library-styled-under-a-sylament-class)'s second branch has nothing to reach here.
Their mask-image payloads are copied verbatim from vendor (`file-upload.css`'s `.filepond--download-icon` and `.filepond--open-icon`), which is why the download glyph is a Feather arrow and the open glyph a Heroicons external-link rather than a matched pair; both are MIT and the layout/mask split onto two elements is the port's own, so the anchor carries the box and the span carries the mask.

### The drop label keeps one `!important`, the opacity FilePond writes inline

Filament's skin forces the drop label's height, padding, colors and opacity, and its label's padding, with Tailwind's `!` modifier, and the port keeps only `opacity-100!` on `.filepond--drop-label`, the one property FilePond's JavaScript writes inline during its fade, which no selector or layer can beat.
The label's padding, the drop label's height and padding, and both colors win without it: FilePond's own rules on them are of lower specificity or come earlier in the same layer.
The disabled field's label, which FilePond dims through `.filepond--root[data-disabled] .filepond--drop-label label`, gets an `opacity-100` rule under the field's own class instead, which wins by that class: FilePond's selector sits inside `:where()`, so the port's rule outranks it by one class.
The kept modifier is the exception `frontend/css.md` allows, and [stability.md](../../internals/stability.md#layers-and-the-importants-that-stay) lists it.

### The dark backdrop arm sits in an `@variant dark` block

The editor dialog's `::backdrop` takes its light shade inline (`bg-gray-950/50`) and its dark one from an `@variant dark` block one nesting level up, rather than from a `dark:` prefix beside it.
Written inline, the dark variant compiles to a `:where()` compound sitting next to the pseudo-element, and the optimizer Tailwind runs over the compiled sheet mangles that pairing into `::backdrop:where()` — a selector that matches nothing, with no error anywhere.
Hoisting the arm one level up keeps the two rules apart through the build, and support's committed `dist/styles/index.css` carries both (50 % light, 75 % under `.dark`).
It is the only `@variant dark` block in the forms tree, and it is there for the build rather than for the design.
