# WC Plugin Boilerplate

A modular WooCommerce integration plugin skeleton for WordPress.

The plugin uses the `ThothProcess` PHP namespace, Composer PSR-4 autoloading, WordPress activation/deactivation hooks, and six independent modules:

| Module | Class | Integration |
| --- | --- | --- |
| Pricing | `ThothProcess\Modules\Pricing` | Hooks into `woocommerce_before_calculate_totals` and fires `wc_plugin_boilerplate_pricing_calculate` |
| Payments | `ThothProcess\Modules\Payments` | Filters `woocommerce_payment_gateways` and `wc_plugin_boilerplate_payment_gateways` |
| Inventory | `ThothProcess\Modules\Inventory` | Hooks into `woocommerce_reduce_order_stock` and fires `wc_plugin_boilerplate_inventory_sync` |
| Admin | `ThothProcess\Modules\Admin` | Adds a **WooCommerce → WC Plugin Boilerplate** admin page and mounts the React app |
| REST | `ThothProcess\Modules\Rest` | Registers `GET /wp-json/wc-plugin-boilerplate/v1/status` |
| CLI | `ThothProcess\Modules\Cli` | Registers `wp wc-plugin-boilerplate status` |

## Requirements

- WordPress 6.5 or newer (tested with WordPress 7.2)
- WooCommerce installed and active
- PHP 8.1 or newer (tested with PHP 8.4)
- Composer 2
- Node.js 20 or newer
- pnpm (recommended) or npm
- WordPress Studio and the Studio CLI for the local site workflow below

## Project structure

```text
wc-plugin-boilerplate/
├── wc-plugin-boilerplate.php       # Plugin header, constants, autoloader, activation/deactivation hooks
├── src/
│   ├── Plugin.php                  # Bootstrap and module registry
│   └── Modules/
│       ├── Admin.php
│       ├── Cli.php
│       ├── Inventory.php
│       ├── Payments.php
│       ├── Pricing.php
│       └── Rest.php
├── src-ui/                          # React/TypeScript admin app
├── tests/
│   ├── Unit/PluginTest.php         # WP-PHPUnit tests
│   └── e2e/admin.spec.ts           # Playwright tests
├── composer.json                   # PHP dependencies, PSR-4, lint/analyse/test scripts
├── package.json                    # React tooling and build/test scripts
├── phpcs.xml.dist                  # WordPress Coding Standards
├── phpstan.neon.dist               # PHPStan level 6 + WordPress stubs
├── phpunit.xml.dist                # WP-PHPUnit configuration
├── vitest.config.mts               # Vitest configuration
└── playwright.config.ts            # Playwright configuration
```

## Install dependencies

From the plugin root:

```bash
cd ~/Library/CloudStorage/Dropbox/Projects/wc-plugin-boilerplate

composer install
pnpm install
pnpm run build
```

If you use npm instead of pnpm:

```bash
npm install
npm run build
```

`composer install` generates `vendor/autoload.php`. The plugin displays an admin notice if the autoloader is missing.

`pnpm run build` compiles the React admin app into `build/`:

- `build/index.js`
- `build/index.css`
- `build/index-rtl.css`
- `build/index.asset.php`

> The Admin module only enqueues the React app when `build/index.asset.php` exists, so run the build before testing the admin page.

## Create a local site with WordPress Studio CLI

If the `studio` command is not available, open the WordPress Studio desktop app, go to **Settings → General → Studio CLI for terminal**, enable it, then open a new terminal window.

Verify the CLI first:

```bash
studio --version
```

### 1. Create a new Studio site

```bash
SITE_DIR="$HOME/Studio/wc-plugin-boilerplate-dev"

studio site create \
  --name wc-plugin-boilerplate-dev \
  --path "$SITE_DIR" \
  --php 8.4 \
  --file-access all-files \
  --skip-browser
```

Check the site and note its URL and admin credentials:

```bash
studio status --path "$SITE_DIR"
```

The `--file-access all-files` setting guarantees that PHP can follow the plugin symlink to its real location outside the site directory. Studio also allows symlinked files/directories inside the site automatically when file access is set to `site-directory`, and restarts the site when a new symlink is added while it is running.

### 2. Install and activate WooCommerce

```bash
cd "$SITE_DIR"
studio wp plugin install woocommerce --activate
```

### 3. Symlink this plugin into the site

```bash
ln -s \
  "$HOME/Library/CloudStorage/Dropbox/Projects/wc-plugin-boilerplate" \
  "$SITE_DIR/wp-content/plugins/wc-plugin-boilerplate"
```

Verify the link:

```bash
ls -ld "$SITE_DIR/wp-content/plugins/wc-plugin-boilerplate"
```

Studio normally restarts the site automatically after a new symlink is added. If not, restart it manually:

```bash
studio stop --path "$SITE_DIR"
studio start --path "$SITE_DIR" --skip-browser
```

### 4. Activate the plugin

```bash
cd "$SITE_DIR"
studio wp plugin activate wc-plugin-boilerplate
studio wp plugin list --format=csv
```

You should see `wc-plugin-boilerplate` with status `active`.

### 5. Test the plugin in the Studio site

Check the REST endpoint:

```bash
curl -sS "$(studio wp option get home)/wp-json/wc-plugin-boilerplate/v1/status"
```

Expected response:

```json
{"plugin":"wc-plugin-boilerplate","version":"0.1.0","modules":["pricing","payments","inventory","admin","rest","cli"]}
```

