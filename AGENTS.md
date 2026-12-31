# AGENTS.md

Guidance for AI coding agents working in this repository.

## Project overview

**WC Plugin Boilerplate** is a modular WooCommerce integration plugin for WordPress.

- **Plugin slug / text domain:** `wc-plugin-boilerplate`
- **PHP namespace:** `ThothProcess` (PSR-4: `src/`)
- **Main plugin file:** `wc-plugin-boilerplate.php`
- **WordPress requirement:** 6.5+ (tested on 7.2)
- **WooCommerce:** required and must be active for modules to boot
- **PHP requirement:** 8.1+ (CI matrix tests 8.1, 8.2, 8.3, 8.4)
- **JS tooling:** pnpm 12.31.0, Node 20+ (CI uses Node 22), React 19, TypeScript 6.x

The real working copy lives at `~/Library/CloudStorage/Dropbox/Projects/wc-plugin-boilerplate` and is normally symlinked into a WordPress Studio site at `wp-content/plugins/wc-plugin-boilerplate`. Editing this directory directly affects that site.

## Quick start

```bash
composer install
pnpm install --frozen-lockfile
pnpm run build
```

- **Use pnpm only.** There is no `package-lock.json`; `npm ci` is intentionally not supported.
- The plugin requires `vendor/autoload.php`; without it the plugin displays an admin notice and does not boot.
- The Admin module only enqueues the React app when `build/index.asset.php` exists (run `pnpm run build`).

## Commands

### PHP

| Command | Purpose |
| --- | --- |
| `composer lint` | PHPCS with WordPress Coding Standards (`WordPress-Extra`, `WordPress-Docs`, `PHPCompatibilityWP`) |
| `composer lint:fix` | PHPCBF auto-fix |
| `composer analyse` | PHPStan level 6 with WordPress + WP-CLI stubs |
| `composer test` | WP-PHPUnit suite with PHPUnit Polyfills |
| `composer verify` | `lint`, `analyse`, `test`, JS typecheck, JS lint, Vitest, and production build |
| `composer test:install` | Install WP PHPUnit test library 7.2.0 |
| `composer test:env` | Build disposable WP + WooCommerce + SQLite site at `/tmp/wp-test` |
| `composer i18n` | Generate POT file (requires `wp` CLI) |

When running from the real Dropbox path, point PHPUnit at a WordPress installation:

```bash
WP_TESTS_ABSPATH=/Users/theibishead/Studio/swing-time composer verify
```

When running from a symlink inside a Studio site, the site root is detected from `PWD`.

### JavaScript / React

| Command | Purpose |
| --- | --- |
| `pnpm run build` | Build admin React app into `build/` |
| `pnpm run start` | `@wordpress/scripts` watch mode |
| `pnpm run typecheck` | `tsc --noEmit` |
| `pnpm run lint:js` | ESLint through `@wordpress/scripts` |
| `pnpm run format` | Format `src-ui/` with `@wordpress/scripts` Prettier |
| `pnpm test` | Vitest unit tests (`src-ui/**/*.{test,spec}.{ts,tsx}`) |
| `pnpm run test:watch` | Vitest watch mode |
| `pnpm run test:e2e` | Playwright tests in `tests/e2e/` |

Playwright defaults to `http://localhost:8881`; override with `WP_BASE_URL`:

```bash
WP_BASE_URL=https://swing-time.wp.local pnpm run test:e2e
```

### WordPress test environment

Install the WordPress PHPUnit test library:

```bash
bin/install-wp-tests.sh 7.2.0
```

Assemble a disposable WordPress + WooCommerce + SQLite environment matching CI:

```bash
bin/setup-wp-test-env.sh /tmp/wp-test
WP_TESTS_ABSPATH=/tmp/wp-test composer test
```

The PHPUnit test database is `tests/.phpunit.sqlite`; it is separate from the Studio site database.

## Architecture

