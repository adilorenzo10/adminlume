#!/usr/bin/env bash
# Run the WordPress tests on a disposable site: a new database and WordPress in
# Docker, removed at the end. Usage: tests/run-wordpress.sh [wordpress-image]
set -euo pipefail

image=${1:-wordpress:php8.3-apache}
port=${ADMINLUME_TEST_PORT:-8099}
url="http://localhost:$port"
root=$(cd "$(dirname "$0")/.." && pwd)
name="adminlume-test-$$"
plugin=/var/www/html/wp-content/plugins/adminlume
slug=private-entrance

cleanup() {
  docker rm -f -v "$name-wp" "$name-db" >/dev/null 2>&1 || true
  docker network rm "$name" >/dev/null 2>&1 || true
}
trap cleanup EXIT

# Throwaway values: the database has no published port and is deleted at the end.
database=(-e WORDPRESS_DB_HOST="$name-db" -e WORDPRESS_DB_NAME=wordpress -e WORDPRESS_DB_USER=wordpress -e WORDPRESS_DB_PASSWORD=wordpress)

docker network create "$name" >/dev/null
docker run -d --name "$name-db" --network "$name" \
  -e MARIADB_DATABASE=wordpress -e MARIADB_USER=wordpress -e MARIADB_PASSWORD=wordpress -e MARIADB_RANDOM_ROOT_PASSWORD=1 \
  mariadb:11.4 >/dev/null
docker run -d --name "$name-wp" --network "$name" -p "127.0.0.1:$port:80" "${database[@]}" \
  -e WORDPRESS_CONFIG_EXTRA="define( 'WP_ENVIRONMENT_TYPE', 'local' );" \
  -v "$root:$plugin:ro" "$image" >/dev/null

wp() {
  docker run --rm --user 33:33 --network "$name" --volumes-from "$name-wp" "${database[@]}" -e HOME=/tmp \
    -e WORDPRESS_CONFIG_EXTRA="define( 'WP_ENVIRONMENT_TYPE', 'local' );" \
    wordpress:cli-php8.3 php -d memory_limit=512M /usr/local/bin/wp "$@"
}

echo "Waiting for the database and WordPress files…"
for attempt in $(seq 1 60); do
  if docker exec "$name-db" mariadb -h127.0.0.1 -uwordpress -pwordpress wordpress -e 'SELECT 1' >/dev/null 2>&1 &&
    docker exec "$name-wp" test -f /var/www/html/wp-config.php; then
    break
  fi
  if [ "$attempt" = 60 ]; then
    echo "The test site did not start." >&2
    docker logs "$name-wp" >&2
    exit 1
  fi
  sleep 2
done

wp core install --url="$url" --title='Adminlume tests' --admin_user=tests --admin_email=tests@example.com --skip-email >/dev/null
wp plugin activate adminlume
echo "WordPress $(wp core version), PHP $(docker exec "$name-wp" php -r 'echo PHP_VERSION;')"

# Reports what security plugins would see on init.
docker exec -i -u 33 "$name-wp" sh -c 'mkdir -p /var/www/html/wp-content/mu-plugins && cat > /var/www/html/wp-content/mu-plugins/report.php' <<'PHP'
<?php
add_action( 'init', static fn() => headers_sent() || header( 'X-Test-Is-Login: ' . (int) is_login() ) );
PHP

wp eval-file "$plugin/tests/integration.php"

for structure in '/%postname%/' ''; do
  echo "Login routes with permalinks: ${structure:-plain}"
  docker exec -u 33 "$name-wp" sh -c 'printf "%s\n" "RewriteEngine On" "RewriteBase /" "RewriteRule ^index\.php$ - [L]" "RewriteCond %{REQUEST_FILENAME} !-f" "RewriteCond %{REQUEST_FILENAME} !-d" "RewriteRule . /index.php [L]" > /var/www/html/.htaccess'
  wp option update permalink_structure "$structure" >/dev/null
  wp option update adminlume_site "{\"login_style\":true,\"login_slug\":\"$slug\"}" --format=json >/dev/null
  python3 "$root/tests/login_routes.py" "$url" "$slug"
done

# Deletion, on a single site and on a network. --skip-delete: the source checkout is mounted.
uninstall="$plugin/tests/uninstall-integration.php"
wp eval-file "$uninstall" seed
wp plugin uninstall adminlume --deactivate --skip-delete >/dev/null
wp eval-file "$uninstall" check

wp core multisite-convert >/dev/null
wp site create --slug=second --title=Second --email=tests@example.com >/dev/null
wp eval-file "$uninstall" seed
wp plugin uninstall adminlume --skip-delete >/dev/null
wp eval-file "$uninstall" check
