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
- pnpm (required — the repository uses `pnpm-lock.yaml`)
- WordPress Studio and the Studio CLI (optional, for the local site workflow below)

## Project structure

```text
wc-plugin-boilerplate/
├── wc-plugin-boilerplate.php       # Plugin header, constants, autoloader, activation/deactivation hooks
├── src/
│   ├── Contracts/
│   │   └── ModuleInterface.php     # Module contract (register(): void)
│   ├── Gateways/
│   │   ├── AbstractGateway.php     # Shared gateway settings, API, logging, refunds, webhooks
│   │   ├── ExampleGateway.php      # Copyable example gateway
│   │   └── Blocks/
│   │       └── ExampleGatewayBlocks.php  # WooCommerce Blocks checkout integration
│   ├── Plugin.php                  # Bootstrap, version, module registry
│   └── Modules/
│       ├── Admin.php
│       ├── Cli.php
│       ├── Inventory.php
│       ├── Payments.php            # Gateway registry + Blocks registration
│       ├── Pricing.php
│       └── Rest.php
├── src-ui/                          # React/TypeScript admin app + Blocks payment method script
├── tests/
│   ├── Support/
│   │   ├── DummyModule.php         # Test module fixture
│   │   └── GatewayTestCase.php     # Order/HTTP/webhook helpers for gateway tests
│   ├── Unit/
│   │   ├── PluginTest.php          # Bootstrap, registry, REST, activation tests
│   │   ├── UninstallTest.php       # Uninstall cleanup tests
│   │   ├── Gateways/ExampleGatewayTest.php
│   │   └── Modules/                # Admin, Cli, Inventory, Payments, Pricing tests
│   └── e2e/
│       ├── admin.spec.ts           # Playwright tests
│       ├── ci-auto-login.php       # CI-only Studio auto-login emulation
│       └── router.php              # Router copied into WP root by CI
├── bin/
│   ├── install-wp-tests.sh         # Installs the WP PHPUnit test library
│   ├── setup-wp-test-env.sh        # Builds disposable WP + WC + SQLite site
│   └── scaffold-plugin.php         # Composer post-create-project-cmd scaffolder
├── uninstall.php                   # Removes plugin metadata; keeps gateway settings
├── LICENSE                           # GPL-2.0
├── languages/                       # Translation files
├── .github/
│   ├── workflows/ci.yml            # GitHub Actions (PHP, JS/React, Playwright E2E)
│   ├── ISSUE_TEMPLATE/             # YAML issue forms
│   └── pull_request_template.md
├── CHANGELOG.md                    # Keep a Changelog / SemVer
├── CONTRIBUTING.md                 # Contribution guide
├── composer.json                   # PHP dependencies, PSR-4, lint/analyse/test/verify scripts
├── package.json                    # React tooling and build/test scripts (pnpm)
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
pnpm install --frozen-lockfile
pnpm run build
```

> **Package manager:** this project uses **pnpm** and commits `pnpm-lock.yaml`. There is no `package-lock.json`, so `npm ci` is not supported. Use `pnpm install --frozen-lockfile` instead.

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
| `composer verify` | Run all PHP checks plus JS typecheck, ESLint, Vitest, and the production build |
| `composer test:install` | Install the WordPress 7.2.0 PHPUnit test library |
| `composer test:env` | Build a disposable WordPress + WooCommerce + SQLite site at `/tmp/wp-test` |
| `composer i18n` | Generate `languages/wc-plugin-boilerplate.pot` (requires `wp` CLI) |

`composer verify` expects `pnpm install --frozen-lockfile` to have been run first, and requires a WordPress installation for PHPUnit (see below).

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

The test bootstrap finds the WordPress site root from `WP_TESTS_ABSPATH`, `PWD`, `getcwd()`, or the plugin directory. If you run Composer from the real path outside a WordPress site, set `WP_TESTS_ABSPATH` explicitly:

```bash
WP_TESTS_ABSPATH="$HOME/Studio/wc-plugin-boilerplate-dev" composer test
```

Alternatively, assemble a disposable WordPress + WooCommerce + SQLite site matching CI:

```bash
bin/setup-wp-test-env.sh /tmp/wp-test
WP_TESTS_ABSPATH=/tmp/wp-test composer test
```

Run the suite:

```bash
composer test
```

## JavaScript / React development commands

| Command | Purpose |
| --- | --- |
| `pnpm run build` | Build the admin React app into `build/` |
| `pnpm run start` | Start `@wordpress/scripts` in watch mode |
| `pnpm test` | Run Vitest unit tests |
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

