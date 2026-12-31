---
title: File upload
description: A field for uploading files and images to a storage, with limits, image resizing and editing.
component: Sylament\Forms\Components\FileUpload
---

`FileUpload` is a form field for uploading one or more files, and the forms package (`sylament/forms`) provides it.

Create one with `FileUpload::make()` and the name of its state.
The browser uploads each file as soon as the user adds it, and your server holds it until the form is saved.
Saving the form moves each file onto the field's storage.
Your code receives the path of the stored file as a string, or a list of paths with `multiple()`.
A field with no file gives `null`, or an empty list with `multiple()`.
The example shows a field named `attachment` with a drop area where the user adds a file.

<Example name="forms/file-upload/simple" no-preview />

## Choosing the disk

`disk()` names the storage that holds the uploaded files, and `directory()` the folder inside it, which is the storage's root when you set none.
The example stores cover images in the `post-covers` folder of the `public.storage` storage.

<Example name="forms/file-upload/disk" no-preview />

[`league/flysystem-bundle`](https://github.com/thephpleague/flysystem-bundle) defines the storages: each entry under `flysystem.storages` is a service tagged `flysystem.storage` with a `storage` attribute.
The field looks its storage up by that name.

```yaml
# config/packages/flysystem.yaml
flysystem:
    storages:
        public.storage:
            local:
                directory: '%kernel.project_dir%/public/uploads'
            visibility: public
            directory_visibility: public
            public_url: /uploads
```

`sylament.default_filesystem_disk` names the storage every field uses when it calls no `disk()`.
A field with neither throws a `LogicException` that names the key, the first time it needs a storage.

```yaml
# config/packages/sylament.yaml
sylament:
    default_filesystem_disk: public.storage
```

## Uploading multiple files

`multiple()` lets the user add several files to one field, and your code receives a list of their stored paths.
The example shows an attachments field that holds several files.

<Example name="forms/file-upload/multiple" no-preview />

| Method | What it does |
| --- | --- |
| `appendFiles()` | Puts a file the user adds after the files already in the field, where it goes before them otherwise. |
| `maxParallelUploads()` | Limits how many files the browser uploads at the same time. |

## Accepting file types

`acceptedFileTypes()` takes the MIME types the field accepts, and a wildcard such as `image/*` stands for a family of types.
The browser refuses a file of another type.
Your server checks the type it reads from the file's own bytes before it holds the upload.
`image()` is the shortcut for `acceptedFileTypes(['image/*'])`.
The example accepts a contract as a PDF or a ZIP archive.

<Example name="forms/file-upload/accepted-types" no-preview />

| Method | What it does |
| --- | --- |
| `mimeTypeMap()` | Maps a file extension to the MIME type the browser checks against `acceptedFileTypes()`, in place of the type it detects. |

## Limiting the file size

`maxSize()` and `minSize()` set the largest and the smallest size of one file, in kilobytes.
The browser refuses a file outside the limits, and your server checks them again before it holds the upload.
The browser's limit is never larger than the size PHP accepts for an upload.
`minSize()` builds the `MinFileSize` constraint, the key under which `validationMessages()` changes its message, as [Validation](validation.md#changing-the-messages) explains.
The example accepts a contract of 10 to 2048 kilobytes.

<Example name="forms/file-upload/size" no-preview />

## Limiting the number of files

`maxFiles()` and `minFiles()` set the largest and the smallest number of files the field holds.
The browser stops the user at the maximum with a message that names the field's label.
Your server checks both counts when the form is saved.
The example takes one to three attachments.
Saved without a file, the form shows Symfony's message for too few items: "This collection should contain 1 element or more."

<Example name="forms/file-upload/file-count" no-preview />

## Validating the image aspect ratio

`imageAspectRatio()` takes the ratio an image must have, written as `'16:9'`, and your server refuses an image with another ratio when it is uploaded.
A file that is no image fails the same check.
A list of ratios accepts an image that matches any of them.
The example accepts a banner of 16:9 or 4:3.

<Example name="forms/file-upload/aspect-ratio" no-preview />

## Resizing images automatically

`automaticallyCropImagesToAspectRatio()` crops an image in the browser to the first ratio of `imageAspectRatio()` before it is uploaded.
`automaticallyResizeImagesToWidth()` and `automaticallyResizeImagesToHeight()` set the size in pixels the browser scales the image to.
`automaticallyResizeImagesMode()` sets how it fits that size: `'cover'` fills it, `'contain'` fits the image inside it, and `'force'` stretches the image to it.
The example crops a banner to 16:9 and scales it to 1280 by 720 pixels.

<Example name="forms/file-upload/resize" no-preview />

| Method | What it does |
| --- | --- |
| `automaticallyUpscaleImagesWhenResizing()` | Sets whether the browser enlarges an image smaller than the target size, which it does by default. |
| `orientImagesFromExif()` | Sets whether the browser turns an image upright by its EXIF orientation, which it does by default. |

## Uploading an avatar

`avatar()` turns the field into a round image picker.
It accepts images only, crops them to a square, scales them to 500 by 500 pixels without enlarging them, and draws a circular preview.

`alignment()` places the avatar within the field's width: `Alignment::Start` and `Alignment::Left` at the start, `Alignment::Center` in the middle, `Alignment::End` and `Alignment::Right` at the end.
`alignStart()`, `alignLeft()`, `alignCenter()`, `alignEnd()` and `alignRight()` set the same cases.
The example centers an avatar.

<Example name="forms/file-upload/avatar" no-preview />

| Method | What it does |
| --- | --- |
| `alignJustify()` | Sets `Alignment::Justify`, which draws the avatar as it is drawn without an alignment. |
| `alignBetween()` | Sets `Alignment::Between`, which draws the avatar as it is drawn without an alignment. |

## Editing images

`imageEditor()` adds an edit button to each image in the field.
The button opens a dialog where the user crops, moves, zooms, rotates and flips the image.
Saving replaces the original with the edited image.
The edited image is uploaded as a new file whose name gains a `-v1` suffix and the extension of its saved type.

`imageEditorAspectRatioOptions()` adds a button for each ratio in its list, and a `null` entry adds a "Free" button for a crop box of any ratio.
The buttons show only when the list and the cropping ratio of `automaticallyCropImagesToAspectRatio()` hold at least two ratios.
The example offers free, 16:9, 4:3 and 1:1 crops.

<Example name="forms/file-upload/image-editor" no-preview />

`circleCropper()` makes the crop box of the image editor a circle.
The edited image is always a PNG, so `acceptedFileTypes()` must admit `image/png` or `image/*`, and the field throws an `InvalidArgumentException` when it renders otherwise.
The example crops an avatar with a circle in the image editor.

<Example name="forms/file-upload/circle-cropper" no-preview />

`automaticallyOpenImageEditorForAspectRatio()` opens the editor when the user picks an image that does not match `imageAspectRatio()`, instead of adding the image to the field.
The editor then shows only its save and cancel buttons, unless `imageEditor()` is on too.
It needs one ratio in `imageAspectRatio()` and no `multiple()`, and the field throws an `InvalidArgumentException` otherwise.
The example opens the editor for a banner that is not 16:9.

<Example name="forms/file-upload/auto-open-editor" no-preview />

| Method | What it does |
| --- | --- |
| `imageEditorMode()` | Sets Cropper.js's view mode, 1, 2 or 3, which restricts how far the crop box and the image can move. |
| `imageEditorViewportWidth()` | Fixes the crop box's proportions together with `imageEditorViewportHeight()`, unless a resize size or a crop ratio sets them. |
| `imageEditorViewportHeight()` | Fixes the crop box's proportions together with `imageEditorViewportWidth()`, unless a resize size or a crop ratio sets them. |
| `imageEditorEmptyFillColor()` | Sets the color that fills the part of the edited image the original does not cover. |
| `editableSvgs()` | Sets whether the user can edit an SVG image, which they can by default. |
| `confirmSvgEditing()` | Asks the user to confirm before the editor opens an SVG image. |

## Opening and downloading files

`openable()` adds an icon link labeled "Open in new tab" to each stored file, and `downloadable()` one labeled "Download".
Both go to the file's own URL, which depends on the file's visibility.
The example shows both links on a contract field.

<Example name="forms/file-upload/open-download" no-preview />

`getDownloadableFileUrlUsing()` returns the URL of the download link, and `getOpenableFileUrlUsing()` does the same for the open link and receives the same names.
The example sends the download link to a route of your application.

<Example name="forms/file-upload/download-url" no-preview />

<UtilityInjection set="field" extras="FileUpload::getDownloadableFileUrlUsing" />

## Setting the visibility

`visibility()` takes `'public'` or `'private'`, and the field gives each file it stores that visibility.
Without it, a stored file keeps the storage's own default visibility.

A public file is shown through the storage's public URL.
A private file is shown through a temporary URL that expires after `sylament.temporary_file_url_expiry_minutes` minutes, which is 30 by default.
The user sees no preview and no link for a private file on a storage that cannot mint a temporary URL.
The example stores contracts as private files.

<Example name="forms/file-upload/visibility" no-preview />

## Naming the stored files

The field stores each file under a random name with the extension of the file the user added.

`preserveFilenames()` stores it under the name the user's file had instead.
The example stores each contract under the name the user's file had.

<Example name="forms/file-upload/preserve-filenames" no-preview />

> [!WARNING]
> A name chosen by the user can be a `.php` file, which a web server executes on a storage it serves.
> `acceptedFileTypes()` checks the type of the file's bytes, never its extension.
> Turn on `preserveFilenames()` only for trusted users or a storage that serves files as plain bytes.

`storeFileNamesIn()` takes the state path of another field or property that receives the original file names.
With `multiple()`, the names are keyed by the stored path.
The example keeps the original names of several attachments in `attachment_names`, which your code receives beside the paths.

<Example name="forms/file-upload/original-names" no-preview />

`getUploadedFileNameForStorageUsing()` returns the name the field stores a file under.
The example names each file `invoice-` followed by a unique id and the original extension.

<Example name="forms/file-upload/stored-name" no-preview />

<UtilityInjection set="field" extras="FileUpload::getUploadedFileNameForStorageUsing" />

## Deleting and reordering files

`deletable()` lets the user remove a file, which it does by default, and `deletable(false)` hides the remove button.
Removing a file takes its path out of the state, and the stored file stays on its disk unless `deleteUploadedFileUsing()` deletes it.
A file that is still a temporary upload is deleted by the field itself.
The closure runs as soon as the user removes the file, before the form is saved.
A record the user then leaves unsaved still holds the deleted file's path.

`reorderable()` lets the user drag the files into a new order, and your code receives the paths in that order.
The example lets the user reorder a gallery and deletes a removed file from its disk.

<Example name="forms/file-upload/deletable" no-preview />

<UtilityInjection set="field" extras="FileUpload::deleteUploadedFileUsing" />

| Method | What it does |
| --- | --- |
| `reorderUploadedFilesUsing()` | Takes the stored paths in the order the user arranged them as the form is saved, and returns them in the order to keep. |

## Changing the panel layout

`panelLayout()` sets how the field draws its files: `'compact'` by default, `'integrated'`, `'circle'`, `'compact circle'` or `'grid'`.
The example shows a gallery as a grid of images.

<Example name="forms/file-upload/panel-layout" no-preview />

| Method | What it does |
| --- | --- |
| `panelAspectRatio()` | Sets the ratio of the whole drop area. |
| `itemPanelAspectRatio()` | Sets the ratio of each file's panel, which is 1 in the `'grid'` layout until you set one. |
| `imagePreviewHeight()` | Sets the height of an image preview in pixels. |
| `previewable()` | Sets whether the field previews images, which it does by default. |
| `loadingIndicatorPosition()` | Places the loading indicator, `'right'` by default. |
| `removeUploadedFileButtonPosition()` | Places the remove button, `'left'` by default. |
| `uploadButtonPosition()` | Places the upload button, `'right'` by default. |
| `uploadProgressIndicatorPosition()` | Places the upload progress indicator, `'right'` by default. |

## Pasting files

`pasteable()` lets the user paste a file from the clipboard into the field, and it is on by default.
The example turns pasting off for a contract field.

<Example name="forms/file-upload/pasteable" no-preview />

## Preventing file path tampering

`preventFilePathTampering()` makes your server accept only the stored paths the record already holds, and the uploads the field itself holds.
The form fails validation when the browser sends another path.
With no record bound to the form, the field accepts no stored path.
The example turns the check on for a contract field.

<Example name="forms/file-upload/prevent-tampering" no-preview />

> [!WARNING]
> Without `preventFilePathTampering()`, a stored path in the state comes from the browser, and your code receives it as sent.
> Turn it on for a field bound to a record.

`allowFilePathUsing:` takes a closure that returns `true` for a path the record does not hold but the field must accept.
The example also accepts the files of a `shared/` folder.
The closure receives the path as the storage reads it: `shared/../a.pdf` arrives as `a.pdf`, and `/shared/a.pdf` as `shared/a.pdf`.
A path that leaves the storage is refused without asking.

<Example name="forms/file-upload/allow-path" no-preview />

<UtilityInjection set="field" extras="FileUpload::preventFilePathTampering" />

## Storing the files yourself

`saveUploadedFileUsing()` replaces the field's own store step.
The closure receives each upload as a `TemporaryUploadedFile`, stores it, and returns the stored path, or `null` to leave the file out of the state.
`directory()`, `visibility()`, the stored-name methods and `moveFiles()` act in that step, so your closure does what they did.
The field deletes the temporary file once the closure returns a path.

A `TemporaryUploadedFile` gives the original name with `getClientOriginalName()` and `getClientOriginalExtension()`.
`getMimeType()` gives the type read from the bytes, `getSize()` the size, `readStream()` the bytes, and `delete()` removes the temporary file.
The example writes each receipt to the field's disk under a random name.

<Example name="forms/file-upload/save-files" no-preview />

<UtilityInjection set="field" extras="FileUpload::saveUploadedFileUsing" />

| Method | What it does |
| --- | --- |
| `storeFiles()` | Passes `false` to skip the field's store step: your code receives each upload as a `TemporaryUploadedFile` on the temporary storage, which you store yourself. |
| `getUploadedFileUsing()` | Returns the name, size, type and URL the field shows for a stored path, or `null` to show nothing for it. |
| `fetchFileInformation()` | Passes `false` to stop the field from asking the storage for each stored file's size and type, and from checking that it exists. |

## Configuring temporary uploads

The field holds each upload on a temporary storage between the browser's upload and the form's save.
The field's state keeps a signed token that stands for the file.
`sylament_forms.temporary_file_upload` configures that storage.

```yaml
# config/packages/sylament_forms.yaml
sylament_forms:
    temporary_file_upload:
        disk: temporary.storage
        directory: sylament-tmp
        cleanup: true
```

`disk` names the storage, and `null` means `sylament.default_filesystem_disk`.
`directory` is the folder on it, `sylament-tmp` by default, and it cannot be the storage's root.
`cleanup` is on by default: every successful upload then deletes the temporary files older than 24 hours.

Do not serve the temporary directory to the public, because anyone who can read it can read an upload no form has saved yet.
The upload and the save are separate requests, so servers behind a load balancer need one temporary storage that all of them share.

| Method | What it does |
| --- | --- |
| `moveFiles()` | Moves a temporary file onto the field's disk instead of copying it, when both use the same storage. |
