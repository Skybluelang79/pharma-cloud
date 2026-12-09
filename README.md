# Pharma Cloud

Pharmaceutical management platform with a Django REST Framework backend and a PHP web UI.

- **Frontend:** PHP 8.3+ (presentation layer, consumes the REST API)
- **Backend:** Python 3.12+, Django + Django REST Framework
- **Database:** PostgreSQL 16
- **Cache/queue/broker:** Redis 7
- **Object storage:** MinIO / S3-compatible storage
- **Background tasks:** Celery worker and beat

## Project structure

```text
pharma-cloud/
├── backend/                 # Django project, apps, requirements and tests
├── frontend/                # PHP web UI (config.php is checked in)
├── infrastructure/docker/   # Backend and frontend Dockerfiles
├── docker-compose.yml
└── README.md
```

`infrastructure/nginx/` and `infrastructure/postgres/` are empty placeholders. There is no checked-in Nginx configuration and no reverse proxy in Compose.

## Prerequisites

- Python 3.12+ and PHP 8.3+ with the cURL extension for local development
- PostgreSQL 16+ and Redis 7+ for local development, or Docker Engine with Compose v2.24+ (the Compose file uses the long `env_file` syntax with `required: false`)

## Backend setup (local)

```bash
cd backend
python -m venv .venv
# Windows: .venv\Scripts\activate
# Unix:    source .venv/bin/activate
pip install -r requirements/dev.txt
cp .env.example .env
```

Replace every placeholder secret in `backend/.env` before using it. `DJANGO_ENV` fails closed: if it is unset and `DJANGO_DEBUG` is not enabled, the app runs with production hardening, so `DJANGO_SECRET_KEY` must be a strong non-placeholder value and `DJANGO_ALLOWED_HOSTS` must list a real host. Set `DJANGO_ENV=development` (the template does) for local work. For a quick local database without PostgreSQL, set `DB_ENGINE=django.db.backends.sqlite3` in `.env`. Then:

```bash
python manage.py migrate
python manage.py createsuperuser
python manage.py runserver 8000
```

Host-side API base URL (development): `http://localhost:8000/api/`. This is plain HTTP; HTTPS requires a TLS-terminating reverse proxy, which is not included.

Password reset email uses the `EMAIL_*` settings in `.env`. With `DJANGO_DEBUG=True` the API returns the reset link directly and the UI shows a development link; with `DEBUG` off you must configure `EMAIL_HOST`, `EMAIL_HOST_USER`, `EMAIL_HOST_PASSWORD` and `FRONTEND_URL` or reset requests are accepted but no email is delivered (the failure is logged server-side).

Run the test suite from `backend/`:

```bash
python -m pytest -q
```

Migrations in this repository were generated with Django 6.1; requirements are tested locally with Django 6.1.3, DRF 3.18.3 and pytest 9.1.1.

## Frontend setup (local)

There is no `config.php.example`. Edit `frontend/config.php` or export `API_BASE_URL` before starting the built-in PHP server:

```bash
cd frontend
# Windows PowerShell: $env:API_BASE_URL = "http://localhost:8000/api"
# Unix: export API_BASE_URL=http://localhost:8000/api
php -S localhost:8080
```

Open `http://localhost:8080`. The public landing page is served at `/` (canvas particle network plus a Three.js hero); signed-in users continue to `/dashboard.php`.

## Docker (development)

The following secrets must come from the host shell or an exported environment; Compose intentionally has no default values for them:

```bash
# Windows PowerShell
$env:POSTGRES_PASSWORD = "replace-with-a-strong-password"
$env:MINIO_ROOT_USER = "replace-with-an-access-key"
$env:MINIO_ROOT_PASSWORD = "replace-with-a-strong-secret-key"

# Unix
export POSTGRES_PASSWORD="replace-with-a-strong-password"
export MINIO_ROOT_USER="replace-with-an-access-key"
export MINIO_ROOT_PASSWORD="replace-with-a-strong-secret-key"
```

Copy the optional backend environment template and replace its placeholder values:

```bash
cp backend/.env.example backend/.env
docker compose up --build
```

`backend/.env` is optional in practice (`required: false`), but the checked-in template is the easiest way to configure the Django app. Compose `environment` values take precedence over the file. The exposed host ports are `8000` (API), `8080` (PHP UI), and `127.0.0.1`-only `5432` (PostgreSQL), `6379` (Redis), `9000` (MinIO API) and `9001` (MinIO console). There is no host TLS listener.

Services are implemented, not merely planned:

