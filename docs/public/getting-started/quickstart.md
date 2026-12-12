---
title: Quickstart
description: Build a feedback form on a page of a Sylament panel, from a new Symfony application to a form that validates and sends.
---

Build a feedback form on a page of an admin panel, starting from a new Symfony application.
Your server checks what the user enters, and a notification tells the user when the form is sent.
A panel is an admin area with a sidebar and pages of your own, served under a path such as `/admin`.

## Prerequisites

Building the form requires:

- PHP 8.5+ with the `intl` extension
- [Composer](https://getcomposer.org/)

The form stores nothing, so the application needs no database.

## Installing Sylament

Create a Symfony application with the webapp pack, then add Sylament's panels package and install a panel:

```console
composer create-project symfony/skeleton feedback

cd feedback

composer require webapp

composer require sylament/panels

php bin/console sylament:install --panels
```

`composer require webapp` asks whether to add Docker configuration, and either answer works here.

`sylament:install --panels` asks for the panel's ID and offers `admin`: press Enter to accept it.
It writes the panel provider, the class that configures the panel, as [Installation](installation.md#installing-sylament-with-a-panel) explains.

## Creating the page

A page of a panel is a class that extends `Sylament\Panels\Pages\Page`, and the panel lists every page class in `src/Sylament/Pages/`.
A page is a [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html) of Symfony UX, so `#[AsLiveComponent]` marks the class.
Create `src/Sylament/Pages/Feedback.php`.

`content()` receives the page's schema, the object that holds what the page shows, and returns it with the form's fields.
The email is required and must be a valid address, and the message is required.
`statePath('data')` keeps their values in the `$data` property, which `#[LiveProp(writable: true)]` lets the browser write, and `mount()` fills it once.
`schemas()` names the `content` schema, which a page must do when `content()` holds fields, as [Pages](../panels/pages.md#adding-a-form-to-the-page) explains.

The Send button is an action in the page's header, which `getHeaderActions()` returns.
Its closure calls `getState()`, which checks the constraints and returns the values as an array keyed by field name, for your code to use there.
`successNotificationTitle()` names the notification the action sends once its closure returns.
The example is the whole Feedback page: Email and Message fields, and a Send button whose valid submit shows the notification "Feedback sent".

<Example name="getting-started/quickstart/feedback" />

The preview is only as wide as the docs column, so the panel shows its mobile layout, with its sidebar behind the toggle.
Its sidebar lists the Feedback page alone, where your panel also lists the dashboard.

## Checking the result

Serve the application with PHP's built-in web server:

```console
php -S 127.0.0.1:8765 -t public
```

Open `http://127.0.0.1:8765/admin/feedback`.
The sidebar lists Dashboard and Feedback, and the page shows the two fields.

Click Send with both fields empty, and "This value should not be blank." appears beneath each.

Enter `ada` as the email and click Send again, and the message beneath it reads "This value is not a valid email address."

Fill in both fields with valid values and click Send, and the notification "Feedback sent" appears.

## Next steps

- [Pages](../panels/pages.md): a page's title, header actions, template and URL.
- [Validation](../forms/validation.md): the constraints a field checks, and how to change their messages.
- [Panels](../panels/index.md): resources that list, create and edit the records of your Doctrine entities.
