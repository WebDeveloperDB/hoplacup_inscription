#!/bin/sh
set -eu

TEMPLATE=/docker-entrypoint-initdb.d/init.sql.tpl
TMP="$(mktemp /tmp/processed-init.XXXXXX.sql)"

cleanup() {
  [ -f "$TMP" ] && rm -f "$TMP"
}
trap cleanup EXIT

if [ -f "$TEMPLATE" ]; then
  export WORDPRESS_PORT="${WORDPRESS_PORT:-8080}"
  export HOST_IP="${HOST_IP:-localhost}"

  if command -v envsubst >/dev/null 2>&1; then
    envsubst '\$WORDPRESS_PORT \$HOST_IP' < "$TEMPLATE" > "$TMP"
  else
    sed -e "s/\$WORDPRESS_PORT/${WORDPRESS_PORT}/g" -e "s/\$HOST_IP/${HOST_IP}/g" < "$TEMPLATE" > "$TMP"
  fi

  echo "Importing processed SQL via mysql client..."
  if [ -n "${MYSQL_ROOT_PASSWORD:-}" ]; then
    MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -D "$MYSQL_DATABASE" < "$TMP"
  else
    mysql -uroot -D "$MYSQL_DATABASE" < "$TMP"
  fi
  echo "Import completed."
  rm -f "$TMP"
  trap - EXIT
fi
