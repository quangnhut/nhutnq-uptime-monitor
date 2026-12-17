#!/bin/sh
set -e

# Cache configuration, routes and views. This needs the environment variables of the
# server, so it runs when the container starts and not while the image is built.
php artisan optimize --quiet

exec "$@"
