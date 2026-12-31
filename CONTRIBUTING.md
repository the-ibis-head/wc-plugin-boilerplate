# Contributing

Thanks for helping improve WC Plugin Boilerplate!

## Requirements

- PHP 8.1 or newer (CI runs 8.1, 8.2, 8.3, 8.4, and 8.5)
- Composer 2
- Node.js 20 or newer
- pnpm (the repository uses `pnpm-lock.yaml`; **npm ci is not supported**)

> This project intentionally uses pnpm as its JavaScript package manager. There is no `package-lock.json`, so `npm ci` will not work. Use `pnpm install --frozen-lockfile` instead.

## Local setup

```bash
git clone git@github.com:the-ibis-head/wc-plugin-boilerplate.git
cd wc-plugin-boilerplate

composer install
pnpm install --frozen-lockfile
pnpm run build
```

The plugin requires a WordPress site with WooCommerce active to run. See the [README](README.md#create-a-local-site-with-wordpress-studio-cli) for the WordPress Studio CLI workflow, including symlinking this directory into a Studio site.

## Running checks

Run the full verification suite:

```bash
composer verify
```

This runs:

- `composer lint` — PHPCS with WordPress Coding Standards
- `composer analyse` — PHPStan level 6 with WordPress/WP-CLI stubs
- `composer test` — WP-PHPUnit with PHPUnit Polyfills
- `pnpm run typecheck` — TypeScript (`tsc --noEmit`)
- `pnpm run lint:js` — ESLint via `@wordpress/scripts`
- `pnpm test` — Vitest unit tests
- `pnpm run build` — production React admin build

Individual commands:

```bash
composer lint
composer lint:fix
composer analyse
composer test
composer test:install
composer test:env
composer i18n
composer verify

pnpm run typecheck
pnpm run lint:js
pnpm run format
pnpm test
pnpm run test:watch
pnpm run build
pnpm run test:e2e
```

### PHPUnit requirements

`composer test` requires the WordPress PHPUnit test library and a WordPress installation to test against.

Install the matching WordPress test library:

```bash
bin/install-wp-tests.sh 7.2.0
```

Then either:

1. Run `composer test` from the symlinked plugin directory inside your WordPress Studio site (the test bootstrap detects the site root from `PWD`), or
2. Set `WP_TESTS_ABSPATH` to your WordPress site directory:

```bash
WP_TESTS_ABSPATH="$HOME/Studio/my-site" composer test
```

To create a disposable WordPress + WooCommerce + SQLite environment matching CI:

```bash
bin/setup-wp-test-env.sh /tmp/wp-test
WP_TESTS_ABSPATH=/tmp/wp-test composer test
```

The PHPUnit bootstrap uses a dedicated SQLite database at `tests/.phpunit.sqlite`; it does not modify your Studio site database.

### Payment gateway development

See the **Building a payment gateway** section in [README.md](README.md#building-a-payment-gateway) for the full guide. The short version:

1. Copy `src/Gateways/ExampleGateway.php` to a new gateway class under `src/Gateways/`.
2. Add it to `Payments::GATEWAYS` in `src/Modules/Payments.php`.
3. If the gateway needs block checkout support, copy `src/Gateways/Blocks/ExampleGatewayBlocks.php` and add a Blocks entry script under `src-ui/`.
4. Add tests under `tests/Unit/Gateways/` using `tests/Support/GatewayTestCase.php`.
5. Run `composer verify` and `pnpm run test:e2e`.

### Creating a derived plugin

Use Composer's create-project flow to copy this boilerplate and run the scaffolder:

```bash
composer create-project thothprocess/wc-plugin-boilerplate my-plugin
```

See [README.md](README.md#creating-a-new-plugin-from-this-boilerplate) for the available options and environment variables.

### Playwright requirements

The Playwright suite expects a running WordPress site with WooCommerce and this plugin active, plus the built assets:

```bash
pnpm exec playwright install
WP_BASE_URL=http://localhost:8881 pnpm run test:e2e
```

## Code standards

- PHP: WordPress Coding Standards (`WordPress-Extra`, `WordPress-Docs`, `PHPCompatibilityWP`), PSR-4 namespaces under `ThothProcess\`.
- Static analysis: PHPStan level 6, no baseline/ignores unless justified.
- JavaScript/TypeScript: `@wordpress/scripts` ESLint/Prettier configuration.
- Keep one module class per file under `src/Modules/`.
- Sanitize input and escape output; use `$wpdb->prepare()` for dynamic SQL.

## Adding a module

1. Add a single class under `src/Modules/`.
2. Register the module in `ThothProcess\Plugin::modules()`.
3. Add or update REST/CLI/admin hooks as needed.
4. Add PHPUnit coverage in `tests/Unit/` and JS coverage in `src-ui/` when applicable.
5. Run `composer verify`.

## Pull requests

- Branch from `main`.
- Keep commits focused and use clear commit messages.
- Update `CHANGELOG.md` under `## [Unreleased]` for user-visible changes.
- Run `composer verify` before opening the PR.
- Complete the pull request template, including the testing checklist.
- Link related issues when applicable.

## Reporting issues

Use the GitHub issue forms for bug reports and feature requests. Include:
- WordPress, WooCommerce, PHP, and Node versions
- Steps to reproduce
- Expected vs. actual behavior
- Relevant error messages or `wp-content/debug.log` excerpts

## License

By contributing, you agree that your contributions are licensed under GPL-2.0-or-later.
