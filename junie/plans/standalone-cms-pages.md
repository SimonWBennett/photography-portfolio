# Standalone CMS pages implementation plan

Publish standalone Markdown pages at root URLs such as `/copyright`, `/licensing` and `/contact`. Keep posts and pages independent. Share editing, publication-time handling and safe rendering without introducing a base content model or a generic CRUD layer.

## Dependencies

Use existing Laravel 13, Inertia 3, React, Wayfinder, CommonMark, MDXEditor and Pest dependencies. No new packages. Follow .ai/rules and sibling code. Confirm installed versions and run php artisan route:list --no-interaction under Herd PHP 8.5 before coding. PHP CLI was unavailable during planning so installed Composer metadata and local source informed this plan.

## Implementation order and affected files

### 1. Data model

- Add Page, pages migration and PageFactory alongside BlogPost.
- Mirror blog schema excluding summary with unique slug, longText body, nullable UTC published_at, timestamps and soft deletes.
- Keep deleted slugs reserved.
- Use Fillable, HasFactory, SoftDeletes and immutable_datetime.
- Add published scope for non-null published_at <= now() for fallback and navigation.
- No status column or scheduled job.

### 2. Permissions and policies

- Activate PermissionArea::PAGES at existing offset 10, keep SITE_CONFIGURATION inactive and use it for inactive-area rejection tests.
- Add pages to TS ability type and permission labels.
- Existing provider generates pages.read and pages.manage.
- Use PagePolicy delegating viewAny/view to read and create/update/delete to manage.
- Wire policy via can middleware for bound records and controller checks for index/create/store alongside menu metadata gates.
- Keep admin group, active account, verified email, verified 2FA session, access-admin and denial auditing.
- Review dormant grants before deployment.
- No bulk permission rewrite.

### 3. Root routing and reserved slugs

- In routes/web.php register one named pages.show `Route::fallback` to PageController@show constrained on fallbackPlaceholder to blog slug grammar and max length 255.
- Use `route('pages.show', ['fallbackPlaceholder' => $slug], absolute: false)` and generated Wayfinder equivalent.
- No per-page route registration.
- Build a request-scoped reserved slug check from fully registered non-fallback routes including packages, all verbs and literal first segments even on deeper paths, plus public asset directories and environment-specific endpoints.
- For parameterised first segments check compiled path regex against /slug.
- Apply on writes, reads and menu resolution to protect pages shadowed by future routes.
- Never dispatch or query pages during route registration.
- GetPublishedPageAction fetches by slug through published scope or 404.

Keep the slug grammar in one place. Use `[a-z0-9]+(?:-[a-z0-9]+)*` as the route constraint and anchor it in validation. Explicitly reject overlong input before querying. Reserve `admin`, `up`, `build` and `storage` even when optional routes or assets are absent. Exclude the fallback itself from the reserved set. Use the same checks for explicit and title-derived slugs. Return 404 for any unavailable page, including for authenticated editors. A newly introduced route wins even when a page already exists. Keep that page editable in admin so a manager can change its slug.

### 4. Page management backend

- Add SavePageRequest, readonly PageData, GetPagesAction, SavePageAction, DeletePageAction, PageListResource and PageResource.
- Mirror blog default TitleSlug::from on create, preserve omitted slug on edit, ignore bound record for uniqueness, handle unique races as slug errors.
- Reuse SafeMarkdown on title and body with blog limits and whitespace rules.
- Share date formats and UTC parsing in a small publishing helper for both requests, preserving omitted timestamp on edit and explicit null for drafts.
- Ignore system fields.
- Mirror BlogPostController admin JSON/Inertia responses and explicit admin.pages.* index/create/store/show/edit/update/destroy routes with {page:slug}, Pages and Create menu metadata.
- List newest IDs first without bodies, include scheduled flag.
- Detail includes timestamps.
- No summary.

Group actions under `app/Actions/Pages` and the request under `app/Http/Requests/Admin/Pages`. Use typed `handle()` methods and a readonly DTO, with shaped PHPDoc and `@mixin` on admin resources. Follow the blog limits of 255 characters for title and slug and 100,000 for body. Bind `{page:slug}` only on record routes. Return resolved resources for JSON reads and writes, 204 for JSON deletion and an index redirect after Inertia mutations.

### 5. Shared editor and public rendering

