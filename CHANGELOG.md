# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- GitHub Actions CI workflow for PHP linting, static analysis, WP-PHPUnit tests, JS/React linting, typechecking, Vitest, production builds, and Playwright end-to-end tests.
- `composer verify` command to run all local linting, analysis, unit tests, JS checks, and the production build.
- `bin/setup-wp-test-env.sh` helper to assemble a disposable WordPress + WooCommerce + SQLite environment matching WordPress Studio.
- `CHANGELOG.md`, `CONTRIBUTING.md`, pull request template, and YAML issue forms.
- `README.md` with setup, development, and WordPress Studio CLI instructions.

### Changed

- Pinned TypeScript to the 6.x line for compatibility with `@wordpress/scripts` ESLint tooling.
- Formatted the React admin source to match the WordPress Prettier configuration.
- Pinned Composer's platform PHP to 8.1.0 so `composer install` works across the PHP 8.1–8.4 CI matrix.

### Fixed

- PHPStan analysis no longer fails when `build/index.asset.php` has not been generated yet.
- CI Playwright job copies its router into the WordPress root, installs Composer dependencies (so the plugin autoloader is present), and pins PHP 8.4 to match the local Studio workflow.

## [0.1.0] - 2026-12-29

### Added

- Initial modular WooCommerce plugin skeleton using the `ThothProcess` namespace and Composer PSR-4 autoloading.
- Activation and deactivation hooks with WooCommerce availability checks.
- `Pricing`, `Payments`, `Inventory`, `Admin`, `Rest`, and `Cli` modules.
- REST endpoint `GET /wp-json/wc-plugin-boilerplate/v1/status`.
- WP-CLI command `wp wc-plugin-boilerplate status`.
- WooCommerce admin page with a React admin app using `@wordpress/scripts`, Shadcn, TanStack Query, and TanStack Table.
- PHPCS with WordPress Coding Standards, PHPStan level 6 with WordPress stubs, and WP-PHPUnit with PHPUnit Polyfills.
- Vitest unit tests and Playwright end-to-end tests.
- Composer and pnpm lockfiles.

[Unreleased]: https://github.com/the-ibis-head/wc-plugin-boilerplate/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/the-ibis-head/wc-plugin-boilerplate/releases/tag/v0.1.0
