#!/usr/bin/env bash
#
# Assembles a disposable WordPress install that mirrors the WordPress Studio
# setup (SQLite Database Integration + WooCommerce) for CI and local test runs.
#
# Usage: bin/setup-wp-test-env.sh <wordpress-directory>
# Env:
#   WP_VERSION             WordPress version to download (default: 7.2)
#   WOOCOMMERCE_VERSION    WooCommerce version or "latest-stable" (default: latest-stable)
#   SQLITE_VERSION         SQLite Database Integration version or "latest-stable" (default: latest-stable)

set -euo pipefail

if [ -z "${1:-}" ]; then
	echo "Usage: $0 <wordpress-directory>" >&2
	exit 1
fi

WP_DIR="$1"
WP_VERSION="${WP_VERSION:-7.2}"
WOOCOMMERCE_VERSION="${WOOCOMMERCE_VERSION:-latest-stable}"
SQLITE_VERSION="${SQLITE_VERSION:-latest-stable}"

TMP_DIR="$(mktemp -d)"

cleanup() {
	rm -rf "${TMP_DIR}"
}
trap cleanup EXIT

mkdir -p "${WP_DIR}"

echo "Downloading WordPress ${WP_VERSION}..."
curl -fsSL "https://wordpress.org/wordpress-${WP_VERSION}.tar.gz" -o "${TMP_DIR}/wordpress.tar.gz"
tar -xzf "${TMP_DIR}/wordpress.tar.gz" -C "${TMP_DIR}"
cp -a "${TMP_DIR}/wordpress/." "${WP_DIR}/"

echo "Downloading WooCommerce (${WOOCOMMERCE_VERSION})..."
if [ "latest-stable" = "${WOOCOMMERCE_VERSION}" ]; then
	WOOCOMMERCE_URL="https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip"
else
	WOOCOMMERCE_URL="https://downloads.wordpress.org/plugin/woocommerce.${WOOCOMMERCE_VERSION}.zip"
fi
curl -fsSL "${WOOCOMMERCE_URL}" -o "${TMP_DIR}/woocommerce.zip"
unzip -q -o "${TMP_DIR}/woocommerce.zip" -d "${WP_DIR}/wp-content/plugins"

echo "Downloading SQLite Database Integration (${SQLITE_VERSION})..."
if [ "latest-stable" = "${SQLITE_VERSION}" ]; then
	SQLITE_URL="https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip"
else
	SQLITE_URL="https://downloads.wordpress.org/plugin/sqlite-database-integration.${SQLITE_VERSION}.zip"
fi
curl -fsSL "${SQLITE_URL}" -o "${TMP_DIR}/sqlite-database-integration.zip"
unzip -q -o "${TMP_DIR}/sqlite-database-integration.zip" -d "${WP_DIR}/wp-content/plugins"

mkdir -p "${WP_DIR}/wp-content/mu-plugins" "${WP_DIR}/wp-content/database"
cp "${WP_DIR}/wp-content/plugins/sqlite-database-integration/db.copy" "${WP_DIR}/wp-content/db.php"

echo "WordPress test environment ready at ${WP_DIR}"
