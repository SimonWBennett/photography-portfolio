# Authentication and authorisation review

This is a focused source and local test review against [OWASP ASVS 5.0.0](https://owasp.org/www-project-application-security-verification-standard/). It covers the account and protected application paths in this repository. It provides no independent certification, penetration test, whole-application compliance claim or assurance about a production environment. Each status applies to each listed requirement in this scope. Where levels differ, the evidence identifies limits. Operational instructions and the field and permission model are in the [accounts and permissions guide](ACCESS-CONTROL.md).

## Threats and priorities

1. **Targeted denial of access.** The per-account counter deliberately permits suspension of every manager. Even one client may reach three failures before a rate limit. Multiple IPs can also bypass IP-based limits. Alert on repeated failures and suspensions, protect origins with upstream limits, keep a second manager and rehearse console reactivation. Avoid increasing the threshold without reviewing guessing risk. See the [OWASP authentication guidance](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html).
2. **Lost-factor recovery.** Shell access is a high-trust capability. A compromised password could let someone else enrol first after reset. Independently verify ownership, protect mailbox and password, supervise immediate enrolment and retain operator evidence. A system actor in the database cannot identify a human operator. See the [MFA guidance](https://cheatsheetseries.owasp.org/cheatsheets/Multifactor_Authentication_Cheat_Sheet.html).
3. **Access after revocation.** Requests that passed checks before a commit may finish. The next request revalidates the account. Already delivered data and in-flight messages cannot be withdrawn. Test real sockets, multiple app nodes and the production session/cache stores before rollout. See [session management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) and [authorisation](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html).
4. **Credential exposure and availability.** Treat SMTP, session storage, backups, debugging and proxy logs as sensitive. Avoid logging verification and password reset URLs. Disable local diagnostics in production, isolate audit access, enforce retention and monitor ingestion volume. Failure throttles and pruning cannot enforce a hard cap against distributed traffic. See the [logging guidance](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html).

## Verification evidence

- [Account security](tests/Feature/AccountSecurityTest.php) covers console refusal, recovery, real enrolment, previous factors, stale sessions and challenges, manager scope, CSRF, password freshness, partial reloads and audit access.
- [Verification](tests/Feature/EmailVerificationTest.php) covers provisioning, signed links, expiry, cross-account and email changes, resend limits, suspension and setup. Notifications are faked.
- [Audit tests](tests/Feature/AuthenticationAuditTest.php) cover typed identities, unknown failures, login, challenge, confirmation, logout, reset, token consumption, transaction failure and retention. Rollback triggers use SQLite.
- [Contention](tests/Feature/AccountConcurrencyTest.php) uses an isolated local MySQL schema, InnoDB and concurrent processes with preloaded state. It tests grants, competing demotions, login versus suspension, recovery and revocation, and successful and failed login accounting. This exercises application actions, without reproducing all HTTP, cache or cluster interleavings.
- [Permissions](tests/Feature/PermissionsTest.php), [image channel tests](tests/Feature/ImageRealtimeUpdatesTest.php) and [browser tests](tests/Browser/AdminLoginTest.php) exercise direct access, menu visibility, mutation controls, mocked signing and actual forms. The channel tests verify authorisation and event destinations without operating a live broker.

## Authentication

The following identifiers refer to [ASVS V6](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/en/0x15-V6-Authentication.md).

| Requirements | Status | Evidence or gap |
| --- | --- | --- |
| 6.1.1, 6.1.3 | Satisfied | README documents login, recovery, throttles, suspension, challenge and console paths. |
| 6.1.2, 6.2.11 | Not satisfied | No site-specific password exclusion list. |
| 6.2.1, 6.2.2, 6.2.3 | Satisfied | PasswordValidationRules uses Laravel defaults, production minimum 12. PasswordUpdateRequest requires the current password and confirmation of the replacement. Audit tests exercise both outcomes. |
| 6.2.4, 6.2.12 | Partially satisfied | AppServiceProvider enables the production compromised-password check. Exact common-password coverage and availability of the external service were not measured. |
| 6.2.5 | Not satisfied | Production still requires mixed case, digits and symbols. Review separately with the password policy owner. |
| 6.2.6, 6.2.7, 6.2.10 | Satisfied | Password fields mask input and permit paste and password managers. No scheduled password rotation. |
| 6.2.8, 6.2.9 | Partially satisfied | Password fields avoid trimming and accept 64 ASCII characters. Exact handling beyond bcrypt's byte limit, especially long Unicode strings, needs separate validation. |
| 6.3.1 | Partially satisfied | Fortify rate limiters and locked counters constrain guessing. Targeted and distributed lockout remain possible. |
| 6.3.2, 6.3.4, 6.3.6 | Satisfied | No shipped default login. Registration and passkeys are disabled. Email proof and password reset alone confer no protected access. |
| 6.3.3 | Partially satisfied | Password plus TOTP or a recovery code is mandatory for protected access. No phishing-resistant hardware factor for the highest tier. |
| 6.3.5, 6.3.7 | Not satisfied | No comprehensive suspicious-login or credential-change notification service. New-address verification is not an alert to the old mailbox. |
| 6.3.8 | Partially satisfied | Generic login and password-help responses, Fortify timeboxing and null unknown IDs. Synchronous mail, network timing and side channels have not been equalised or benchmarked. |
| 6.4.1, 6.4.5 | Not applicable | No generated initial password or periodically expiring authenticator. Operators set initial passwords. Require the member to replace a shared initial password before granting authority. |
| 6.4.2, 6.4.3 | Satisfied | No hints or security questions. The password broker and ResetUserPassword check and consume expiring tokens and preserve the enrolled factor. |
| 6.4.4, 6.4.6 | Partially satisfied | RecoverTwoFactor requires operator verification and confirmation. Human proofing is external. Managers cannot set an existing user's password. There is no dedicated manager reset workflow. |
| 6.5.1 | Partially satisfied | Fortify consumes recovery codes under the user lock. TOTP replay protection uses verifyKeyNewer and cache state. Cache loss and multi-node behaviour need operational tests. |
| 6.5.2 | Not satisfied | Fortify encrypts retrievable recovery codes for authorised redisplay. They are not one-way hashed. |
| 6.5.3, 6.5.4, 6.5.6 | Satisfied | Fortify uses Google2FA seed generation and two random ten-character strings per recovery code. Regeneration and trusted recovery revoke lost factors. |
| 6.5.5 | Partially satisfied | TOTP uses time steps but the installed provider allows adjacent steps for clock drift. A strict 30-second maximum is not assured. |
| 6.5.8 | Unable to verify | OTP validation uses server time. Production clock synchronisation was not inspected. |
| 6.5.7, 6.6.1-6.6.4, 6.7.1-6.7.2, 6.8.1-6.8.4 | Not applicable | No biometrics, SMS or push authentication, signed identity assertions, federation or external identity provider. |

## Sessions and request security

See [ASVS V7](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/en/0x16-V7-Session-Management.md) and [V3 request origin checks](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/en/0x12-V3-Web-Frontend-Security.md).

| Requirements | Status | Evidence or gap |
| --- | --- | --- |
| 3.5.1 | Satisfied | Laravel web forgery protection rejects a tokenless session mutation with 419. Email verification uses signed, account-bound URLs. Broadcast authorisation only signs an allowed channel. |
| 3.5.2 | Not applicable | Protected mutations do not depend on CORS preflight. |
| 7.1.1, 7.3.1 | Partially satisfied | config/session.php defaults to 120 idle minutes. Review effective lifetime against deployment risk. |
| 7.1.2 | Satisfied | README describes unrestricted parallel sessions and revoke-all. |
| 7.1.3, 7.6.1 | Not applicable | No federated sessions. |
| 7.2.1-7.2.4, 7.6.2 | Satisfied | Server-side SessionGuard and Store use random reference IDs, explicit sign-in and ID migration on login. Confirmation, enrolment and email change regenerate IDs. Remember-me is suppressed. Audit tests compare confirmation IDs. |
| 7.3.2 | Not satisfied | No absolute maximum session lifetime. |
| 7.4.1, 7.4.2 | Partially satisfied | HTTP logout invalidates the session. Account removal, suspension and version mismatch prevent further requests. Explicit revoke-all rotates image destinations. Logout or idle expiry alone cannot invalidate a live socket. |
| 7.4.3, 7.4.5 | Satisfied | All sessions can be revoked by the owner or a scoped user manager. Password changes, resets and factor recovery invalidate prior sessions. |
| 7.4.4 | Partially satisfied | Verification notice and admin layout expose logout. Visibility on every intermediate prompt and viewport has not been established. |
| 7.5.1, 7.5.3 | Partially satisfied | Revoke-all and profile changes require password confirmation within five minutes and a verified session factor. No fresh factor prompt for every privileged change. Fortify factor management uses the general confirmation timeout. |
| 7.5.2 | Partially satisfied | Users can terminate all sessions. There is no device inventory or individual session selection. |

## Access control

See [ASVS V8](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/en/0x17-V8-Authorization.md).

| Requirements | Status | Evidence or gap |
| --- | --- | --- |
| 8.1.1-8.1.4 | Satisfied | README documents area masks, policy scope, field exposure, session state, IP and account thresholds, verification and password freshness. |
| 8.2.1-8.2.3, 8.3.1, 8.3.3 | Satisfied | Laravel gates, UserPolicy, locked actions and typed resources enforce function, account and field scope. Route binding alone grants nothing. Requests whitelist input and prevent grant injection, self-demotion, credential takeover and manager self-deletion. |
| 8.2.4, 8.4.2 | Partially satisfied | Layered checks re-evaluate account state and permissions. Rate controls use IP and account context. There is no device posture or continuous adaptive risk analysis. |
| 8.3.2 | Partially satisfied | Next-request checks, locked account operations, always-shared props and channel rotation cover revocation. In-flight requests and events can finish. |
| 8.4.1 | Not applicable | Single-site application without tenants. |

## Security logging and errors

See [ASVS V16](https://github.com/OWASP/ASVS/blob/v5.0.0/5.0/en/0x25-V16-Security-Logging-and-Error-Handling.md).

| Requirements | Status | Evidence or gap |
| --- | --- | --- |
| 16.1.1, 16.2.1, 16.2.4 | Partially satisfied | README and RecordAuthenticationAction inventory structured events and account IDs. No cross-system correlation ID, full infrastructure inventory or collector integration. |
| 16.2.2, 16.2.3, 16.4.3 | Unable to verify | Clock consistency, infrastructure sinks and protected off-host delivery require deployment evidence. |
| 16.2.5, 16.4.1 | Satisfied | Application audit rows contain bound scalar values and server-selected event names. Unknown identifiers and reusable credentials are omitted. Diagnostic and transport logs require separate controls. |
| 16.3.1-16.3.3 | Partially satisfied | Authentication events, security changes and rate-bounded authenticated admin denials are logged. Throttled, malformed and pre-auth requests, every denied channel and every successful authorisation are not individually recorded. |
| 16.3.4, 16.5.1-16.5.3 | Partially satisfied | Framework error handling, generic credentials responses and rollback tests cover selected failures. Diagnostics depend on production debug settings. Mail, cache, database and external service outages have not all been simulated. |
| 16.4.2 | Partially satisfied | No application editing interface. State and audit changes share transactions. Privileged SQL access can still change records. Database ACLs and independent immutable copies need operational controls. |
| 16.5.4 | Satisfied | Laravel's exception handler remains installed in bootstrap/app.php and renders web and JSON errors. |

## Implementation report

This change builds on the existing bitmap, policy and session-version implementation. All prior permission offsets, initial provisioning and manager self-protection rules remain in place. No dependency or role model was added.

| Area | Implemented behaviour and decisions |
| --- | --- |
| Console | `php artisan app:recover-two-factor 42` is interactive and requires a trusted operator. `app:create-first-admin` now directs the operator to verification. `app:provision-admin` and `app:reactivate-user` remain separate. No web reset of a lost factor. |
| HTTP | `DELETE /admin/settings/sessions` and `DELETE /admin/users/{user}/sessions` revoke all target sessions including the caller's for self-service. Password confirmation freshness is measured from the password step. Account binding comes from the guard or route. The two dedicated requests accept no application fields. |
| Authorisation | `verified-session` requires a verified email, confirmed factor and session marker. `revokeSessions` reuses the non-self, in-scope user-management policy. Locked actions reload account state and permissions. No new permission bits, abilities for menus or menu changes. |
| Verification | Native signed routes, mail after commit, throttled resend, ID and email binding, active-account precedence and verification before new enrolment. Existing factors are challenged during Fortify sign-in before email verification. No automatic verification of historical accounts. |
| Data contracts | `AdminUserResource` adds `canRevokeSessions`. Existing `email_verified_at` supplies status. Shared auth and account detail update on partial reloads. Existing typed user data objects remain sufficient. Empty submissions need no transport DTO. Account creation explicitly discards a legacy submitted factor-confirmation timestamp. |
| Client | Existing user and security screens use one Wayfinder form and keyboard-accessible confirmation dialog. The verification notice provides resend and logout. Self-service returns to login with status. A manager stays signed in and receives a toast. |
| Session lifecycle | The existing counter revokes sessions and pending challenges without affecting grants. Password resets and changes revoke all. Lost-factor recovery additionally clears factor material and reset tokens. Email change keeps a rotated current session restricted to verification. |
| Persistence | Apply `2026_12_16_142201_create_authentication_audits_table.php` before deploying code. New authentication history has separate retention. Channel generation remains independent of authentication audit pruning. Existing grant and suspension history remains permanent. See [deployment and retention](ACCESS-CONTROL.md#authentication-audit-and-deployment). |

### Local verification results

- Pest passed 345 tests with 2,648 assertions including unit, feature, browser, permission, session, audit, navigation and broadcast scenarios. Ordinary suites used SQLite. The opt-in concurrency test ran against a separate local MySQL InnoDB schema and removed it afterwards.
- JavaScript tests passed 2 of 2. TypeScript, ESLint, Prettier, PHPStan, Pint, Composer lint and the Vite build passed. Composer emitted tool deprecation notices. Vite reported the optional font optimisation dependency and large chunks.
- The authentication migration ran locally. No existing email was backfilled, no live account was recovered, and no production deployment was performed.
- Remaining release checks include real mail receipt and proxy signing, live Reverb delivery across a revocation, scheduler operation under production credentials, rate-limit and session store behaviour across nodes, production database parity and operational recovery identity checks. The individual requirements above describe residual gaps. These local results do not establish production readiness.

### File inventory

**New**

- [SECURITY-REVIEW.md](SECURITY-REVIEW.md)
- [app/Actions/Users/LockAccountAction.php](app/Actions/Users/LockAccountAction.php)
- [app/Actions/Users/RecordAuthenticationAction.php](app/Actions/Users/RecordAuthenticationAction.php)
- [app/Actions/Users/RevokeSessionsAction.php](app/Actions/Users/RevokeSessionsAction.php)
- [app/Console/Commands/RecoverTwoFactor.php](app/Console/Commands/RecoverTwoFactor.php)
- [app/Http/Middleware/SecureFortifyOperations.php](app/Http/Middleware/SecureFortifyOperations.php)
- [app/Http/Requests/Admin/RevokeSessionsRequest.php](app/Http/Requests/Admin/RevokeSessionsRequest.php)
- [app/Http/Requests/Settings/RevokeSessionsRequest.php](app/Http/Requests/Settings/RevokeSessionsRequest.php)
- [app/Http/Responses/VerifiedEmailResponse.php](app/Http/Responses/VerifiedEmailResponse.php)
- [database/migrations/2026_12_16_142201_create_authentication_audits_table.php](database/migrations/2026_12_16_142201_create_authentication_audits_table.php)
- [resources/js/components/revoke-sessions-button.tsx](resources/js/components/revoke-sessions-button.tsx)
- [tests/Feature/AccountConcurrencyTest.php](tests/Feature/AccountConcurrencyTest.php)
- [tests/Feature/AccountSecurityTest.php](tests/Feature/AccountSecurityTest.php)
- [tests/Feature/AuthenticationAuditTest.php](tests/Feature/AuthenticationAuditTest.php)
- [tests/Feature/EmailVerificationTest.php](tests/Feature/EmailVerificationTest.php)

**Modified**

- [README.md](README.md)
- [app/Actions/Fortify/CreateNewUser.php](app/Actions/Fortify/CreateNewUser.php)
- [app/Actions/Fortify/ResetUserPassword.php](app/Actions/Fortify/ResetUserPassword.php)
- [app/Actions/Settings/DeleteProfileAction.php](app/Actions/Settings/DeleteProfileAction.php)
- [app/Actions/Settings/UpdatePasswordAction.php](app/Actions/Settings/UpdatePasswordAction.php)
- [app/Actions/Settings/UpdateProfileAction.php](app/Actions/Settings/UpdateProfileAction.php)
- [app/Actions/Users/AccountSuspensionAction.php](app/Actions/Users/AccountSuspensionAction.php)
- [app/Actions/Users/UpdatePermissionsAction.php](app/Actions/Users/UpdatePermissionsAction.php)
- [app/Actions/Users/UpdateUserAction.php](app/Actions/Users/UpdateUserAction.php)
- [app/Console/Commands/CreateFirstAdmin.php](app/Console/Commands/CreateFirstAdmin.php)
- [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Settings/ProfileController.php](app/Http/Controllers/Settings/ProfileController.php)
- [app/Http/Controllers/Settings/SecurityController.php](app/Http/Controllers/Settings/SecurityController.php)
- [app/Http/Middleware/EnsureActiveAccount.php](app/Http/Middleware/EnsureActiveAccount.php)
- [app/Http/Requests/Admin/StoreUserRequest.php](app/Http/Requests/Admin/StoreUserRequest.php)
- [app/Http/Requests/Admin/UpdateUserRequest.php](app/Http/Requests/Admin/UpdateUserRequest.php)
- [app/Http/Requests/Settings/PasswordUpdateRequest.php](app/Http/Requests/Settings/PasswordUpdateRequest.php)
- [app/Http/Requests/Settings/ProfileUpdateRequest.php](app/Http/Requests/Settings/ProfileUpdateRequest.php)
- [app/Http/Resources/AdminUserResource.php](app/Http/Resources/AdminUserResource.php)
- [app/Models/User.php](app/Models/User.php)
- [app/Policies/UserPolicy.php](app/Policies/UserPolicy.php)
- [app/Providers/AuthorizationServiceProvider.php](app/Providers/AuthorizationServiceProvider.php)
- [app/Providers/FortifyServiceProvider.php](app/Providers/FortifyServiceProvider.php)
- [app/Providers/TelescopeServiceProvider.php](app/Providers/TelescopeServiceProvider.php)
- [app/Support/ImageChannel.php](app/Support/ImageChannel.php)
- [bootstrap/app.php](bootstrap/app.php)
- [config/fortify.php](config/fortify.php)
- [config/telescope.php](config/telescope.php)
- [resources/js/pages/admin/users/show.tsx](resources/js/pages/admin/users/show.tsx)
- [resources/js/pages/auth/verify-email.tsx](resources/js/pages/auth/verify-email.tsx)
- [resources/js/pages/settings/security.tsx](resources/js/pages/settings/security.tsx)
- [resources/js/types/auth.ts](resources/js/types/auth.ts)
- [routes/admin.php](routes/admin.php)
- [routes/console.php](routes/console.php)
- [routes/settings.php](routes/settings.php)
- [routes/web.php](routes/web.php)
- [tests/Browser/AdminLoginTest.php](tests/Browser/AdminLoginTest.php)
- [tests/Feature/ImageRealtimeUpdatesTest.php](tests/Feature/ImageRealtimeUpdatesTest.php)
