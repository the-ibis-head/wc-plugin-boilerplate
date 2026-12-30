#!/usr/bin/env bash
#
# Installs the WordPress PHPUnit test library matching the WP version.
# Usage: bin/install-wp-tests.sh [wp-version]
#        WP_TESTS_DIR=/path bin/install-wp-tests.sh 7.2.0

set -euo pipefail

WP_VERSION="${1:-7.2.0}"
DEFAULT_TMP="$(printf '%s' "${TMPDIR:-/tmp}" | sed 's:/*$::')"
WP_TESTS_DIR="${WP_TESTS_DIR:-${DEFAULT_TMP}/wordpress-tests-lib}"
TMP_DIR="$(mktemp -d)"
TARBALL="${TMP_DIR}/wordpress-develop.tar.gz"

cleanup() {
	rm -rf "${TMP_DIR}"
}
trap cleanup EXIT

echo "Installing WordPress ${WP_VERSION} PHPUnit test library into ${WP_TESTS_DIR}..."

curl -fsSL "https://github.com/WordPress/wordpress-develop/archive/refs/tags/${WP_VERSION}.tar.gz" -o "${TARBALL}"
tar -xzf "${TARBALL}" -C "${TMP_DIR}"

SRC="${TMP_DIR}/wordpress-develop-${WP_VERSION}/tests/phpunit"

rm -rf "${WP_TESTS_DIR}"
mkdir -p "${WP_TESTS_DIR}"
cp -R "${SRC}/includes" "${WP_TESTS_DIR}/includes"
cp -R "${SRC}/data" "${WP_TESTS_DIR}/data"

echo "Done. Test library available at ${WP_TESTS_DIR}"
