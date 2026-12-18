# Local development

[Back to the portfolio README](README.md)

These steps assume a fresh checkout and an empty database. For an existing installation, review [administrator provisioning](ACCESS-CONTROL.md#administrator-provisioning) and the [photo library upgrade](PHOTOGRAPHS.md#upgrading-an-existing-photo-library) before migrating.

## Requirements

| Requirement | Details |
| --- | --- |
| PHP | 64-bit PHP 8.5 and Composer 2. Enable EXIF, Fileinfo, PDO SQLite and GD with JPEG and WebP support for the setup below. |
| PHP extensions | The locked packages also check Ctype, cURL, Date, DOM, Filter, Hash, Iconv, JSON, Libxml, Mbstring, OpenSSL, PCRE, Phar, Reflection, Session, SimpleXML, Sockets, Tokenizer, XML, XMLWriter and Zlib. Some are built in or provided by polyfills. |
| Frontend | Node.js 26 matches [.nvmrc](.nvmrc) and CI. Use the accompanying npm and the committed lock file. No separate npm version is pinned. |
| Storage | PHP needs write access to `database/`, `storage/` and `bootstrap/cache/`. Allow creation of the public storage link. For full-size uploads, allow at least 25 MiB per file and a larger request body in PHP and the web server. |

SQLite, database queues and the log mailer avoid separate database, Redis and mail services. A queue listener is needed for asynchronous conversions. Reverb is needed for live delivery. Chromium is only required for browser tests. Telescope is registered locally when installed.

## 1. Clone and prepare the environment

Run these commands in a POSIX shell. In PowerShell, use `Copy-Item .env.example .env` for the copy step.

```bash
git clone https://github.com/SimonWBennett/photography-portfolio.git
cd photography-portfolio
cp .env.example .env
```

Keep the SQLite defaults from [.env.example](.env.example) and leave `DB_DATABASE` unset to use `database/database.sqlite`. Set `APP_URL` to the exact origin used in the browser. The following example uses the local server started by `composer dev`.

## 2. Configure broadcasting before building assets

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

## 3. Install, migrate and build

On a fresh checkout with a dedicated local database, run the [Composer setup script](composer.json).

```bash
composer setup
composer check-platform-reqs
php artisan storage:link --no-interaction
php artisan app:build-admin-menu --no-interaction
```

`composer setup` runs `composer install`, copies the environment file if missing, runs `php artisan key:generate` and `php artisan migrate --force`, then runs `npm ci` and `npm run build`. The migration command can create the default SQLite file. **Avoid rerunning setup on an existing installation** because it regenerates the application key and forces migrations.

The [storage link](config/filesystems.php) exposes `storage/app/public` at `public/storage`. The header expects an optional local logo at `storage/app/public/logo.webp`, which is absent from the checkout. The [menu command](app/Console/Commands/BuildAdminMenu.php) caches links from admin route metadata. Run it again after clearing the application cache or changing those links.

## 4. Start the application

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

## First visit

1. On an empty installation run `php artisan app:create-first-admin`. Open `/admin`, sign in, verify your email address, set up an authenticator app and save the recovery codes. Use **Add user** at `/admin/users/create` for subsequent accounts. Run `php artisan app:build-admin-menu` after upgrading to refresh the cached menu.
2. Upload a JPEG at `/admin/photos/upload`. Watch `/admin/photos` for completion. If it remains staged, check the queue listener.
3. Create a book at `/admin/photo-books/create`, select the photo, choose a cover and publish. Open `/photo-books` as a guest.
4. Create an article at `/admin/blog-posts/create`. Compare a draft with a post whose publication time has passed at `/blog`.
5. Add links to `/photo-books` and `/blog` in the main header at `/admin/navigation`. The public menu is separate from the cached admin menu.

Once you have explored the portfolio, follow the [testing guide](TESTING.md) to run the checks locally.
