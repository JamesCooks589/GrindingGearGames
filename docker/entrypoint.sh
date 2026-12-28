#!/bin/sh
# Bring the database up to date before serving any requests.
set -e
php vendor/bin/doctrine-module migrations:migrate --no-interaction --allow-no-migration
php vendor/bin/laminas app:seed-jobs
exec "$@"
