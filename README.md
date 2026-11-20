# Pharma Cloud

Veeva-inspired pharmaceutical management platform scaffold.

- **Frontend:** PHP 8.3+ (presentation layer)
- **Backend:** Python Django + Django REST Framework (business logic & APIs)
- **Database:** PostgreSQL
- **Cache/Queue:** Redis
- **Storage:** MinIO / S3-compatible object storage
- **Tasks:** Celery

## Project structure

```text
pharma-cloud/
├── frontend/           # PHP web interface (consumes Django REST API)
├── backend/            # Django + DRF backend
├── infrastructure/     # Docker/Nginx/Postgres config
├── docker-compose.yml
└── README.md
```

## Prerequisites

- Python 3.12+
- PHP 8.3+ with cURL extension
- PostgreSQL 16+
- Redis 7+ (for cache/Celery)
- Docker & Docker Compose (recommended)

## Backend setup (local)

```bash
cd backend
python -m venv .venv
# Windows: .venv\Scripts\activate
# Unix:    source .venv/bin/activate
pip install -r requirements/dev.txt
cp .env.example .env
python manage.py migrate
python manage.py createsuperuser
python manage.py runserver 8000
```

API base URL (dev): `http://localhost:8000/api/`

## Frontend setup (local)

```bash
cd frontend
cp config.php.example config.php  # if provided, or edit config.php
php -S localhost:8080
```

Open `http://localhost:8080`. The frontend expects the Django API at the URL configured in `frontend/config.php`.

## Docker (development)

```bash
docker compose up --build
```

Services (planned): `backend`, `frontend` (php/apache or nginx+php-fpm), `db` (Postgres), `redis`, `minio`.

## Technology stack (requested)

- **Frontend:** PHP 8.3+, HTML5, CSS3, JavaScript, Bootstrap 5 (presentation layer; consumes Django REST API)
- **Backend:** Python Django + Django REST Framework (business logic, permissions, validation, workflows, APIs)
- **Database:** PostgreSQL (primary)
- **Caching/queues:** Redis
- **File storage:** MinIO/S3-compatible object storage (documents & records)
- **Background tasks:** Celery
- **API:** HTTPS, JSON, JWT (`/api/accounts/token/`, `/api/accounts/token/refresh/`), OAuth2/OIDC-ready

> **Architecture note:** Laravel and Django are both backend frameworks. Since Python is the backend, Django owns core business logic/APIs and PHP acts as the web UI layer via secure API requests.

## Core modules

1. **Pharmaceutical Inventory Management** (implemented scaffold/API + PHP UI): medicine/drug catalog, batch & lot tracking, expiry monitoring, warehouse/stock management, barcode/QR lookup (camera/manual), stock transfers & adjustments, low-stock notifications, FEFO picking order.
2. **Quality Management System (QMS)**: QA workflows, non-conformance, CAPA, deviations, change control, supplier quality, inspections, document approvals.
3. **Regulatory Affairs**: product registration, submissions, license/renewal tracking, regulatory repository, reminders.
4. **Manufacturing**: planning, orders, BOM, batch manufacturing records, materials/equipment tracking, quality checks.
5. **Clinical Trial Management**: studies, sites, investigators, participants, documents, milestones, monitoring, adverse event workflows.
6. **Distribution & Supply Chain**: suppliers, purchase orders, distributors, shipments, cold chain, delivery, recalls.
7. **Document Management (DMS)**: SOPs, version control, approvals, e-signatures, access restrictions, training/expiry, history.
8. **CRM & Sales**: accounts, HCPs, reps, relationships, catalogs, analytics, support, reporting.

Cross-cutting: accounts, organizations, audit, notifications.

## Key API endpoints (current)

- `GET /api/health/`, `GET /api/schema/`, `GET /api/docs/`
- Auth: `POST /api/accounts/token/`, `POST /api/accounts/token/refresh/`, `GET /api/accounts/me/`
- Inventory: `/api/inventory/products/` (+ `low-stock/`, `alerts/`, `by-barcode/?barcode=`), `/api/inventory/warehouses/`, `/api/inventory/batches/` (+ `expiring/?days=30`, `fefo/`), `/api/inventory/movements/`
- Organizations: `/api/organizations/records/`

## Security & compliance notes

This scaffold includes foundations for JWT auth, RBAC-ready permissions, inventory traceability, and infrastructure hooks (audit/document modules, Redis/Celery/S3 config). **Implementing these features does not by itself make the system validated or compliant.** Actual use in regulated environments requires documented procedures, risk assessment, validation evidence (e.g. GAMP 5), and regulatory review (e.g. 21 CFR Part 11, EU GMP Annex 11, ALCOA+, GDPR/NAFDAC where applicable). Use immutable audit trails, controlled e-signatures, versioned documents, MFA, encryption, backups/DR, segregation of duties, and validated change management in production.
