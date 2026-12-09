import os
import sys
from datetime import timedelta
from pathlib import Path

from django.core.exceptions import ImproperlyConfigured

BASE_DIR = Path(__file__).resolve().parent.parent

try:
    from dotenv import load_dotenv
    load_dotenv(BASE_DIR / ".env", override=False)
except Exception:
    pass


def env(name, default=None):
    return os.environ.get(name, default)


def env_bool(name, default=False):
    val = os.environ.get(name)
    if val is None:
        return default
    return val.lower() in ("1", "true", "yes", "on")


def env_list(name, default=""):
    raw = os.environ.get(name, default)
    return [item.strip() for item in raw.split(",") if item.strip()]


# Fail closed: unless a deployment explicitly opts into development (or is
# clearly local because DEBUG is on / it is the test suite), assume production
# so the hardening checks below always run. This prevents a forgotten
# DJANGO_ENV from silently serving with an insecure secret and open registration.
_DJANGO_ENV_RAW = (env("DJANGO_ENV") or "").strip()
_RUNNING_TESTS = "pytest" in sys.modules
if _DJANGO_ENV_RAW:
    DJANGO_ENV = _DJANGO_ENV_RAW
elif _RUNNING_TESTS or env_bool("DJANGO_DEBUG", False):
    DJANGO_ENV = "development"
else:
    DJANGO_ENV = "production"
IS_PRODUCTION = DJANGO_ENV.lower() == "production"

SECRET_KEY = env("DJANGO_SECRET_KEY", "insecure-dev-key-change-me")
DEBUG = env_bool("DJANGO_DEBUG", False)
ALLOWED_HOSTS = env_list("DJANGO_ALLOWED_HOSTS", "localhost,127.0.0.1")
TRUSTED_PROXY_IPS = env_list("TRUSTED_PROXY_IPS", "")


def _is_placeholder_secret(value):
    lowered = value.lower()
    return any(
        marker in lowered
        for marker in (
            "change-me",
            "changeme",
            "change_me",
            "insecure",
            "placeholder",
            "your-secret-key",
            "dev-key",
        )
    )


if IS_PRODUCTION:
    if not SECRET_KEY or len(SECRET_KEY) < 32 or _is_placeholder_secret(SECRET_KEY):
        raise ImproperlyConfigured(
            "DJANGO_SECRET_KEY must be a non-placeholder value of at least 32 characters in production."
        )
    local_hosts = {"localhost", "127.0.0.1", "::1", "testserver"}
    if (
        not ALLOWED_HOSTS
        or any(host == "*" or host.startswith(".") for host in ALLOWED_HOSTS)
        or all(host.lower() in local_hosts for host in ALLOWED_HOSTS)
    ):
        raise ImproperlyConfigured(
            "DJANGO_ALLOWED_HOSTS must contain a real host and no wildcards in production."
        )
    DEBUG = False

SECURE_SSL_REDIRECT = IS_PRODUCTION and env_bool("SECURE_SSL_REDIRECT", True)
SECURE_HSTS_SECONDS = 31536000 if IS_PRODUCTION else 0
SECURE_HSTS_INCLUDE_SUBDOMAINS = IS_PRODUCTION
SECURE_HSTS_PRELOAD = IS_PRODUCTION
SESSION_COOKIE_SECURE = IS_PRODUCTION
CSRF_COOKIE_SECURE = IS_PRODUCTION
SECURE_CONTENT_TYPE_NOSNIFF = IS_PRODUCTION
SECURE_PROXY_SSL_HEADER = (
    ("HTTP_X_FORWARDED_PROTO", "https") if IS_PRODUCTION else None
)
AUDIT_FAIL_CLOSED = True if IS_PRODUCTION else env_bool("AUDIT_FAIL_CLOSED", False)
ALLOW_PUBLIC_REGISTRATION = env_bool("ALLOW_PUBLIC_REGISTRATION", not IS_PRODUCTION)

INSTALLED_APPS = [
    "django.contrib.admin",
    "django.contrib.auth",
    "django.contrib.contenttypes",
    "django.contrib.sessions",
    "django.contrib.messages",
    "django.contrib.staticfiles",
    # Third-party
    "rest_framework",
    "rest_framework_simplejwt",
    "rest_framework_simplejwt.token_blacklist",
    "corsheaders",
    "drf_spectacular",
    # Local apps
    "apps.accounts",
    "apps.organizations",
    "apps.inventory",
    "apps.quality",
    "apps.regulatory",
    "apps.manufacturing",
    "apps.clinical",
    "apps.distribution",
    "apps.documents",
    "apps.crm",
    "apps.audit",
    "apps.notifications",
    "apps.support",
    "apps.ai",
]

