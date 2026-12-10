---
title: Live component
description: Mount another Live Component in place inside a schema, with the props you pass and a key that keeps its state.
---

`LiveComponent` is a schema component of the schemas package (`sylament/schemas`) that mounts another Live Component in place inside a schema.
The component it mounts is an ordinary component of [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html), with its own template, state and actions.
A schema renders inside a Live Component, its host, as [Rendering a schema in a Live Component](../live-components/schemas.md#declaring-the-components-schemas) explains.
An embed, a `LiveComponent` in that schema, mounts a second one inside it.

Create one with `LiveComponent::make()` and the component to mount: the class of a component marked `#[AsLiveComponent]`, or the name it is registered under.
Call `key()` as well, because an embed without a key throws a `LogicException` when it renders.
The example embeds a `PostLikes` component under the key `post-likes`.
The user sees the template of `PostLikes` where the embed sits, and each of its live actions is a request to `PostLikes` alone.

<Example name="schemas/live-component/simple" no-preview />

[Component features](components.md) explains the names every schema component has, such as `hidden()` and `visible()`.

## Passing data to the component

`make()` takes the data to mount the component with as its second argument, and `data()` sets it later and replaces what `make()` took.

Each key names a prop of the child, which a `mount()` argument of that name takes, otherwise a public property of that name.
A key the child declares neither way becomes an HTML attribute on its root element.

The child receives only the keys you pass, so pass the schema's record, or the part the child needs, as a key.
The example passes the id of the schema's post as `postId`, a `LiveProp` of `PostComments`, so the child renders for that post.

<Example name="schemas/live-component/data" no-preview />

<UtilityInjection set="layout" />

## Keying the component

`key()` names an embed.
The `id` of the child is built from the key and the id of the host.

Each embed you declare in one schema needs a key of its own.
Two embeds with one key in one schema share an id.
So do `a.b` and `a-b`, since Sylament replaces each character of the key but letters, digits, `_`, `~`, `=` and `-` with a hyphen.

The host re-renders after each request of its own, such as a live field changing.
It recognizes the child by its id and leaves a child it already holds as it is, so the state the user gave it stays.
A key that differs from the one of the previous render names a new child, which the host mounts anew.

A prop declared with `#[LiveProp(updateFromParent: true)]` follows the host.
When the value that `data()` gives it changes, the child renders again with the new value.

The example embeds `AuthorPosts` once per author, each under its own key.
A search the user types into one child stays there when the host re-renders, and the other child keeps its own.

<Example name="schemas/live-component/keying" no-preview />
