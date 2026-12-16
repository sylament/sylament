---
paths:
  - "/docs/public/navigation.yaml"
  - "/apps/website/src/Page/Navigation.php"
  - "/apps/website/src/Page/NavigationGroup.php"
  - "/apps/website/src/Page/NavigationReader.php"
  - "/apps/website/src/Output/SidebarWriter.php"
  - "/apps/website/src/Output/LlmsWriter.php"
description: How the public docs' navigation list orders the sidebar and llms.txt, and what it accepts.
---
# Public docs navigation rules

- **List every page in `docs/public/navigation.yaml` by its path without `.md`, in a group's `pages`, in the `pages` of a subgroup listed among them (one level deep, pages only) or, before the first group only, as an entry of its own;** the list orders the sidebar and `llms.txt`, the sidebar labels a group's `<package>/index` page Overview and every other page by its title, and starts every group and subgroup collapsed but the one holding the current page, and the compile fails on a page it lacks, on a listed page that has no file, on a page listed twice, on a group without pages, on two groups with one label (a subgroup may share one with a group elsewhere), on `index`, the docs home, inside a group, and on an ungrouped page listed after a group, which `llms.txt` and the sidebar would place differently, each error naming the line of its entry (line 1 for a page the list lacks).
- **Order the groups Getting started (Installation, Quickstart, Coming from Filament), Panels, Live Components, Forms, Tables, Schemas, Actions, Notifications, Support (its shared pages: Utility injection, Enums, Text, Global settings, then a Twig components subgroup, a page per `<twig:SylamentSupport:*>` tag from most used to least), Styling, Customization (`customization/<mechanism>.md`, a page per mechanism across packages), and a package's group as its overview, the page of the object its other pages configure (Table), its concept pages from most to least used (Validation), a subgroup per component kind that has a page beside its features page (Fields: Field features, the fields from most used to least, then a page that groups them and the custom-component page), then its testing page,** because a developer reads the sidebar from the top down, a flat group buries its concept pages under some twenty components, and a subgroup of one page adds a click for nothing.

Background: `docs/internals/website.md`, "Why the order is a list".
