# First-party application security audit

## Executive summary

**17 December 2026 · main · `dc1a41e4641e9f2ddfa6d1b6f4ba630d1da3737d`**

Local HEAD, origin/main and the remote default branch all resolved to this two-parent merge of pull request #86 (CMS pages). The only initial working tree entry was the untracked prior OWASP.md. No checkout, fetch or change to tracked files was needed.

**What changed since the previous review.** Compared with `c8ed341e6544c3307eabe2fc0b6054998060e703`, this merge adds seven page administration routes and a public single-segment fallback. All 77 earlier route registrations retained their recorded methods, actions and middleware. Both pages and blog posts now use one Markdown renderer. The expanded regression suite passed its publication, route precedence, page authorisation and rendering checks. SEC-009 covers assurance for historical permission data when activating Pages. SEC-003 now includes page lists. The other seven previous recommendations remain relevant to unchanged code.

**Posture.** The strongest evidence concerns account isolation, delegated permissions, session revocation and publication rules. Existing negative tests exercise these controls through Laravel’s HTTP kernel. Assurance is lower for the lifecycle of original photographs, resource budgets, browser response policy and concurrent operations. The first decision for the portfolio owner is which original files and embedded metadata are suitable for unrestricted distribution. The next priority is to define how much work one media operation or gallery response may cause.

| Critical | High | Medium | Low | Informational | Total |
|---:|---:|---:|---:|---:|---:|
| 0 | 0 | 0 | 5 | 4 | 9 |

These counts cover hardening and assurance findings. No confirmed exploit is reported. Severity reflects the observed controls, required privileges, uncertainty about real data and workload, and potential impact. No risk acceptance is inferred from implementation choices.

**Scope.** PHP 8.5, Laravel, Eloquent, Fortify, Inertia, React and TypeScript, Media Library, CommonMark, Echo and Reverb. The review covers first-party code and configuration, integration choices, schema constraints, workflow definitions and existing tests. It is a defensive control assessment with sampled source review and existing regression testing. It does not include targeted vulnerability discovery, new bypass attempts or live penetration testing.

**Exclusions.** Framework and library internals, dependency versions and advisories, dependency provenance and lockfile integrity, external action implementations, compiled assets, external services, operating systems, hosting, production networks, database infrastructure and external monitoring. No dependency vulnerability scanners were run.

## Audit methodology

