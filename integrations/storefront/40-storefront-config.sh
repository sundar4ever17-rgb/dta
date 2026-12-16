#!/bin/sh
set -eu
case "${STOREFRONT_APP_KEY:-}" in
    store_*) ;;
    *) echo 'Set STOREFRONT_APP_KEY to the existing store key.' >&2; exit 1 ;;
esac
case "$STOREFRONT_APP_KEY" in
    *[!A-Za-z0-9_-]*) echo 'Invalid store key format.' >&2; exit 1 ;;
esac
export STOREFRONT_APP_CHECKOUT="${STOREFRONT_APP_CHECKOUT:-stripe}"
export STOREFRONT_APP_PICKUP="${STOREFRONT_APP_PICKUP:-false}"
case "$STOREFRONT_APP_CHECKOUT" in cash|stripe|qpay) ;; *) exit 1 ;; esac
case "$STOREFRONT_APP_PICKUP" in true|false) ;; *) exit 1 ;; esac
envsubst '${STOREFRONT_APP_KEY} ${STOREFRONT_APP_CHECKOUT} ${STOREFRONT_APP_PICKUP}' < /opt/storefront/public-config.template.js > /usr/share/nginx/html/storefront-config.js
