#!/usr/bin/env sh

# The entrypoint of the messenger server: it runs the Messenger worker, which consumes the domain
# events from the Doctrine transport and runs their subscribers.

# A new clone has no packages before "make install".
until [ -f vendor/autoload_runtime.php ]; do sleep 2; done

# The worker is the main process of the container, so it gets the stop signal.
exec php bin/console messenger:consume async -vv
