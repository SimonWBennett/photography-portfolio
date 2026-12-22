# Photo library

[Back to the portfolio README](README.md)

For an existing library, read the [offline upgrade procedure](#upgrading-an-existing-photo-library) before migrating.

## Upload and processing limits

JPEG uploads and replacements are limited to 25 MiB and 24 million pixels. The longest edge can be up to 6,000 pixels and the shortest up to 4,000 pixels, in either orientation. Each account can submit one accepted upload or replacement per minute. Metadata edits do not use that allowance.

The default database queue holds up to three unfinished submissions per account and 25 in total, including active attempts and retries. A submission retains its slot until the worker completes, fails or discards its job. See the [SEC-002 remediation record](OWASP.md#sec-002-remediation) for configuration and deployment requirements.

## Replacing a photograph without losing the original

A database rollback cannot undo a file deletion. Spatie’s single-file collection would normally remove the previous file during replacement. [ImageUploadAction](app/Actions/Images/ImageUploadAction.php) requests a lock on the image row, removes the old media record inside the transaction and defers deletion of its files until commit.

The action also registers rollback cleanup for the new files, even if attachment fails after the media row has been inserted. Cleanup is best effort. If queue dispatch fails **after commit**, the action retains the upload and marks it failed only if the same filename is still staged. This avoids prompting a duplicate upload.

[Failure tests](tests/Feature/ImageFailureTest.php) simulate database errors, failed writes and exceptions after copying the file. They compare both the remaining rows and files. [Image management tests](tests/Feature/ImageManagementTest.php) also distinguish metadata-only edits from replacements.

## Keeping background work tied to the right file

A queued conversion may outlive the file it was created for. The [custom conversion job](app/Jobs/PerformImageConversionsJob.php) extends Spatie’s job and conditions each status update on the image still owning that specific media ID. An obsolete job cannot mark a replacement complete or failed.

The normal sequence is `staged → processing → complete`. Completion requires all four conversion flags on a freshly loaded media record and verification of the WebP files. Missing conversions raise an exception and the terminal failure callback records `failed` for current media.

[ImageStatusUpdated](app/Events/ImageStatusUpdated.php) immediately broadcasts the slug and status to the current private image channel. The [photo library](resources/js/pages/admin/photos/index.tsx) reloads only its `images` prop for visible slugs and refreshes on successful subscription to catch missed changes. [Real-time tests](tests/Feature/ImageRealtimeUpdatesTest.php) cover superseded jobs, incomplete conversions, queue failure, broadcast timing and channel access.

## Serving the right image for each view

The [image model](app/Models/Image.php) defines a cropped 300 × 300 thumbnail and WebP widths of 640, 1,280 and 1,920 pixels. Its `sourceSet()` includes only generated, uncropped variants. This keeps square thumbnails out of the gallery and avoids advertising files still in the queue.

The [gallery](resources/js/pages/photobooks/show.tsx) uses stored dimensions and responsive `sizes`, prioritises the cover and lazy-loads other photographs. The lightbox prefers the large version. [Public book tests](tests/Feature/PublicPhotoBookTest.php) check the returned data and [browser tests](tests/Browser/PortfolioTest.php) check image selection, keyboard navigation and focus restoration.

## Limiting work on a library refresh

[GetImagesAction](app/Actions/Images/GetImagesAction.php) counts matches, bounds the requested page and reuses the count when paginating. It loads six images with their media, so deleting the final page can return the user to a valid page. Public menu data is evaluated lazily and skipped on admin routes. [Pagination tests](tests/Feature/PortfolioPaginationTest.php) check model hydration, navigation queries and partial refreshes.

## Photograph access and metadata

The [photographs disk](config/filesystems.php) is local to the application, rooted at `storage/app/photographs`. Each Media Library ID has one byte-preserved JPEG and a separate `conversions/` directory. Keep the entire tree outside the document root, storage links and static aliases. Web processes and workers need access to the same persistent volume. The public disk remains available for assets such as the logo. Media Library uses the private disk and GD explicitly, regardless of the default application disk.

[PhotographController](app/Http/Controllers/PhotographController.php) returns private, no-store responses. The edit screen links to the master. Every request to `/admin/photographs/{id}/{variant}`, including `original`, requires the existing active, verified, two-factor session and `images.read`. The [URL generator](app/Support/PhotographUrlGenerator.php) routes Media Library links through this check. Delivery resolves the current media of an active image. Soft deletion retains private bytes under the existing retention policy. Replacement keeps the image ID, including its book and Markdown references, and retires the old media after commit.

Public `/photographs/{id}/{variant}` accepts only generated WebP sizes. [Publication checks](app/Actions/Images/PublishedImageAction.php) run on every request. A selected member of any published book qualifies, including its selected cover. A live blog post or reachable page qualifies from its publication timestamp. Removing the last reference, reverting to draft or soft deletion withdraws access on subsequent requests. Scheduling needs no cache refresh or scheduled job. A missing preview has an unavailable state, and a missing or unsafe file returns 404. Keep both routes out of proxy and CDN caches. Withdrawal cannot recall in-flight transfers, saved copies or earlier third-party caches.

[ReferencesImages](app/Concerns/ReferencesImages.php) indexes CommonMark image nodes by stable image ID in `blog_post_image` and `image_page`. Plain links and code samples grant no publication rights. Editors need image read permission to add library references. Use the existing save actions so body and reference writes commit together. Bulk SQL imports bypass model events and require reindexing offline. Publication timestamps and deletion flags remain on their owning models. The multi-segment image route leaves the single-segment CMS slug `photographs` available.

Use sRGB JPEGs for predictable colour. GD decodes and auto-orients pixels before encoding WebP. It does not colour-manage arbitrary input profiles. The private master retains EXIF, IPTC, XMP, profiles and thumbnails. Admin EXIF fields remain allow-listed. [PhotographFiles](app/Support/PhotographFiles.php) checks the [WebP container](https://developers.google.com/speed/webp/docs/riff_container) at completion, migration and delivery. Only one simple VP8 or VP8L image chunk with matching lengths passes. Extended metadata chunks, ICC profiles and trailing data are rejected. Review visible pixels, captions and alternative text separately.

## Upgrading an existing photo library

1. Take the site offline, block static access to legacy numeric `/storage/{media-id}/` trees at the web server and CDN, and purge old cached responses. Laravel maintenance mode alone cannot protect static files. Stop uploads and editorial writes, drain existing conversions and stop workers on every node. Review failed jobs before retrying. Back up the database and both storage roots together. Allow room for private copies and temporary conversion files.
2. Deploy code and rebuilt assets. Verify PHP EXIF and GD JPEG/WebP support, the private volume and the original `public` disk mapping. Set `APP_URL` to the existing origin. Review links on historic hosts or custom storage paths separately. Refresh cached configuration and routes, then run `php artisan migrate --no-interaction` to add the reference tables.
3. Run `php artisan app:protect-photographs --dry-run --no-interaction` to inspect records and legacy links. Resolve missing masters, mismatched filenames, conflicting private copies or unsupported disks from backup. Run `php artisan app:protect-photographs --no-interaction` with one process while the site stays offline. The [command](app/Console/Commands/ProtectPhotographs.php) verifies SHA-256 before promotion, reuses clean conversions, regenerates missing or unsafe variants synchronously and removes known legacy files only after each transaction commits. It includes soft-deleted rows, rewrites matching local library destinations to stable preview URLs and rebuilds Markdown references.
4. A failure leaves completed records in place. Keep static access blocked, reconcile reported rows and unidentified public files against backups, then rerun. Verify zero failures, compare master checksums, test a published and a withdrawn URL, confirm the old static paths cannot be fetched and check admin downloads before restarting updated workers and reopening traffic. Keep the legacy path block in place. To roll back, restore matching code, database and storage snapshots offline. Keep legacy files inaccessible until the private delivery policy is restored.