Check the WP-CLI command:

```bash
studio wp wc-plugin-boilerplate status
```

Open the admin page:

1. Open the auto-login URL from `studio status --path "$SITE_DIR"`.
2. Go to **WooCommerce → WC Plugin Boilerplate**, or visit:
   `http://<your-site-url>/wp-admin/admin.php?page=wc-plugin-boilerplate`

The page shows the PHP status summary and the React app, which fetches the REST status endpoint and renders the module list with TanStack Query and TanStack Table.

### 6. Test activation with debug logging enabled

```bash
cd "$SITE_DIR"
studio config set --debug-log --debug-display
studio wp plugin deactivate wc-plugin-boilerplate
studio wp plugin activate wc-plugin-boilerplate
cat wp-content/debug.log
```

If the plugin activates cleanly, there should be no `wp-content/debug.log` (or no errors/notices in it). Restore the original debug settings afterward:

```bash
studio config set --debug-log=false --debug-display=false
```

### Removing the symlink safely

Remove only the symlink, not the real plugin directory:

```bash
rm "$SITE_DIR/wp-content/plugins/wc-plugin-boilerplate"
```

Do not add a trailing slash to the symlink path when removing it.

## PHP development commands

| Command | Purpose |
| --- | --- |
| `composer lint` | Run PHPCS with the WordPress Coding Standards ruleset |
| `composer lint:fix` | Run PHPCBF to auto-fix coding standards issues |
| `composer analyse` | Run PHPStan level 6 with WordPress and WP-CLI stubs |
| `composer test` | Run the WP-PHPUnit test suite |

### PHPUnit setup

`composer test` runs WordPress integration tests through WP-PHPUnit and the PHPUnit Polyfills. The test bootstrap loads the real WooCommerce plugin and uses a dedicated SQLite database at `tests/.phpunit.sqlite`, so the Studio site database is untouched.

Install the WordPress PHPUnit test library if it is not already present:

```bash
bin/install-wp-tests.sh 7.2.0
```

By default the library is installed to `${TMPDIR}/wordpress-tests-lib`. You can override the location:

```bash
WP_TESTS_DIR=/path/to/wordpress-tests-lib bin/install-wp-tests.sh 7.2.0
```

Relevant environment variables:

| Variable | Purpose |
| --- | --- |
| `WP_TESTS_DIR` | Directory containing the WordPress PHPUnit test library |
| `WP_TESTS_SQLITE_FILE` | Override the SQLite test database file path |
| `WP_TESTS_ABSPATH` | Override the WordPress site root used by the test bootstrap |

Then run:

```bash
composer test
```

## JavaScript / React development commands

| Command | Purpose |
| --- | --- |
| `pnpm run build` / `npm run build` | Build the admin React app into `build/` |
| `pnpm run start` / `npm start` | Start `@wordpress/scripts` in watch mode |
| `pnpm test` / `npm test` | Run Vitest unit tests |
| `pnpm run test:watch` | Run Vitest in watch mode |
| `pnpm run test:e2e` | Run Playwright end-to-end tests |
| `pnpm run typecheck` | Run TypeScript with `--noEmit` |
| `pnpm run lint:js` | Lint `src-ui/` with `@wordpress/scripts` |
| `pnpm run format` | Format `src-ui/` with `@wordpress/scripts` |

### Playwright end-to-end tests

The Playwright suite expects a running Studio site with the plugin built and active. The default base URL is `http://localhost:8881`; override it with `WP_BASE_URL` if your Studio site uses a different URL:

```bash
WP_BASE_URL=http://localhost:8881 pnpm run test:e2e
```

The e2e tests verify:

- `GET /wp-json/wc-plugin-boilerplate/v1/status` returns the expected plugin metadata.
- The React app mounts on the **WooCommerce → WC Plugin Boilerplate** admin page and renders the module table.

Install Playwright browsers if needed:

```bash
pnpm exec playwright install
```

## Plugin behavior reference

### Activation and deactivation

- `Plugin::activate()`:
  - Verifies WooCommerce is installed and active; aborts activation with a message if not.
  - Stores `wc_plugin_boilerplate_version`.
  - Stores `wc_plugin_boilerplate_activated_at` on first activation.
  - Fires `wc_plugin_boilerplate_activated`.
- `Plugin::deactivate()`:
  - Deletes the `wc_plugin_boilerplate_status` transient.
  - Fires `wc_plugin_boilerplate_deactivated`.
- `Plugin::init()` runs on `plugins_loaded`, checks for WooCommerce, and registers all modules.

### Constants

- `WC_PLUGIN_BOILERPLATE_VERSION`
- `WC_PLUGIN_BOILERPLATE_FILE`
- `WC_PLUGIN_BOILERPLATE_DIR`
- `WC_PLUGIN_BOILERPLATE_URL`

### REST API

```http
GET /wp-json/wc-plugin-boilerplate/v1/status
```

Response:

```json
{
  "plugin": "wc-plugin-boilerplate",
  "version": "0.1.0",
  "modules": ["pricing", "payments", "inventory", "admin", "rest", "cli"]
}
```

### WP-CLI

```bash
studio wp wc-plugin-boilerplate status
```

Output:

```text
WC Plugin Boilerplate 0.1.0
Modules: pricing, payments, inventory, admin, rest, cli
```

## License

GPL-2.0-or-later