- `backend` - Django development server with a `/api/health/` healthcheck
- `worker` - `celery -A config worker -l info`
- `beat` - `celery -A config beat -l info`
- `frontend` - PHP/Apache; `API_BASE_URL=http://backend:8000/api` uses container DNS and is distinct from the host URL `http://localhost:8000/api/`. Compose sets `API_ALLOW_INSECURE=true` because that internal hop has no TLS; never enable it for a public-facing frontend.
- `db`, `redis`, `minio` - data services, bound to the loopback interface on the host
- `minio-init` - one-shot `mc` job that waits for MinIO and creates `${S3_BUCKET_NAME:-pharmacloud-docs}`; rerun with `docker compose run --rm minio-init` after changing the bucket name

Backend, worker and beat share the same optional `env_file` and environment. Compose sets `USE_S3_STORAGE=${USE_S3_STORAGE:-False}` and `S3_ENDPOINT_URL=http://minio:9000`; set `USE_S3_STORAGE=True` and rerun `minio-init` when you want Django to use the bucket. Worker and beat wait for the backend healthcheck as well as PostgreSQL and Redis.

The default Dockerfile stage is the development server. A `production` stage installs `requirements/prod.txt` and runs gunicorn:

```bash
docker build -f infrastructure/docker/Dockerfile.backend --target production -t pharma-cloud-backend:prod backend
```

In `requirements/prod.txt`, `gunicorn` is used by that stage. `whitenoise`, `sentry-sdk` and `dj-database-url` are optional add-ons only; they are not wired into `config/settings.py` yet.

## Free deployment: Oracle Cloud Always Free

An Always Free Ampere A1 VM (2 OCPUs, 12 GB RAM) can run the full Compose stack, including PostgreSQL, Redis, MinIO, Celery and Caddy for automatic TLS. Create an Ubuntu ARM VM in your home region, open ports 80 and 443, and point a DNS name at the VM. Then run:

```bash
export DOMAIN=pharma.example.com
export POSTGRES_PASSWORD="$(openssl rand -hex 24)"
export MINIO_ROOT_USER=pharmacloud-minio
export MINIO_ROOT_PASSWORD="$(openssl rand -hex 24)"
export DJANGO_SECRET_KEY="$(openssl rand -hex 32)"
# Optional: configure SMTP so password-reset emails are delivered.
export EMAIL_HOST=smtp.example.com
export EMAIL_HOST_USER=your-smtp-user
export EMAIL_HOST_PASSWORD=your-smtp-password
export DEFAULT_FROM_EMAIL=no-reply@pharma.example.com
bash deploy/oracle-cloud/setup.sh
```

The script installs Docker if needed, clones or updates `main` in `/opt/pharma-cloud`, writes the ignored `.env` files, starts `docker-compose.yml` plus `deploy/oracle-cloud/docker-compose.prod.yml`, then runs migrations and `collectstatic`. `FRONTEND_URL` is written as `https://$DOMAIN` so reset links point at the public site, and the `EMAIL_*` block is only written when `EMAIL_HOST` is set. `SECURE_SSL_REDIRECT=False` is set because Caddy terminates TLS; secure cookies, HSTS and production validation remain enabled. Oracle may reclaim idle instances, and free Arm capacity is not guaranteed in every region.

## Free deployment: Render

`render.yaml` is a Render Blueprint that creates the API and PHP UI as free Docker web services, a free Key Value instance for Redis/Celery, and a free 1 GB PostgreSQL database. Connect the repository as a Blueprint in Render and supply the prompted values:

- `CORS_ALLOWED_ORIGINS`: `https://pharma-cloud-ui.onrender.com`
- `API_BASE_URL`: `https://pharma-cloud-api.onrender.com/api`
- `S3_ENDPOINT_URL`, `S3_ACCESS_KEY`, `S3_SECRET_KEY`, `S3_BUCKET_NAME`: an S3-compatible provider (for example Cloudflare R2 free tier)
- `S3_REGION_NAME`: `auto` for R2, or the provider region
- `DEFAULT_FROM_EMAIL`, `EMAIL_HOST`, `EMAIL_HOST_USER`, `EMAIL_HOST_PASSWORD`: an SMTP provider used to deliver password-reset mail (`EMAIL_PORT` and `EMAIL_USE_TLS` default to `587` and `True`, and `FRONTEND_URL` is derived from the UI service automatically)

Render free web services sleep after 15 minutes idle and wake in about a minute. Free Postgres expires after 30 days and free services have no persistent disk. Workers and cron jobs are paid, so the Blueprint omits the Celery worker and beat. After the first deploy, run `python manage.py migrate --noinput` from the Render Shell whenever migrations change. `SECURE_SSL_REDIRECT=False` is set because Render terminates TLS.

## Deployment: Hugging Face Spaces (Docker)

`deploy/huggingface/Dockerfile` builds an **all-in-one** Space container: nginx + PHP-FPM UI + gunicorn/Django API on public port `7860`, supervised by supervisord. The PHP UI calls the API through the container loopback at `http://127.0.0.1:8000/api`.