```text
wc-plugin-boilerplate.php       Plugin header, constants, autoload guard,
                                  activation/deactivation hooks, plugins_loaded
uninstall.php                    Cleans plugin metadata, keeps gateway settings
src/
  Contracts/ModuleInterface.php   Module contract: register(): void
  Plugin.php                      Bootstrap, VERSION, filterable module registry,
                                   activate/deactivate
  Gateways/
    AbstractGateway.php           Shared WC_Payment_Gateway base: settings,
                                   payment completion/failure, refunds, logging,
                                   HMAC webhook endpoint
    ExampleGateway.php            Copyable concrete gateway (test mode + API)
    Blocks/ExampleGatewayBlocks.php  WooCommerce Blocks payment method type
  Modules/
    Pricing.php                   woocommerce_before_calculate_totals
    Payments.php                  woocommerce_payment_gateways + Blocks registry
    Inventory.php                 woocommerce_reduce_order_stock
    Admin.php                     WooCommerce submenu + build asset enqueue
    Rest.php                       /status (manage_woocommerce) + /health (public)
    Cli.php                       wp wc-plugin-boilerplate status [--format=json]
src-ui/                           React/TypeScript admin app + block checkout script
tests/
  bootstrap.php                    WP-PHPUnit bootstrap
  wp-tests-config.php              WP_PHPUnit config + SQLite path
  Support/GatewayTestCase.php     Order/product/HTTP/webhook test helpers
  Unit/PluginTest.php             Bootstrap, registry, REST, activation tests
  Unit/UninstallTest.php          Uninstall cleanup tests
  Unit/Gateways/ExampleGatewayTest.php
  Unit/Modules/                   Admin, Cli, Inventory, Payments, Pricing tests
  e2e/admin.spec.ts               Playwright tests
  e2e/ci-auto-login.php           CI-only /studio-auto-login emulation
  e2e/router.php                  Router copied into WP root by CI
  phpstan/bootstrap.php            Defines plugin constants for PHPStan
bin/
  install-wp-tests.sh              Installs WP PHPUnit test library
  setup-wp-test-env.sh             Builds disposable WP + WC + SQLite site
  scaffold-plugin.php             Composer post-create-project-cmd scaffolder
.github/workflows/ci.yml          GitHub Actions
```

### Module rules

- One module = **one final class in one file** under `src/Modules/` implementing `ThothProcess\Contracts\ModuleInterface`.
- Register every module in `ThothProcess\Plugin::modules()`; the list is filterable via `wc_plugin_boilerplate_modules`.
- The current module keys are: `pricing`, `payments`, `inventory`, `admin`, `rest`, `cli`.
- `Plugin::init()` runs on `plugins_loaded` and only registers modules when `class_exists( 'WooCommerce' )`.
- Activation (`Plugin::activate()`):
  - Requires WooCommerce to be active.
  - Stores `wc_plugin_boilerplate_version`.
  - Stores `wc_plugin_boilerplate_activated_at` once.
  - Fires `wc_plugin_boilerplate_activated`.
- Deactivation (`Plugin::deactivate()`):
  - Deletes transient `wc_plugin_boilerplate_status`.
  - Fires `wc_plugin_boilerplate_deactivated`.

### Admin / React app

- `Admin::register_menu()` adds **WooCommerce → WC Plugin Boilerplate** (`admin.php?page=wc-plugin-boilerplate`) for users with `manage_woocommerce`.
- `Admin::enqueue_assets()` loads `build/index.js`, optional `build/index.css` (handle `wc-plugin-boilerplate-admin-style`), and dependencies/version from `build/index.asset.php`.
- REST: `/wc-plugin-boilerplate/v1/health` is public (`{ "status": "ok" }`); `/wc-plugin-boilerplate/v1/status` requires `manage_woocommerce`.
- Payments: `Payments::GATEWAYS` registers `ExampleGateway`; gateway classes are validated with `is_subclass_of( ..., WC_Payment_Gateway::class )`; Blocks integration registers `ExampleGatewayBlocks` on `woocommerce_blocks_payment_method_type_registration`.
- The page keeps the PHP status summary and mounts the React app at `#wc-plugin-boilerplate-root`.
- React app:
  - `src-ui/App.tsx` — QueryClientProvider, status panel, loading/error/empty states.
  - `src-ui/payment-method-example.js` — WooCommerce Blocks payment method entry.
  - `src-ui/lib/api.ts` — `fetchStatus()` via `@wordpress/api-fetch`; `formatModuleName()`.
  - `src-ui/components/modules-table.tsx` — TanStack Table v9 module table.
  - `src-ui/components/ui/` — Shadcn-style UI components.
  - `@/` alias resolves to `src-ui/` in webpack, TypeScript, and Vitest.

## Coding conventions

### PHP

