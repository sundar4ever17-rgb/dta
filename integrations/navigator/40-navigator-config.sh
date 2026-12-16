#!/bin/sh
set -eu
# This credential is intentionally public but must only authorize driver sign-in.
# Reject characters that could turn an environment value into JavaScript.
case "${NAVIGATOR_PLATFORM_TOKEN:-}" in
    flb_platform_*) ;;
    *) echo 'Set NAVIGATOR_PLATFORM_TOKEN to the existing instance platform token.' >&2; exit 1 ;;
esac
case "$NAVIGATOR_PLATFORM_TOKEN" in
    *[!A-Za-z0-9_]*) echo 'Invalid platform token format.' >&2; exit 1 ;;
esac
envsubst '${NAVIGATOR_PLATFORM_TOKEN}' < /opt/navigator/public-config.template.js > /usr/share/nginx/html/navigator-config.js
