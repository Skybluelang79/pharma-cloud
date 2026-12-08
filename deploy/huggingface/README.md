# Hugging Face Spaces (Docker) deployment

This project is a multi-service stack (Django API, PHP UI, PostgreSQL, Redis, MinIO, Celery). A Hugging Face Docker Space runs **one container on one public port** (default `7860`), so the full Compose stack cannot run unchanged on a single Space.

## Recommended web setup

- **Deploy the Django API as a Docker Space** using `deploy/huggingface/Dockerfile`.
- **Host stateful services externally**: managed PostgreSQL (Neon/Supabase/Render), Redis (Upstash/Redis provider) if needed, and S3-compatible storage (Cloudflare R2/S3/MinIO host) for uploads.
- **Host the PHP UI separately** (Render/Oracle/any PHP host) and point it at the Space API: `API_BASE_URL=https://<your-space>.hf.space/api`.
- **Celery worker/beat** are not run by this Space container; background jobs need a separate worker service.

## Space configuration

1. Create a Space with SDK **Docker**.
2. Use this repo and set Dockerfile path to `deploy/huggingface/Dockerfile` (or copy it to the Space repo root as `Dockerfile`).
3. Put this frontmatter in the Space repo `README.md`:

```yaml
---
title: Pharma Cloud API
emoji: 💊
colorFrom: blue
colorTo: green
sdk: docker
app_port: 7860
---
```

4. Add Space Variables/Secrets:
   - `DJANGO_ENV=production`
   - `DJANGO_SECRET_KEY` (secret, strong random value)
   - `DJANGO_DEBUG=False`
   - `DJANGO_ALLOWED_HOSTS=<your-space>.hf.space`
   - `CORS_ALLOWED_ORIGINS=https://<your-frontend-domain>`
   - `CSRF_TRUSTED_ORIGINS=https://<your-frontend-domain>` (if needed)
   - `FRONTEND_URL=https://<your-frontend-domain>`
   - `DATABASE_URL` (secret, external Postgres URL)
   - `USE_S3_STORAGE=True` and `S3_ENDPOINT_URL`/`S3_ACCESS_KEY`/`S3_SECRET_KEY`/`S3_BUCKET_NAME`/`S3_REGION_NAME` for uploads
   - `REDIS_URL`, `CELERY_BROKER_URL`, `CELERY_RESULT_BACKEND`, `USE_REDIS_CACHE=True` only when using external Redis

## Notes / limitations

- The container listens on `0.0.0.0:7860` and runs as non-root UID `1000` (HF Spaces requirement).
- Space filesystem is ephemeral: do **not** rely on local SQLite/media; use external DB/S3.
- Run migrations against the external DB before/with deploy (`python manage.py migrate`).
- For any future Hugging Face model/inference API usage, store `HF_TOKEN` as a Space Secret and call providers from the backend (never expose tokens in browser code).
