# Photography Portfolio

[![CI](https://github.com/SimonWBennett/photography-portfolio/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/SimonWBennett/photography-portfolio/actions/workflows/tests.yml)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-535b8c)
![Laravel 13](https://img.shields.io/badge/Laravel-13-c53030)
![React 19](https://img.shields.io/badge/React-19-116782)
![TypeScript 5](https://img.shields.io/badge/TypeScript-5-3178c6)
[![Licence: MIT](https://img.shields.io/badge/licence-MIT-287745)](LICENSE)

A photography portfolio and content management application by [Simon Bennett](https://github.com/SimonWBennett). Visitors can browse published photo books and read articles. A photographer can upload a JPEG once, use it in several collections and illustrate a blog post from the same library.

The project is **under active development**. Simon documents the design decisions behind this Laravel, Inertia, React and TypeScript application in the [architecture guide](ARCHITECTURE.md), with links to the code and tests.

## Getting started

For a fresh installation, start with PHP 8.5, Composer 2 and Node.js 26. Follow the [local setup instructions](DEVELOPMENT.md), then [create an administrator account and publish your first photo book](DEVELOPMENT.md#first-visit).

> [!IMPORTANT]
> **Upgrading an existing installation?** Before migrating, [choose a trusted administrator and set `INITIAL_ADMIN_ID`](ACCESS-CONTROL.md#administrator-provisioning). If you already have a photo library, follow the [offline upgrade procedure](PHOTOGRAPHS.md#upgrading-an-existing-photo-library) to protect the originals.

## Documentation

| Guide | What it covers |
| --- | --- |
| [Portfolio features](FEATURES.md) | Public galleries, publishing tools, navigation and current limitations |
| [Local development](DEVELOPMENT.md) | Installation, live updates, Laravel Herd and the first admin account |
| [Architecture](ARCHITECTURE.md) | Technology stack, how a photo book edit works, concurrent menu edits and Markdown rendering |
| [Photo library](PHOTOGRAPHS.md) | Upload limits, file replacement, background jobs, responsive images, privacy and migration |
| [Accounts and permissions](ACCESS-CONTROL.md) | Two-factor authentication, account recovery, grants, editorial audit records and security alerts |
| [Security and release checks](RELEASE.md) | Browser policies, proxy configuration and deployment checks |
| [Testing and code quality](TESTING.md) | Pest, Playwright, Node tests, static analysis and continuous integration |

For security findings and open risks, see the [application audit](OWASP.md) and [authentication and authorisation review](SECURITY-REVIEW.md).

## Licence

Simon Bennett licenses the application code and accompanying documentation under the [MIT Licence](LICENSE).

Photographs, articles, graphics, branding and other original portfolio content are excluded from this licence. Unless otherwise stated, Simon Bennett reserves all rights to that content. See the [site copyright notice](resources/js/layouts/blocks/site-footer.tsx).
