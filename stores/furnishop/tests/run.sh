#!/usr/bin/env bash
# Run Furnishop's feature tests inside an app that has the starter installed:
#   stores/furnishop/tests/run.sh /path/to/app [phpunit options]
# It copies FurnishopStorefrontTest.php into the app's tests/Feature and runs it with
# FURNISHOP_STOREFRONT=true on the app's test database (RefreshDatabase).
set -euo pipefail
app="${1:?Usage: $0 /path/to/app [phpunit options]}"
shift
cp "$(dirname "${BASH_SOURCE[0]}")/FurnishopStorefrontTest.php" "$app/tests/Feature/FurnishopStorefrontTest.php"
cd "$app"
FURNISHOP_STOREFRONT=true php artisan test tests/Feature/FurnishopStorefrontTest.php "$@"
