# Application architecture

[Back to the portfolio README](README.md)

Laravel owns routing and persistence. Inertia lets controllers choose a React page and supply its data in the same request. The [application entry point](resources/js/app.tsx) applies the admin layout to administration pages, the site and settings layouts to account pages, the authentication layout to `auth/` and the site layout to public pages.

A photo-book edit illustrates how the parts fit together.

1. The [admin routes](routes/admin.php) bind the URL slug to a `PhotoBook`. The [Vite configuration](vite.config.ts) generates Wayfinder links and form helpers from Laravel routes, so React can refer to named operations.
2. The [controller](app/Http/Controllers/Admin/PhotoBookController.php) receives actions through dependency injection. It supplies the book and a page of image choices as separate Inertia props, allowing searches to refresh the choices independently.
3. [Form requests](app/Http/Requests/Admin/PhotoBooks) validate the submission. The [update action](app/Actions/PhotoBooks/UpdatePhotoBookAction.php) coordinates the transaction and delegates slug resolution to a shared action. A readonly [selection object](app/Data/PhotoBookImageSelection.php) carries the resulting IDs.
4. [Laravel resources](app/Http/Resources) shape data for each screen. For example, the library extends the smaller image selector payload with status and caption. React’s [shared pagination component](resources/js/components/image-pagination.tsx) uses generic TypeScript types for these variants.

The application uses different representations for different tasks. [BlogPostData](app/Data/BlogPostData.php) carries validated values and an immutable publication time into a write action. Public controllers such as [PhotoBookController](app/Http/Controllers/PhotoBookController.php) query and map their own display data. The [shared props middleware](app/Http/Middleware/HandleInertiaRequests.php) supplies account and site information across pages.

```text
app/
  Actions/               Feature-specific reads and writes
  Data/                  Typed values passed between operations
  Events/ and Jobs/      Status notifications and queued conversions
  Http/                  Controllers, middleware, form requests and resources
  Models/                Eloquent relationships, casts and media definitions
  Rules/ and Support/    Markdown checks, image rewriting and slug generation
database/migrations/     Schema, indexes and relationship constraints
resources/js/
  pages/ and layouts/    Public, administration and account screens
  components/            Forms, image selectors, navigation and UI controls
  hooks/ and lib/        Stateful interactions and reusable logic
  types/                 Shared TypeScript definitions
routes/                  Public, admin, settings and broadcast channel definitions
tests/                   Pest suites and Node tests
```

## Technology stack

The versions below identify the main release lines. See [composer.json](composer.json) and [package.json](package.json) for constraints and the [Composer](composer.lock) and [npm](package-lock.json) lock files for exact versions.

| Area | Technologies and responsibilities |
| --- | --- |
| Backend | PHP `^8.5` and Laravel `^13.34` handle HTTP requests, validation, persistence and queues. Fortify 1 provides authentication endpoints. Inertia 3 connects Laravel responses to React pages. |
| Frontend | React 19 and TypeScript 5 implement the interface. Vite 8 builds assets and runs Wayfinder to generate typed routes. Tailwind CSS 4 and Radix UI provide styling and interface primitives. MDXEditor 4 edits Markdown. |
| Data persistence | Eloquent maps photographs, books, posts, menu items and users to relational tables. SQLite is the local default. Sessions, cache entries and queued jobs also use the database by default. |
| Media and publishing | Spatie Media Library 11 manages attachments and conversions. PHP EXIF reads camera metadata and GD produces WebP files. League CommonMark 2 parses Markdown for validation and rendering. |
| Real-time communication | Laravel Reverb 1 serves WebSockets. Echo 2 and its React integration subscribe to private image updates via the Pusher protocol. |
| Testing | Pest 5 runs PHP and browser suites. Playwright drives Chromium. Node’s built-in test runner exercises menu ordering. |
| Code quality | Pint, PHPStan 2 with Larastan 3, ESLint 9, Prettier 3 and the TypeScript compiler check formatting, conventions and types. |
| Automation | GitHub Actions builds and checks the application. Dependabot proposes updates for Composer, npm and workflow dependencies. |

