# Photography Portfolio

[![CI](https://github.com/SimonWBennett/photography-portfolio/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/SimonWBennett/photography-portfolio/actions/workflows/tests.yml)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-535b8c)
![Laravel 13](https://img.shields.io/badge/Laravel-13-c53030)
![React 19](https://img.shields.io/badge/React-19-116782)
![TypeScript 5](https://img.shields.io/badge/TypeScript-5-3178c6)
[![Licence: MIT](https://img.shields.io/badge/licence-MIT-287745)](LICENSE)

A photography portfolio and content management application by [Simon Bennett](https://github.com/SimonWBennett). Visitors can browse published photo books and read articles. A photographer can upload a JPEG once, use it in several collections and illustrate a blog post from the same library.

The project is **under active development**. It also provides a public record of engineering decisions, from [protecting a photograph during replacement](#replacing-a-photograph-without-losing-the-original) to [handling concurrent menu edits](#reordering-a-menu-while-other-people-edit-it). Each example links to the implementation and its tests.

> [!IMPORTANT]
> **Upgrading an existing installation requires INITIAL_ADMIN_ID.** Choose a trusted account before migrating. See [administrator provisioning](#administrator-provisioning).

## Contents

[Technology stack](#technology-stack) · [Application features](#application-features) · [Screenshots](#screenshots) · [Application architecture](#application-architecture) · [Engineering highlights](#engineering-highlights) · [Security and data integrity](#security-and-data-integrity) · [Local development](#local-development) · [Testing strategy](#testing-strategy) · [Code quality](#code-quality) · [Continuous integration and dependency management](#continuous-integration-and-dependency-management) · [Project status](#project-status) · [Author](#author) · [Licence](#licence)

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

## Application features

### Public portfolio

- **Photo books** at `/photo-books` list published collections alphabetically. Each `/photo-book/{slug}` page presents an optional cover, description and responsive gallery. Visitors can read captions, browse the lightbox with the arrow keys and open larger WebP previews.
- **Blog** at `/blog` lists ten articles per page, newest first. Each `/blog/{slug}` page renders the article from Markdown. Drafts, future posts and unpublished books return 404 even when requested directly.
- **Navigation** uses active links from the main header menu. Child links open on hover or keyboard focus. The [home page](resources/js/pages/home.tsx) currently contains static text about Swaledale.

### Administration

| Area | Available operations |
| --- | --- |
| [Photos](resources/js/pages/admin/photos) | Upload a JPEG up to 25 MiB, inspect available EXIF data, edit the title, alternative text and caption, or replace the file. Preview photos, follow conversion status and soft-delete individual or multiple selections across pages. |
| [Photo books](resources/js/components/photo-book-form.tsx) | Create and edit collections, search the library by title, retain selections across pages, choose a cover and publish or unpublish. Renaming a book preserves its public URL. |
| [Pages](resources/js/components/page-form.tsx) | Manage standalone Markdown pages at `/admin/pages`. Choose a root URL and publish immediately, schedule publication or save a draft. |
| [Blog posts](resources/js/components/blog-post-form.tsx) | Write a summary and Markdown body, insert library photos, customise the slug and save a draft, publish or schedule. Edit, return to draft or soft-delete a post. The [editor](resources/js/components/markdown-editor.tsx) falls back to source text for unsupported Markdown. |
| [Navigation](resources/js/pages/admin/navigation/index.tsx) | Manage header and footer entries, edit links, toggle visibility and reorder siblings by keyboard or drag and drop. Deleting a parent removes its children. Only the header menu is currently rendered publicly. |
| [Accounts](resources/js/pages/settings) | Sign in with a password and authenticator app, recover access with a single-use code and request password resets. Members can edit their own profile, password, recovery codes and appearance. Account and permission management have separate grants. |

## Screenshots

Screenshots are pending. To explore the interface locally, follow the [first visit walkthrough](#first-visit).

<!-- Screenshot: Public photo book on desktop and mobile, showing the cover and responsive grid. -->
<!-- Screenshot: Lightbox with caption and navigation controls. -->
<!-- Screenshot: Admin photo library showing thumbnails and conversion states. -->
<!-- Screenshot: Photo-book editor with a selected cover and filtered library. -->
<!-- Screenshot: Blog editor with the photo picker and publication controls. -->

## Application architecture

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

## Engineering highlights

### Replacing a photograph without losing the original

A database rollback cannot undo a file deletion. Spatie’s single-file collection would normally remove the previous file during replacement. [ImageUploadAction](app/Actions/Images/ImageUploadAction.php) requests a lock on the image row, removes the old media record inside the transaction and defers deletion of its files until commit.

The action also registers rollback cleanup for the new files, even if attachment fails after the media row has been inserted. Cleanup is best effort. If queue dispatch fails **after commit**, the action retains the upload and marks it failed only if the same filename is still staged. This avoids prompting a duplicate upload.

[Failure tests](tests/Feature/ImageFailureTest.php) simulate database errors, failed writes and exceptions after copying the file. They compare both the remaining rows and files. [Image management tests](tests/Feature/ImageManagementTest.php) also distinguish metadata-only edits from replacements.

### Keeping background work tied to the right file

A queued conversion may outlive the file it was created for. The [custom conversion job](app/Jobs/PerformImageConversionsJob.php) extends Spatie’s job and conditions each status update on the image still owning that specific media ID. An obsolete job cannot mark a replacement complete or failed.

The normal sequence is `staged → processing → complete`. Completion requires all four conversion flags on a freshly loaded media record and verification of the WebP files. Missing conversions raise an exception and the terminal failure callback records `failed` for current media.

[ImageStatusUpdated](app/Events/ImageStatusUpdated.php) immediately broadcasts the slug and status to the current private image channel. The [photo library](resources/js/pages/admin/photos/index.tsx) reloads only its `images` prop for visible slugs and refreshes on successful subscription to catch missed changes. [Real-time tests](tests/Feature/ImageRealtimeUpdatesTest.php) cover superseded jobs, incomplete conversions, queue failure, broadcast timing and channel access.

### Serving the right image for each view

The [image model](app/Models/Image.php) defines a cropped 300 × 300 thumbnail and WebP widths of 640, 1,280 and 1,920 pixels. Its `sourceSet()` includes only generated, uncropped variants. This keeps square thumbnails out of the gallery and avoids advertising files still in the queue.

The [gallery](resources/js/pages/photobooks/show.tsx) uses stored dimensions and responsive `sizes`, prioritises the cover and lazy-loads other photographs. The lightbox prefers the large version. [Public book tests](tests/Feature/PublicPhotoBookTest.php) check the returned data and [browser tests](tests/Browser/PortfolioTest.php) check image selection, keyboard navigation and focus restoration.

### Photograph access and metadata

The [photographs disk](config/filesystems.php) is local to the application, rooted at `storage/app/photographs`. Each Media Library ID has one byte-preserved JPEG and a separate `conversions/` directory. Keep the entire tree outside the document root, storage links and static aliases. Web processes and workers need access to the same persistent volume. The public disk remains available for assets such as the logo. Media Library uses the private disk and GD explicitly, regardless of the default application disk.

[PhotographController](app/Http/Controllers/PhotographController.php) returns private, no-store responses. The edit screen links to the master. Every request to `/admin/photographs/{id}/{variant}`, including `original`, requires the existing active, verified, two-factor session and `images.read`. The [URL generator](app/Support/PhotographUrlGenerator.php) routes Media Library links through this check. Delivery resolves the current media of an active image. Soft deletion retains private bytes under the existing retention policy. Replacement keeps the image ID, including its book and Markdown references, and retires the old media after commit.

Public `/photographs/{id}/{variant}` accepts only generated WebP sizes. [Publication checks](app/Actions/Images/PublishedImageAction.php) run on every request. A selected member of any published book qualifies, including its selected cover. A live blog post or reachable page qualifies from its publication timestamp. Removing the last reference, reverting to draft or soft deletion withdraws access on subsequent requests. Scheduling needs no cache refresh or scheduled job. A missing preview has an unavailable state, and a missing or unsafe file returns 404. Keep both routes out of proxy and CDN caches. Withdrawal cannot recall in-flight transfers, saved copies or earlier third-party caches.

[ReferencesImages](app/Concerns/ReferencesImages.php) indexes CommonMark image nodes by stable image ID in `blog_post_image` and `image_page`. Plain links and code samples grant no publication rights. Editors need image read permission to add library references. Use the existing save actions so body and reference writes commit together. Bulk SQL imports bypass model events and require reindexing offline. Publication timestamps and deletion flags remain on their owning models. The multi-segment image route leaves the single-segment CMS slug `photographs` available.

Use sRGB JPEGs for predictable colour. GD decodes and auto-orients pixels before encoding WebP. It does not colour-manage arbitrary input profiles. The private master retains EXIF, IPTC, XMP, profiles and thumbnails. Admin EXIF fields remain allow-listed. [PhotographFiles](app/Support/PhotographFiles.php) checks the [WebP container](https://developers.google.com/speed/webp/docs/riff_container) at completion, migration and delivery. Only one simple VP8 or VP8L image chunk with matching lengths passes. Extended metadata chunks, ICC profiles and trailing data are rejected. Review visible pixels, captions and alternative text separately.

### Upgrading an existing photo library

1. Take the site offline, block static access to legacy numeric `/storage/{media-id}/` trees at the web server and CDN, and purge old cached responses. Laravel maintenance mode alone cannot protect static files. Stop uploads and editorial writes, drain existing conversions and stop workers on every node. Review failed jobs before retrying. Back up the database and both storage roots together. Allow room for private copies and temporary conversion files.
2. Deploy code and rebuilt assets. Verify PHP EXIF and GD JPEG/WebP support, the private volume and the original `public` disk mapping. Set `APP_URL` to the existing origin. Review links on historic hosts or custom storage paths separately. Refresh cached configuration and routes, then run `php artisan migrate --no-interaction` to add the reference tables.
3. Run `php artisan app:protect-photographs --dry-run --no-interaction` to inspect records and legacy links. Resolve missing masters, mismatched filenames, conflicting private copies or unsupported disks from backup. Run `php artisan app:protect-photographs --no-interaction` with one process while the site stays offline. The [command](app/Console/Commands/ProtectPhotographs.php) verifies SHA-256 before promotion, reuses clean conversions, regenerates missing or unsafe variants synchronously and removes known legacy files only after each transaction commits. It includes soft-deleted rows, rewrites matching local library destinations to stable preview URLs and rebuilds Markdown references.
4. A failure leaves completed records in place. Keep static access blocked, reconcile reported rows and unidentified public files against backups, then rerun. Verify zero failures, compare master checksums, test a published and a withdrawn URL, confirm the old static paths cannot be fetched and check admin downloads before restarting updated workers and reopening traffic. Keep the legacy path block in place. To roll back, restore matching code, database and storage snapshots offline. Keep legacy files inaccessible until the private delivery policy is restored.

### Keeping a cover inside its collection

An editor can select photos across searches while another user deletes one. The [request](app/Http/Requests/Admin/PhotoBooks/PhotoBookRequest.php) checks for distinct, active images and requires any cover to belong to the selection. [ValidatePhotoBookImagesAction](app/Actions/PhotoBooks/ValidatePhotoBookImagesAction.php) rechecks membership and resolves slugs in ID order inside the write transaction.

The book and its many-to-many links change together. The [listing action](app/Actions/PhotoBooks/GetPhotoBooksAction.php) uses an existence query to suppress an invalid cover and counts members without loading every photograph. [Action tests](tests/Feature/PhotoBookActionsTest.php) verify that invalid selections leave existing books intact. [Browser tests](tests/Browser/PortfolioTest.php) preserve off-page selections.

### Reordering a menu while other people edit it

The [React hook](resources/js/hooks/use-menu-reordering.ts) previews moves and shows the pending order during a save. The [reorder action](app/Actions/NavigationAdmin/ReorderMenuItemsAction.php) requires consecutive positions starting at one. It checks the complete set of siblings for the same menu, location and parent inside a transaction.

A missing sibling or mixed group invalidates the request. The interface clears the pending order and reports the error. This detects changes in membership, though two edits to the order of an unchanged group can still overwrite one another. See the [request tests](tests/Feature/NavigationReorderingTest.php), [rollback test](tests/Unit/Actions/NavigationAdmin/NavigationActionsTest.php) and [browser scenarios](tests/Browser/NavigationTest.php).

### Standalone pages

Pages and blog posts have separate tables, controllers, form requests and write actions. They share the [editor fields](resources/js/components/content-fields.tsx), publication time conversion and Markdown renderer. Only posts require a summary. Pages store UTC publication times. A null time means draft, a future time schedules publication and a time at or before the current instant makes the page public. Soft deletion hides a page and retains its slug.

The named `pages.show` fallback in [web routes](routes/web.php) accepts a single slug such as `/licensing`. Generate links with `$page->publicUrl()` or Wayfinder's `show.url(slug)` from `@/routes/pages`. [PageSlugs](app/Support/PageSlugs.php) reserves registered route prefixes, matching parameterised routes, public directories and system paths. Check existing page slugs before deploying new route prefixes. A conflicting route takes precedence and the page remains editable.

In Navigation, select a page to follow its ID across slug changes. Page selection requires page read access. The public menu resolves active links on each request and hides unavailable pages and their children. Manual paths stay literal. No scheduled task or cache refresh is needed for content changes.

Before upgrading, check for dormant grants at bits 10–11. Migrate, rebuild frontend assets, refresh any route cache and run `php artisan app:build-admin-menu --no-interaction`. Existing `C3FF` administrators need an explicit Pages grant. Use the trusted administrator provisioning procedure below to refresh a designated administrator to `CFFF`. Back up page content before rolling back.

### Rendering Markdown from an editor

The [save request](app/Http/Requests/Admin/BlogPosts/SaveBlogPostRequest.php) applies [SafeMarkdown](app/Rules/SafeMarkdown.php) to the title, summary and body. It checks decoded text, parsed HTML nodes, link references and image destinations. It rejects unsafe schemes, protocol-relative URLs and selected script patterns. These conservative checks can also reject literal code examples.

The [shared page and blog renderer](app/Support/MarkdownRenderer.php) independently strips raw HTML and disables unsafe links during rendering. This matters because the [Markdown body component](resources/js/components/markdown-body.tsx) inserts the resulting HTML directly. A [CommonMark extension](app/Support/MarkdownImageExtension.php) resolves library references in batches and prefers the small public WebP. [Write tests](tests/Feature/BlogPostManagementTest.php) and [public rendering tests](tests/Feature/PublicBlogPostTest.php) exercise both boundaries.

### Limiting work on a library refresh

[GetImagesAction](app/Actions/Images/GetImagesAction.php) counts matches, bounds the requested page and reuses the count when paginating. It loads six images with their media, so deleting the final page can return the user to a valid page. Public menu data is evaluated lazily and skipped on admin routes. [Pagination tests](tests/Feature/PortfolioPaginationTest.php) check model hydration, navigation queries and partial refreshes.

## Security and data integrity

- **Access control.** The [admin route group](bootstrap/app.php) requires an active, current session, a verified email address and [two-factor verification](app/Http/Middleware/RequireTwoFactorAuthentication.php) on every request. The [image channel](routes/channels.php) requires a verified session and image read access.
- **Accounts.** [Fortify](config/fortify.php) handles password login, password resets and two-factor challenges. Public registration and passkey login are disabled. The [provider](app/Providers/FortifyServiceProvider.php) records verification for the current user in the session after authenticator setup or a successful challenge.
- **Uploads.** [SaveImageRequest](app/Http/Requests/Admin/Images/SaveImageRequest.php) validates the file, size, title and generated slug. The upload action checks readable JPEG dimensions, generates a ULID filename and extracts selected camera, lens, exposure and date fields. Missing EXIF is tolerated. [EXIF tests](tests/Feature/ImageExifTest.php) check which fields are stored.
- **Media visibility.** Originals stay private. Public access to generated WebP files follows [published references](#photograph-access-and-metadata).
- **Writes.** Models declare fillable attributes. Requests and actions select accepted fields, and database uniqueness constraints back up slug validation. The [book membership table](database/migrations/2026_11_23_000001_create_image_photo_book_table.php) uses foreign keys and a composite primary key to prevent duplicate pairs. The [cover reference](database/migrations/2026_11_23_000000_create_photo_books_table.php) becomes null on physical deletion. Row-lock behaviour depends on the database engine.
- **Dependencies.** Lock files and scheduled update proposals support review. The checked-in CI workflow has no dedicated vulnerability audit step.

### Browser security and release checks

[BrowserSecurity](app/Http/Middleware/BrowserSecurity.php) runs globally after proxy processing and before routing and session startup. This covers redirects and exceptions rendered inside the HTTP pipeline. The browser keeps the initial document policy across Inertia visits, so an allowed origin must be safe for public and administrative screens alike.

| Resource or capability | Enforced policy and maintenance guidance |
| --- | --- |
| Executable code | Default deny. Only same-origin scripts in built documents, with no inline handlers or string evaluation. The initial Inertia JSON is data. Keep untrusted executable content off this origin. There are no frames, plugins, workers, manifest or base URL overrides. Both framing controls deny all ancestors. Forms submit locally. |
| Styles and fonts | Vite bundles Instrument Sans locally. Inline CSS supports Laravel's font output, Inertia progress, Sonner and React/Radix positioning. Static hashes cannot describe variable styles and a nonce on a Vite tag cannot cover runtime attributes or library-created style tags. This allows CSS injection if markup sanitisation fails. Keep the Markdown filters and review any new HTML sink. |
| Images | Same-origin photographs, responsive variants and SVG assets, blob upload previews and data images used by MDXEditor. Fortify supplies inline QR SVG via same-origin JSON. External links remain navigable. Inventory external Markdown images before release. Prefer the library or set `MARKDOWN_IMAGE_HOSTS` to a comma-separated list of reviewed DNS names without schemes, paths, ports or wildcards. Only HTTPS images on those hosts are allowed. They can observe image requests across the site. |
| Connections | Same-origin HTTP including CSRF, private channel authorisation and Inertia. Set `VITE_REVERB_HOST`, `VITE_REVERB_PORT` and `VITE_REVERB_SCHEME=https` consistently at build and PHP configuration time. Only that configured WSS host and port are added in deployed environments. HTTP CORS paths, origins, methods and headers are empty. WebSocket server admission requires independent review under SEC-004. |
| Browser APIs | Deny camera, microphone, geolocation, payment, USB, serial, screen capture and motion sensors. File selection needs no capture permission. Keep clipboard access for copying setup material. Bluetooth stays under browser defaults because directive support varies. The application does not request it. |

**Sessions and history.** Session cookies are HttpOnly and SameSite Lax for top-level email links. Deployed cookies are Secure, host-only and scoped to `/` across login, account and portfolio routes. Keep the default 120-minute idle lifetime unless reviewed. The encrypted XSRF cookie remains readable by the request client. Appearance and sidebar preferences remain separate. Same-origin referrers support Laravel return navigation while withholding paths and query strings from external destinations. Internal logs still need protection.

All web pages can include user props and session cookies. Session responses and errors get private, no-store caching, including redirects, reset pages, enrolment secrets, recovery codes and Inertia data. Preserve the photograph controller's own private delivery rules. [HandleInertiaRequests](app/Http/Middleware/HandleInertiaRequests.php) uses [Inertia history encryption](https://laravel.com/inertia/docs/history-encryption) on HTTPS and loopback, requesting key removal on the first Inertia response of a fresh session, including after logout. QR and recovery data remain in component state. Neither mechanism erases the address bar, browser URL history, prior downloads, screenshots, existing tabs, already rendered views or data accessible to scripts while the key is present.

**Release procedure**

1. Use `APP_ENV=production`, `APP_DEBUG=false` and a canonical lowercase `APP_URL` such as `https://portfolio.example` with no path or default port. Every environment except local and testing requires this HTTPS origin and disables debug output. Include a nonstandard public port if applicable. Reject unknown hosts and redirect HTTP to HTTPS at the edge before sending traffic to PHP. Laravel refuses mismatches with 400 before authentication. Configure health checks accordingly.
2. Leave `TRUSTED_PROXIES` empty for direct TLS or supply comma-separated, individual proxy IPs. Protect the upstream from direct access. The trusted terminator must preserve the public Host and overwrite forwarded protocol and client IP. Forwarded host, port and prefix are ignored. Test direct and proxied requests, signed and reset links, cookies and canonical redirects. Confirm continuous certificate coverage before enabling traffic. Deployed HTTPS responses set [one year of HSTS](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Strict-Transport-Security) for this host only. Subdomains and preload require separate infrastructure decisions.
3. Build with `npm run build`. Exclude `public/hot` from releases. Its presence returns 503 to prevent accidental SSR delivery to a development server. Regenerate configuration and route caches in the target environment with `php artisan config:cache --no-interaction` and `php artisan route:cache --no-interaction`. Restart persistent processes. Never ship local caches. Repeat after changing origins.
4. Check final responses through the actual CDN and web server. Preserve one copy of each policy, honour private no-store and Vary, and purge stale documents. Apply correct MIME types and nosniff to direct JS, CSS, fonts, SVG and image responses, HSTS on HTTPS, and equivalent document controls on infrastructure errors. Keep fingerprinted assets cacheable. Do not expose private media or add CORS headers at the edge.
5. Exercise login, QR setup, logout and Back, Markdown, previews, gallery and live private-channel updates in a secure browser. Inspect the console and network for refused resources, mixed content, duplicate headers and unexpected origins. Review the exact source and extend the matching regression test before changing [CSP](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Content-Security-Policy).

**Development.** Prefer HTTPS Herd. Local HTTP custom domains lack Web Crypto and skip encrypted history. Only local mode reads a Vite HTTP(S) hostname and port from the hot marker for modules, CSS, fonts and HMR connections. [Laravel Vite](https://laravel.com/docs/13.x/vite#content-security-policy-csp-nonce) generates a fresh nonce for the React Refresh preamble on each hot request. Never cache or copy it. Plain WS for Echo is confined to local/testing. Pest ignores the local Vite hot marker and disables Inertia SSR for test requests. Browser tests load compiled assets from the test server, so Vite can keep running. Run `npm run build` before the first browser run and after frontend changes.

### Administrator provisioning

- **New database.** Run `php artisan migrate` and `php artisan app:create-first-admin` from a trusted console. Sign in, verify the email address and enrol an authenticator. The command refuses to run once any account exists.
- **Existing database.** Back up the database, pause traffic and workers, verify the intended administrator's numeric ID and account ownership independently, then set `INITIAL_ADMIN_ID` to that ID. Refresh cached configuration before `php artisan migrate --force`. The migration checks the ID before altering the schema, grants only that account `C3FF` and leaves everyone else at `00`. Keep the setting for subsequent permission refreshes or remove it and refresh cached configuration. Provision any additional trusted managers explicitly.
- **Deployment.** Rebuild assets and route caches, run `php artisan app:build-admin-menu` after clearing caches, and restart queue workers and Reverb. Verify that a permission manager can sign in and inspect permissions before restoring traffic. Rolling back drops grants and audit history. Restore a backup if necessary and avoid serving the old all-admin application.
- **New permissions.** Run `php artisan app:provision-admin` to grant full access to every active area. The command uses an explicit numeric ID first, then `INITIAL_ADMIN_USER` (a numeric user ID), then `INITIAL_ADMIN_ID`. Refresh cached configuration after changing either setting. To include newly activated areas automatically, add `php artisan app:provision-admin --force --no-interaction` after migrations in a trusted deployment. This skips confirmation and restores all active grants, including any deliberately removed from that account. Unchanged grants produce no duplicate audit entry.
- **Recovery.** On a trusted host run `php artisan app:provision-admin 42` with the verified account ID. Check the displayed email before confirming. This replaces its grants with full access to active areas only. It cannot change credentials or bypass 2FA. Use a different accessible, trusted account if the old administrator cannot authenticate. Restrict shell and database access, retain operator logs and keep a second manager with a tested recovery path.

### Account suspension

Open **Users**, choose an account and select **Suspend account** or **Reactivate account**. Both operations require `users.manage`. You cannot change your own status or act on someone whose grants exceed yours in any area. Suspension preserves existing grants and invalidates signed-in sessions and pending two-factor challenges on their next request. Reactivation requires a fresh login. Neither operation changes the password or authenticator.

The [Fortify listeners](app/Providers/FortifyServiceProvider.php) count consecutive failed password, authenticator and recovery-code attempts per account, across sessions. The default is three. Set `AUTH_SUSPENSION_THRESHOLD` to a positive integer and refresh cached configuration to change it. Standard login throttling still applies separately. A successful login or reactivation clears the count. A correct password alone does not clear it when a second factor is required. Suspensions do not expire automatically. The [suspension action](app/Actions/Users/AccountSuspensionAction.php) records status changes in `permission_audits` and rotates the private image channel when a reader is suspended.

Automatic suspension applies to administrators too. Someone who knows an account email can trigger a lockout. Keep a second trusted administrator and restrict console access. If no authorised manager can sign in, run `php artisan app:reactivate-user 42` on a trusted host, replacing 42 with the verified account ID. Check the displayed email before confirming. This restores sign-in without granting permissions or bypassing two-factor authentication. Routine permission provisioning does not reactivate an account.

### Sign-in and verification

[User](app/Models/User.php) implements Laravel's `MustVerifyEmail`. Neither migration nor provisioning marks an address verified. Configure `APP_URL` with the public HTTPS origin, a working `MAIL_MAILER`, transport credentials and `MAIL_FROM_ADDRESS` **before** creating accounts. Verify that the proxy preserves the signed host and scheme. The log mailer writes usable links to logs and is for isolated development only.

1. Fortify checks the password. For an enrolled user, Fortify completes the authenticator or single-use recovery code challenge before creating the authenticated session. For an unenrolled user the password opens a session restricted to completing setup. Persistent login is disabled.
2. [EnsureActiveAccount](app/Http/Middleware/EnsureActiveAccount.php) runs after session startup, including on public, Fortify, Inertia and broadcast requests. Suspended or stale sessions are invalidated first. Pending challenges carry the account version too.
3. Unverified users land on `/email/verify`. Creation triggers a notification after commit. Existing accounts with no verified address can request a link there without help from another administrator. Follow the expiring signed link while signed in as the same user. Laravel checks the ID and current email hash. The notice, resend, verification, logout and necessary sign-in and password recovery routes remain reachable at the appropriate stage. A mail failure after commit can leave an account awaiting resend.
4. The admin and personal settings groups require `auth`, `verified` and mandatory session-specific 2FA. Unenrolled users must set up and confirm an authenticator. [SecureFortifyOperations](app/Http/Middleware/SecureFortifyOperations.php) gates factor management and locks the account around Fortify challenge, setup, verification and recovery-code writes. Password confirmation protects sensitive actions. Route abilities and policies control administrative access. Personal settings remain available to verified ordinary members. Anonymous portfolio reads stay public.
5. Changing the profile email requires a password confirmation within five minutes, clears verification and outstanding reset tokens, rotates the current session, revokes other sessions and sends a fresh verification link. Verify the new inbox before resuming. Check spelling carefully as settings are unavailable until verification.

Login allows five attempts per address and IP and 30 per IP per minute. Factor challenges allow five per challenged account per minute. Verification and resend each allow six per account per minute. Password help and reset each allow six per IP per minute. The password broker also limits token creation to once a minute and expires tokens in 60 minutes. Configure trusted proxies correctly, use shared rate-limit storage and monitor distributed attempts. These limits do not prevent the targeted suspension described above. Location and device reputation play no part in access decisions.

### Session revocation and lost authenticators

- In **Settings > Security**, choose **Revoke all sessions**. Confirmation signs you out on every device, including this one. In **Users**, select a different account to revoke its sessions. The latter requires `users.manage` and the same delegation scope as suspension. Both DELETE routes require verified 2FA and a password confirmation within five minutes. If redirected to confirm, repeat the action afterwards.
- [RevokeSessionsAction](app/Actions/Users/RevokeSessionsAction.php) increments `session_version` and invalidates remember credentials. Password changes and completed password resets also revoke every session and consume outstanding reset tokens. Ordinary revocation leaves the password, authenticator, verification, suspension and grants alone. Session records may remain until garbage collection. Each subsequent request and pending challenge checks the current version. Requests already in flight can finish. Security actions lock actor and target in ID order and recheck authority before writing.
- Use `php artisan app:recover-two-factor 42` **only on a trusted console** after independently verifying the owner's identity to the enrolment standard. Compare the numeric ID, name and email with an independent record and explicitly confirm. Record operator identity and approval in the restricted operations log. No HTTP recovery or unattended confirmation is provided. This removes the secret, confirmation, recovery codes and outstanding password reset token, revokes all sessions and records a system recovery. It preserves password, verification status, suspension and grants. Use the separate reactivation procedure if necessary. Arrange immediate owner sign-in and new enrolment. Anyone knowing the password of an already verified account could race to enrol after recovery. Secure the mailbox and reset a suspected compromised password first.
- Parallel sessions are allowed without a count limit. The default idle timeout is 120 minutes (`SESSION_LIFETIME`). There is no absolute lifetime. General password confirmation defaults to three hours (`AUTH_PASSWORD_TIMEOUT`). Use a server-side session store, HTTPS, `SESSION_SECURE_COOKIE=true`, HttpOnly and SameSite cookies. Disable debug and Telescope in production.
- For an image reader, revocation rotates the private channel in the same transaction. [ImageChannel](app/Support/ImageChannel.php) adds the permanent permission revocation count to a separate generation counter. New installations with existing accounts move off the former channel on migration. Existing sockets are not forcibly disconnected. New broadcasts resolve the current generation, so old subscriptions stop receiving them. Events already addressed or in flight can still arrive. Remaining users should reload to subscribe again. Ordinary logout and idle expiry alone do not forcibly disconnect an existing socket. Use revoke-all for a lost device.

### Authentication audit and deployment

The [migration](database/migrations/2026_12_16_142201_create_authentication_audits_table.php) adds `authentication_audits` and a singleton `image_channel_state`. Pause requests, back up, run `php artisan migrate --force`, rebuild configuration, routes and assets and restart long-running workers and Reverb before reopening traffic. Do not reset the channel counter or roll back without preserving audit data and retiring old connections. Verify an existing administrator can receive email, complete setup and sign in. Keep a trusted console available for lockouts.

[Authentication records](app/Actions/Users/RecordAuthenticationAction.php) contain event, outcome, timestamp and nullable actor and target IDs. Foreign key cascades are deliberately absent so deletion preserves evidence. Unknown password failures have no target. Password and factor failures, successful challenges and login, logout, password confirmation, change and reset, confirmed enrolment, code regeneration, console recovery, session revocation, email change and verification are recorded. A login and a factor challenge describe separate steps. Authenticated admin 403 responses are recorded by route name up to ten per actor and route per minute. Suspensions, reactivations and grants stay in `permission_audits`. Neither log has an editing endpoint. No credentials, input payloads, session IDs, IPs or user agents belong in the audit rows.

Security changes and their audit writes share database transactions. Session storage, outbound mail and delivery of responses are separate. Restrict database and backup access and monitor failed writes, spikes in failures and available space. Run the Laravel scheduler every minute (`php artisan schedule:run`). The daily `prune-authentication-audits` task deletes authentication entries older than 90 days in batches of 1,000. Set an appropriate backup and secure export policy before deployment. Never apply that retention to permission audits or the channel counter. Review infrastructure access logs and redact signed URLs, reset tokens and cookies.

Run `php vendor/bin/pest` including browser tests. For [row contention tests](tests/Feature/AccountConcurrencyTest.php) set `RUN_MYSQL_SECURITY_TESTS=1` for the test process and use a dedicated loopback MySQL instance with database create/drop privileges. This opt-in test creates and drops a randomly named schema, verifies InnoDB and synchronises separate worker processes. Run it on the deployed engine version and isolation settings before release. SQLite covers behaviour and rollback, without establishing production lock semantics. See the [focused ASVS review](SECURITY-REVIEW.md) for evidence and open risks.

### Permission format

[PermissionBitmap](app/Data/PermissionBitmap.php) holds immutable two-bit fields. A single bounded value fits the existing account lifecycle and avoids a role graph for a small fixed set of independent capabilities. The trade-offs are a permanent allocation registry, a capacity limit, awkward SQL reporting and whole-set updates. Relational grants are easier to query by permission and better suited to arbitrary per-object grants. Ownership checks belong in resource policies.

| Area | Bits | Read mask | Full mask |
| --- | --- | --- | --- |
| users | 0-1 | 0001 | 0003 |
| blog-posts | 2-3 | 0004 | 000C |
| photo-books | 4-5 | 0010 | 0030 |
| images | 6-7 | 0040 | 00C0 |
| navigation | 8-9 | 0100 | 0300 |
| pages | 10-11 | 0400 | 0C00 |
| site-configuration (inactive) | 12-13 | 1000 | 3000 |
| permissions | 14-15 | 4000 | C000 |

`users.permissions` stores uppercase hexadecimal with the most significant byte first. Bit zero is on the right. Leading zero bytes are removed, an odd digit count is padded on the left and zero is `00`. The decoder accepts 1-64 hexadecimal digits, processes one digit at a time and treats missing higher bits as zero. That gives 256 bits or 128 areas. Binary `00` means none, `01` read, `11` full including read. `10`, malformed input and nonzero unallocated bits are invalid. `55` reads the first four areas, `FF` manages them, `03FF` adds navigation. `FFFF` decodes all eight allocated fields, including the inactive site configuration field. Inactive fields have no gates or assignment UI and cannot open admin.

To extend the registry, append a case to [PermissionArea](app/Enums/PermissionArea.php) at the next even offset (currently 16), or enable an already allocated area when implemented. Never move or reuse positions. Keep case names stable because they determine HTTP keys. Update TypeScript's `PermissionArea`, add route requirements, inspection views and tests. Existing shorter values grant nothing new. Review any imported dormant bits before activation. Deploy readers before writing a new bit and provision a trusted delegator for new areas.

### Enforcement and delegation

Fortify handles login. [RequireTwoFactorAuthentication](app/Http/Middleware/RequireTwoFactorAuthentication.php) enforces enrolment and session assurance on admin and account requests. Members return to the portfolio after verification and retain settings under `/admin/settings`. A direct request for an unauthorised admin page returns 403. [AuthorizationServiceProvider](app/Providers/AuthorizationServiceProvider.php) registers `access-admin` for any active access and `.read` and `.manage` for each active area. The gate alone does not check 2FA. Apply `->can('images.read')` to inspections and the corresponding manage ability to forms and writes. The image picker also requires image read access. Book editors without it may retain existing selections.

In [admin routes](routes/admin.php), the menu helper applies the metadata ability as route middleware. The build command caches ordered definitions globally. [AdminMiddleware](app/Http/Middleware/AdminMiddleware.php) filters parents and children per request. The shared `auth.abilities` and admin menu are always included on applicable Inertia responses, including partial reloads. React uses `useCan` for presentation. The session stores verification, never permission grants. Server checks use the authenticated account loaded for each request. Open screens can still show stale controls until another request. The [private channel](app/Support/ImageChannel.php) changes generation on upgrade and whenever image read access is lost. Existing sockets receive no subsequent updates on the old channel. Remaining readers should reload to resubscribe. Keep the audit table append-only because the generation counts revocations. Events already in flight cannot be recalled.

- `users.read` exposes profile fields via `UserResource`. `users.manage` creates accounts with zero access and permits display-name changes for ordinary accounts or oneself. Email, passwords and authentication settings stay self-service. Verify a new member independently and ensure they control their credentials and authenticator before granting authority.
- `permissions.read` exposes ID, name, structured grants and contextual editability via `PermissionResource`. JSON and Inertia use the same resources. The raw column is hidden and excluded from mass assignment. `PUT /admin/permissions/{user}` requires `permissions.manage` and a `permissions` object containing **every** active key with `none`, `read` or `full`. Missing, extra and inactive keys fail validation. This is full replacement. Refresh before editing because a later authorised save can overwrite an earlier one.
- The [policy](app/Policies/UserPolicy.php) and [assignment action](app/Actions/Users/UpdatePermissionsAction.php) require a different target. Both the old and proposed grants must fit within the actor's own level in every area. Both accounts are locked in ID order and authority is rechecked inside the transaction. The acting manager remains a manager. Managers cannot delete their own accounts, so another authorised manager must demote them first. Deletion locks and rechecks the account. There is no administrative deletion endpoint.
- Successful changes and removal of grants during deletion write `permission_audits` in the same transaction. Records retain actor and target IDs, operation, before and after values, outcome and time. Bootstrap, migration and recovery have a system actor (null). Ordinary endpoints cannot edit the log. Preserve it in backups. Direct SQL changes bypass validation, auditing and subscription rotation.

Run the [bitmap tests](tests/Unit/PermissionBitmapTest.php), [permission scenarios](tests/Feature/PermissionsTest.php), channel tests and browser suite when changing authorisation. Cover each offset, malformed values, cross-user cache isolation, denied writes, stale actors, protected accounts, settings and 2FA. Test competing transactions on the deployment database as well. SQLite tests exercise stale decisions but do not emulate production row locks.

## Local development

### Requirements

| Requirement | Details |
| --- | --- |
| PHP | 64-bit PHP 8.5 and Composer 2. Enable EXIF, Fileinfo, PDO SQLite and GD with JPEG and WebP support for the setup below. |
| PHP extensions | The locked packages also check Ctype, cURL, Date, DOM, Filter, Hash, Iconv, JSON, Libxml, Mbstring, OpenSSL, PCRE, Phar, Reflection, Session, SimpleXML, Sockets, Tokenizer, XML, XMLWriter and Zlib. Some are built in or provided by polyfills. |
| Frontend | Node.js 26 matches [.nvmrc](.nvmrc) and CI. Use the accompanying npm and the committed lock file. No separate npm version is pinned. |
| Storage | PHP needs write access to `database/`, `storage/` and `bootstrap/cache/`. Allow creation of the public storage link. For full-size uploads, allow at least 25 MiB per file and a larger request body in PHP and the web server. |

SQLite, database queues and the log mailer avoid separate database, Redis and mail services. A queue listener is needed for asynchronous conversions. Reverb is needed for live delivery. Chromium is only required for browser tests. Telescope is registered locally when installed.

### 1. Clone and prepare the environment

Run these commands in a POSIX shell. In PowerShell, use `Copy-Item .env.example .env` for the copy step.

```bash
git clone https://github.com/SimonWBennett/photography-portfolio.git
cd photography-portfolio
cp .env.example .env
```

Keep the SQLite defaults from [.env.example](.env.example) and leave `DB_DATABASE` unset to use `database/database.sqlite`. Set `APP_URL` to the exact origin used in the browser. The following example uses the local server started by `composer dev`.

### 2. Configure broadcasting before building assets

For live updates, edit the existing entries and add the missing ones in `.env`. Replace the example key and secret with local values. Keep the secret server-side.

```dotenv
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=photography-local
REVERB_APP_KEY=replace-with-local-key
REVERB_APP_SECRET=replace-with-local-secret
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

The [Reverb server](config/reverb.php) listens on `REVERB_SERVER_*`. [Laravel’s broadcaster](config/broadcasting.php) connects using `REVERB_HOST`, port and scheme. Echo reads the `VITE_REVERB_*` values in the browser. Restart Vite or rebuild after changing these values. An HTTPS site needs a compatible secure WebSocket endpoint.

**Without live updates**, keep `BROADCAST_CONNECTION=log` and supply the Vite key and host as CI does (`VITE_REVERB_APP_KEY=testing` and `VITE_REVERB_HOST=localhost`). Echo is configured unconditionally, so the browser may still attempt a connection. Refresh the library manually to see conversion results.

### 3. Install, migrate and build

On a fresh checkout with a dedicated local database, run the [Composer setup script](composer.json).

```bash
composer setup
composer check-platform-reqs
php artisan storage:link --no-interaction
php artisan app:build-admin-menu --no-interaction
```

`composer setup` runs `composer install`, copies the environment file if missing, runs `php artisan key:generate` and `php artisan migrate --force`, then runs `npm ci` and `npm run build`. The migration command can create the default SQLite file. **Avoid rerunning setup on an existing installation** because it regenerates the application key and forces migrations.

The [storage link](config/filesystems.php) exposes `storage/app/public` at `public/storage`. The header expects an optional local logo at `storage/app/public/logo.webp`, which is absent from the checkout. The [menu command](app/Console/Commands/BuildAdminMenu.php) caches links from admin route metadata. Run it again after clearing the application cache or changing those links.

### 4. Start the application

For live updates, start Reverb in its own terminal and leave it running.

```bash
php artisan reverb:start --no-interaction
```

In another terminal, start the development server, queue listener and Vite together.

```bash
composer dev
```

Open `http://localhost:8000` for the example above. If Laravel Herd already serves the project, use its site origin for `APP_URL` and run the following two commands in separate terminals in place of `composer dev`.

```bash
php artisan queue:listen --tries=1 --timeout=0 --no-interaction
npm run dev
```

For compiled assets without hot reloading, use `npm run build` in place of the Vite development process. Keep the queue listener running. The default `MAIL_MAILER=log` writes reset messages to the application log.

### First visit

1. On an empty installation run `php artisan app:create-first-admin`. Open `/admin`, sign in, verify your email address, set up an authenticator app and save the recovery codes. Use **Add user** at `/admin/users/create` for subsequent accounts. Run `php artisan app:build-admin-menu` after upgrading to refresh the cached menu.
2. Upload a JPEG at `/admin/photos/upload`. Watch `/admin/photos` for completion. If it remains staged, check the queue listener.
3. Create a book at `/admin/photo-books/create`, select the photo, choose a cover and publish. Open `/photo-books` as a guest.
4. Create an article at `/admin/blog-posts/create`. Compare a draft with a post whose publication time has passed at `/blog`.
5. Add links to `/photo-books` and `/blog` in the main header at `/admin/navigation`. The public menu is separate from the cached admin menu.

## Testing strategy

[Pest configuration](tests/Pest.php) applies Laravel’s test case and `RefreshDatabase` to all three PHP suites, including database-backed unit tests. [phpunit.xml](phpunit.xml) selects in-memory SQLite, synchronous queues, array sessions and cache, and a null broadcaster. Tests can replace those defaults with fakes or mocks.

| Suite | Representative coverage |
| --- | --- |
| [Unit](tests/Unit) | [Slug normalisation](tests/Unit/TitleSlugTest.php), menu casts and ordering, a parent disappearing between validation and creation, and transaction rollback. |
| [Feature](tests/Feature) | HTTP validation, guest access, shared account fields, publication boundaries, storage failures and conversion events. [Image management](tests/Feature/ImageManagementTest.php) rejects disguised PNGs and oversized files. [Channel tests](tests/Feature/ImageRealtimeUpdatesTest.php) use a mocked transport. |
| [Browser](tests/Browser) | Chromium exercises selection across pages, unsaved edits, focus restoration, drag and keyboard ordering, [Markdown paste and scheduling](tests/Browser/BlogPostCreateTest.php) and [guest reading](tests/Browser/BlogReadingTest.php). |
| [Frontend](tests/menu-order.test.mjs) | Node tests the [ordering functions](resources/js/lib/menu-order.ts) for immutability, sibling boundaries and preservation of children and unrelated groups. |

After setup, run individual suites from the repository root.

```bash
vendor/bin/pest --compact --testsuite=Unit
vendor/bin/pest --compact --testsuite=Feature
npm test
```

Browser tests need built assets and Chromium. Setup already builds the assets. Rebuild after frontend changes. On Linux, CI uses `npx playwright install --with-deps chromium` to include system libraries.

```bash
npx playwright install chromium
vendor/bin/pest --compact --testsuite=Browser
```

Run `vendor/bin/pest` for all PHP suites, or target a failure path with `vendor/bin/pest --compact tests/Feature/ImageFailureTest.php`. The test configuration loads [a Node helper](tests/playwright-stdin.mjs) for Playwright. The suites do not require a running Reverb instance or external queue worker.

## Code quality

The [project conventions](.ai/rules/index.md) group actions by feature, use descriptive names and typed method signatures, and favour explicit route binding and validated inputs. Straightforward React forms use Inertia’s `Form` component. More involved interactions keep state in components and hooks.

| Command | Check |
| --- | --- |
| `composer lint:check` | [Pint](pint.json) checks the Laravel formatting preset. |
| `composer types:check` | [PHPStan and Larastan](phpstan.neon) analyse application code, bootstrap, configuration, database code and routes at level 7. |
| `npm run lint:check` | [ESLint](eslint.config.js) checks JavaScript, TypeScript and React conventions. |
| `npm run format:check` | [Prettier](.prettierrc) checks resources, including Tailwind class ordering. |
| `npm run types:check` | [Strict TypeScript](tsconfig.json) checks the frontend without emitting files. Build first to generate Wayfinder imports. |

`composer test` clears cached configuration, checks PHP formatting and types, then runs the PHP suites. `composer ci:check` runs frontend linting, formatting, type checking and Node tests before `composer test`. Both require browser prerequisites. To apply formatting or automatic fixes, use `composer lint`, `npm run format` or `npm run lint`.

## Continuous integration and dependency management

The [tests workflow](.github/workflows/tests.yml) runs on pushes to `main`, pull requests and manual dispatch. Its Ubuntu job has read-only repository contents permission and uses actions pinned to commit hashes.

1. Check out the repository and configure PHP 8.5, Composer 2 and Node.js 26 with npm caching.
2. Run `composer setup` with a test Echo key and host, installing dependencies, migrating SQLite and compiling frontend assets.
3. Install Chromium and its system dependencies, then run `composer ci:check`.

[Dependabot](.github/dependabot.yml) checks GitHub Actions, Composer and npm weekly with a five-day default cooldown. It groups workflow updates and groups minor and patch updates separately for Composer and npm. Scheduled version updates ignore major releases for those two package managers.

## Project status

The photo library, public books, blog, standalone pages and menu editor are implemented. The [admin home](resources/js/pages/admin/home.tsx) is a placeholder. Photo books are the collection mechanism and the admin routes currently support creation and editing without a book deletion endpoint.

Known limitations include the access model described above and the following integration gaps.

- Publication is controlled at book level. The [public gallery](app/Http/Controllers/PhotoBookController.php) does not filter attached photos by the individual image’s `published` field.

## Author

[Simon Bennett](https://github.com/SimonWBennett) develops this application as a working photography portfolio and a publicly accessible example of his approach to software design, implementation and testing.

## Licence

Simon Bennett licenses the application code and accompanying documentation under the [MIT Licence](LICENSE).

Photographs, articles, graphics, branding and other original portfolio content are excluded from this licence. Unless otherwise stated, Simon Bennett reserves all rights to that content. See the [site copyright notice](resources/js/layouts/blocks/site-footer.tsx).
