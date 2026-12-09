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

- **List every page in `docs/public/navigation.yaml` by its path without `.md`, in a group's `pages` or, before the first group only, as an entry of its own;** the list orders the sidebar and `llms.txt`, the sidebar labels a group's `<package>/index` page Overview and every other page by its title, and the compile fails on a page it lacks, on a listed page that has no file, and on an ungrouped page listed after a group, which `llms.txt` and the sidebar would place differently.
- **Order the groups Getting started (Installation, Quickstart, Coming from Filament), Panels, Forms, Tables, Schemas, Actions, Notifications, Styling, and a package's group as its overview, its features page (Field features), its components from most used to least, its concept pages (Validation), then its testing page,** because a developer reads the sidebar from the top down, and a page placed wherever its author thought of it breaks the order the other pages keep.

Background: `docs/internals/website.md`, "Why the order is a list".