MIDDLEWARE = [
    "django.middleware.security.SecurityMiddleware",
    "corsheaders.middleware.CorsMiddleware",
    "django.contrib.sessions.middleware.SessionMiddleware",
    "django.middleware.common.CommonMiddleware",
    "django.middleware.csrf.CsrfViewMiddleware",
    "django.contrib.auth.middleware.AuthenticationMiddleware",
    "apps.audit.middleware.AuditMiddleware",
    "django.contrib.messages.middleware.MessageMiddleware",
    "django.middleware.clickjacking.XFrameOptionsMiddleware",
]

ROOT_URLCONF = "config.urls"

TEMPLATES = [
    {
        "BACKEND": "django.template.backends.django.DjangoTemplates",
        "DIRS": [],
        "APP_DIRS": True,
        "OPTIONS": {
            "context_processors": [
                "django.template.context_processors.request",
                "django.contrib.auth.context_processors.auth",
                "django.contrib.messages.context_processors.messages",
            ],
        },
    },
]

WSGI_APPLICATION = "config.wsgi.application"
ASGI_APPLICATION = "config.asgi.application"

DB_ENGINE = env("DB_ENGINE", "django.db.backends.postgresql")
if env("DATABASE_URL"):
    # Minimal DATABASE_URL parsing without extra deps; prefer dj-database-url in production.
    # Format: postgres://user:pass@host:port/dbname
    from urllib.parse import urlparse

    url = urlparse(env("DATABASE_URL"))
    DATABASES = {
        "default": {
            "ENGINE": "django.db.backends.postgresql",
            "NAME": url.path.lstrip("/"),
            "USER": url.username,
            "PASSWORD": url.password,
            "HOST": url.hostname,
            "PORT": url.port or "5432",
        }
    }
elif DB_ENGINE.endswith("sqlite3"):
    db_name = env("DB_NAME", "db.sqlite3")
    DATABASES = {
        "default": {
            "ENGINE": DB_ENGINE,
            "NAME": db_name if os.path.isabs(db_name) else str(BASE_DIR / db_name),
        }
    }
else:
    DATABASES = {
        "default": {
            "ENGINE": DB_ENGINE,
            "NAME": env("DB_NAME", "pharmacloud"),
            "USER": env("DB_USER", "pharmacloud"),
            "PASSWORD": env("DB_PASSWORD", ""),
            "HOST": env("DB_HOST", "localhost"),
            "PORT": env("DB_PORT", "5432"),
        }
    }

AUTH_PASSWORD_VALIDATORS = [
    {"NAME": "django.contrib.auth.password_validation.UserAttributeSimilarityValidator"},
    {"NAME": "django.contrib.auth.password_validation.MinimumLengthValidator"},
    {"NAME": "django.contrib.auth.password_validation.CommonPasswordValidator"},
    {"NAME": "django.contrib.auth.password_validation.NumericPasswordValidator"},
]

LANGUAGE_CODE = "en-us"
TIME_ZONE = "UTC"
USE_I18N = True
USE_TZ = True

STATIC_URL = "static/"
STATIC_ROOT = BASE_DIR / "staticfiles"
MEDIA_URL = "media/"
MEDIA_ROOT = BASE_DIR / "media"
FILE_UPLOAD_MAX_MEMORY_SIZE = 20 * 1024 * 1024
DATA_UPLOAD_MAX_MEMORY_SIZE = 20 * 1024 * 1024

DEFAULT_AUTO_FIELD = "django.db.models.BigAutoField"

REST_FRAMEWORK = {
    "DEFAULT_AUTHENTICATION_CLASSES": [
        "rest_framework_simplejwt.authentication.JWTAuthentication",
        "rest_framework.authentication.SessionAuthentication",
    ],
    "DEFAULT_PERMISSION_CLASSES": [
        "rest_framework.permissions.IsAuthenticated",
    ],
    "DEFAULT_SCHEMA_CLASS": "drf_spectacular.openapi.AutoSchema",
    "DEFAULT_THROTTLE_CLASSES": ["apps.accounts.throttles.ScopedRateThrottle"],
    "DEFAULT_THROTTLE_RATES": {
        "auth": "10/min",
        "register": "5/hour",
        "password_reset": "3/hour",
    },
}