1. Verified the remote symbolic HEAD and main tip using `git ls-remote --symref origin HEAD refs/heads/main` after the initial sandbox connection failed. Compared the first parent with the merge using `git log` and `git diff --stat c8ed341 HEAD` plus path-specific diffs. Established the Git baseline with `git status --short --branch` and `git rev-parse HEAD`. Checked the project rule index and general rule. Used `git grep -in security -- .ai/rules` in place of unavailable standalone grep. Used PowerShell Get-Content, Select-String, git ls-files and git grep for first-party inspection. Reused the preceding local Composer API compatibility check and project skill guidance after verifying that the manifests, project rules and skills were unchanged. Rechecked package.json. No package risk assessment was performed.
2. Repeated the 20-category assessment using the previous source review of unchanged files and fresh inspection of changed route, controller, policy, request, action, permission, resource, React and migration code. The baseline covered all five route files, bootstrap/app.php and provider registration. Compared route declarations with `php artisan route:list --json --no-interaction` in the test copy. Traced selected gates, policies, requests, controller mappings, model fields, actions, resources, event consumers and job transitions. Reviewed selected migration constraints, session, filesystem, Fortify and Reverb settings, the tests workflow, Composer scripts and README design statements.
3. Examined phpunit.xml, tests/Pest.php, tests/TestCase.php, filesystem roots and test references to storage, external processes and database connections before execution. Used git archive of selected paths pinned to the verified full merge SHA, Expand-Archive and a separate copy of installed vendor files and the Vite manifest in a fresh temporary directory. No development environment file, public storage link, live Vite marker, existing database or shared application storage was copied. Used a fresh process key, testing environment, SQLite in memory, empty database URL, array cache, sessions and mail, synchronous queue, null broadcasting and logging, local test disks and disabled Telescope. The optional MySQL switch was off. No service was started.
4. Ran `php vendor/bin/pest --testsuite=Unit,Feature --no-coverage --do-not-cache-result --colors=never --log-junit results.xml` there. PublicPageTest ran `php artisan route:cache --no-interaction` with a temporary cache path in that copy. Recorded JUnit case names and outcomes without dataset values. Verified the runner summary and removal of the disposable tree. Ran `node --experimental-strip-types --test tests/menu-order.test.mjs` for pure ordering functions. HTTP evidence comes from application test requests. No separate network requests, browser run, production checks, added tests, automated static analysis suite or stress testing were performed.
5. Applied the [OWASP web categories](https://top10.owasp.org/2025/) and [API categories](https://owasp.org/API-Security/editions/2023/en/0x11-t10/) to the same controls. A satisfactory result concerns the sampled first-party behaviour only. Partial indicates mixed or incomplete evidence. Unable to verify indicates that the required behaviour could not be established. Finding numbers in the tables use the SEC prefix.

## OWASP coverage matrix

### OWASP Top 10:2025

| OWASP ID | Category | Assessment | Evidence | Scope exclusions | Related findings |
|---|---|---|---|---|---|
| A01:2025 | Broken Access Control | Partially satisfactory | Gates, page policies, seven area checks, channel callbacks, bulk validation and publication tests passed. Historical imported grants and file delivery remain separate concerns. | Storage infrastructure | SEC-001, SEC-008, SEC-009 |
| A02:2025 | Security Misconfiguration | Partially satisfactory | Debug defaults off. Session settings, channel origins and response policy require environment-specific assurance. | Proxy, TLS termination and host configuration outside the repository | SEC-004, SEC-005 |
| A03:2025 | Software Supply Chain Failures | Satisfactory | tests.yml uses read-only contents, fixed action references and no retained checkout credentials. Setup and check commands are literal. | Dependencies, lockfiles, external actions, runners and release infrastructure | — |
| A04:2025 | Cryptographic Failures | Partially satisfactory | User hashed cast, hidden factors and explicit resources. Storage of original media and runtime cookie protection need separate assurance. | Cryptographic implementations and live key management | SEC-001, SEC-005 |
| A05:2025 | Injection | Partially satisfactory | Both raw HTML sinks traced below. Shared renderer tested independently on pages and posts. Sampled queries use field lists, predicates and static ordering. Browser coverage incomplete. | Parser and framework internals | SEC-005 |
| A06:2025 | Insecure Design | Partially satisfactory | Locks, session versions and publication checks address state changes. Resource budgets and media retention need explicit decisions. | Hosting capacity | SEC-001, SEC-002, SEC-003, SEC-008, SEC-009 |
| A07:2025 | Authentication Failures | Partially satisfactory | Negative tests cover challenge state, reset, suspension, recent confirmation and revocation. Production password screening and parallel writers unverified. | Fortify internals and external password service | SEC-007, SEC-008 |
| A08:2025 | Software or Data Integrity Failures | Satisfactory | Field projections, guarded grants, selected-image validation, stale job checks and rollback tests passed within the sample. | Queue transport, vendor binaries and external artefacts | — |
| A09:2025 | Security Logging and Alerting Failures | Partially satisfactory | Authentication and permission audit rows, selected denials and pruning have evidence. Alert delivery and editorial history have less evidence. | External monitoring and retention | SEC-006 |
| A10:2025 | Mishandling of Exceptional Conditions | Partially satisfactory | Upload rollback, superseded conversions and audit failures tested. Worker capacity, service outage and MySQL contention remain unverified. | Actual outages, infrastructure recovery | SEC-002, SEC-007, SEC-008 |

### OWASP API Security Top 10:2023

| OWASP ID | Category | Assessment | Evidence | Scope exclusions | Related findings |
|---|---|---|---|---|---|
| API1:2023 | Broken Object Level Authorization | Partially satisfactory | UserPolicy constrains account targets. PagePolicy applies area-wide rights. Published book, post and page checks passed. Original file policy is separate. | File server behaviour | SEC-001 |
| API2:2023 | Broken Authentication | Partially satisfactory | Named limiters, pending challenge version checks and single-use recovery tests. Browser session policy and simultaneous changes remain open. | Auth package internals | SEC-005, SEC-008 |
| API3:2023 | Broken Object Property Level Authorization | Partially satisfactory | Page, permission and user resources select fields. The page editor checks image access separately. Shared props and injected grant tests passed. Original media is intentionally linked. | Actual photograph contents | SEC-001 |
| API4:2023 | Unrestricted Resource Consumption | Partially satisfactory | JPEG byte limits, blog pagination and bounded library tests. Collection size and conversion cost are separate dimensions. | Network quotas and host capacity | SEC-002, SEC-003, SEC-004 |
| API5:2023 | Broken Function Level Authorization | Partially satisfactory | Area checks passed for seven active areas. Legacy administrator fixture excludes Pages. Imported historical state was outside the test corpus. | Framework dispatcher internals and live account data | SEC-009 |
| API6:2023 | Unrestricted Access to Sensitive Business Flows | Partially satisfactory | Login, password help and confirmation throttles. Bulk and editorial operations have different capacity and audit needs. | External traffic filtering | SEC-002, SEC-003, SEC-006 |
| API7:2023 | Server Side Request Forgery | Not applicable | No user-selected outbound request destination identified in reviewed application code. MarkdownImageExtension resolves media with a database lookup and URL comparison. External image links are browser references. | Package network internals, third-party endpoints | — |
| API8:2023 | Security Misconfiguration | Partially satisfactory | Route methods, conditional JSON rendering and channel authentication mapped. Real response and handshake policy unverified. | Production network | SEC-004, SEC-005 |
| API9:2023 | Improper Inventory Management | Satisfactory | 85 registrations reconciled. PublicPageTest verifies reserved paths, route precedence, method handling and compiled routing. Redirect and framework handlers distinguished below. | Other deployments and package internals | — |
| API10:2023 | Unsafe Consumption of APIs | Unable to verify | Production password policy opts into external screening. No bespoke response parser identified. No external request or simulated outage was exercised. | External API and client internals | SEC-007 |

## Detailed findings

The evidence below is reproducible by reading the cited declarations and the named existing tests in the audited snapshot. No test attempted to retrieve real photographs, exhaust resources or cause service failures. CWE references indicate the type of control under consideration. They do not establish exploitability.

### SEC-001 · Make original photograph distribution an explicit editorial decision

**Low · Security hardening opportunity · A01, A04, A06, API1, API3 · CWE-200 (conditional) · High confidence in design, unknown data sensitivity**

- **Evidence and scope.** `app/Actions/Images/ImageUploadAction.php:34–70` gives the JPEG a generated name and assigns it to the public disk. `app/Http/Controllers/PhotoBookController.php:39–66` checks book publication and supplies an original URL. README.md:40,399 describes public originals and book-level publication. Relevant operations are photo creation and replacement and GET /photo-book/{photoBook:slug}.
- **Conditions and impact.** Original distribution is intended. If a contributor expects a private working copy, or an original contains location or other private metadata, publicly distributing that file could exceed their intent. Hiding EXIF fields from page props cannot change the bytes in a file. No real file contents or continued availability after withdrawal were verified.
- **Controls and verification.** Publication checks and public book tests cover the page. Generated file names reduce accidental collisions. The individual image flag is not the documented publication policy. There is no basis here for claiming an object authorisation bypass.
- **Action and regression.** Decide whether originals are always public. If so, show that decision during upload and require metadata review. If confidentiality or withdrawal is required, keep masters private and expose approved derivatives or authorised downloads. Test synthetic metadata and the file policy before publication, after withdrawal, on replacement and after soft deletion, including photos shared between books.

### SEC-002 · Define processing budgets for uploads and replacements

**Low · Security hardening opportunity · A06, A10, API4, API6 · CWE-770 · High confidence in controls reviewed, workload impact unmeasured**

- **Evidence and scope.** `app/Http/Requests/Admin/Images/SaveImageRequest.php:40–45`, `app/Actions/Images/ImageUploadAction.php:26–40,64–70` and `app/Jobs/PerformImageConversionsJob.php:14–46`. POST /admin/photos and PUT /admin/photos/{image:slug} require images.manage. The request limits compressed JPEG size to 25 MiB. Staging reads dimensions and records them. Conversion work depends on decoded dimensions and the number of queued files.
- **Conditions and impact.** A permitted photographer importing large originals could create a backlog or delay previews. No capacity failure was observed. Existing controls include type checks, generated names, rollback cleanup, status transitions and stale media checks. ImageManagementTest and ImageFailureTest exercise invalid uploads and failures.
- **Action and regression.** Measure representative conversions, then define a pixel budget, per-user submission budget and pending-work limit. Check before persistence or dispatch. Use small synthetic fixtures and mocked dimensions at the chosen boundaries. Verify rejected submissions leave no row, file or job and legitimate retries retain the current image.

### SEC-003 · Bound collection and batch sizes independently of record validation

**Low · Security hardening opportunity · A06, API4, API6 · CWE-770 · High confidence in collection behaviour, unknown production scale**

- **Evidence and scope.** `app/Http/Controllers/PhotoBookController.php:14–19,43–48` loads the published catalogue and each selected gallery in full. `app/Actions/Users/GetUsersAction.php:11–14` materialises the account list. `app/Actions/Pages/GetPagesAction.php:11–21` selects page metadata without bodies for the complete administration list and navigation options. `app/Http/Requests/Admin/Images/DeleteSelectedImagesRequest.php:14–16` and `app/Http/Requests/Admin/PhotoBooks/PhotoBookRequest.php:47–59` validate lists and their elements. Affected routes include GET /photo-books, /photo-book/{photoBook:slug}, /admin/users, /admin/permissions, /admin/pages and /admin/navigation, DELETE /admin/photos and book writes.
- **Conditions and impact.** As collections grow, legitimate public views and authorised batch operations can consume more memory and increase response times. A small curated site reduces exposure. Fixed blog page size and the tested admin photo paginator already demonstrate suitable patterns. Distinct and existence checks protect selection integrity.
- **Action and regression.** Set business limits for atomic batches and paginate growing lists while preserving cover and selection state. Use bounded fixtures to verify stable page order, maximum response size and all-or-nothing rejection beyond batch limits. Preserve the PortfolioPaginationTest off-page selection guarantees.

### SEC-004 · Align WebSocket admission settings with the actual browser clients

**Low · Security hardening opportunity · A02, API4, API8 · High confidence in repository defaults, live settings unverified**

- **Evidence and scope.** `config/reverb.php:85–96` allows all origins, defaults client events to members and makes rate limiting opt-in. `routes/channels.php:7–10` applies private channel checks. `resources/js/pages/admin/photos/index.tsx:71–80` uses a status notification to refresh visible records. Applies to WebSocket connections and channels associated with /broadcasting/auth.
- **Conditions and impact.** Where only the portfolio origin needs access, a wider connection policy can admit unnecessary traffic. This does not demonstrate private data disclosure. Message size limits, membership checks, generation changes and server-side refresh constrain impact. ImageRealtimeUpdatesTest:140–214 covers subscription and revocation decisions.
- **Action and regression.** Define environment-specific permitted origins, disable unneeded client events and set measured message budgets. Test an allowed origin, an unrelated origin, reconnects after revocation and normal conversion bursts against an isolated fixture. Keep channel authorisation independent of origin.

### SEC-005 · Verify the browser response policy as a release condition

**Low · Security test coverage gap · A02, A04, A05, API2, API8 · High confidence in evidence gap, deployed policy unknown**

- **Evidence and scope.** `bootstrap/app.php:38–63`, `config/session.php:35,50,172,185,202`, `config/app.php:42`, `resources/js/components/two-factor-setup-modal.tsx:73–78`. Applies to web responses, especially /login, /admin/settings/security and /user/two-factor-* responses. Repository defaults include a 120-minute lifetime, HTTP-only session cookie, SameSite Lax and environment-selected Secure. Debug defaults to false. The application exempts display preferences from cookie encryption.
- **Conditions and impact.** Effective cookie flags, history caching, CSP, framing, referrer policy, CORS, proxy and host handling depend on the running configuration. A release could change those properties without breaking the feature assertions reviewed. No missing production header or exposed secret is asserted. Password confirmation, session checks and explicit response fields mitigate exposure.
- **Action and regression.** Define a production-like test profile using dummy secrets and no network. Assert Secure, HttpOnly and intended SameSite, private no-store responses for setup material, safe exception bodies, allowed hosts and origins, and an appropriate framing and script policy. Check full document and Inertia responses. Exercise QR enrolment and page history in a browser before enforcing CSP.

### SEC-006 · Connect audit records to operational decisions

**Informational · Security hardening opportunity · A09, API6 · CWE-778 (conditional) · Moderate confidence**

- **Evidence and scope.** `app/Actions/Users/RecordAuthenticationAction.php:10–19`, `app/Actions/Users/RecordPermissionsAction.php:13–31`, `bootstrap/app.php:65–80` and `routes/console.php:12–18`. Login, account changes, permission updates and selected admin denials have structured evidence. Denial recording is rate limited. The scheduled task prunes authentication records older than 90 days in batches. Alert thresholds and a comparable editorial history were not established by this review.
- **Conditions and impact.** When investigating a disputed publication, repeated denial or unusual suspension pattern, responders may need a timeline beyond account events. Bounded recording means recorded denials should not be interpreted as a full request count. Structured event names, narrow identifiers and transactional permission history are useful safeguards.
- **Action and regression.** Identify which publication, deletion and security events require investigation. Record actor, target, decision and correlation identifier without raw request data. Define a deduplicated application alert for agreed thresholds. Test event redaction, rollback, pruning and alert suppression with a fake notification destination.

### SEC-007 · Specify the password screening outage policy

**Informational · Security test coverage gap · A07, A10, API10 · High confidence in test environment difference**

- **Evidence and scope.** `app/Providers/AppServiceProvider.php:46–53` selects uncompromised-password screening in production. `app/Actions/Fortify/CreateNewUser.php:24–34` and `app/Actions/Fortify/ResetUserPassword.php:27–37` consume password rules. Review POST /admin/users, POST /reset-password and PUT /admin/settings/password against the same policy.
- **Conditions and impact.** A screening service interruption could affect the ability to change credentials. The testing environment exercises a different default rule branch. No claim is made about the provider’s error handling. Local complexity rules, reset token checks and throttling serve separate purposes.
- **Action and regression.** Specify the expected decision, user message and retry behaviour when screening is unavailable. Exercise the application rule with an isolated fake for acceptable, rejected, malformed and unavailable results. Assert the intended persistence outcome and absence of password material in logs. Do not contact a live provider.

### SEC-008 · Make the existing concurrency check part of isolated release evidence

**Informational · Security test coverage gap · A01, A06, A07, A10, API2 · High confidence**

- **Evidence and scope.** `tests/Feature/AccountConcurrencyTest.php:56–109` requires explicit MySQL opt-in. `app/Actions/Users/LockAccountAction.php:18` and `app/Actions/Users/UpdatePermissionsAction.php:17–24` lock and re-authorise inside a transaction. Covers account grants, suspension, login, session revocation and recovery. The tests workflow at `.github/workflows/tests.yml:12–45` does not provision this dedicated database.
- **Conditions and impact.** Competing account operations need database-specific evidence. The SQLite run cannot establish MySQL lock behaviour. The single skipped case is an assurance limitation. It is not evidence of a race. Ordered locking, version checks and passing serial rollback cases reduce uncertainty.
- **Action and regression.** Run the existing gated case in a separate disposable CI database with no access to application data. Check its result explicitly and keep it isolated from routine development databases. Verify final grants, session validity, suspension counters and audit consistency across concurrent changes.

### SEC-009 · Verify historical grants when activating Pages

**Informational · Security test coverage gap · A01, A06, API5 · High confidence in the registry change, historical data unknown**

- **Evidence and scope.** `app/Enums/PermissionArea.php:12–30` now includes Pages in the active set. `app/Data/PermissionBitmap.php:14–35,97–105` decodes allocated fields and uses the active registry for effective access and assignments. `tests/Unit/PermissionBitmapTest.php:30–38` verifies that the previous standard administrator value does not automatically grant Pages. README.md:224 calls for review of imported dormant fields. Relevant operations are /admin/pages and its subroutes, /admin/permissions/{user} and page selection in /admin/navigation.
- **Conditions and impact.** Only historical or imported records carrying previously unused assignments require reconciliation. The tests establish the standard upgrade case. They cannot establish which non-standard records exist or whether any corresponding grant is intended. No live account was read and no unauthorised access is asserted.
- **Controls and verification.** The standard migration assigns a known value to one designated administrator. Named assignment validation, delegation limits, page policy tests and explicit provisioning constrain normal writes. PermissionBitmapTest, PermissionsTest and PageManagementTest passed.
- **Action and regression.** Make the documented review repeatable with a read-only first-party release check that reports aggregate counts of assignments requiring review. Use synthetic previous-release records for ordinary users, former administrators and imported values. Assert that the release check distinguishes expected grants from records needing review, makes no writes and leaves unrelated areas unchanged. Require a recorded decision before treating a historical grant as intentional.

## Endpoint security inventory

The following 85 rows are the test application’s route registrations, including configured framework handlers. Paths are relative to the application. The three channel patterns follow the HTTP rows. Controller names are shortened. JSON and Inertia representations share the same routes, including the negotiated page, blog, permission and user responses in the admin controllers. No separate versioned API group, registration page or Telescope dashboard appeared. The page fallback is restricted to a single valid segment and excludes registration.

**Reading the inventory.** Verified means a signed-in account with verified email. 2FA means an enrolled factor and verified session. PW means password confirmation middleware. SecureFortifyOperations and RequireTwoFactorAuthentication distinguish enrolment from an existing factor. Self means account or current session scope. The authorisation column primarily lists route gates. Target policies and write-time rechecks are described below. Mapped means the declaration was inspected. It does not claim every verb was exercised. A dash means no separate application gate or route limiter identified in that column. Handler checks, global middleware and broker limits may still apply.

**Limits per minute.** Login uses five per normalised identifier and IP combination plus 30 per IP. Two-factor uses five per pending account. Verification uses six per route and account. Account-security uses six per route and account or IP. 6,1 denotes six per minute. The password broker also declares a 60-second throttle and 60-minute expiry. See FortifyServiceProvider.php:199–209, SecureFortifyOperations.php:15–22 and config/auth.php:101–103.

| HTTP method | Route | Controller | Authentication | Authorisation | Rate limiting | Assessment |
|---|---|---|---|---|---|---|
| GET, HEAD | `/` | Inertia/Controller | Public | — | — | Mapped |
| GET, HEAD | `/admin` | Inertia/Controller | Verified + 2FA | access-admin | — | Mapped |
| GET, HEAD | `/admin/blog-posts` | Admin/BlogPostController@index | Verified + 2FA | access-admin + blog-posts.read | — | Mapped |
| POST | `/admin/blog-posts` | Admin/BlogPostController@store | Verified + 2FA | access-admin + blog-posts.manage | — | Mapped |
| GET, HEAD | `/admin/blog-posts/create` | Admin/BlogPostController@create | Verified + 2FA | access-admin + blog-posts.manage | — | Mapped |
| GET, HEAD | `/admin/blog-posts/{blogPost:slug}` | Admin/BlogPostController@show | Verified + 2FA | access-admin + blog-posts.read | — | Mapped |
| PUT | `/admin/blog-posts/{blogPost:slug}` | Admin/BlogPostController@update | Verified + 2FA | access-admin + blog-posts.manage | — | Mapped |
| DELETE | `/admin/blog-posts/{blogPost:slug}` | Admin/BlogPostController@destroy | Verified + 2FA | access-admin + blog-posts.manage | — | Mapped |
| GET, HEAD | `/admin/blog-posts/{blogPost:slug}/edit` | Admin/BlogPostController@edit | Verified + 2FA | access-admin + blog-posts.manage | — | Mapped |
| GET, HEAD | `/admin/navigation` | Admin/NavigationController@index | Verified + 2FA | access-admin + navigation.read | — | Mapped |
| POST | `/admin/navigation` | Admin/NavigationController@create | Verified + 2FA | access-admin + navigation.manage | — | Mapped |
| PATCH | `/admin/navigation/order` | Admin/NavigationController@reorder | Verified + 2FA | access-admin + navigation.manage | — | Mapped |
| PATCH | `/admin/navigation/{menuItem}` | Admin/NavigationController@update | Verified + 2FA | access-admin + navigation.manage | — | Mapped |
| DELETE | `/admin/navigation/{menuItem}` | Admin/NavigationController@destroy | Verified + 2FA | access-admin + navigation.manage | — | Mapped |
| PATCH | `/admin/navigation/{menuItem}/status` | Admin/NavigationController@updateStatus | Verified + 2FA | access-admin + navigation.manage | — | Mapped |
| GET, HEAD | `/admin/pages` | Admin/PageController@index | Verified + 2FA | access-admin + pages.read | — | Gate + policy |
| POST | `/admin/pages` | Admin/PageController@store | Verified + 2FA | access-admin + pages.manage | — | PagePolicy |
| GET, HEAD | `/admin/pages/create` | Admin/PageController@create | Verified + 2FA | access-admin + pages.manage | — | Gate + policy |
| GET, HEAD | `/admin/pages/{page:slug}` | Admin/PageController@show | Verified + 2FA | access-admin + pages.read | — | PagePolicy |
| PUT | `/admin/pages/{page:slug}` | Admin/PageController@update | Verified + 2FA | access-admin + pages.manage | — | PagePolicy |
| DELETE | `/admin/pages/{page:slug}` | Admin/PageController@destroy | Verified + 2FA | access-admin + pages.manage | — | PagePolicy |
| GET, HEAD | `/admin/pages/{page:slug}/edit` | Admin/PageController@edit | Verified + 2FA | access-admin + pages.manage | — | PagePolicy |
| GET, HEAD | `/admin/permissions` | Admin/PermissionController@index | Verified + 2FA | access-admin + permissions.read | — | Mapped |
| GET, HEAD | `/admin/permissions/{user}` | Admin/PermissionController@show | Verified + 2FA | access-admin + permissions.read | — | Mapped |
| PUT | `/admin/permissions/{user}` | Admin/PermissionController@update | Verified + 2FA | access-admin + permissions.manage | — | Mapped |
| GET, HEAD | `/admin/photo-books` | Admin/PhotoBookController@index | Verified + 2FA | access-admin + photo-books.read | — | Mapped |
| POST | `/admin/photo-books` | Admin/PhotoBookController@store | Verified + 2FA | access-admin + photo-books.manage | — | Mapped |
| GET, HEAD | `/admin/photo-books/create` | Admin/PhotoBookController@create | Verified + 2FA | access-admin + photo-books.manage | — | Mapped |
| PUT | `/admin/photo-books/{photoBook:slug}` | Admin/PhotoBookController@update | Verified + 2FA | access-admin + photo-books.manage | — | Mapped |
| GET, HEAD | `/admin/photo-books/{photoBook:slug}/edit` | Admin/PhotoBookController@edit | Verified + 2FA | access-admin + photo-books.manage | — | Mapped |
| GET, HEAD | `/admin/photos` | Admin/ImageController@index | Verified + 2FA | access-admin + images.read | — | SEC-002 |
| POST | `/admin/photos` | Admin/ImageController@store | Verified + 2FA | access-admin + images.manage | — | SEC-002 |
| DELETE | `/admin/photos` | Admin/ImageController@deleteSelected | Verified + 2FA | access-admin + images.manage | — | SEC-002 |
| GET, HEAD | `/admin/photos/upload` | Admin/ImageController@create | Verified + 2FA | access-admin + images.manage | — | SEC-002 |
| DELETE | `/admin/photos/{image:slug}` | Admin/ImageController@delete | Verified + 2FA | access-admin + images.manage | — | SEC-002 |
| PUT | `/admin/photos/{image:slug}` | Admin/ImageController@update | Verified + 2FA | access-admin + images.manage | — | SEC-002 |
| GET, HEAD | `/admin/photos/{image:slug}/edit` | Admin/ImageController@edit | Verified + 2FA | access-admin + images.manage | — | SEC-002 |
| GET, HEAD, POST, PUT, PATCH, DELETE, OPTIONS, QUERY | `/admin/settings` | Routing/RedirectController | Verified + 2FA | Self | — | Redirect only |
| GET, HEAD | `/admin/settings/appearance` | Inertia/Controller | Verified + 2FA | Self | — | Mapped |
| PUT | `/admin/settings/password` | Settings/SecurityController@update | Verified + 2FA | Self | 6,1 | Mapped |
| GET, HEAD | `/admin/settings/profile` | Settings/ProfileController@edit | Verified + 2FA | Self | — | Mapped |
| PATCH | `/admin/settings/profile` | Settings/ProfileController@update | Verified + 2FA + PW 300s | Self | — | Mapped |
| DELETE | `/admin/settings/profile` | Settings/ProfileController@destroy | Verified + 2FA | Self | — | Mapped |
| GET, HEAD | `/admin/settings/security` | Settings/SecurityController@edit | Verified + 2FA + PW | Self | — | Mapped |
| DELETE | `/admin/settings/sessions` | Settings/SecurityController@revokeSessions | Verified + 2FA + PW 300s | Self | 6,1 | Mapped |
| POST | `/admin/users` | Admin/UserController@store | Verified + 2FA | access-admin + users.manage | — | Mapped |
| GET, HEAD | `/admin/users` | Admin/UserController@index | Verified + 2FA | access-admin + users.read | — | Mapped |
| GET, HEAD | `/admin/users/create` | Admin/UserController@create | Verified + 2FA | access-admin + users.manage | — | Mapped |
| GET, HEAD | `/admin/users/{user}` | Admin/UserController@show | Verified + 2FA | access-admin + users.read | — | Mapped |
| PATCH | `/admin/users/{user}` | Admin/UserController@update | Verified + 2FA | access-admin + users.manage | — | Mapped |
| PATCH | `/admin/users/{user}/reactivate` | Admin/UserController@reactivate | Verified + 2FA | access-admin + users.manage + changeSuspension,user | — | Mapped |
| DELETE | `/admin/users/{user}/sessions` | Admin/UserController@revokeSessions | Verified + 2FA + PW 300s | access-admin + users.manage + revokeSessions,user | 6,1 | Mapped |
| PATCH | `/admin/users/{user}/suspend` | Admin/UserController@suspend | Verified + 2FA | access-admin + users.manage + changeSuspension,user | — | Mapped |
| GET, HEAD | `/blog` | BlogPostController@index | Public | Published | — | Mapped |
| GET, HEAD | `/blog/{blogPost:slug}` | BlogPostController@show | Public | Published | — | Renderer tested |
| GET, POST, HEAD | `/broadcasting/auth` | Broadcasting/BroadcastController@authenticate | Channel session | Channel rules | — | Rules tested |
| POST | `/email/verification-notification` | EmailVerificationNotificationController@store | Session | Self | verification | Mapped |
| GET, HEAD | `/email/verify` | EmailVerificationPromptController@__invoke | Session | Self | — | Mapped |
| GET, HEAD | `/email/verify/{id}/{hash}` | VerifyEmailController@__invoke | Session | Signed + subject | verification | Mapped |
| GET, HEAD | `/forgot-password` | PasswordResetLinkController@create | Guest | — | — | Mapped |
| POST | `/forgot-password` | PasswordResetLinkController@store | Guest | — | account-security | Mapped |
| GET, HEAD | `/login` | AuthenticatedSessionController@create | Guest | — | — | Mapped |
| POST | `/login` | AuthenticatedSessionController@store | Guest | — | login | Mapped |
| POST | `/logout` | AuthenticatedSessionController@destroy | Session | Self | — | Mapped |
| GET, HEAD | `/photo-book/{photoBook:slug}` | PhotoBookController@show | Public | Published | — | SEC-001, 003 |
| GET, HEAD | `/photo-books` | PhotoBookController@index | Public | Published | — | SEC-001, 003 |
| POST | `/reset-password` | NewPasswordController@store | Guest | — | account-security | Mapped |
| GET, HEAD | `/reset-password/{token}` | NewPasswordController@create | Guest | — | — | Mapped |
| GET, HEAD | `/storage/{path}` | Closure | Handler | Unverified | — | Unable to verify |
| PUT | `/storage/{path}` | Closure | Handler | Unverified | — | Unable to verify |
| GET, HEAD | `/two-factor-challenge` | TwoFactorAuthenticatedSessionController@create | Guest | — | — | Mapped |
| POST | `/two-factor-challenge` | TwoFactorAuthenticatedSessionController@store | Guest | — | two-factor | Mapped |
| GET, HEAD | `/two-factor-setup` | Settings/SecurityController@setup | Verified + PW | Enrolment flow | — | Mapped |
| GET, HEAD | `/up` | Http/HealthCheck | Public | — | — | Health |
| GET, HEAD | `/user/confirm-password` | ConfirmablePasswordController@show | Session | Self | — | Mapped |
| POST | `/user/confirm-password` | ConfirmablePasswordController@store | Session | Self | 6,1 | Mapped |
| GET, HEAD | `/user/confirmed-password-status` | ConfirmedPasswordStatusController@show | Session | Self | — | Mapped |
| POST | `/user/confirmed-two-factor-authentication` | ConfirmedTwoFactorAuthenticationController@store | Verified + PW | Enrolment flow | account-security | Mapped |
| POST | `/user/two-factor-authentication` | TwoFactorAuthenticationController@store | Verified + PW | Enrolment flow | — | Mapped |
| DELETE | `/user/two-factor-authentication` | TwoFactorAuthenticationController@destroy | Verified + PW | Denied | — | Blocked by middleware |
| GET, HEAD | `/user/two-factor-qr-code` | TwoFactorQrCodeController@show | Verified + PW | Enrolment flow | — | Mapped |
| GET, HEAD | `/user/two-factor-recovery-codes` | RecoveryCodeController@index | Verified + PW | Verified factor | — | Mapped |
| POST | `/user/two-factor-recovery-codes` | RecoveryCodeController@store | Verified + PW | Verified factor | — | Mapped |
| GET, HEAD | `/user/two-factor-secret-key` | TwoFactorSecretKeyController@show | Verified + PW | Enrolment flow | — | Mapped |
| GET, HEAD | `/{fallbackPlaceholder}` | PageController@show | Public | Unreserved published page | — | Compiled and ordinary routing tested |
| Channel | `App.Models.User.{id}` | routes/channels.php | Verified + 2FA | Matching account ID | Reverb settings | Mapped |
| Channel | `admin.images` | routes/channels.php | Verified + 2FA | images.read + current name | Reverb settings | Rules tested |
| Channel | `admin.images.{generation}` | routes/channels.php | Verified + 2FA | images.read + current generation | Reverb settings | Rules tested |

**Inventory interpretation.** The admin settings redirect has a broad method registration but only redirects to profile settings. Navigation order has a literal path and item routes constrain identifiers to numbers. Blog and page creation paths precede the corresponding slug readers. For Pages, routes/admin.php:155–198 uses area gates for index and create, with controller checks for viewAny and create. Store, show, edit, update and destroy call the create, view, update, update and delete policies respectively. PagePolicy.php:10–33 maps these to area rights. The public fallback comes after explicit routes. PageSlugs.php:12–52 reserves application segments and public paths. PublicPageTest.php:14–83 exercises cached and normal routing, including a wrong method, invalid paths, renamed and deleted pages. Settings inherit verification and 2FA without the staff area gate. The application deliberately denies factor disablement despite its registered method. The storage handlers arise from the local disk serve option in config/filesystems.php. The route list alone does not establish whether a file can be read or written. These handlers are distinct from static public media. No obsolete application handler was established from the available snapshot.

## Existing security controls

### Identity, authorisation and session boundaries

- `bootstrap/app.php` separates the admin group from settings and appends EnsureActiveAccount to web requests. The middleware checks suspension and session version and clears invalid pending challenges. RequireTwoFactorAuthentication suppresses remember-me on login, checks the verified session and distinguishes HTML redirects from JSON denials. FortifyServiceProvider records the password step time, regenerates session state on confirmation and invalidates a login when completion fails. AccountSecurityTest, AccountSuspensionTest and AuthenticationAuditTest exercise stale, suspended and failed states.
- `app/Providers/AuthorizationServiceProvider.php` denies suspended users before other gates and defines read and manage gates from active areas. `app/Policies/UserPolicy.php` constrains changes to other accounts. UpdatePermissionsAction locks current records, checks the existing target and rejects grants beyond the actor’s scope. RecordPermissionsAction requires a transaction. PermissionBitmapTest covers reserved, unallocated and inactive fields. PermissionsTest exercises direct mutations, cross-area listings and same-session revocation.
- `app/Http/Middleware/AdminMiddleware.php` filters cached menu entries for the current request. The route gate remains authoritative even where a client can display a link. The channel callbacks independently require a verified session. Echo refreshes displayed data from the server when notified of a visible image change.
- `app/Models/User.php:38–56,98` limits mass assignment, hides authentication material and uses a hashed password cast. UserResource selects profile fields. AdminUserResource adds suspension and policy decisions. PermissionResource selects named assignments and editability. SharedAuthPropsTest confirms a null guest identity and explicit signed-in profile. These projections reduce accidental serialisation of secret fields. They do not verify encryption of every session, queued payload or log.

### Page publication and navigation

- `SavePageRequest.php:36–71` builds a PageData value from validated content. SavePageAction writes four named fields and translates a uniqueness conflict to a validation error. The pages migration enforces slug uniqueness and soft deletion. The menu migration uses a nullable foreign key with restricted hard deletion. ValidatesPublicationTime preserves an omitted date, clears an explicitly empty date and converts supplied times to UTC.
- `GetPublishedPageAction.php:12–17` checks reserved names and queries the published scope. `Page.php:17–26` combines soft deletion with a publication time no later than the current time. The public controller supplies title and rendered body. Admin detail uses PageResource with editable Markdown. The page list excludes bodies. The optional image picker separately checks images.read on both form routes.
- `NavigationController.php:25–39` supplies page options only to readers. ValidatesMenuTarget distinguishes retaining an existing reference from selecting a new page, requires mutually exclusive targets and checks new selections against non-deleted records. GetMenuAction filters linked pages at request time. NavigationManagementTest.php:267–312 covers publication, rename, withdrawal, deletion, hidden descendants and retention by a restricted editor.

### Rendering and data integrity

Both tracked React uses of `dangerouslySetInnerHTML` were inspected. The shared component receives HTML from two public controllers. The independent rendering assertions below exercise stored data without passing it through either save request.

| Sink | Provenance and transformations | Assurance |
|---|---|---|
| `resources/js/components/markdown-body.tsx:5` | Editor → SaveBlogPostRequest.php:44–47 or SavePageRequest.php:45–56 → SafeMarkdown.php:17–76 → stored body → BlogPostController.php:32–41 or PageController.php:12–20 → MarkdownRenderer.php:9–14 → Inertia bodyHtml → blog/show.tsx:33 or pages/show.tsx:19. Both requests cap the body at 100,000 characters and check decoded text, encoding, parsed HTML and destinations. The renderer independently strips HTML and disables unsafe links. MarkdownImageExtension substitutes a small variant only for matching library URLs with a generated conversion. | PublicBlogPostTest.php:72 onwards and PublicPageTest.php:48–68 passed with factory-created stored content. Both retain intended formatting and exclude the tested raw script and unsafe link output. This demonstrates independent handling for those cases. It does not establish parity with every rule in the validator or full browser safety. |
| `resources/js/components/two-factor-setup-modal.tsx:78` | GET /user/two-factor-qr-code → `resources/js/hooks/use-two-factor-auth.ts:51` reads the SVG field → manage-two-factor.tsx:101 passes it to the modal → modal renders inline SVG. The source is a same-application Fortify response behind session, verification, enrolment and password controls. | The TypeScript assertion describes the response shape. It does not sanitise markup. Trust rests on the configured QR producer. No user-controlled SVG path was established. Generator internals and browser execution remain unverified. |

The blog index selects summary fields and limits each page to ten. The detail action rejects drafts and future posts before rendering. PublicBlogPostTest covers unavailable records. PublicPhotoBookTest covers missing, deleted and unpublished books. The image selector trims search to 255 characters, uses a query predicate and clamps the page within the available range with six rows per page. Navigation reorder operations lock groups and reject stale membership. The reviewed image, book and post slug migrations establish unique constraints. The image–book pivot uses foreign keys and the cover relation allows null on deletion.

### Persistence, failures and delivery

ImageUploadAction separates after-commit cleanup of replaced files from rollback cleanup of a new candidate. PerformImageConversionsJob checks current media association before status updates and requires conversions before completion. ImageFailureTest and ImageRealtimeUpdatesTest exercise rollback, incomplete work and late callbacks. These are controlled failure paths. A real queue restart or interrupted filesystem operation was outside the run.

The first-party CI workflow runs on pushes to main, pull requests and manual dispatch. Its contents permission is read-only, checkout credential persistence is disabled, and the workflow uses fixed action references and literal commands. The reviewed job contains no explicit repository secret interpolation, publishing step or custom download of a release artefact. Composer setup includes application key generation, forced migration and a frontend build. Its intended boundary is a fresh CI workspace. The audit did not execute setup or CI deployment scripts.

## Security test coverage

| Group | Executed | Passed | Failed | Skipped |
|---|---:|---:|---:|---:|
| Pest Unit and Feature | 324 | 324 | 0 | 1 |
| Node ordering tests | 2 | 2 | 0 | 0 |

Pest reported 325 cases and 2,777 assertions in 33.962 seconds. The JUnit skip record matches the explicit MySQL opt-out in AccountConcurrencyTest.php:109. The two Node checks passed for grouping with orphaned and independent rows, and immutable sibling movement outside invalid destinations.

### Authorisation evidence from existing HTTP tests

| Principal or transition | Observed decision | Evidence and result |
|---|---|---|
| Guest | Public reading allowed, admin blog JSON access and image subscriptions refused | PublicBlogPostTest, BlogPostManagementTest, ImageRealtimeUpdatesTest passed |
| Unverified member | Protected pages and image subscription refused even with a factor marker | EmailVerificationTest and ImageRealtimeUpdatesTest passed |
| Enrolled member without a verified session | Fresh authentication required | AdminAuthenticationTest passed |
| Member without staff privileges | Self-service distinguished from staff actions | AccountSecurityTest and PermissionsTest passed |
| Read-only staff | Area listings checked separately and editors and mutations refused, including bulk actions | PermissionsTest passed |
| Scoped manager | Revocation constrained by target and grant delegation constrained by both current and proposed scope | AccountSecurityTest and PermissionsTest passed |
| Administrator | Authenticated management, uploads and publication exercised | AdminUserTest, ImageManagementTest and PhotoBookManagementTest passed |
| Suspended or reactivated account | Existing sessions and former subscriptions retired | AccountSuspensionTest passed |
| Grant change during session | Subsequent request reflects revocation | PermissionsTest passed |
| Page reader and manager | Read access allowed inspection and denied deletion. Page management alone did not supply image options. Removing Pages access denied the next detail request. | PageManagementTest passed |
| Navigation editor without page read | Existing page target could be retained, new page selection restricted and options withheld | NavigationManagementTest passed |
| Missing CSRF proof | Session revocation rejected | AccountSecurityTest.php:137 passed. This assertion covers one operation. |
| Concurrent account updates | No database-specific result | AccountConcurrencyTest skipped |

### Unexecuted checks

All cases in the following browser files were **not run**. The isolated copy had no running application server or configured browser session. The project forbids starting a serving process and using the development instance would break isolation. Line numbers identify declarations, including all dataset variants.

| File under tests/Browser | Declarations not run |
|---|---|
| AdminLoginTest.php | 7, 41, 57, 66, 75, 86, 95, 103 |
| BlogPostCreateTest.php | 6, 29, 52, 78 |
| BlogPostDeleteTest.php | 5, 24 |
| BlogPostEditTest.php | 5, 44, 75 |
| BlogPostImageTest.php | 9, 39, 58 |
| BlogReadingTest.php | 5 |
| NavigationTest.php | 12, 24, 32, 46, 58 |
| PageEditorTest.php | 6, 24 |
| PortfolioTest.php | 9, 22, 40, 62 |

The regression recommendations in SEC-001 through SEC-009 are unexecuted unless separately listed as existing cases. No additional security test was created. In particular, middleware declarations are insufficient evidence for every verb, request format and role combination. The matrix summarises the cases that ran.

<details>
<summary>Case ledger for the 325 Pest cases</summary>

Each entry covers all datasets of the named test. Counts greater than one are shown in brackets. Test descriptions are normalised for readability and dataset values are omitted.

**`tests/Unit/Actions/NavigationAdmin/NavigationActionsTest.php`**

- Passed — it refuses to create a child when its parent disappears after validation
- Passed — it rolls back earlier position changes when a later write fails

**`tests/Unit/Models/MenuItemTest.php`**

- Passed — it casts the location and active status
- Passed — it returns active items for the requested menu in the right order

**`tests/Unit/PermissionBitmapTest.php`**

- Passed (7 cases) — it normalises complete bytes without truncating significant digits
- Passed (14 cases) — it rejects malformed reserved and unallocated bits
- Passed (8 cases) — it keeps each two-bit field independent and immutable
- Passed — it excludes inactive areas from delegation and effective access

**`tests/Unit/TitleSlugTest.php`**

- Passed (5 cases) — it normalises titles and bounds the generated URL segment

**`tests/Feature/AccountConcurrencyTest.php`**

- Skipped — it serialises competing account operations on an isolated MySQL schema

**`tests/Feature/AccountSecurityTest.php`**

- Passed (2 cases) — it clears both factors without changing account status, password or grants
- Passed — it rejects unknown IDs and cancelled recovery
- Passed (2 cases) — it rejects stale challenges before consuming the code
- Passed — it revokes self including the current session and denies unexpected fields
- Passed — it requires recent password confirmation and a verified factor for session revocation
- Passed (2 cases) — it lets a scoped manager revoke credentials without changing any other security state
- Passed (4 cases) — it denies unauthorised revocation
- Passed (2 cases) — it invalidates existing sessions and stale management decisions
- Passed — it rejects a session revocation without CSRF proof
- Passed — it audits denied account actions and exposes no audit mutation endpoints
- Passed — it refreshes account capabilities on a partial reload after a demotion
- Passed — it rejects the previous authenticator and recovery codes after fresh enrolment
- Passed — it uses the password step time for recent confirmation even after a delayed challenge

**`tests/Feature/AccountSuspensionTest.php`**

- Passed — it suspends on the third consecutive failed password and rejects correct credentials
- Passed — it counts failures across password and second factor checks and honours the configured limit
- Passed — it resets consecutive failures only after the challenge succeeds
- Passed — it allows full user managers to suspend and reactivate members without changing permissions
- Passed (4 cases) — it rejects self suspension, protected accounts and insufficient authority
- Passed — it retires active sessions and private image subscriptions even after reactivation
- Passed — it blocks suspended sessions before any account settings changes
- Passed — it recovers a suspended administrator through the console without bypassing two factor login

**`tests/Feature/AdminAuthenticationTest.php`**

- Passed — it keeps the portfolio public and removes public registration and passkey login
- Passed — it requires authentication for every admin route including writes
- Passed — it requires a confirmed authenticator before granting first-time admin access
- Passed — it requires a valid second factor and returns to the requested admin page
- Passed — it accepts a single-use recovery code during login
- Passed — it requires a fresh login for an enrolled account without a verified session

**`tests/Feature/AdminMenuTest.php`**

- Passed — it shares an empty admin menu when the cache is empty
- Passed — it shares the array menu produced by the admin menu command
- Passed — it links to Blog Posts and Pages between Photo Books and Navigation
- Passed — it shares legacy cached collections as ordered lists with empty children for leaves

**`tests/Feature/AdminUserTest.php`**

- Passed — it creates the first administrator only when there are no accounts
- Passed — it adds an account without replacing the signed-in administrator
- Passed — it rejects duplicate emails and unconfirmed passwords

**`tests/Feature/AuthenticationAuditTest.php`**

- Passed — it attributes successes and failures without retaining credentials or unverified identifiers
- Passed — it records confirmed enrolment and regeneration exactly once
- Passed — it invalidates current and prior logins after a password change
- Passed — it keeps password help responses uniform and invalidates sessions and the used token on reset
- Passed — it rolls back revocation and recovery when auditing fails
- Passed — it fails closed when login auditing fails
- Passed — it rotates the session on successful password confirmation and audits both outcomes
- Passed — it expires only old authentication records and leaves channel generations intact

**`tests/Feature/BlogPostManagementTest.php`**

- Passed — it lists active blog posts without sending their bodies
- Passed — it marks only future posts as scheduled on the index
- Passed — it returns 401 to guests for all blog post routes
- Passed — it provides draft defaults and saves Markdown without accepting system fields
- Passed — it loads an edit by slug and keeps its URL when scheduling a renamed post
- Passed — it preserves a scheduled time when omitted and allows returning to a draft
- Passed — it soft deletes posts and returns 404 when editing deleted posts
- Passed — it returns 422 for missing content
- Passed — it returns 422 for a reserved slug and an invalid publication time
- Passed — it returns 422 for unsafe content and invalid slugs on creation
- Passed (13 cases) — it returns 422 without changing a post for unsafe input

**`tests/Feature/EmailVerificationTest.php`**

- Passed — it takes an administrator created on the console through verification before enrolment
- Passed — it keeps the intended signed URL across guest login
- Passed — it rejects tampered expired mismatched and stale verification URLs
- Passed — it limits resends and blocks unverified protected pages despite a confirmed authenticator
- Passed — it rejects suspended verification before processing the signature
- Passed — it revokes verification on email change and only verifies the new address

**`tests/Feature/ExampleTest.php`**

- Passed — it can test something

**`tests/Feature/ImageExifTest.php`**

- Passed — it persists only the selected photo information tags

**`tests/Feature/ImageFailureTest.php`**

- Passed (2 cases) — it rolls back failed attachment even after the new file has been written
- Passed — it does not persist a photo on storage write failure
- Passed — it does not attach media if database persistence fails
- Passed — it rejects corrupt uploads and duplicate slugs without writing files
- Passed — it records dimensions and schedules conversions after commit

**`tests/Feature/ImageManagementTest.php`**

- Passed — it loads the upload screen without an existing image
- Passed — it opens the last index page only when requested
- Passed — it loads the edit screen with existing image data
- Passed — it soft deletes an image and excludes it from the index
- Passed — it returns not found for unknown slugs and legacy numeric IDs
- Passed — it gives existing images unique slugs, including soft-deleted images
- Passed — it requires authentication to edit or delete images
- Passed — it saves metadata without requiring or replacing the photo
- Passed — it replaces the photo on the existing record using a spoofed put request
- Passed (5 cases) — it rejects invalid edits without changing the image
- Passed — it uses the photobook slug rules on uploads and edits
- Passed — it requires authentication and an existing active image to save edits
- Passed — it soft deletes only the selected images and keeps their media
- Passed (3 cases) — it rejects invalid bulk deletion before deleting any images
- Passed — it requires authentication to delete selected images
- Passed (2 cases) — it accepts JPEG uploads
- Passed — it accepts JPEG uploads and replacements up to 25 MB
- Passed — it rejects JPEG uploads larger than 25 MB
- Passed (2 cases) — it rejects PNG uploads even when renamed as JPEG
- Passed — it accepts JPEG uploads and replacements declared as image/jpg
- Passed — it writes every required WebP and broadcasts completion with the sync queue
- Passed — it keeps the committed upload and reports failure if the queue cannot start

**`tests/Feature/ImageRealtimeUpdatesTest.php`**

- Passed — it broadcasts processing and completion after all conversions are generated
- Passed — it broadcasts processing immediately before conversions run
- Passed — it does not mark incomplete conversions as complete
- Passed — it broadcasts terminal conversion failures
- Passed — it serves the thumbnail webp URL only once that conversion is generated
- Passed — it allows authenticated admins to subscribe to image updates
- Passed — it rejects image subscriptions before two-factor verification
- Passed — it rejects guest subscriptions to image updates
- Passed — it ignores a superseded media job including its failure callback
- Passed — it registers all required conversions and prefers the medium preview
- Passed — it blocks stale image subscriptions and signs the new generation for remaining readers
- Passed — it denies unverified and revoked image subscriptions even with a valid factor marker

**`tests/Feature/NavigationManagementTest.php`**

- Passed (6 cases) — it requires authentication on all navigation endpoints
- Passed — it renders all available locations with no menus on an empty installation
- Passed — it groups menu items by location and name and keeps inactive items and position ties
- Passed (3 cases) — it creates an active top-level item and normalises its href
- Passed — it creates a child under a top-level item in the same menu and location
- Passed — it requires all create fields except the parent ID
- Passed (10 cases) — it rejects malformed create fields without creating an item
- Passed — it rejects a missing parent, a child as a parent, and parents from another menu or location
- Passed — it updates only text and href and normalises the edited href
- Passed (7 cases) — it rejects invalid edits without partially changing the item
- Passed — it can deactivate and reactivate an item without changing its text or position
- Passed (4 cases) — it requires a boolean for status updates
- Passed — it deletes only the selected child when the item has siblings
- Passed — it deletes a parent and all its children, including inactive children
- Passed (3 cases) — it returns not found when editing, toggling, or deleting a missing item
- Passed — it resolves page links at request time and hides children of unavailable pages
- Passed — it only permits accessible page selections and allows a restricted editor to retain a link

**`tests/Feature/NavigationReorderingTest.php`**

- Passed — it saves every top-level position without modifying children or other menus and locations
- Passed — it saves the order of siblings without changing either parent or children of another parent
- Passed (14 cases) — it rejects malformed reorder request data
- Passed (11 cases) — it rejects incomplete, stale, and mixed groups without writing any positions
- Passed — it redirects an Inertia reorder with a validation error when the group changed

**`tests/Feature/PageManagementTest.php`**

- Passed — it creates a draft without a summary and protects system fields
- Passed — it updates by original slug, preserves omitted fields and soft deletes
- Passed — it blocks invalid, duplicate and reserved paths on creation and edit
- Passed — it rejects unsafe Markdown and invalid dates without writing
- Passed — it requires an active verified session and keeps page and image grants independent

**`tests/Feature/PermissionsTest.php`**

- Passed — it keeps members signed in outside admin and protects their settings
- Passed — it requires enrolment for ordinary accounts
- Passed (7 cases) — it checks area access independently on each listing
- Passed — it forbids every editor and mutation for readers including bulk operations
- Passed — it filters cached links per request and refreshes partial props after revocation
- Passed — it prevents indirect account takeover and injected grants
- Passed — it limits delegation to both the current and desired scope
- Passed — it rejects malformed incomplete or inactive assignments
- Passed — it rechecks locked actors on competing demotions and prevents self deletion
- Passed — it provisions only the confirmed account and records recovery
- Passed — it refreshes every active permission for the configured administrator on deployment
- Passed — it supports the migration setting and prioritises explicit IDs
- Passed (5 cases) — it fails without a valid provisioning target
- Passed — it requires an explicit existing account before upgrading and grants only that account
- Passed — it keeps the library selector private from other editors
- Passed — it enforces revocation on a subsequent request with the same login session
- Passed — it allows members to delete their own profile and retires their image channel
- Passed — it rolls back assignment if the security record cannot be written

**`tests/Feature/PhotoBookActionsTest.php`**

- Passed — it reports a duplicate slug when the save action is called directly
- Passed — it rejects invalid selections in the write actions and preserves the existing book
- Passed — it ignores covers outside the book and excludes soft-deleted images from both read actions
- Passed — it uses the original cover URL until a thumbnail is available

**`tests/Feature/PhotoBookManagementTest.php`**

- Passed — it creates, lists, edits and updates a photo book through the admin routes
- Passed (15 cases) — it rejects malformed data on both write routes without changing the book
- Passed — it rejects repeated and deleted image selections
- Passed — it rejects unusable and reserved generated slugs
- Passed — it returns 404 for missing photo books before rendering or validating updates
- Passed — it requires authentication to read or write photo books

**`tests/Feature/PortfolioPaginationTest.php`**

- Passed (6 cases) — it bounds the photo page and returns only its rows
- Passed — it clamps the page after bulk deletion across pages
- Passed — it searches only active images and includes off-page cover data separately
- Passed — it queries active public navigation only for full public visits
- Passed — it refreshes only the displayed conversion statuses
- Passed (2 cases) — it hydrates only one page of models for the library and selector

**`tests/Feature/PublicBlogPostTest.php`**

- Passed — it uses the small WebP for library images once available and leaves links and external images intact
- Passed — it lists only published posts newest first without their bodies
- Passed (3 cases) — it returns 404 for direct links to unavailable posts
- Passed — it renders Markdown at publication time and removes raw HTML and unsafe link targets

**`tests/Feature/PublicPageTest.php`**

- Passed — it resolves new pages and reserves application routes from the compiled route cache
- Passed — it serves a single published segment exactly at publication with safe HTML
- Passed — it keeps existing routes ahead of pages and rejects invalid or unknown paths

**`tests/Feature/PublicPhotoBookTest.php`**

- Passed — it shows the selected cover and the remaining attached photographs to guests
- Passed — it returns not found for missing and deleted photobook slugs
- Passed — it lets an admin publish and unpublish a photobook

**`tests/Feature/SharedAuthPropsTest.php`**

- Passed — it shares a null user for guests and an explicit profile for signed-in users

</details>

## Prioritised remediation roadmap

1. **Immediate remediation.** No emergency fix is established. For the Pages rollout, verify any imported historical assignments against the intended access list (SEC-009). Before accepting material that needs confidentiality, settle the original-file and metadata policy in SEC-001. Record the intended outcome for each publication state in the relevant application tests.
2. **Short-term remediation.** Establish the upload and conversion budget in SEC-002. Add browser response assertions from SEC-005 and constrain Reverb admission to the intended clients in SEC-004. Success means ordinary uploads, enrolment and live previews continue to work within the stated policy.
3. **Medium-term improvements.** Bound the catalogue and batch operations in SEC-003. Include the isolated contention check in SEC-008 and simulate screening outages as described in SEC-007. Require stable pagination, atomic batch decisions and deterministic account outcomes.
4. **Optional security hardening.** Extend the existing audit trail in SEC-006 according to the portfolio owner’s incident response needs. Demonstrate that an operator can reconstruct an editorial decision using synthetic records without seeing sensitive payloads.

## Audit limitations

- This rerun compared the merge against the previously reviewed first parent, reused evidence for unchanged implementation and sampled changed first-party source and exercised the existing non-browser regression suite. It was not an exhaustive inspection of every file, query, secret, API response, command, metadata field, log sink or exceptional path. There was no bespoke vulnerability discovery, exploit development, borrowed account testing, additional negative probe or destructive test.
- The route snapshot reflects testing with Telescope off. It cannot establish which debug handlers or environment flags are active elsewhere. No claim is made about public path resolution, static file caching, actual storage permissions, trusted proxy chains, effective CORS or cookie behaviour in a deployed browser.
- No browser session, live Reverb connection, asynchronous worker, MySQL race, real email, production password screen, external API, high-volume workload or service interruption was exercised. No development or production data was used. The Laravel documentation search tool was unavailable. Framework behaviour was assessed through first-party registrations and existing assertions.
- A03 and A08 exclude third-party actions, package security and provenance, lockfile integrity, toolchain binaries and external build infrastructure. A04 and API2 exclude cryptographic internals and live secrets. A02, A09, A10 and API4, API8 and API10 exclude hosting controls, external monitoring, remote implementations and operational resilience beyond the application. All categories exclude vendor source and generated third-party assets.
- The report is the only intended persistent change. Git checks cover tracked changes and ordinary untracked files. They are not a forensic comparison of ignored files. The assessment does not certify compliance or establish that the application is free of vulnerabilities.

## References

- The [OWASP Top 10:2025](https://top10.owasp.org/2025/) and [OWASP API Security Top 10:2023](https://owasp.org/API-Security/editions/2023/en/0x11-t10/) define the reporting categories.
- The [OWASP Application Security Verification Standard](https://owasp.org/www-project-application-security-verification-standard/) and [Web Security Testing Guide](https://owasp.org/www-project-web-security-testing-guide/) provide verification objectives and test design guidance.
- The [OWASP File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html), [WebSocket Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/WebSocket_Security_Cheat_Sheet.html) and [CWE-770](https://cwe.mitre.org/data/definitions/770.html) inform resource and channel recommendations.
- [CWE-200](https://cwe.mitre.org/data/definitions/200.html) and [CWE-778](https://cwe.mitre.org/data/definitions/778.html) describe the conditional exposure and investigative concerns.
- Laravel’s [routing](https://laravel.com/docs/13.x/routing), [authorisation](https://laravel.com/docs/13.x/authorization), [Fortify](https://laravel.com/docs/13.x/fortify) and [testing](https://laravel.com/docs/13.x/testing) documentation provides context for the application registrations and test boundaries.
- React’s [common DOM components reference](https://react.dev/reference/react-dom/components/common#dangerously-setting-the-inner-html) explains the trust requirement when supplying HTML directly.

## SEC-001 remediation record - 17 December 2026

**Implementation verified locally. Deployment and legacy migration pending.** The original assessment above remains the historical baseline at `dc1a41e`. This addendum covers SEC-001 only (A01, A04, A06, API1 and API3). All other findings retain their original status.

- **Private files and access.** `config/filesystems.php`, `config/media-library.php`, `ImageUploadAction`, `Image` and `PhotographUrlGenerator` keep JPEG masters and their WebP conversions outside the public link. `routes/admin.php` requires the existing verified, active two-factor session and image read grant. `routes/web.php`, `PhotographController` and `PublishedImageAction` permit only available WebP variants of current, active images referenced by published content. Both endpoints prevent response storage.
- **Publication.** Selected book covers use the book membership rule. `ReferencesImages`, the Markdown pivot migration, `MarkdownImageExtension` and the post and page save actions index image references in the editorial transaction. The delivery query evaluates active references and publication times on demand. Edits and withdrawal need no cache reset. `PhotoBookController` and `resources/js/pages/photobooks/show.tsx` no longer supply an original link. The edit resource and admin screen retain authorised downloads.
- **Metadata and lifecycle.** GD rotates and re-encodes pixels. `PhotographFiles` verifies simple single-chunk WebP at job completion and delivery. Missing variants have no JPEG fallback. The conversion job retains current-media checks, replacement retains rollback and after-commit cleanup, and soft deletion retains private files. `ProtectPhotographs` checks copies, updates existing media rows, verifies or regenerates variants, removes legacy files after commit and rebuilds references.
- **Verification.** `PhotographDeliveryTest`, `ProtectPhotographsTest` and `ImageExifTest` exercise protected access, publication, replacement, actual metadata-bearing fixtures, failure recovery and repeat migration. The suite also covered ImageFailure, ImageManagement, ImageRealtimeUpdates, PhotoBookActions, PhotoBookManagement, PortfolioPagination, PublicPhotoBook, PublicBlogPost, PublicPage and Permissions. Pest Unit and Feature on in-memory SQLite passed 340 tests with 2,923 assertions. The opt-in MySQL concurrency test was skipped. Chromium passed all 33 Browser tests with 213 assertions in a disposable build, including BlogPostImage and Portfolio. Tests used fake media disks, array cache and sessions, sync or fake queues and no real broadcasts. PHPStan, Pint, TypeScript and the changed React files' ESLint and Prettier checks passed.
- **Deployment gate.** No development or production collection was migrated. Follow the [offline upgrade and recovery procedure](PHOTOGRAPHS.md#upgrading-an-existing-photo-library). Block static legacy paths and purge edge caches first. Suspend writers and workers, back up the database and files, deploy the schema, inspect the dry run, migrate and verify the actual storage and HTTP boundaries before reopening. Previous downloads, external caches and visible details in the pixels remain outside application control. Review custom disks, historical hosts and unmanaged copies manually. Use sRGB sources for predictable GD colour. Hosting, real queue infrastructure, production concurrency and arbitrary ICC workflows were outside local verification.

## SEC-005 remediation record - 17 December 2026

**Status.** Application changes implemented and verified locally. Release verification remains open. This record supplements the historical A02, A04, A05, API2 and API8 evidence. It does not certify the deployed stack or change another finding.

### Investigation and remediation plan

The finding concerned release assurance. The initial checks used the unmodified HTTP kernel in an isolated checkout with an in-memory database and built assets. No production responses were inspected. The following priorities determined implementation and test order.

| Priority and control | Initial evidence | Action and verification |
| --- | --- | --- |
| 1. Transport and authority | Direct HTTPS produced Secure, host-only, path-root, Lax cookies with 7,200-second lifetimes. Only the session was HttpOnly. Secure depended on runtime configuration. No application HSTS or canonical host check was evident. | Require the configured HTTPS origin before session startup, constrain proxy trust and make deployed cookie scope explicit. Exercise trusted and spoofed forwarding, redirects, real cookies, CSRF and login. |
| 2. Sensitive responses | Public and login HTML, admin and security redirects, anonymous QR denial, JSON validation and missing routes returned private, no-cache. An Inertia version mismatch returned 409 with the same cache policy. That permits storage. Shared auth data appears even on public pages. SEC-001 already set private no-store and nosniff for protected files. | Protect session responses and errors without changing stateless asset caching. Verify successful enrolment, denied operations, originals and variants. Encrypt Inertia history and check logout and Back. |
| 3. Execution and privacy | Sampled HTML lacked application CSP, framing, MIME, referrer and capabilities headers. Built HTML used external module tags on the same origin and an inert JSON page block. React Refresh adds inline code in development. Markdown sanitisation and Fortify's trusted SVG producer remain necessary. | Enforce a shared deny-by-default policy. Verify module loading and explicit rejection of an injected script in Chromium, then exercise navigation, editing and QR presentation. |
| 4. Cross-origin access | The framework returned wildcard origin on a missing API resource and 204 API preflight without credential permission. The site has no cross-origin HTTP client requirement. Echo uses a separate WebSocket transport. | Remove HTTP CORS grants, test actual requests and preflights, and restrict browser connections to the configured socket. Keep server admission separate. |

### Implementation and decisions

- `bootstrap/app.php` places `TrustProxies` and `app/Http/Middleware/BrowserSecurity.php` ahead of other global middleware. Laravel renders downstream failures inside that boundary. Header replacement avoids duplicate nosniff on photographs. `config/trustedproxy.php` accepts individual IP addresses only. Forwarded protocol and client IP are the only trusted fields. The exact HTTPS origin includes any nonstandard port. Invalid requests receive 400 before login or cookie issuance. The edge owns HTTP redirection.
- `config/app.php`, `config/session.php` and `config/cors.php` lock down deployment defaults while retaining Lax email entry, readable CSRF material and existing preferences. The default lifetime stays unchanged. No authentication, authorisation or publication gate was removed. `HandleInertiaRequests.php` requests encryption in secure contexts and clears previous history keys when a new session first shares Inertia props. QR SVG, setup keys and recovery codes use independent JSON requests in `use-two-factor-auth.ts`, outside page props.
- `config/broadcasting.php` and `config/site-settings.php` supply the reviewed browser origins. No policy source comes from the request host or Markdown. Built pages need no executable inline script, eval, remote fonts, plugin objects, framing, base overrides, workers or manifest. Default denial covers manifests. The application rejects plain HTTP in deployed environments, so no automatic rewriting of insecure resource URLs is needed. No external reporting is configured.
- Same-origin referrers preserve return navigation. Permissions restrictions target unused device APIs while retaining clipboard and file workflows. The [release guide](RELEASE.md#browser-security-and-release-checks) explains each resource class, accepted inline CSS risk and alternatives, browser defaults, configuration and infrastructure checks. Only local hot mode adds the exact Vite origin and per-request nonce. A stale deployed hot marker returns 503 before SSR can transmit page data.

### Verification evidence

A disposable tree used the project dependencies, fresh process key, array sessions, cache and mail, SQLite in memory, null broadcasting, synchronous queues, disabled Telescope and built frontend assets. No development environment file, hot marker, storage link or production credentials were used. Framework source and published documentation were checked because the Boost documentation search tool was unavailable.

- `tests/Feature/BrowserSecurityTest.php` passed 9 cases and 339 assertions covering full policies, HTML, sensitive Inertia JSON, login and reset, account and admin responses, actual cookies, token rejection and successful CSRF-authenticated login, CORS, host and proxy rejection, error bodies, caching, sockets, image sources and distinct matching Vite refresh nonces. `AdminAuthenticationTest.php` checks actual QR, secret and recovery responses. `PhotographDeliveryTest.php` verifies preserved MIME, caching and security headers.
- The complete Unit and Feature run passed 350 tests with 3,291 assertions. One opt-in MySQL race test was skipped because no isolated MySQL create/drop profile was supplied. SQLite cannot verify SEC-008. PHPStan, Pint, ESLint, Prettier, TypeScript, both Node tests and the production and SSR Vite builds passed. Vite reported optional font fallback optimisation and chunk size warnings.
- Chromium passed 34 Pest browser tests with 227 assertions. `tests/Browser/BrowserSecurityTest.php` checked public rendering, console and JavaScript errors, JS, CSS and SVG MIME types from the test server and an enforced inline script violation. `AdminLoginTest.php` exercised actual QR display, TOTP confirmation, encrypted history state, admin creation, no observed policy violations during that flow, key rotation and Back after logout. Existing cases exercised validation, navigation, account security, Markdown editing and rendering, media selection and gallery presentation.
- A separate production-mode kernel run with both route and configuration caches active ignored unsafe debug and cookie overrides. A trusted TLS proxy produced a canonical HTTPS login redirect, HSTS and Secure cookies. The same forwarded protocol from an untrusted address returned 400 without HSTS or cookies. Wildcard proxy and image entries were excluded.

### Residual risk and release gate

**Accepted application trade-offs.** Inline CSS remains possible for runtime styling. Same-origin script trust requires keeping uploaded executables off that origin. Only reviewed third-party image hosts should be enabled. Same-origin requests can carry internal URLs. History encryption protects stored page state while key removal takes effect on the next Inertia response in that tab. It cannot recall visible content, clear URLs, protect an already compromised session or guarantee immediate clearance across tabs. Plain HTTP development domains lack Web Crypto.

**Outstanding verification.** Follow the README release procedure before closing SEC-005. Confirm canonical host, continuous TLS, HTTP redirection, proxy sanitisation, one-year host-only HSTS, cookie scope, signed links, cache isolation and final headers through the real chain. Verify server and CDN MIME, CORS, static caching, protected storage and edge errors independently. Inventory external Markdown hosts and align the WSS origin with the build. No live Reverb, HMR or SSR server was started in the isolated test environment. Verify subscription, hot reload and hydration where enabled. The browser result covers Chromium with built assets, not other engines or deployed infrastructure.

**Local browser test follow-up, 17 December 2026.** A local Vite hot marker selected development assets that the testing CSP correctly blocked. Pest now ignores the development marker and disables SSR during tests. The browser check also verifies a same-origin compiled script. All 34 Chromium cases passed with 228 assertions in each run, with and without a marker. The application policy is unchanged. The previous disposable Unit and Feature run included an extra generated example test left in that copy. The clean rerun of the repository suite passed 349 tests with 3,290 assertions and the same MySQL skip.

## SEC-002 remediation

**22 December 2026. Implemented. Deployment verification remains open.**

JPEG uploads and replacements keep the existing MIME, size and readability checks. The staging action reads the JPEG dimensions with the existing header and EXIF reader before writing records, copying a file or enqueueing GD conversion. Limits apply in either orientation. Invalid inputs return validation errors. Rate and capacity rejections return HTTP 429 for JSON requests and an image field error for the existing browser form. Metadata-only edits skip admission. The private master, protected WebP delivery and browser security policies retain their existing controls.

A database write to a singleton row serialises admission. The write acquires the SQLite writer lock or an InnoDB row lock before admission reads. The acceptance timestamp, image, media and database queue insert commit together. The default queue row serves as the capacity reservation. Its payload identifies the submitting account, and the row stays present through queued, reserved and retrying states. A failed enqueue rolls back the submission and preserves the previous photograph on replacements. The application keeps the existing filesystem rollback and after-commit cleanup callbacks.

The worker removes the reservation when it completes, exhausts retries or skips missing or superseded media. Replacing or deleting a photograph leaves an active job's slot occupied until the worker is done. An interrupted worker leaves its row reserved until Laravel's database retry window makes it eligible for another attempt. There is no separate reservation to expire after an upload transaction rolls back.

| Environment setting | Default |
| --- | --- |
| `IMAGE_MAX_LONGEST_EDGE` | 6,000 pixels |
| `IMAGE_MAX_SHORTEST_EDGE` | 4,000 pixels |
| `IMAGE_MAX_PIXELS` | 24,000,000 pixels |
| `IMAGE_MAX_FILE_KIB` | 25,600 KiB (25 MiB) |
| `IMAGE_SUBMISSION_INTERVAL` | 60 seconds per account |
| `IMAGE_QUEUE_PER_USER` | 3 outstanding jobs |
| `IMAGE_QUEUE_TOTAL` | 25 outstanding jobs |
| `IMAGE_PROCESSING_TIMEOUT` | 60 seconds |
| `IMAGE_PROCESSING_RETRIES` | 3 retries after the initial attempt |
| `DB_QUEUE_RETRY_AFTER` | 90 seconds, raised to at least 30 seconds above the configured job timeout |

**Deployment and recovery.** Pause submissions and drain existing image jobs before migrating. Older jobs lack the submission marker. Use the default database queue on the same connection as the image tables. Refresh configuration and restart existing workers when deploying. Keep a retry window longer than the timeout of every queued image job, including during configuration changes. Verify the worker honours the job timeout on the deployment host. Laravel's signal-based timeout requires a PCNTL-enabled worker. Check that an interrupted attempt can be reclaimed and that the terminal failure updates the current image and releases capacity. Avoid clearing the queue while workers can still process its rows. Any manual removal after workers stop also requires reconciling the corresponding image status. Raw queue retries and administrative regeneration run outside HTTP admission and require separate operational control.

**Residual risks.** PHP and the front end of the HTTP stack can receive the request body before Laravel validates it. Keep infrastructure request limits aligned with the deployment and check CPU, memory, temporary disk and queue latency with representative accepted JPEGs. A worker that continues past the reservation interval can overlap a reclaimed attempt if the deployment fails to enforce the timeout. Filesystem writes are outside the database transaction and a hard process kill can leave private orphan files. Reconcile such files against media records with writers and workers stopped. The shared admission lock serialises file staging, so slow storage can increase submission latency. Budget checks parse job payloads in the default queue and can become more expensive if unrelated work accumulates.

**Verification evidence.** The full Pest run passed 492 tests across the Unit, Feature and Browser suites with 4,215 assertions and two opt-in MySQL tests skipped. The regression cases cover JPEG boundaries, the shared upload and replacement allowance, metadata edits, database queue capacity and reclamation, success, supersession, retry exhaustion and rollback. PHPStan, Pint, the Node tests, ESLint, Prettier and TypeScript checks passed.

The new opt-in MySQL test races same-account and cross-account submissions on an isolated loopback InnoDB schema. No local MySQL listener was available for this run. Use `RUN_MYSQL_SECURITY_TESTS=1` with a dedicated database account that can create and drop schemas. MySQL contention, production timeout enforcement and resource measurements remain release checks.

## SEC-004 remediation

**Implemented. Deployment verification remains open.**

Reverb 1.15.0 uses the hostname from `APP_URL` as the sole allowed origin. An invalid or absent application URL leaves the allowlist empty. Reverb checks admission after the WebSocket upgrade and closes rejected sockets without acknowledging a Pusher connection. A missing Origin header is rejected. Client-generated events are disabled. Private channel authorisation, socket-bound signatures and image channel generation continue to apply independently of origin.

The native rate limiter allows 60 incoming messages per connection per 60 seconds and terminates sockets that exceed the limit. Reverb accepts up to 50 concurrent connections per application per process and five subscriptions per connection. Incoming WebSocket messages and HTTP requests each have a 10,000-byte ceiling. Numerical overrides use the existing Reverb environment names and require positive integers. Invalid numerical settings use the defaults. See [Reverb admission and capacity](RELEASE.md#reverb-admission-and-capacity) for the environment settings.

**Automated verification.** Twenty SEC-004 cases exercised Reverb's native HTTP router, WebSocket frame handling and Pusher protocol in process with temporary credentials and a simulated socket transport. They covered valid and invalid origins, quota enforcement and recovery, termination, both size limits, dropped client events, heartbeats, private subscriptions, signed image broadcasts and reconnects after session or permission revocation. The Unit and Feature suites passed 470 tests with 4,144 assertions and two opt-in MySQL cases skipped. All 42 Chromium cases passed with 270 assertions. The browser test configuration blocked access to the existing Reverb endpoint. PHPStan, Pint, ESLint, Prettier, TypeScript and two Node tests passed.

**Residual risks.** Reverb compares only the Origin hostname. The same hostname on another scheme or port can pass, and non-browser clients can supply an allowed Origin header. The rate budget is local to each socket and resets on reconnect. It covers Pusher application messages. WebSocket control frames and HTTP requests use separate paths. The concurrent connection quota applies independently per process and admitted sockets can consume it before private channel authorisation. Connection churn, aggregate traffic and proxy or TLS resource usage remain outside these controls.

**Outstanding deployment verification.** Confirm the effective hostname and limits after rebuilding the deployment configuration cache and restarting Reverb. Verify admission, private subscriptions, live image conversion updates and revocation reconnects through the deployed WSS route. Use isolated staging to exercise rejection thresholds and measure whether typical reconnect bursts and concurrent browser sessions fit the defaults. Record results before closing SEC-004.

## SEC-003 remediation record

**Status** ? Application controls implemented and locally verified. Deployment verification remains open.

- **Collection controls.** The public photo-book catalogue and galleries and the admin user, permission and page lists use database pagination with deterministic ordering. Invalid pages fall back to the first page. Positive pages beyond the end and the literal `last` resolve to the last page. HTTP clients cannot set page size. Public galleries query the selected cover separately, exclude it from the results, and retain responsive image delivery, captions and the lightbox for the current page and cover.
- **Selector controls.** Navigation page search is limited at the database, selects metadata without page bodies, and requires the existing Pages read permission. Saved targets are loaded with the menu data so they remain available when excluded by search. Partial searches fetch only the option results. Photo-book and bulk-delete selections continue to span image pages and searches.
- **Batch controls.** Oversized requests fail validation before wildcard record checks or writes. Existing record, distinctness and cover-membership validation still applies. Bulk deletion rechecks and locks the active set within its transaction before deleting. Photo-book creation and updates retain their transactional membership writes.
- **Configuration defaults.** `config/collection-limits.php` sets `public_page_size` to 24, `admin_page_size` to 25, `navigation_options` to 25, `bulk_image_deletion` to 100 and `photo_book_images` to 250. Values outside the integer range 1?1,000 fall back to the respective defaults. The existing photo library and image selector retain their six-row page size.
- **Compatibility.** Existing oversized books remain readable, and the editor retains every selected slug and the cover. A write is rejected until a user with image access reduces the selection or the configured limit permits it. Inventory oversized memberships before deploying. User and permission JSON list clients receive one page per response and can follow the pagination metadata and links. Gallery lightbox navigation operates within the current page and its cover.
- **Verification evidence.** The Unit and Feature suites passed with 486 tests, 4,450 assertions and two opt-in MySQL tests skipped. The focused navigation and portfolio browser rerun passed 13 tests after correcting the navigation test locator. The production frontend build, Larastan, Pint, TypeScript, ESLint, Prettier and both JavaScript tests passed. The final combined suite passed with 530 tests, 4,735 assertions and two opt-in MySQL tests skipped. An earlier WebP fixture conversion error cleared on both the focused browser rerun and the final combined run.
- **Outstanding verification and residual risk.** Verify deployed limits and legacy membership counts before rollout. Production-scale query cost and MySQL locking under contention were outside the local SQLite run. The controls bound rows returned and records validated per request. Counting and offset pagination can still require database work proportional to collection size, and navigation title search can scan large collections. Legacy edit payloads still include the full selected-slug list, and the navigation tree still includes saved link metadata. These limits complement deployment request-body limits and rate controls.


## SEC-006 remediation record

**Status.** Application controls implemented. Deployment verification remains open.

- **Editorial coverage.** Blog posts and standalone pages record publication, withdrawal and changes involving a future publication date. Photo books record changes to their publication toggle, including creation as published. The three resource types support audited soft deletion, including a new permission-checked photo-book delete route. Individual photograph deletion writes one record. Bulk deletion writes a record per affected photograph with a shared server-generated correlation ID.
- **Integrity and confidentiality.** Editorial records persist in the mutation transaction. Failed, cancelled and rolled-back mutations produce no successful record. The table contains only numeric actor and target IDs, target type, event, outcome, correlation ID, timestamp and applicable publication dates. No application endpoint exposes the editorial audit records. Authentication and permission audit writes keep their existing behaviour.
- **Operational alerts.** Laravel checks every minute for ten recorded authorisation denials by one account within 15 minutes and three distinct successfully suspended accounts within 15 minutes. Manual and failed-login suspensions both count. Cache-backed suppression applies for 60 minutes per condition and scope, including failed delivery attempts. A blank `SECURITY_ALERT_EMAIL` disables delivery. Thresholds, windows and suppression are configurable in `config/auditing.php` and `.env.example`.
- **Retention.** The daily `audit:prune-editorial` task deletes rows older than `EDITORIAL_AUDIT_RETENTION_DAYS`, defaulting to 90, in batches of 1,000. Authentication and permission audit retention policies remain independent.
- **Verification evidence.** The 13 focused SEC-006 regression tests passed with 313 assertions, including overlapping alert evaluation against the database cache and a simulated audit insert failure. The scheduler lists the minute alert check and daily editorial pruning. Notification tests used a fake recipient and test doubles. The final sequential `composer ci:check` passed Pint, Larastan, ESLint, Prettier, TypeScript, both Node tests and 543 PHP tests with 5,050 assertions. Two opt-in MySQL tests were skipped. Earlier runs hit thumbnail-generation errors. The isolated gallery rerun and the final combined suite passed.
- **Outstanding operations.** Apply the migration, confirm the scheduler and shared database cache in the deployment, configure a monitored destination and mail transport, and verify delivery using synthetic records and a controlled mailbox. Confirm access and retention for backups and any incident exports. See [editorial audit and security alerts](ACCESS-CONTROL.md#editorial-audit-and-security-alerts).
- **Residual limitations.** Rate limiting bounds the recorded subset of authenticated admin denials. Audit counts cannot establish request volume. Automatic publication when a scheduled date arrives is a read-time visibility decision, so the history records the schedule change and its actor. Photo books have no scheduled publication date. Cache eviction can shorten suppression. Delivery is best effort, and a failure can consume the remaining time in an observation window. Direct database changes can bypass application auditing.

## SEC-007 remediation record

**Status.** Application policy implemented and verified with isolated HTTP fakes.

- **Outage policy.** Production accepts locally valid passwords only after a valid screening result clears them. A matching breach entry with a positive count triggers Laravel's compromised-password error. Connection failures, timeouts, rate limits, unexpected statuses and malformed ranges trigger the temporary screening error. Users can resubmit manually. The application makes no automatic retries and follows no redirects.
- **Implementation.** Laravel 13.49's stock verifier can turn a failed response into an empty result and report a transport exception. The application replaces its range lookup and retains the native rule, hash calculation and threshold comparison. The lookup requires an HTTP 200 with nonempty, well-formed suffix and count records and rejects duplicate suffixes. It sends only the five-character hash prefix and requests padding. The application discards raw provider errors and excludes reset tokens from validation input flashing.
- **Coverage.** The shared production rules cover administrative user creation, first-administrator provisioning, password changes and Fortify resets. Screening runs before credential persistence and session revocation. Failed resets leave valid tokens usable until their normal expiry. Local and test password requirements and the login path retain their existing policies.
- **Configuration and operations.** `PASSWORD_SCREENING_TIMEOUT` defaults to five seconds for both connection and total request time, with a minimum of one second. Production needs outbound HTTPS access to the provider. A prolonged outage blocks the affected credential operations until service recovers. Review the egress and logging settings during deployment. [Password screening operations](ACCESS-CONTROL.md#password-screening)
- **Verification evidence.** The focused authentication run passed 37 tests with 366 assertions. The production-policy cases used faked responses with stray HTTP requests blocked. They covered successful and compromised passwords, local complexity and confirmation, transport failures, timeouts, rate limits, invalid responses, persistence, session preservation, reset retry and log confidentiality. The live screening endpoint was never contacted. `composer ci:check` passed Pint, Larastan, ESLint, Prettier, TypeScript, both Node tests and 563 PHP tests with 5,281 assertions and two skips.
- **Residual limitations.** Screening depends on the provider's availability and the completeness and accuracy of its breach corpus and returned ranges. A syntactically valid response cannot prove that all matching records were returned. Production egress, TLS and infrastructure telemetry were outside the isolated verification.
