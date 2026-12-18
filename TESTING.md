# Testing and code quality

[Back to the portfolio README](README.md)

Complete the [local setup](DEVELOPMENT.md) before running the suites.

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
