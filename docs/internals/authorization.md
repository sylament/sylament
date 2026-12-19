# Authorization

Where the reasoning behind a resource's and a page's access answers lives, across the packages that give them.
Support holds the answer's shape (`AccessDecisions`, `AllowedByDefault`, the denial), actions and tables ask it of their own records, and panels asks it of resources, pages, managers, navigation and search.
Each entry below stays in the trail file that owns the code, and this page only says which question it answers.

## Why an ability no voter answers is allowed, and how that is read

A resource that has no voter for an ability keeps working, as one without a policy does.
How the code tells an abstention from an answer, which decisions it leaves as Symfony gave them, and what the profiler's security panel shows for a default allowance are in [An abstention is read off the votes of a decision Symfony's manager filled](../progress/support/deny-response.md#an-abstention-is-read-off-the-votes-of-a-decision-symfonys-manager-filled) and [A default allowance holds Symfony's decision untouched](../progress/support/deny-response.md#a-default-allowance-holds-symfonys-decision-untouched).
The switches that change the default, and why strict mode throws for each question, are in [Strict authorization throws for each question no voter answers](../progress/panels/resource.md#strict-authorization-throws-for-each-question-no-voter-answers).

## Why every refusal has one shape

A page, a resource page and a manager refuse with an `AccessDeniedHttpException` that wraps security-core's `AccessDeniedException`, so the firewall answers a guest and a signed-in user as it answers any other refusal, and no voter's reason reaches a response with debug off.
The reasoning, with what debug shows, is in [A refusal wraps security-core's `AccessDeniedException` and carries no voter's reason](../progress/support/deny-response.md#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason).

## Why a record others hang under is checked first

A nested page, a manage-related page and a manager ask the record they hang under before their own gate, because the resource's `viewAny` carries the class and no voter can refuse one record through it.
The ladder and its table are in [The record ladder asks `view` and `update` on the record others hang under](../progress/panels/resource.md#the-record-ladder-asks-view-and-update-on-the-record-others-hang-under).

## Why a page's gate is an instance method

Navigation, the sub-navigation band and the manager tabs ask a page's or a manager's gate on an instance nothing mounted, so the gate reads the services of its constructor.
The reasoning is in [A page's and a relation manager's gate is an instance method, asked on an unmounted instance from the panel's locators](../progress/panels/page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators).

## Why a client's write to a writable prop reaches its setter before the check

The snapshot hydrates a subclass's own props before the access check, as Livewire's does, and a client's update to a writable prop reaches its setter or `hydrateWith:` callback before the check too, so such a hook stores the value and acts on nothing.
The entry is [A client's write to a manager's own prop reaches its hydrate callback before the access check](../progress/panels/relation-manager.md#a-clients-write-to-a-managers-own-prop-reaches-its-hydrate-callback-before-the-access-check), and a page's props follow it.