- `GET /wp-json/wc-plugin-boilerplate/v1/health` responds publicly with `{ "status": "ok" }`.
- The React app mounts on the **WooCommerce → WC Plugin Boilerplate** admin page, renders the module table, and can call the authenticated `/status` REST endpoint.

Install Playwright browsers if needed:

```bash
pnpm exec playwright install
```

## Continuous integration

The GitHub Actions workflow at `.github/workflows/ci.yml` runs on pushes to `main`, pull requests, and manual dispatch:

- **PHP 8.1, 8.2, 8.3, 8.4, 8.5**: `composer validate`, `composer install`, `composer lint`, `composer analyse`, WordPress PHPUnit test library install, SQLite WordPress test environment setup with `bin/setup-wp-test-env.sh`, and `composer test`.
- **JS / React (Node 22)**: `pnpm install --frozen-lockfile`, `pnpm run typecheck`, `pnpm run lint:js`, `pnpm test`, and `pnpm run build`.
- **Playwright E2E**: assembles a disposable WordPress + WooCommerce + SQLite site, installs Composer and JS dependencies, activates the plugin through a symlink, starts a PHP server, runs `pnpm run test:e2e`, and uploads test artifacts on failure.

### Clone-to-verify checklist

```bash
git clone git@github.com/the-ibis-head/wc-plugin-boilerplate.git
cd wc-plugin-boilerplate

composer install
pnpm install --frozen-lockfile
pnpm run build

# If the repo is symlinked into a Studio site, the site root is detected automatically.
# Otherwise point PHPUnit at a WordPress installation:
WP_TESTS_ABSPATH="$HOME/Studio/wc-plugin-boilerplate-dev" composer verify
```

## Creating a new plugin from this boilerplate

This repository doubles as a Composer project template. Creating a new project runs `bin/scaffold-plugin.php` through Composer's `post-create-project-cmd` hook.

```bash
composer create-project thothprocess/wc-plugin-boilerplate acme-payments
```

If the package is not published on Packagist yet, configure a Composer repository that points at this Git repository (or a local path repository) and then run `composer create-project`.

The scaffolder prompts for values in an interactive terminal. It also supports these CLI options when run directly (`php bin/scaffold-plugin.php --name="Acme Payments" ...`) and the matching environment variables for non-interactive runs:

| Option | Environment variable | Default |
| --- | --- | --- |
| `--name` | `PLUGIN_NAME` | Title-cased target directory name |
| `--slug` | `PLUGIN_SLUG` | Kebab-cased target directory name |
| `--namespace` | `PLUGIN_NAMESPACE` | PascalCase version of the slug |
| `--prefix` | `PLUGIN_PREFIX` | Slug with `-` replaced by `_` |
| `--vendor` | `PLUGIN_VENDOR` | Lowercase namespace with non-alphanumerics removed |
| `--author` | `PLUGIN_AUTHOR` | Plugin name |
| `--description` | `PLUGIN_DESCRIPTION` | `A modular WooCommerce integration plugin for WordPress.` |

Example non-interactive scaffold:

```bash
PLUGIN_NAME="Acme Payments" \
PLUGIN_SLUG="acme-payments" \
PLUGIN_NAMESPACE='Acme\Payments' \
PLUGIN_PREFIX="acme_payments" \
PLUGIN_VENDOR="acme" \
PLUGIN_AUTHOR="Acme Corp" \
PLUGIN_DESCRIPTION="Acme payment gateway plugin." \
composer create-project thothprocess/wc-plugin-boilerplate acme-payments
```

The scaffolder updates:

- The plugin header, main plugin file name (`wc-plugin-boilerplate.php` → `<slug>.php`), and `Plugin::VERSION` usage
- PHP namespace `ThothProcess` → the new namespace, including Composer PSR-4 mappings (with correct JSON escaping)
- Constants `WC_PLUGIN_BOILERPLATE_*` → `<UPPER_PREFIX>_*`
- Function/option/hook prefixes `wc_plugin_boilerplate` → `<prefix>`
- Text domain, REST namespace, admin page slug, CSS class, and React mount ID via the slug
- `composer.json` package name, `package.json` name, GitHub URLs, PHPCS prefix rules, PHPStan bootstrap, tests, README, AGENTS.md, and CHANGELOG
- It runs `composer dump-autoload` unless `--skip-composer` is passed

Modules can also be added or removed at runtime with the `wc_plugin_boilerplate_modules` filter because every module implements `ThothProcess\Contracts\ModuleInterface`.