- Follow WordPress Coding Standards (`WordPress-Extra`, `WordPress-Docs`, `PHPCompatibilityWP`).
- Prefix globals/hooks/options/transients with `wc_plugin_boilerplate` / `WC_PLUGIN_BOILERPLATE`.
- Text domain is `wc-plugin-boilerplate`.
- Escape output (`esc_html__`, `esc_attr`, `esc_url`) and sanitize input.
- Use `array()` syntax and tabs for indentation.
- Keep PHPStan level 6 clean; do not add ignores or baselines without a real reason.
- PHPStan runs **without** `build/` on a fresh checkout. `Admin::enqueue_assets()` must keep the `realpath()` + `is_readable()` guard around the dynamic `require` for `build/index.asset.php`.
- `composer.json` pins `config.platform.php` to `8.1.0` so the lockfile stays installable on PHP 8.1–8.4. Do not remove it or run `composer update` on PHP 8.4 without keeping the platform pin (it previously locked `doctrine/instantiator 2.2.0`, which requires PHP 8.4 and breaks the 8.1–8.3 matrix).

### JavaScript / TypeScript

- Use `@wordpress/scripts` formatting (tabs, spaces inside parens/brackets). Run `pnpm run format` after editing `src-ui/`.
- TypeScript is pinned to `^6.0.3`; TypeScript 7 breaks the ESLint/`typescript-eslint` version bundled with `@wordpress/scripts` 38.
- `@tanstack/react-table` is v9: use `tableFeatures({})`, `createColumnHelper<typeof features, Row>()`, `useTable()`, `row.getAllCells()`, and `<table.FlexRender>` as shown in `src-ui/components/modules-table.tsx`.
- Tailwind is v3 with Shadcn CSS variables in `src-ui/styles/globals.css`.

## CI

`.github/workflows/ci.yml` runs on pushes to `main`, pull requests, and manual dispatch:

1. **PHP 8.1–8.5**: `composer install`, `composer lint`, `composer analyse`, install WP test library, run `bin/setup-wp-test-env.sh`, run `composer test` with `WP_TESTS_ABSPATH`.
2. **JS / React (Node 22)**: `pnpm install --frozen-lockfile`, `pnpm run typecheck`, `pnpm run lint:js`, `pnpm test`, `pnpm run build`.
3. **Playwright E2E**: PHP 8.4, `composer install`, `pnpm install --frozen-lockfile`, `pnpm run build`, install Playwright Chromium, assemble WordPress + WooCommerce + SQLite, symlink the plugin, activate WooCommerce + `wc-plugin-boilerplate`, copy `router.php` and `ci-auto-login.php`, start `php -S 127.0.0.1:8888`, run `pnpm run test:e2e`.

The E2E job must run `composer install`; without `vendor/autoload.php`, the plugin returns early and the admin page/REST endpoint 404.

## Before finishing a change

1. Run `composer verify` (with `WP_TESTS_ABSPATH` if outside a WordPress site).
2. If you changed the admin UI or gateway behavior, run `pnpm run test:e2e` against a running site.
3. If you added a payment gateway, add/update tests under `tests/Unit/Gateways/` using `tests/Support/GatewayTestCase.php`.
4. Update `CHANGELOG.md` under `## [Unreleased]` for user-visible changes.
5. Ensure generated files are not staged: `vendor/`, `node_modules/`, `build/`, `.phpunit.result.cache`, `tests/.phpunit.sqlite*`, `tests/index.php`, `tests/.htaccess`, `.agents/`, `test-results/`, `playwright-report/`, `.DS_Store`.
6. Derived plugins can be created via `composer create-project thothprocess/wc-plugin-boilerplate <slug>`; the scaffolder is `bin/scaffold-plugin.php`.

## Key references

- `README.md` — setup, Studio CLI workflow, REST/CLI/constants reference
- `CONTRIBUTING.md` — contributor workflow and test setup
- `CHANGELOG.md` — Keep a Changelog / SemVer history
- `bin/scaffold-plugin.php` — Composer create-project scaffolder
- `src/Gateways/AbstractGateway.php` / `ExampleGateway.php` — payment gateway example
- `.github/workflows/ci.yml` — authoritative CI steps
- `phpcs.xml.dist`, `phpstan.neon.dist`, `phpunit.xml.dist`, `vitest.config.mts`, `playwright.config.ts`