SIMPLE_JWT = {
    "AUTH_HEADER_TYPES": ("Bearer",),
    "ROTATE_REFRESH_TOKENS": True,
    "BLACKLIST_AFTER_ROTATION": True,
    "ACCESS_TOKEN_LIFETIME": timedelta(minutes=15),
    "REFRESH_TOKEN_LIFETIME": timedelta(days=7),
}

SPECTACULAR_SETTINGS = {
    "TITLE": "Pharma Cloud API",
    "DESCRIPTION": "Pharmaceutical management platform API (inventory, quality, regulatory, manufacturing, clinical, distribution, documents, CRM).",
    "VERSION": "0.1.0",
    "SERVE_PERMISSIONS": ["rest_framework.permissions.IsAuthenticated"],
}

CORS_ALLOWED_ORIGINS = env_list(
    "CORS_ALLOWED_ORIGINS", "http://localhost:8080,http://127.0.0.1:8080"
)
CSRF_TRUSTED_ORIGINS = CORS_ALLOWED_ORIGINS
FRONTEND_URL = env("FRONTEND_URL", "http://localhost:8080")
DEFAULT_FROM_EMAIL = env("DEFAULT_FROM_EMAIL", "no-reply@pharmacloud.local")
EMAIL_HOST = env("EMAIL_HOST", "localhost")
EMAIL_PORT = int(env("EMAIL_PORT", "25"))
EMAIL_HOST_USER = env("EMAIL_HOST_USER", "")
EMAIL_HOST_PASSWORD = env("EMAIL_HOST_PASSWORD", "")
EMAIL_USE_TLS = env_bool("EMAIL_USE_TLS", False)
EMAIL_USE_SSL = env_bool("EMAIL_USE_SSL", False)

# Cache / Redis
REDIS_URL = env("REDIS_URL", "redis://localhost:6379/0")
CACHES = {
    "default": {
        "BACKEND": "django.core.cache.backends.redis.RedisCache",
        "LOCATION": REDIS_URL,
    }
} if env("USE_REDIS_CACHE", "False").lower() in ("1", "true", "yes", "on") else {
    "default": {"BACKEND": "django.core.cache.backends.locmem.LocMemCache"}
}

# Celery
CELERY_BROKER_URL = env("CELERY_BROKER_URL", REDIS_URL)
CELERY_RESULT_BACKEND = env("CELERY_RESULT_BACKEND", REDIS_URL)
CELERY_ACCEPT_CONTENT = ["json"]
CELERY_TASK_SERIALIZER = "json"
CELERY_RESULT_SERIALIZER = "json"
CELERY_TIMEZONE = TIME_ZONE

# AI assistant (OpenAI-compatible API; works with OpenAI/HF router-compatible endpoints)
AI_API_KEY = env("AI_API_KEY", env("HF_TOKEN", ""))
AI_API_BASE_URL = env("AI_API_BASE_URL", "https://api.openai.com/v1")
AI_MODEL = env("AI_MODEL", "gpt-4o-mini")
AI_TIMEOUT = int(env("AI_TIMEOUT", "20") or "20")
AI_MAX_TOKENS = int(env("AI_MAX_TOKENS", "600") or "600")

# File/object storage (MinIO/S3)
USE_S3_STORAGE = env_bool("USE_S3_STORAGE", False)
if USE_S3_STORAGE:
    STORAGES = {
        "default": {"BACKEND": "storages.backends.s3boto3.S3Boto3Storage"},
        "staticfiles": {"BACKEND": "django.contrib.staticfiles.storage.StaticFilesStorage"},
    }
    AWS_ACCESS_KEY_ID = env("S3_ACCESS_KEY", "")
    AWS_SECRET_ACCESS_KEY = env("S3_SECRET_KEY", "")
    AWS_STORAGE_BUCKET_NAME = env("S3_BUCKET_NAME", "pharmacloud-docs")
    AWS_S3_ENDPOINT_URL = env("S3_ENDPOINT_URL", None)
    AWS_S3_REGION_NAME = env("S3_REGION_NAME", "us-east-1")
    AWS_S3_USE_SSL = env_bool("S3_USE_SSL", True)
    AWS_DEFAULT_ACL = None
    AWS_S3_FILE_OVERWRITE = False
else:
    STORAGES = {
        "default": {"BACKEND": "django.core.files.storage.FileSystemStorage"},
        "staticfiles": {"BACKEND": "django.contrib.staticfiles.storage.StaticFilesStorage"},
    }