- Copy `deploy/huggingface/Dockerfile` to the Space repository root (build context = repo root); use Space metadata `sdk: docker`, `app_port: 7860`.
- Required: `DJANGO_ENV=production`, `DJANGO_SECRET_KEY`, `DJANGO_ALLOWED_HOSTS=<space>.hf.space,127.0.0.1,localhost`, `CORS_ALLOWED_ORIGINS=https://<space>.hf.space`, and **`SECURE_SSL_REDIRECT=False`** (Hugging Face terminates TLS and the loopback API call is HTTP).
- Quick demo: `DB_ENGINE=django.db.backends.sqlite3` (ephemeral). Persistent: `DATABASE_URL` to a managed PostgreSQL database.
- Optional AI: `AI_API_KEY` (or `HF_TOKEN`), `AI_API_BASE_URL`, `AI_MODEL`; see `backend/.env.example`.
- The Space disk is ephemeral: use S3 (`USE_S3_STORAGE=True`) for uploads and external Redis/Celery for background jobs.

`deploy/huggingface/README.md` covers the full variable list, optional superuser bootstrap and a local smoke test.

## API and authentication

Top-level routes from `backend/config/urls.py`:

- `GET /api/health/`
- `GET /api/schema/`, `GET /api/docs/`
- `/api/accounts/`, `/api/organizations/`, `/api/inventory/`, `/api/quality/`, `/api/regulatory/`, `/api/manufacturing/`, `/api/clinical/`, `/api/distribution/`, `/api/documents/`, `/api/crm/`, `/api/audit/`, `/api/notifications/`, `/api/support/`, `/api/ai/`
- `/admin/` (Django admin)

Account routes include `POST /api/accounts/register/`, `POST /api/accounts/password-reset/`, `POST /api/accounts/password-reset/confirm/`, `POST /api/accounts/token/`, `POST /api/accounts/token/refresh/`, `POST /api/accounts/token/verify/`, `POST /api/accounts/logout/`, `GET /api/accounts/me/`, `GET /api/accounts/roles/` and `/api/accounts/users/`.

The web UI exposes the reset flow at `/forgot_password.php` and `/reset_password.php`. Reset tokens expire after `PASSWORD_RESET_TIMEOUT` and are single-use; a successful reset also blacklists the user's outstanding refresh tokens (existing access tokens remain valid until they expire, up to 15 minutes).

Authentication is JWT-only (Bearer tokens). OAuth2/OIDC is not implemented. API traffic is HTTP in development; put a TLS-terminating reverse proxy in front of it for HTTPS.

## Core modules

1. **Pharmaceutical Inventory Management**: products, warehouses, batches, stock movements, barcode lookup, expiry and low-stock alerts.
2. **Quality Management System**: non-conformance, CAPA, deviations, change control, inspections and approvals.
3. **Regulatory Affairs**: registrations, submissions and licenses.
4. **Manufacturing**: orders, BOMs, batch records and equipment.
5. **Clinical Trials**: studies, sites, participants and adverse events.
6. **Distribution & Supply Chain**: suppliers, purchase orders, shipments, cold chain and recalls.
7. **Document Management**: records, versions, approvals and training.
8. **CRM & Sales**: accounts, HCPs, catalogs and analytics.

Cross-cutting: accounts/roles, organizations, audit, notifications, AI assistant and support chat.

## AI assistant and support chat

- `/ai/` is a standalone AI assistant; `/support/` is an AI-first support chat with human escalation.
- The assistant uses an OpenAI-compatible endpoint (`AI_API_BASE_URL`, `AI_MODEL`, and `AI_API_KEY` or `HF_TOKEN`). Without configuration it falls back to built-in guidance instead of failing.
- It performs read-only inventory lookups (for example low stock and batches expiring within 30 days) using the requesting user's module permissions; it cannot create or modify records.
- Users can choose **Talk to a human** to pause the assistant; staff can claim the conversation and reply. New messages arrive by REST polling through `/support/feed.php` (no WebSockets).

## Known limitations

- There is no tenant or organization-level data isolation yet; role permissions do not scope records to an organization.
- Schema and docs endpoints require authentication; verify the permission classes against your deployment before exposing them.
- Auth and registration endpoints have scoped rate limits; other endpoints do not.
- Production deployment still requires TLS, real secret management, hardened settings (`DJANGO_ENV=production`) and a validated change-control process.

## Security & compliance notes

This scaffold includes foundations for JWT auth, role-based permissions, inventory traceability and audit/document hooks. **Implementing these features does not by itself make the system validated or compliant.** Actual use in regulated environments requires documented procedures, risk assessment, validation evidence (e.g. GAMP 5) and regulatory review (e.g. 21 CFR Part 11, EU GMP Annex 11, ALCOA+, GDPR/NAFDAC where applicable). Use immutable audit trails, controlled e-signatures, versioned documents, MFA, encryption, backups/DR, segregation of duties and validated change management in production.
