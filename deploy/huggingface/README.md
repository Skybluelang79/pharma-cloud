---
title: Pharma Cloud
emoji: 💊
colorFrom: blue
colorTo: green
sdk: docker
app_port: 7860
---

# Hugging Face Spaces (Docker) deployment

`deploy/huggingface/Dockerfile` builds a **single all-in-one container** for a Hugging Face Docker Space:

- **nginx** on public port `7860`
- **PHP-FPM** serving the UI from `/var/www/html`
- **gunicorn + Django API** on `127.0.0.1:8000`
- **supervisord** keeps all three processes running

The PHP UI calls the API over the container loopback (`API_BASE_URL=http://127.0.0.1:8000/api`), so no second Space or external API host is required.

## Deploy

1. Create a Space with SDK **Docker**.
2. Put this project in the Space repository and copy `deploy/huggingface/Dockerfile` to the **repository root** as `Dockerfile` (the build context must be the repo root).
3. Add this frontmatter to the Space `README.md` (or use this file as the Space card):

```yaml
---
title: Pharma Cloud
emoji: 💊
colorFrom: blue
colorTo: green
sdk: docker
app_port: 7860
---
```

4. Add Space **Variables/Secrets** (see below) and start the Space.

## Required configuration

| Variable | Notes |
| --- | --- |
| `DJANGO_ENV` | `production` |
| `DJANGO_SECRET_KEY` | **Secret**, at least 32 random characters |
| `DJANGO_ALLOWED_HOSTS` | `<owner>-<space>.hf.space,127.0.0.1,localhost` — `127.0.0.1` is required for the PHP → Django loopback call |
| `SECURE_SSL_REDIRECT` | **`False`** — required; Hugging Face terminates TLS and the loopback API call is plain HTTP |
| `CORS_ALLOWED_ORIGINS` | `https://<owner>-<space>.hf.space` (this also sets `CSRF_TRUSTED_ORIGINS`) |
| `FRONTEND_URL` | `https://<owner>-<space>.hf.space` |

> If `SECURE_SSL_REDIRECT` is left at its production default (`True`), the PHP UI receives `301` redirects on `http://127.0.0.1:8000/api` and login/data pages fail.

## Database

The container runs `migrate` at startup (disable with `SKIP_MIGRATIONS=True`).

- **Quick demo / trial:** `DB_ENGINE=django.db.backends.sqlite3`. SQLite lives on the Space's ephemeral disk, so data resets when the Space restarts or is rebuilt.
- **Persistent:** set `DATABASE_URL=postgres://user:password@host:5432/dbname` to a managed PostgreSQL instance (Neon, Supabase, Render, etc.).

## AI support chat (optional)

The Support Chat is AI-first and escalates to a human agent. The AI uses **read-only** data lookups (for example low stock and expiring batches) and cannot modify records.

| Variable | Notes |
| --- | --- |
| `AI_API_KEY` | **Secret**; falls back to `HF_TOKEN` |
| `AI_API_BASE_URL` | OpenAI-compatible base URL, e.g. `https://api.openai.com/v1` or `https://router.huggingface.co/v1` |
| `AI_MODEL` | Model identifier accepted by that endpoint |
| `AI_TIMEOUT` | Optional, default `20` seconds |
| `AI_MAX_TOKENS` | Optional, default `600` |

If no key/endpoint is configured, the assistant answers with built-in fallback guidance instead of failing.

## Optional admin user

Set `DJANGO_SUPERUSER_USERNAME`, `DJANGO_SUPERUSER_PASSWORD` (**Secret**) and `DJANGO_SUPERUSER_EMAIL`. On first boot the container creates the account with `createsuperuser --noinput`; existing users are left unchanged.

## Static files, uploads, and background jobs

- Static files are collected into `/app/staticfiles` and served by nginx.
- Uploads use local `/app/media` by default. The Space disk is ephemeral; for persistence set `USE_S3_STORAGE=True` with `S3_ENDPOINT_URL`, `S3_ACCESS_KEY`, `S3_SECRET_KEY`, `S3_BUCKET_NAME` and `S3_REGION_NAME`.
- Celery workers/beat are **not** started by this container. Run them separately if you need background jobs, and provide external `REDIS_URL` / `CELERY_*` settings.

## Local build and smoke test

```bash
docker build -f deploy/huggingface/Dockerfile -t pharma-cloud-hf .
docker run --rm -p 7860:7860 \
  -e DJANGO_ENV=production \
  -e DJANGO_SECRET_KEY=replace-with-a-long-random-secret-value-123456 \
  -e DJANGO_ALLOWED_HOSTS=pharma-cloud.hf.space,127.0.0.1,localhost \
  -e SECURE_SSL_REDIRECT=False \
  -e DB_ENGINE=django.db.backends.sqlite3 \
  -e CORS_ALLOWED_ORIGINS=http://127.0.0.1:7860 \
  pharma-cloud-hf
```

Then open `http://127.0.0.1:7860/` and check `http://127.0.0.1:7860/api/health/`.

## Limitations

- The Space filesystem is ephemeral; never rely on local SQLite or local media in production.
- One container runs the full web stack; it does not scale horizontally or run background workers.
- Production hardening still requires TLS (provided by Hugging Face), strong secrets, external backups and a validated change-control process.
