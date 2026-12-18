# Portfolio features

[Back to the portfolio README](README.md)

## Public portfolio

- **Photo books** at `/photo-books` list published collections alphabetically. Each `/photo-book/{slug}` page presents an optional cover, description and responsive gallery. Visitors can read captions, browse the lightbox with the arrow keys and open larger WebP previews.
- **Blog** at `/blog` lists ten articles per page, newest first. Each `/blog/{slug}` page renders the article from Markdown. Drafts, future posts and unpublished books return 404 even when requested directly.
- **Standalone pages** appear at root URLs such as `/licensing` when their publication time arrives.
- **Navigation** uses active links from the main header menu. Child links open on hover or keyboard focus. The [home page](resources/js/pages/home.tsx) currently contains static text about Swaledale.

## Administration

| Area | Available operations |
| --- | --- |
| [Photos](resources/js/pages/admin/photos) | Upload a JPEG up to 25 MiB, inspect available EXIF data, edit the title, alternative text and caption, or replace the file. Preview photos, follow conversion status and soft-delete individual or multiple selections across pages. |
| [Photo books](resources/js/components/photo-book-form.tsx) | Create and edit collections, search the library by title, retain selections across pages, choose a cover and publish or unpublish. Renaming a book preserves its public URL. |
| [Pages](resources/js/components/page-form.tsx) | Manage standalone Markdown pages at `/admin/pages`. Choose a root URL and publish immediately, schedule publication or save a draft. |
| [Blog posts](resources/js/components/blog-post-form.tsx) | Write a summary and Markdown body, insert library photos, customise the slug and save a draft, publish or schedule. Edit, return to draft or soft-delete a post. The [editor](resources/js/components/markdown-editor.tsx) falls back to source text for unsupported Markdown. |
| [Navigation](resources/js/pages/admin/navigation/index.tsx) | Manage header and footer entries, edit links, toggle visibility and reorder siblings by keyboard or drag and drop. Deleting a parent removes its children. Only the header menu is currently rendered publicly. |
| [Accounts](resources/js/pages/settings) | Sign in with a password and authenticator app, recover access with a single-use code and request password resets. Members can edit their own profile, password, recovery codes and appearance. Account and permission management have separate grants. |

## Project status

The photo library, public books, blog, standalone pages and menu editor are implemented. The [admin home](resources/js/pages/admin/home.tsx) is a placeholder. Photo books are the collection mechanism and the admin routes currently support creation and editing without a book deletion endpoint.

The [public gallery](app/Http/Controllers/PhotoBookController.php) shows all attached photos when a book is published, regardless of each photo's `published` field. See [photograph access and metadata](PHOTOGRAPHS.md#photograph-access-and-metadata) for the full visibility rules.

## Screenshots

Screenshots are pending. To explore the interface locally, follow the [first visit walkthrough](DEVELOPMENT.md#first-visit).

<!-- Screenshot: Public photo book on desktop and mobile, showing the cover and responsive grid. -->
<!-- Screenshot: Lightbox with caption and navigation controls. -->
<!-- Screenshot: Admin photo library showing thumbnails and conversion states. -->
<!-- Screenshot: Photo-book editor with a selected cover and filtered library. -->
<!-- Screenshot: Blog editor with the photo picker and publication controls. -->
