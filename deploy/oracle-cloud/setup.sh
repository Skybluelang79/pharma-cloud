#!/usr/bin/env bash
set -euo pipefail

: "${DOMAIN:?set DOMAIN}"
: "${POSTGRES_PASSWORD:?set POSTGRES_PASSWORD}"
: "${MINIO_ROOT_USER:?set MINIO_ROOT_USER}"
: "${MINIO_ROOT_PASSWORD:?set MINIO_ROOT_PASSWORD}"
: "${DJANGO_SECRET_KEY:?set DJANGO_SECRET_KEY}"

APP_DIR="${APP_DIR:-/opt/pharma-cloud}"
REPO_URL="${REPO_URL:-https://github.com/Skybluelang79/pharma-cloud.git}"

if ! command -v docker >/dev/null 2>&1; then
  curl -fsSL https://get.docker.com | sh
fi

mkdir -p "$APP_DIR"
if [ ! -d "$APP_DIR/.git" ]; then
  git clone "$REPO_URL" "$APP_DIR"
else
  git -C "$APP_DIR" fetch origin
  git -C "$APP_DIR" reset --hard origin/main
fi

cat > "$APP_DIR/.env" <<EOF
DOMAIN=$DOMAIN
POSTGRES_DB=pharmacloud
POSTGRES_USER=pharmacloud
POSTGRES_PASSWORD=$POSTGRES_PASSWORD
MINIO_ROOT_USER=$MINIO_ROOT_USER
MINIO_ROOT_PASSWORD=$MINIO_ROOT_PASSWORD
S3_BUCKET_NAME=pharmacloud-docs
EOF

cat > "$APP_DIR/backend/.env" <<EOF
DJANGO_ENV=production
DJANGO_SECRET_KEY=$DJANGO_SECRET_KEY
DJANGO_DEBUG=False
DJANGO_ALLOWED_HOSTS=$DOMAIN
CORS_ALLOWED_ORIGINS=https://$DOMAIN
FRONTEND_URL=https://$DOMAIN
ALLOW_PUBLIC_REGISTRATION=False
SECURE_SSL_REDIRECT=False
USE_S3_STORAGE=True
S3_ENDPOINT_URL=http://minio:9000
S3_ACCESS_KEY=$MINIO_ROOT_USER
S3_SECRET_KEY=$MINIO_ROOT_PASSWORD
S3_BUCKET_NAME=pharmacloud-docs
S3_USE_SSL=False
EOF

if [ -n "${EMAIL_HOST:-}" ]; then
  cat >> "$APP_DIR/backend/.env" <<EOF
DEFAULT_FROM_EMAIL=${DEFAULT_FROM_EMAIL:-no-reply@$DOMAIN}
EMAIL_HOST=$EMAIL_HOST
EMAIL_PORT=${EMAIL_PORT:-587}
EMAIL_HOST_USER=${EMAIL_HOST_USER:-}
EMAIL_HOST_PASSWORD=${EMAIL_HOST_PASSWORD:-}
EMAIL_USE_TLS=${EMAIL_USE_TLS:-True}
EMAIL_USE_SSL=${EMAIL_USE_SSL:-False}
EOF
fi

cd "$APP_DIR"
docker compose -f docker-compose.yml -f deploy/oracle-cloud/docker-compose.prod.yml up -d --build
docker compose exec -T backend python manage.py migrate --noinput
docker compose exec -T backend python manage.py collectstatic --noinput
