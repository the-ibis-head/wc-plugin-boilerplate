# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- GitHub Actions CI workflow for PHP linting, static analysis, WP-PHPUnit tests (PHP 8.1–8.5), JS/React linting, typechecking, Vitest, production builds, and Playwright end-to-end tests.
- `composer verify` command to run all local linting, analysis, unit tests, JS checks, and the production build.
- `composer test:install`, `composer test:env`, and `composer i18n` helper scripts.
- `bin/setup-wp-test-env.sh` helper to assemble a disposable WordPress + WooCommerce + SQLite environment matching WordPress Studio.
- `ThothProcess\Contracts\ModuleInterface` and the filterable `wc_plugin_boilerplate_modules` registry.
- Reusable payment gateway layer: `AbstractGateway`, `ExampleGateway`, `ExampleGatewayBlocks`, WooCommerce Blocks checkout script, gateway test helpers, and example gateway tests.
- Public REST health endpoint at `GET /wp-json/wc-plugin-boilerplate/v1/health`.
- WP-CLI status module filtering and `--format=json`.
- `uninstall.php` cleanup for plugin metadata while preserving WooCommerce gateway settings.
- Composer `create-project` scaffolding via `bin/scaffold-plugin.php` with header, namespace, prefix, slug, JSON, and PHPCS/PHPStan updates.
- `LICENSE` (GPL-2.0), `CHANGELOG.md`, `CONTRIBUTING.md`, README payment-gateway and scaffolding guides, pull request template, and YAML issue forms.
- Expanded PHPUnit and Vitest coverage for modules, authentication, gateways, uninstall, and UI states.

### Changed

- REST `/status` now requires the `manage_woocommerce` capability; `/health` is public.
- Admin uses a distinct style handle and only renders the PHP module list when compiled React assets are missing.
- Plugin version is defined once in `Plugin::VERSION`.
- TypeScript is pinned to the 6.x line for compatibility with `@wordpress/scripts` ESLint tooling.
- React admin source is formatted to match the WordPress Prettier configuration.
- Composer's platform PHP is pinned to 8.1.0 so `composer install` works across the PHP 8.1–8.5 CI matrix.
- CI now includes PHP 8.5, validates Composer configuration, caches Composer downloads, and uploads Playwright artifacts on failure.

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

[Unreleased]: https://github.com/the-ibis-head/wc-plugin-boilerplate/commits/main
