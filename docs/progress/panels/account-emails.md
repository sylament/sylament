---
description: 'The account emails: the four TemplatedEmails, their Twig layout and variants, and the mailer that sends them after the response.'
ports:
  - vendor/filament/filament/src/Auth/Notifications/
owns:
  - packages/panels/src/Auth/AccountEmails.php
  - packages/panels/src/Auth/AccountMailer.php
  - packages/panels/src/Auth/Concerns/CanSendEmailVerification.php
  - packages/panels/src/Auth/Notifications/
  - packages/panels/templates/partials/Email/
---
# Account emails (panels)

The account pages mail a reset link, a verification link, a link that confirms a new address and a notice to the old one.
Each is a `TemplatedEmail` under Filament's class name, sent with `symfony/mailer`, which `sylament/panels` suggests.
The sender is the application's `framework.mailer.headers`, and sending asynchronously is Messenger's routing of `SendEmailMessage`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Auth\Notifications\ResetPassword`](../../../packages/panels/src/Auth/Notifications/ResetPassword.php) | [`ResetPassword`](../../../vendor/filament/filament/src/Auth/Notifications/ResetPassword.php) | done | — | [diverges](#the-emails-are-templatedemails-not-notifications) · [semantics](#each-email-is-written-in-the-locale-of-the-request-that-asked-for-it) |
| [`Auth\Notifications\VerifyEmail`](../../../packages/panels/src/Auth/Notifications/VerifyEmail.php) | [`VerifyEmail`](../../../vendor/filament/filament/src/Auth/Notifications/VerifyEmail.php) | done | — | [diverges](#the-emails-are-templatedemails-not-notifications) |
| [`Auth\Notifications\VerifyEmailChange`](../../../packages/panels/src/Auth/Notifications/VerifyEmailChange.php) | [`VerifyEmailChange`](../../../vendor/filament/filament/src/Auth/Notifications/VerifyEmailChange.php) | done | — | [semantics](#the-change-verification-email-reads-as-the-verification-email) |
| [`Auth\Notifications\NoticeOfEmailChangeRequest`](../../../packages/panels/src/Auth/Notifications/NoticeOfEmailChangeRequest.php) | [`NoticeOfEmailChangeRequest`](../../../vendor/filament/filament/src/Auth/Notifications/NoticeOfEmailChangeRequest.php) | done | — | [diverges](#the-emails-are-templatedemails-not-notifications) |
| The emails' layout and templates, [`partials/Email/`](../../../packages/panels/templates/partials/Email) | Laravel's notification mail view | done | — | [semantics](#an-application-changes-an-email-through-its-template-or-a-messageevent-listener) |
| Sending after the response, [`AccountMailer`](../../../packages/panels/src/Auth/AccountMailer.php) | `ShouldQueue` | done | — | [diverges](#every-account-email-goes-out-after-the-response) |
| [`Concerns\CanSendEmailVerification`](../../../packages/panels/src/Auth/Concerns/CanSendEmailVerification.php): `sendEmailVerificationNotification()` | the method of that name on [`Register`](../../../vendor/filament/filament/src/Auth/Pages/Register.php) and [`EmailVerificationPrompt`](../../../vendor/filament/filament/src/Auth/Pages/EmailVerification/EmailVerificationPrompt.php) | done | — | [semantics](#one-method-sends-every-verification-email) |
| `HasIntendedMailRecipient` | [`HasIntendedMailRecipient`](../../../vendor/filament/filament/src/Auth/Notifications/Concerns/HasIntendedMailRecipient.php) | skipped | — | [diverges](#the-recipient-is-fixed-when-the-email-is-built) |

## Blocks

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `email_brand` | [partials/Email/index.html.twig](../../../packages/panels/templates/partials/Email/index.html.twig) | The header | The panel's brand name, while it has one | no |
| `email_body` | [partials/Email/index.html.twig](../../../packages/panels/templates/partials/Email/index.html.twig) | Above the button | The greeting, and the lines each email adds after it | no |
| `email_action` | [partials/Email/index.html.twig](../../../packages/panels/templates/partials/Email/index.html.twig) | The action | The button and the link as text | no |
| `email_footer` | [partials/Email/index.html.twig](../../../packages/panels/templates/partials/Email/index.html.twig) | Below the button | The sign-off, and the lines an email adds before it | no |

## Semantics

### Each email is written in the locale of the request that asked for it

The subject is translated when the email is built, and the message carries that locale, under which `BodyRenderer` renders the template, also in a Messenger worker or after the response, where the translator is back on the default locale.
The layout states that language and its direction on its `<html>`, as the panel's document does.
A message holds only its context of scalars (the link, the brand name, the new address), so Messenger serializes no entity.

### The change verification email reads as the verification email

`VerifyEmailChange` extends `VerifyEmail` and, as Filament's does, carries Laravel's verification texts and subject; its template extends `VerifyEmail`'s, so an override of that one changes both.

### An application changes an email through its template or a MessageEvent listener

An application overrides `templates/bundles/SylamentPanelsBundle/partials/Email/<Email>.html.twig` for one email, or `index.html.twig` for all four, and a `MessageEvent` listener reaches the message by its class.
The layout styles inline, because mail readers drop stylesheets, and prints the link as text beside the button, so the text part `BodyRenderer` derives from the HTML carries it.
A template that extends the layout or one of the shipped emails names its button through `actionLabel`, set at its top level, which the layout prints on the button and in the line about the link.
The recipient is an address alone, so a stored value in the `Name <address>` form is refused rather than sent to the address inside it.
The reset email states the lifetime `AccountLinks` gives every link.

### One method sends every verification email

The registration page, the prompt and the profile page compose one trait for Filament's `sendEmailVerificationNotification()`, which sends nothing to a user that is no [`MustVerifyEmail`](email-verification.md#the-contract-changes-the-user-and-saves-nothing) or is verified, as Filament's does, nor on a panel without `emailVerification()`, which mounts no route for the link.
The link is signed while the request runs, from the user as it then is, and the email is built after the response.

## Divergences

### The emails are TemplatedEmails, not notifications

Filament's four are queued Laravel notifications built from `MailMessage`s; here each is a Symfony `TemplatedEmail` that an `@internal` builder fills with the recipient, the subject, the locale and the context.
The texts are Laravel's and Filament's under `sylament-panels`; Filament has no key for Laravel's, which take `auth.notifications.reset_password.*`, `auth.notifications.verify_email.*` and `auth.notifications.layout.*`.

### Every account email goes out after the response

Filament queues its notifications; `AccountMailer` holds what builds each email, and any work a page defers, until `kernel.terminate` and runs it in order, under the locale of the request that queued it.
Building the email there too keeps an address that `symfony/mime` refuses, `a..b@example.com` among them, from failing the request after its user was stored.
A failure is logged with the email's class, the exception's class and its message cut where a URL or a signature starts, never the exception itself, and the rest still go out, so a mail server that is down never leaves a registered user on an error page.
The mailer is built only when an email is queued or delivered, because `AccountMailer` itself is built after every response; a missing or invalid `MAILER_DSN` is logged at delivery and fails no request.
Where PHP cannot finish a response early (without `fastcgi_finish_request()`), the visitor waits for the mail server, and routing `SendEmailMessage` through Messenger removes the wait.
`deliver()`, for deferred work, answers whether the mailer took the email, so a page announces a sent email only when it was.
The queue empties when the kernel's services reset.

### The recipient is fixed when the email is built

`HasIntendedMailRecipient` keeps a queued notification from reaching an address the user changed to in the meantime; an email here is addressed when it is built, so nothing is re-routed later.
