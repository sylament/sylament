---
title: Nested resources
description: "Nest a resource under a parent resource: list it on the parent, link its pages, name the parent's association and read the parent record."
---

A nested resource is a resource whose pages open under a record of another resource, its parent, and the panels package (`sylament/panels`) provides it.
A section of a post is the usual case: the post's page lists its sections, and each section's pages open under that post.
`$parentResource` names the parent resource on the nested resource's class, and `getParentResource()` returns it.
Set the property for a parent that never changes, and override the method to compute the parent in code.

Register both resources on the panel, as [Resources](resources.md#adding-the-resource-to-a-panel) explains.
A panel that registers the nested resource without its parent fails to load its routes, with an error that names both resources and the panel.

Every page of the nested resource opens under a record of the parent, so its URL names that record.
[Getting the URL of a nested resource's page](#getting-the-url-of-a-nested-resources-page) explains it.

The nested resource's records resolve only through the parent record in the URL, so a URL that names a section of another post answers 404.

A record made on the nested resource's create page joins the parent record in the same flush.

The breadcrumbs of each page start with the parent's list and the parent record, then the nested resource's label.
The label links to the page that `getIndexUrl()` returns, and is plain text when the parent record's crumb already links there.

A nested resource has no sidebar entry, even when `shouldRegisterNavigation()` returns `true`, as [Navigation](navigation.md#hiding-an-entry) explains.
It has no global search result until you override `getGlobalSearchResultUrl()`, as [Global search](global-search.md#linking-a-result-to-a-page) explains.
The example nests the sections of a post under `PostResource`, the resource that `make:sylament-resource` writes on [Resources](resources.md), with a create page and an edit page.

<Example name="panels/nested-resources/post-section-resource" no-preview />

## Listing the nested records on the parent

A nested resource normally registers no `index` page, because its parent lists its records.
The parent registers a related-records page in its `getPages()` under the association's name in kebab case, `'sections'` for `$sections`.
[Resources](resources.md#registering-the-resources-pages) explains `getPages()`.
`ManageRelatedRecords` is the class of that page, and [Relation managers](relation-managers.md#listing-related-records-on-a-page-of-their-own) explains it.
Its `$relatedResource` names the nested resource, as [Relation managers](relation-managers.md#using-the-resource-of-the-related-records) explains.
The page then takes its table and form from the nested resource, and its Edit action opens the nested edit page.

`getIndexUrl()` of the nested resource returns the URL of that page, which the breadcrumbs, the Cancel buttons and the redirect after a delete use.
[Resources](resources.md#getting-the-url-of-a-resources-page) explains `getIndexUrl()`.
Without a page under that key it returns the URL of the parent's `view` page, else its `edit` page, else its `index` page.
The example lists the sections of a post on the post resource's `sections` page.
The page shows Installing Symfony, Creating a controller and Rendering a template, each linking to its nested edit page.

<Example name="panels/nested-resources/listing" page="sections" />

The preview frames the page of the first post.
Its links open the nested pages in the frame, where a save shows its result until the next request.

## Getting the URL of a nested resource's page

Each page of a nested resource sits under the path of its parent.
The path holds the parent's slug, a placeholder for the parent record and the nested resource's own slug.
In a panel at `/admin`, the edit page of a section is `/admin/posts/{post}/post-sections/{record}/edit`.
For a one-to-many association, the placeholder is named after the field the association is mapped by, `post` for `Post::$sections`.
A placeholder named `record`, or named as an ancestor's already is, fails with a `LogicException` when the routes load.

The route name of each page is the parent's route name, the association's name in kebab case and the page's key, as in `sylament.admin.resources.posts.sections.edit`.
[Panel](panel.md#linking-to-the-panels-routes) explains the route names of a resource's pages, and a nested resource's own slug is not part of them.
Each name starts with the parent's route name, so the parent's sidebar entry is active on every page of its sections.

`getUrl()` of the nested resource takes each ancestor under its placeholder's name and the record under `record`, each a record or its key.
The example returns the edit URL of a section of a post, in a service of your application.

<Example name="panels/nested-resources/section-url" no-preview />

`shouldGuessMissingParameters: true` reads each ancestor off the record you pass, through the association that points back at it.
It is `false` on `getUrl()` and `true` on a page's `getResourceUrl()`, which [Resources](resources.md#adding-a-page-of-your-own-to-the-resource) explains.
A many-to-many parent cannot be guessed, so pass it under its placeholder's name.
The example passes the section alone, and `$section->getPost()` gives the post.

<Example name="panels/nested-resources/section-url-guessed" no-preview />

## Naming the parent relationship

A nested resource reads the parent's association from Doctrine's [Association Mapping](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/association-mapping.html).
It takes the single to-many association of the parent's record class that targets its own record class.
When the parent maps none or several to that class, the resource cannot choose, and the routes fail to load with a `LogicException`.
Its message names the resource, the parent's record class and `relationship()`.

`getParentResourceRegistration()` returns the `ParentResourceRegistration` of the nested resource, which holds the two resources and the association's name.
Override it, and call `relationship()` on the registration that `parent::getParentResourceRegistration()` returns, to name the association.
The example names the `sections` association of the post.

<Example name="panels/nested-resources/relationship" no-preview />

| Method | What it does |
| --- | --- |
| `asParent()` | Returns a registration of the parent resource for the nested resource class it takes, which you return from `getParentResourceRegistration()` |

## Reading the parent record

`getParentRecord()` returns the record a page hangs directly under, and `null` on a page of a resource that names no parent.
Every page of a resource has it: the record pages, the related-records page and a page of your own.
The page resolves its ancestors once per request, root first, each through its own resource and within the record it hangs under.
A key that names a record of another ancestor answers 404 at its own step.
`getParentRecordTitle()` returns the parent's record title, or its title-case record label when its resource sets no [`$recordTitleAttribute`](resources.md#titling-a-record).
It throws a `LogicException` on a page whose resource names no parent.

`getSubheading()` returns the line under a page's heading, as [Pages](pages.md#titling-the-page) explains.
The example tells the title and the status of the post under the heading of the nested edit page.
The line reads "Getting started with Symfony is published."

<Example name="panels/nested-resources/parent-record" page="edit" />

The preview frames the edit page of the first section, where a save shows its result until the next request.

| Method | What it does |
| --- | --- |
| `attachRecordToParent()` | Called on the nested resource, attaches a record to a parent record in memory by writing the owning side. The create pages call it before they flush, and so can your own [`handleRecordCreation()`](create-record.md#handling-the-record-creation) for a record it builds |

| Property | What it does |
| --- | --- |
| `$parentRecords` | Holds the keys of the ancestors, by route parameter and root first. A page that resolves its record in `mount()` must take it as an argument after the record. Spread it into the parameters of a URL you build by hand |

## Checking the parents

Every page of a nested resource checks the records it hangs under, on its load and on each live request.
From the nearest ancestor up, it asks the parent resource's `canAccess()` and then the record ladder on the parent record, as [Authorization](authorization.md#gating-the-pages-of-a-record) explains.
A user who may not open a post therefore meets a refusal on each page of the post's sections.
The post's own edit page asks `update` alone, so a voter that answers only `view` leaves that page to the default, which allows it.
A voter that allows the section changes nothing.
The checks run after the parent records resolve, so a section that belongs to another post still answers 404, and before the page's own `canAccess()`.
A related-records page and a relation manager under a nested page ask the same questions.
The crumb of an ancestor links its view page, else its edit page, only when the user may open it.
The example is a voter that lets a user view and update only the posts they wrote.
The sections of another user's post, and its edit page, then answer 403.

<Example name="panels/nested-resources/parent-voter" no-preview />
