#!/usr/bin/env bash

# The entrypoint of the admin server: it starts the compilers of the admin context, and then the
# web server. Only this context has .phem files and Tailwind CSS.

# Runs a compiler, and starts it again when it stops. A new clone has no packages before
# "make install".
compile() {
    until [ -f vendor/autoload_runtime.php ]; do sleep 2; done
    while true; do "$@"; sleep 2; done
}

# Compiles the .phem files to var/phem, and compiles them again when you save them. It also serves
# the hot reload stream on port 35729: the proxy gives it to the browser at
# https://hot.store.localhost. A change of the assets of the admin, of the CSS of Tailwind or of a
# PHP class of src/ also updates the open pages.
compile vendor/bin/phemc watch context/admin/src \
    --hot 0.0.0.0:35729 --hot-url https://hot.store.localhost \
    --assets context/admin/assets --assets var/tailwind --code src &

# Builds the CSS with Tailwind, and builds it again when a source changes.
compile php bin/console tailwind:build --watch &

# The web server is the main process of the container, with the default command of the image.
exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
