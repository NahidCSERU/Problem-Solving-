#!/bin/sh
set -eu

if [ -z "${APP_KEY:-}" ]; then
    printf '%s\n' 'APP_KEY must be set in .env.docker before starting the application.' >&2
    exit 1
fi

for directory in \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs
do
    mkdir -p "$directory"
done

if [ ! -w storage ] || [ ! -w bootstrap/cache ]; then
    printf '%s\n' 'Laravel storage and bootstrap/cache must be writable by www-data.' >&2
    exit 1
fi

exec "$@"
