# Security and release checks

[Back to the portfolio README](README.md)

- **Access control.** The [admin route group](bootstrap/app.php) requires an active, current session, a verified email address and [two-factor verification](app/Http/Middleware/RequireTwoFactorAuthentication.php) on every request. The [image channel](routes/channels.php) requires a verified session and image read access.
- **Accounts.** [Fortify](config/fortify.php) handles password login, password resets and two-factor challenges. Public registration and passkey login are disabled. The [provider](app/Providers/FortifyServiceProvider.php) records verification for the current user in the session after authenticator setup or a successful challenge.
- **Uploads.** [SaveImageRequest](app/Http/Requests/Admin/Images/SaveImageRequest.php) validates the file, size, title and generated slug. The upload action checks readable JPEG dimensions, generates a ULID filename and extracts selected camera, lens, exposure and date fields. Missing EXIF is tolerated. [EXIF tests](tests/Feature/ImageExifTest.php) check which fields are stored.
- **Media visibility.** Originals stay private. Public access to generated WebP files follows [published references](PHOTOGRAPHS.md#photograph-access-and-metadata).
- **Writes.** Models declare fillable attributes. Requests and actions select accepted fields, and database uniqueness constraints back up slug validation. The [book membership table](database/migrations/2026_11_23_000001_create_image_photo_book_table.php) uses foreign keys and a composite primary key to prevent duplicate pairs. The [cover reference](database/migrations/2026_11_23_000000_create_photo_books_table.php) becomes null on physical deletion. Row-lock behaviour depends on the database engine.
- **Dependencies.** Lock files and scheduled update proposals support review. The checked-in CI workflow has no dedicated vulnerability audit step.

## Before upgrading

Review [administrator provisioning](ACCESS-CONTROL.md#administrator-provisioning), [authentication audit deployment](ACCESS-CONTROL.md#authentication-audit-and-deployment) and [standalone page permissions](ARCHITECTURE.md#standalone-pages). For existing photo libraries, follow the [offline migration and recovery steps](PHOTOGRAPHS.md#upgrading-an-existing-photo-library).

## Browser security and release checks

[BrowserSecurity](app/Http/Middleware/BrowserSecurity.php) runs globally after proxy processing and before routing and session startup. This covers redirects and exceptions rendered inside the HTTP pipeline. The browser keeps the initial document policy across Inertia visits, so an allowed origin must be safe for public and administrative screens alike.

| Resource or capability | Enforced policy and maintenance guidance |
| --- | --- |
| Executable code | Default deny. Only same-origin scripts in built documents, with no inline handlers or string evaluation. The initial Inertia JSON is data. Keep untrusted executable content off this origin. There are no frames, plugins, workers, manifest or base URL overrides. Both framing controls deny all ancestors. Forms submit locally. |
| Styles and fonts | Vite bundles Instrument Sans locally. Inline CSS supports Laravel's font output, Inertia progress, Sonner and React/Radix positioning. Static hashes cannot describe variable styles and a nonce on a Vite tag cannot cover runtime attributes or library-created style tags. This allows CSS injection if markup sanitisation fails. Keep the Markdown filters and review any new HTML sink. |
| Images | Same-origin photographs, responsive variants and SVG assets, blob upload previews and data images used by MDXEditor. Fortify supplies inline QR SVG via same-origin JSON. External links remain navigable. Inventory external Markdown images before release. Prefer the library or set `MARKDOWN_IMAGE_HOSTS` to a comma-separated list of reviewed DNS names without schemes, paths, ports or wildcards. Only HTTPS images on those hosts are allowed. They can observe image requests across the site. |
| Connections | Same-origin HTTP including CSRF, private channel authorisation and Inertia. Set `VITE_REVERB_HOST`, `VITE_REVERB_PORT` and `VITE_REVERB_SCHEME=https` consistently at build and PHP configuration time. Only that configured WSS host and port are added in deployed environments. HTTP CORS paths, origins, methods and headers are empty. Reverb applies the separate admission policy below. |
| Browser APIs | Deny camera, microphone, geolocation, payment, USB, serial, screen capture and motion sensors. File selection needs no capture permission. Keep clipboard access for copying setup material. Bluetooth stays under browser defaults because directive support varies. The application does not request it. |

**Sessions and history.** Session cookies are HttpOnly and SameSite Lax for top-level email links. Deployed cookies are Secure, host-only and scoped to `/` across login, account and portfolio routes. Keep the default 120-minute idle lifetime unless reviewed. The encrypted XSRF cookie remains readable by the request client. Appearance and sidebar preferences remain separate. Same-origin referrers support Laravel return navigation while withholding paths and query strings from external destinations. Internal logs still need protection.

All web pages can include user props and session cookies. Session responses and errors get private, no-store caching, including redirects, reset pages, enrolment secrets, recovery codes and Inertia data. Preserve the photograph controller's own private delivery rules. [HandleInertiaRequests](app/Http/Middleware/HandleInertiaRequests.php) uses [Inertia history encryption](https://laravel.com/inertia/docs/history-encryption) on HTTPS and loopback, requesting key removal on the first Inertia response of a fresh session, including after logout. QR and recovery data remain in component state. Neither mechanism erases the address bar, browser URL history, prior downloads, screenshots, existing tabs, already rendered views or data accessible to scripts while the key is present.

## Release procedure

1. Use `APP_ENV=production`, `APP_DEBUG=false` and a canonical lowercase `APP_URL` such as `https://portfolio.example` with no path or default port. Every environment except local and testing requires this HTTPS origin and disables debug output. Include a nonstandard public port if applicable. Reject unknown hosts and redirect HTTP to HTTPS at the edge before sending traffic to PHP. Laravel refuses mismatches with 400 before authentication. Configure health checks accordingly.
2. Leave `TRUSTED_PROXIES` empty for direct TLS or supply comma-separated, individual proxy IPs. Protect the upstream from direct access. The trusted terminator must preserve the public Host and overwrite forwarded protocol and client IP. Forwarded host, port and prefix are ignored. Test direct and proxied requests, signed and reset links, cookies and canonical redirects. Confirm continuous certificate coverage before enabling traffic. Deployed HTTPS responses set [one year of HSTS](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Strict-Transport-Security) for this host only. Subdomains and preload require separate infrastructure decisions.
3. Build with `npm run build`. Exclude `public/hot` from releases. Its presence returns 503 to prevent accidental SSR delivery to a development server. Regenerate configuration and route caches in the target environment with `php artisan config:cache --no-interaction` and `php artisan route:cache --no-interaction`. Restart persistent processes. Never ship local caches. Repeat after changing origins.
4. Check final responses through the actual CDN and web server. Preserve one copy of each policy, honour private no-store and Vary, and purge stale documents. Apply correct MIME types and nosniff to direct JS, CSS, fonts, SVG and image responses, HSTS on HTTPS, and equivalent document controls on infrastructure errors. Keep fingerprinted assets cacheable. Do not expose private media or add CORS headers at the edge.
5. Exercise login, QR setup, logout and Back, Markdown, previews, gallery and live private-channel updates in a secure browser. Inspect the console and network for refused resources, mixed content, duplicate headers and unexpected origins. Review the exact source and extend the matching regression test before changing [CSP](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Content-Security-Policy).

## Reverb admission and capacity

Set `APP_URL` to the browser-facing application URL in each environment. Reverb allows its hostname, which can differ from the WebSocket endpoint in `REVERB_HOST`. A missing or invalid application URL denies all WebSocket admissions. Reverb 1.15.0 compares hostnames and ignores the origin scheme and port. A different site on the same hostname can therefore pass this check. Non-browser clients can supply their own Origin header. An accepted hostname grants access to the connection only. Private subscriptions require Laravel authorisation and a signature for the socket and channel.

Client-generated events are disabled. Reverb continues to handle protocol heartbeats, subscriptions and server-generated broadcasts.

| Environment setting | Default |
| --- | --- |
| `REVERB_APP_RATE_LIMITING_ENABLED` | `true` |
| `REVERB_APP_RATE_LIMIT_MAX_ATTEMPTS` | 60 incoming messages per connection |
| `REVERB_APP_RATE_LIMIT_DECAY_SECONDS` | 60 seconds |
| `REVERB_APP_RATE_LIMIT_TERMINATE` | `true` |
| `REVERB_APP_MAX_CONNECTIONS` | 50 concurrent connections per Reverb application per process |
| `REVERB_APP_MAX_CHANNELS_PER_CONNECTION` | 5 subscriptions |
| `REVERB_APP_MAX_MESSAGE_SIZE` | 10,000 bytes per incoming WebSocket message |
| `REVERB_MAX_REQUEST_SIZE` | 10,000 bytes per incoming HTTP request, including headers |

Use positive integers for numerical overrides. Invalid numerical values fall back to the defaults. Check existing environment overrides and remove any obsolete `REVERB_APP_ACCEPT_CLIENT_EVENTS_FROM` setting. Rebuild the target configuration cache and restart Reverb after changing these settings. The rate limit counts application messages such as subscriptions and Pusher heartbeats. WebSocket control frames use a separate protocol path. A new socket starts a new budget. The connection quota limits concurrent admitted sockets and leaves connection attempts and churn outside that quota. [Reverb restart procedure](https://laravel.com/docs/13.x/reverb#restarting)

Before closing SEC-004, verify the effective settings on the deployed process. Through the deployed WSS route, confirm the canonical browser origin connects, an unrelated or missing origin receives no connection acknowledgement, and an authorised browser receives image processing and completion updates. Check that reconnecting after session or permission revocation cannot regain private access. Use an isolated staging process to verify rate and size enforcement and confirm that normal reconnect bursts and expected concurrency fit the configured limits.

## Development

Prefer HTTPS Herd. Local HTTP custom domains lack Web Crypto and skip encrypted history. Only local mode reads a Vite HTTP(S) hostname and port from the hot marker for modules, CSS, fonts and HMR connections. [Laravel Vite](https://laravel.com/docs/13.x/vite#content-security-policy-csp-nonce) generates a fresh nonce for the React Refresh preamble on each hot request. Never cache or copy it. Plain WS for Echo is confined to local/testing. Pest ignores the local Vite hot marker and disables Inertia SSR for test requests. Browser tests load compiled assets from the test server, so Vite can keep running. Run `npm run build` before the first browser run and after frontend changes.