## Building a payment gateway

The plugin ships a working example gateway to copy:

| File | Purpose |
| --- | --- |
| `src/Gateways/AbstractGateway.php` | Shared `WC_Payment_Gateway` base: settings fields, secret-redacting logger, `complete_payment()`, `fail_payment()`, refund wrapper, HMAC webhook verification, and webhook endpoint |
| `src/Gateways/ExampleGateway.php` | Concrete example (`wc_plugin_boilerplate_example`) with test mode, API payment/refund requests, and `WC_Order` handling |
| `src/Gateways/Blocks/ExampleGatewayBlocks.php` | WooCommerce Blocks `AbstractPaymentMethodType` integration |
| `src/Modules/Payments.php` | Gateway registry, validation that classes extend `WC_Payment_Gateway`, and Blocks registration hook |
| `src-ui/payment-method-example.js` | Block checkout script using `wc-blocks-registry` and `wc-settings` |
| `tests/Support/GatewayTestCase.php` | Test helpers: order/product creation, HTTP mocking, webhook signing, settings |
| `tests/Unit/Gateways/ExampleGatewayTest.php` | Example tests for registration, settings, payment success/failure, refunds, webhooks, log redaction, and Blocks data |

### Step 1: Create your gateway class

Copy `src/Gateways/ExampleGateway.php` to `src/Gateways/AcmeGateway.php` and update:

1. The namespace if you are in a derived plugin.
2. The class name and `ID`, for example `public const ID = 'acme_gateway';`.
3. `get_default_title()` and `get_default_description()`.
4. `request_payment()` to call your provider's API (use `wp_remote_post()` / `wp_safe_remote_post()`, check `is_wp_error()`, and validate HTTP status codes).
5. `refund_order()` if the gateway supports refunds (`$this->supports = array( 'products', 'refunds' );`).
6. Any additional settings fields by overriding `init_form_fields()`:

```php
public function init_form_fields(): void {
	parent::init_form_fields();

	$this->form_fields['api_url'] = array(
		'title'   => __( 'API URL', 'wc-plugin-boilerplate' ),
		'type'    => 'text',
		'default' => 'https://api.example.com/',
	);
}
```

The inherited settings screen appears automatically under:

**WooCommerce → Settings → Payments → Example Gateway**

The settings option is stored as `woocommerce_<gateway-id>_settings` (for the example: `woocommerce_wc_plugin_boilerplate_example_settings`).

### Step 2: Register the gateway

Add your class to `Payments::GATEWAYS` in `src/Modules/Payments.php`:

```php
private const GATEWAYS = array(
	ExampleGateway::class,
	AcmeGateway::class,
);
```

The module validates every class with `class_exists()` and `is_subclass_of( ..., WC_Payment_Gateway::class )` before adding it to WooCommerce's `woocommerce_payment_gateways` filter. The `wc_plugin_boilerplate_payment_gateways` filter can also add or replace gateways at runtime.

### Step 3: Implement payment processing

`AbstractGateway::process_payment()` validates the order and delegates to your `process_order( WC_Order $order )` method. Return WooCommerce's standard array:

```php
protected function process_order( WC_Order $order ): array {
	$payment = $this->request_payment( $order );

	if ( $payment instanceof WP_Error ) {
		$this->fail_payment( $order, $payment->get_error_message() );
		return array( 'result' => 'failure' );
	}

	$this->complete_payment( $order, $payment['transaction_id'], 'Payment completed.' );

	return array(
		'result'   => 'success',
		'redirect' => $this->get_return_url( $order ),
	);
}
```

`complete_payment()` calls `WC_Order::payment_complete()` with the transaction ID, adds an order note, and empties the cart. `fail_payment()` updates the order status to `failed` with a safe reason.

In test mode, `ExampleGateway` returns a fake `test_<order_id>` transaction ID without making an HTTP request so checkout can be tested end-to-end.

### Step 4: Handle refunds (optional)

Keep `refunds` in `$this->supports` and override `refund_order( WC_Order $order, float $amount, string $reason )`. Return `true` on success or a `WP_Error` on failure. The base class rejects refunds when `refunds` is not supported or the amount is not positive.

### Step 5: Webhooks

`AbstractGateway` automatically hooks:

```php
add_action( 'woocommerce_api_' . $this->id, array( $this, 'handle_webhook' ) );
```

The gateway's webhook URL is:

```php
WC()->api_request_url( ExampleGateway::ID );
```

The handler expects:

