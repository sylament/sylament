---
paths:
  - "/docs/public/actions/**"
  - "/docs/public/live-components/actions.md"
description: Which actions page each action name lives on, the shape of a prebuilt action's page, and where an action group previews.
---
# Actions docs rules

These lines bind the homes of `public-docs-homes.md` and the page types of `public-docs-page-types.md` to the actions pages.

- **Give a name every action has (`Action` declares or composes it) a `###` under the `## Common features` of Action features (`actions/actions.md`), and a hook several prebuilt actions share (`using()`, `mutateRecordDataUsing()`) a `##` there whose opening names the actions that have it,** because a developer of any action looks for it in one place, and the hook's closure names and return rule per action then sit side by side.
- **Give a name that acts on an action's modal (the confirmation, the heading, the form and its hooks such as `fillForm()` and `mutateDataUsing()`, the wizard, the footer and nested actions, the modal's look) a section on Modals (`actions/modals.md`), and a name of the selected records (`BulkAction`, `$records`, `accessSelectedRecords()`, the report methods) a section on Bulk actions (`actions/bulk-actions.md`),** because each acts on one thing an action opens or reads, and its examples need that thing.
- **Leave an action's `color()`, `icon()`, `iconSize()` and `iconPosition()` on Colors and Icons, and name them linked on Action features,** because support's traits give them to several kinds, which the homes rule homes on their concept's page.
- **Give each prebuilt action a page `actions/<class-in-kebab-case>.md`, a bulk variant (`DeleteBulkAction`) included, and no `##` but for a name of its own or a behavior a preview of its own shows,** because it extends `BulkAction`, not its single action, and a section with no example of its own breaks the one-example rule.
- **Open a prebuilt action's page with its defaults as prose in the order the user meets them (the trigger, the modal, the result), then a paragraph that creates it, says where it goes and gives its default name, then the example, then its behavior in paragraphs (what its default step does, then what it needs and how it fails), and end the opening, before its first `##`, on Action features linked,** because the pages then compare line by line, and a test names the action by its default name.
- **Name on a prebuilt action's page each shared hook it composes beside the step it changes (`mutateRecordDataUsing()` beside the fill, `mutateDataUsing()` and `using()` beside the write), linked to its section, and leave the hook's closure names and return rule to its home,** because a second explanation drifts.
- **Show an action group in a schema example (`Actions::make([ActionGroup::make([...])])`), never in a table row,** because no example kind returns a group, and a table clips a row group's dropdown.
- **Declare an example's Live Component that uses `HasActions` without `final`,** because PHPStan analyses the trait in the context of the class, and a final host without `InteractsWithTable` makes the trait's table branch unreachable, so the rest of each method reads as `mixed`.
- **Home the host's names (`InteractsWithActions`, `HasActions`, the `<name>Action()` method, `sy_render_action()`, `<twig:SylamentActions:Modals />`, the `getDefaultAction*()` hooks) on Rendering actions in a Live Component (`live-components/actions.md`),** because a Live Component of your own is where a developer writes them, and a panel page links there.

Background: `docs/internals/website.md`, "Why a kind's shared names have one page".