## Photograph processing

The [photo library guide](PHOTOGRAPHS.md) follows a JPEG through replacement, queued conversion and delivery. It explains how the application protects the original and decides which previews visitors can see.

## Keeping a cover inside its collection

An editor can select photos across searches while another user deletes one. The [request](app/Http/Requests/Admin/PhotoBooks/PhotoBookRequest.php) checks for distinct, active images and requires any cover to belong to the selection. [ValidatePhotoBookImagesAction](app/Actions/PhotoBooks/ValidatePhotoBookImagesAction.php) rechecks membership and resolves slugs in ID order inside the write transaction.

The book and its many-to-many links change together. The [listing action](app/Actions/PhotoBooks/GetPhotoBooksAction.php) uses an existence query to suppress an invalid cover and counts members without loading every photograph. [Action tests](tests/Feature/PhotoBookActionsTest.php) verify that invalid selections leave existing books intact. [Browser tests](tests/Browser/PortfolioTest.php) preserve off-page selections.

## Reordering a menu while other people edit it

The [React hook](resources/js/hooks/use-menu-reordering.ts) previews moves and shows the pending order during a save. The [reorder action](app/Actions/NavigationAdmin/ReorderMenuItemsAction.php) requires consecutive positions starting at one. It checks the complete set of siblings for the same menu, location and parent inside a transaction.

A missing sibling or mixed group invalidates the request. The interface clears the pending order and reports the error. This detects changes in membership, though two edits to the order of an unchanged group can still overwrite one another. See the [request tests](tests/Feature/NavigationReorderingTest.php), [rollback test](tests/Unit/Actions/NavigationAdmin/NavigationActionsTest.php) and [browser scenarios](tests/Browser/NavigationTest.php).

## Standalone pages

Pages and blog posts have separate tables, controllers, form requests and write actions. They share the [editor fields](resources/js/components/content-fields.tsx), publication time conversion and Markdown renderer. Only posts require a summary. Pages store UTC publication times. A null time means draft, a future time schedules publication and a time at or before the current instant makes the page public. Soft deletion hides a page and retains its slug.

The named `pages.show` fallback in [web routes](routes/web.php) accepts a single slug such as `/licensing`. Generate links with `$page->publicUrl()` or Wayfinder's `show.url(slug)` from `@/routes/pages`. [PageSlugs](app/Support/PageSlugs.php) reserves registered route prefixes, matching parameterised routes, public directories and system paths. Check existing page slugs before deploying new route prefixes. A conflicting route takes precedence and the page remains editable.

In Navigation, select a page to follow its ID across slug changes. Page selection requires page read access. The public menu resolves active links on each request and hides unavailable pages and their children. Manual paths stay literal. No scheduled task or cache refresh is needed for content changes.

Before upgrading, check for dormant grants at bits 10–11. Migrate, rebuild frontend assets, refresh any route cache and run `php artisan app:build-admin-menu --no-interaction`. Existing `C3FF` administrators need an explicit Pages grant. Use the [administrator provisioning procedure](ACCESS-CONTROL.md#administrator-provisioning) to refresh a designated administrator to `CFFF`. Back up page content before rolling back.

## Rendering Markdown from an editor

The [save request](app/Http/Requests/Admin/BlogPosts/SaveBlogPostRequest.php) applies [SafeMarkdown](app/Rules/SafeMarkdown.php) to the title, summary and body. It checks decoded text, parsed HTML nodes, link references and image destinations. It rejects unsafe schemes, protocol-relative URLs and selected script patterns. These conservative checks can also reject literal code examples.

The [shared page and blog renderer](app/Support/MarkdownRenderer.php) independently strips raw HTML and disables unsafe links during rendering. This matters because the [Markdown body component](resources/js/components/markdown-body.tsx) inserts the resulting HTML directly. A [CommonMark extension](app/Support/MarkdownImageExtension.php) resolves library references in batches and prefers the small public WebP. [Write tests](tests/Feature/BlogPostManagementTest.php) and [public rendering tests](tests/Feature/PublicBlogPostTest.php) exercise both boundaries.
