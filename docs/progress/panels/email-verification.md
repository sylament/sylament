---
description: 'Email verification: the contract a user class implements so a panel can ask for a verified address.'
ports: []
owns:
  - packages/panels/src/Models/Contracts/MustVerifyEmail.php
---
# Email verification (panels)

A panel that asks its users to verify their email address reads the answer off the user, through one contract the user class implements.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Models\Contracts\MustVerifyEmail`](../../../packages/panels/src/Models/Contracts/MustVerifyEmail.php) | Laravel's `Illuminate\Contracts\Auth\MustVerifyEmail` | done | — | [diverges](#the-contract-changes-the-user-and-saves-nothing) |
| _rest not audited yet_ | — | — | — | — |

## Divergences

### The contract changes the user and saves nothing

Laravel's `markEmailAsVerified()` writes the row and answers whether it did, and its `sendEmailVerificationNotification()` makes the user send its own email.
Here `markEmailAsVerified()` and `markEmailAsUnverified()` change the object and return nothing, because a Doctrine entity holds no entity manager: the panel saves the change.
The contract has no method that sends an email, because an entity reaches no mailer.
