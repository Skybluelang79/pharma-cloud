#!/bin/sh
set -eu

cd /app

python manage.py collectstatic --noinput

if [ "${SKIP_MIGRATIONS:-False}" != "True" ]; then
    python manage.py migrate --noinput
fi

exec "$@"
