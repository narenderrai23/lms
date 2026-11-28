#!/bin/sh
set -e

# storage/ is a mount in production (docker-compose.prod.yml) and starts out
# empty on the first deploy: make the folders Laravel needs.
#
# No chown/chmod here: every container runs as www-data, so what one writes
# the others can write too. Ownership of the mounts is fixed by lms-init.
mkdir -p /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/logs \
         /var/www/html/storage/app/public \
         /var/www/html/bootstrap/cache

exec "$@"
