---
title: Image column
description: Show a value as one or more images, sized, circular, stacked, limited or read from a storage.
---

`ImageColumn` is a table column of the tables package (`sylament/tables`) that shows the value of each row as one or more images.

Create one with `ImageColumn::make()` and the name of a value that holds an image, and list it in the table's `columns()`, as [Table](table.md) explains.

A value that is an absolute URL or a `data:` URI is the image itself, and any other string is a path on a storage.
A value that is a list draws one image for each item.
A cell with no value draws no image, unless you set a default image.

The example lists the title of each post and the avatar of its author, which `author.avatarUrl` reads.
Katherine Johnson has no avatar, so her posts show an empty cell.

<Example name="tables/image-column/simple" record="Post" />

The preview binds the table to the posts of the blog.

[Column features](columns.md) explains the names every column has, such as `sortable()` and `searchable()`, and those several columns share, such as `wrap()` and `separator()`.

## Sizing the images

`imageSize()` sets the width and the height of each image to one value, and `imageHeight()` and `imageWidth()` set each on its own.
A number is a size in pixels, and a string is any CSS length, such as `'3rem'`.
Without them, an image is 2.5 rem high, or 2 rem once the column is stacked, and its width follows the proportions of the image.
An image whose proportions differ from the size you set is cropped around its center to fill it.
The example draws each avatar 48 pixels wide and high.

<Example name="tables/image-column/size" record="Post" />

The example draws each avatar 64 pixels wide and 32 high, so the user sees a strip cut from the middle of the avatar.

<Example name="tables/image-column/height-width" record="Post" />

## Making the images circular

`circular()` crops each image to a circle, and its width becomes its height unless you set `imageWidth()`.
`square()` gives each image a width equal to its height, so the image is cropped to a square.
The example draws each avatar as a circle.

<Example name="tables/image-column/circular" record="Post" />

## Setting a default image

`defaultImageUrl()` takes the URL of the image that a cell draws when it has no value.
A value that is a path whose file does not exist on the disk draws it too.
An empty cell with a default image never shows the text of `placeholder()`, which [Column features](columns.md#showing-a-placeholder-in-an-empty-cell) explains.
A URL with a scheme other than `http`, `https` or `data` draws no image.
The example draws a gray square in place of the avatar that Katherine Johnson lacks.

<Example name="tables/image-column/default-image" record="Post" />

## Stacking the images

`stacked()` makes the images of a list overlap one another.
`overlap()` sets how far they overlap, in steps from 1 to 8, and 2 when you set none.
`ring()` draws a ring around each image to separate it from the next, and takes a width from 0 to 8 in pixels, where 0 draws no ring.
The ring is white, or dark gray in the dark theme.
`overlap()` and `ring()` apply once the column is stacked.
The example stacks the member images of two teams, listed with `records()`, which [Records](records.md#listing-records-from-outside-doctrine) explains.

<Example name="tables/image-column/stacked" />

The example overlaps the images by four steps and draws a ring 2 pixels wide around each.

<Example name="tables/image-column/stacked-overlap-ring" />

## Limiting the number of images

`limit()` draws only the first images of a list, 3 when you pass no number.
`limitedRemainingText()` adds the count of the hidden images after them in gray text, such as `+1`.
The example shows at most three images for each team, and `+1` after the Editorial team's, which has four.

<Example name="tables/image-column/limit" />

The `size` argument of `limitedRemainingText()` sets the size of the count's text, and `limitedRemainingTextSize()` sets it on its own.
It takes a case of `TextSize`: `ExtraSmall`, `Small`, `Medium` or `Large`, and the count is `Small` when you set none.
The example shows the count in large text.

<Example name="tables/image-column/limit-size" />

`limitedRemainingTextTooltip()` sets the tooltip of the count.

<Example name="tables/image-column/limit-tooltip" />

## Reading images from a disk

A value that is a path, such as `covers/forms.png`, is read from a storage, through the URL the storage gives it.
`disk()` names the storage, as [File upload](../forms/file-upload.md#choosing-the-disk) explains.
That section also explains the `flysystem.storages` that define the storages and the `sylament.default_filesystem_disk` key that names the one used when you set none.
A column with neither throws a `LogicException` that names the key, the first time it reads a path.
A path whose file does not exist draws an image with no source when you set no default image.
The example reads the images from the `public.storage` storage.

<Example name="tables/image-column/disk" no-preview />

| Method | What it does |
| --- | --- |
| `visibility()` | Shows every image through the storage's public URL with `'public'`, or a temporary URL with `'private'`, as [File upload](../forms/file-upload.md#setting-the-visibility) explains, instead of reading each file's visibility |
| `checkFileExistence()` | Skips the storage call that checks each file exists when you pass `false`, and a missing file then draws a broken image |

## Setting the alt text

`alt()` sets the alternative text of each image, which a screen reader reads.
Without it, each image has an empty alternative text, which tells a screen reader to skip the image.
A message made by `t()` is translated.
The example gives every avatar the alternative text "Avatar of the author".

<Example name="tables/image-column/alt" no-preview />

`alt()` also takes a closure, which receives one value of the cell as `$state`, or `null` for the default image of an empty cell.
The example names the author in the alternative text of each avatar, and describes the default image of an author who has none.

<Example name="tables/image-column/alt-closure" no-preview />

<UtilityInjection set="column" extras="ImageColumn::alt" />

| Method | What it does |
| --- | --- |
| `extraImgAttributes()` | Adds HTML attributes, such as `loading`, to every image, and `merge: true` keeps the attributes of an earlier call |