- `X-WCPB-Signature` header containing `hash_hmac( 'sha256', $raw_payload, $webhook_secret )`
- JSON body with:

```json
{
  "event": "payment.succeeded",
  "order_id": 123,
  "transaction_id": "txn_123",
  "amount": 10.00,
  "currency": "USD"
}
```

It returns:
- `401` for a missing/invalid signature or unconfigured webhook secret
- `400` for invalid JSON, missing transaction ID, or mismatched amount/currency
- `404` for an unknown order
- `200` for a completed payment or an already-processed duplicate

Example test webhook:

```bash
WEBHOOK_URL="$(studio wp eval 'echo WC()->api_request_url( "wc_plugin_boilerplate_example" );')"
WEBHOOK_SECRET="whsec_test_123"

BODY='{"event":"payment.succeeded","order_id":123,"transaction_id":"txn_123","amount":10.00,"currency":"USD"}'
SIGNATURE="$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$WEBHOOK_SECRET" | awk '{print $2}')"

curl -X POST "$WEBHOOK_URL" \
  -H 'Content-Type: application/json' \
  -H "X-WCPB-Signature: $SIGNATURE" \
  --data "$BODY"
```

`process_webhook()` is public and testable without booting an HTTP request; `handle_webhook()` sends the JSON response through `wp_send_json()`.

### Step 6: Add WooCommerce Blocks checkout support

The classic checkout works with just the `WC_Payment_Gateway` subclass. For the block checkout, copy `src/Gateways/Blocks/ExampleGatewayBlocks.php` and:

1. Change `$name` to match your gateway ID.
2. Change `SCRIPT_HANDLE`.
3. Load your block integration script's `build/<entry>.asset.php` and enqueue `build/<entry>.js`.
4. Register the new Blocks class in `Payments::register_payment_method_types()`:

```php
public function register_payment_method_types( PaymentMethodRegistry $registry ): void {
	$registry->register( new ExampleGatewayBlocks() );
	$registry->register( new AcmeGatewayBlocks() );
}
```

5. Copy `src-ui/payment-method-example.js` to a new entry file, change the gateway name, and add the entry to the `build` and `start` scripts in `package.json`:

```json
"build": "wp-scripts build src-ui/index.tsx src-ui/payment-method-example.js --output-path=build"
```

The Blocks integration registers dependencies on `wc-blocks-registry`, `wc-settings`, `wp-element`, `wp-html-entities`, and `wp-i18n`, and passes the gateway title, description, and supported features to the client script.

### Step 7: Add gateway tests

Use `Tests\Support\GatewayTestCase` and follow `tests/Unit/Gateways/ExampleGatewayTest.php`. At minimum test:

1. The gateway class is returned by `Payments::register_gateways()`.
2. Form fields include required settings.
3. `is_available()` respects enabled state and credentials.
4. `process_payment()` in test mode completes the order with the fake transaction ID.
5. `process_payment()` handles API success, HTTP error, and `WP_Error`.
6. Refunds succeed/fail as expected.
7. Webhook signatures reject invalid payloads, accept valid payloads, validate amount/currency, and are idempotent.
8. Log context redacts API secrets/tokens.
9. The Blocks integration returns the expected payment method data.

Example commands:

```bash
WP_TESTS_ABSPATH=/path/to/your/wordpress-site composer test
pnpm test
WP_BASE_URL=http://localhost:8881 pnpm run test:e2e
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

**Public health check:**

```http
GET /wp-json/wc-plugin-boilerplate/v1/health
```

Response:

```json
{"status":"ok"}
```

**Admin status (requires the `manage_woocommerce` capability):**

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

Unauthenticated requests to `/status` receive HTTP `401`.

### WP-CLI

```bash
studio wp wc-plugin-boilerplate status
```

Output:

```text
WC Plugin Boilerplate 0.1.0
Modules: pricing, payments, inventory, admin, rest, cli
```

JSON output and optional module filtering:

```bash
studio wp wc-plugin-boilerplate status payments --format=json
```

```json
{"plugin":"wc-plugin-boilerplate","version":"0.1.0","modules":["payments"]}
```

### Uninstall behavior

`uninstall.php` removes only plugin lifecycle metadata:

- `wc_plugin_boilerplate_version`
- `wc_plugin_boilerplate_activated_at`
- the `wc_plugin_boilerplate_status` transient

WooCommerce gateway settings such as `woocommerce_wc_plugin_boilerplate_example_settings` are intentionally preserved so merchant configuration is not lost.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) and [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later