- Extract shared typed editor fields, publishing state and timestamp transform from blog-post-form.
- Use optional slot for blog summary, configurable labels, cancel link and deletion control.
- Keep distinct Form wrappers with own actions, errors and payloads.
- Share lazy SSR-guarded Markdown editor, photo picker, confirmation dialog and status presentation.
- Preserve hidden body sync, editor modes, local time conversion, untouched timestamps and draft toggle.
- Retain images.read checks for optional image selector server-side and in UI.
- Implement admin/pages index, read-only show, create and edit using central `AdminLayout`, ability controls and generated routes.
- Preserve blog copy and selectors.
- Use the same MarkdownRenderer and MarkdownBody component for posts and pages. Strip HTML, disable unsafe links and use MarkdownImageExtension for library photos.
- Render only escaped title, Head and safe body in SiteLayout.

Keep `BlogPostForm` and `PageForm` as separate Inertia Form owners. Extract common typed fields and a publishing hook with a shared timestamp transform. Pass the required blog summary control between slug and body as a React node. Keep the page form type free of summary. Use the existing Suspense fallback, image search and pagination, and preserve the exact stored ISO value on unchanged edits. Keep blog-only dates, description and back link outside the shared HTML component.

### 6. Navigation and caching

- Add nullable page_id FK on menu_items with restrictive hard delete and nullable href for page targets.
- Preserve existing manual links and rows.
- Extend MenuItem, menu requests, navigation controller, create/update actions, resources, TS types and menu-item-form with exclusive manual path or page selector.
- Validate page IDs against live records and pages.read, expose title/slug/status only to readers, allow navigation managers to retain unavailable selections without disclosure or replace with manual paths.
- Keep hierarchy locks, ordering and active flags.
- GetMenuAction eager loads published page targets, derives current URLs by ID and drops unavailable/reserved targets before grouping so descendants stay hidden.
- Manual URLs remain literal.
- No new public cache.
- Verify fresh mainNavigation on next full visit after page changes or scheduled release.
- Rebuild cached admin metadata once for route deployment only.

Extend `CreateMenuItemRequest`, `UpdateMenuItemRequest`, both navigation write actions, `GetAllMenusAction`, `MenuItemResource` and the navigation form together. Clear the unused target on switches. Keep existing manual URL normalisation. Leave linked items editable after soft deletion and allow replacement without exposing hidden page metadata. Return only the resolved href in the existing public menu shape. The public tree is built per request, so time-based publication requires no job or cache flush. Keep the cached admin menu limited to route metadata.

### 7. Deployment

- Update README architecture and rollout guidance.
- Run migrations, generate Wayfinder, build assets, refresh route cache and app:build-admin-menu, use existing trusted admin provisioning workflow to grant Pages access.
- Smoke check cached routes and permission filtering.
- No cache rebuild on content writes.

Before reversing the navigation migration, materialise page links as relative paths, deactivate links that would break, then remove the foreign key and restore non-null href. Back up page content before rolling back the pages table. Rebuild admin metadata and assets for the restored release.

## Test plan

Use project Pest `RefreshDatabase` and factories.
- Test JSON and Inertia CRUD, omitted vs null dates, title changes, malformed and duplicate slugs including deleted records, malicious title/body inputs and legacy unsafe stored Markdown, safe links and photo conversions.
- Freeze time around publication boundary.
- Test root, blog, admin, Fortify, health, dynamically added routes, missing/nested and encoded slash paths, shadowed pages and unsupported methods.
- Run fallback scenarios uncached and with isolated route cache and app reboot, exercising create/rename/unpublish/delete without rebuild.
- Extend PermissionsTest, PermissionBitmapTest and AdminMenuTest for 0400/0C00, inactive site configuration, administrator mask `CFFF` (retain `C3FF` as a valid legacy bitmap), guest/unverified/suspended/non-2FA/reader/manager/revoked actors and image isolation.
- Test manual and linked navigation, invalid targets, switching types, hidden parents, renames, scheduled visibility, soft deletion, reorder and warmed admin cache.
- Browser-test editor create/edit/delete and navigation selector with no JS errors.
- Run existing blog management, reading, image and navigation regressions.

## Verification commands

Run the affected Pest files with `php artisan test --compact --no-interaction` and explicit file paths. Run `vendor/bin/pint --dirty --format agent` after PHP edits. Regenerate Wayfinder before `npm run types:check`, `npm run lint:check`, `npm run format:check`, `npm test` and `npm run build:ssr`. Run route-cache checks in an isolated testing environment to avoid replacing the developer’s route cache.
