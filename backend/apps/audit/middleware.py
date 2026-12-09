import ipaddress
import json
import logging

from django.conf import settings

from .models import AuditEvent

logger = logging.getLogger(__name__)

SENSITIVE_KEYS = {
    "password",
    "password1",
    "password2",
    "old_password",
    "new_password",
    "token",
    "access",
    "refresh",
    "csrf_token",
    "csrfmiddlewaretoken",
    "secret",
    "api_key",
    "authorization",
    "notes",
    "note",
    "description",
    "comments",
    "comment",
    "message",
    "phone",
    "email",
    "address",
}
MUTATING_METHODS = {"POST", "PUT", "PATCH", "DELETE"}
SAFE_METHODS = {"GET", "HEAD", "OPTIONS"}
SENSITIVE_READ_MODULES = {
    "clinical",
    "documents",
    "crm",
    "audit",
    "distribution",
    "quality",
    "regulatory",
}


class AuditMiddleware:
    def __init__(self, get_response):
        self.get_response = get_response

    def __call__(self, request):
        # Snapshot the JSON body *before* the view runs. Reading request.body here
        # is safe (Django caches it and resets the stream), whereas reading it in
        # the finally block after a DRF parser consumed the stream raises
        # RawPostDataException. Multipart/form payloads are read from the cached
        # request.POST later instead of the raw body.
        precomputed_payload = None
        try:
            precomputed_payload = self.snapshot_payload(request)
        except Exception:
            logger.warning("Failed to snapshot audit payload", exc_info=True)

        response = None
        try:
            response = self.get_response(request)
            return response
        except Exception as exc:
            if response is None:
                response = getattr(exc, "response", None)
            raise
        finally:
            try:
                self.record(request, response, precomputed_payload)
            except Exception:
                logger.critical("Failed to write audit event", exc_info=True)
                if (
                    getattr(settings, "AUDIT_FAIL_CLOSED", False)
                    and request.method.upper() in MUTATING_METHODS
                ):
                    raise

    @staticmethod
    def snapshot_payload(request):
        if request.content_type != "application/json":
            return None
        try:
            parsed = json.loads(request.body or b"{}")
        except (ValueError, TypeError):
            return {}
        if not isinstance(parsed, dict):
            return {}
        return AuditMiddleware.sanitize(parsed)

    @staticmethod
    def sanitize(value):
        if isinstance(value, dict):
            return {
                str(key)[:64]: AuditMiddleware.sanitize(item)
                for key, item in value.items()
                if str(key).lower() not in SENSITIVE_KEYS
            }
        if isinstance(value, (list, tuple)):
            return [AuditMiddleware.sanitize(item) for item in value[:20]]
        if value is None or isinstance(value, (str, int, float, bool)):
            return str(value)[:200]
        return str(value)[:200]

    @staticmethod
    def payload(request, precomputed=None):
        if precomputed is not None:
            return precomputed
        if request.content_type == "application/json":
            # Snapshotting happens before the view; never re-read the stream here.
            return {}
        values = {key: request.POST.getlist(key) for key in request.POST}
        data = {key: item[0] if len(item) == 1 else item for key, item in values.items()}
        return AuditMiddleware.sanitize(data)

    @staticmethod
    def client_ip(request):
        remote = request.META.get("REMOTE_ADDR", "") or ""
        forwarded = request.META.get("HTTP_X_FORWARDED_FOR", "") or ""
        trusted_ips = getattr(settings, "TRUSTED_PROXY_IPS", [])
        trusted = False
        if remote:
            try:
                trusted = ipaddress.ip_address(remote.split("%", 1)[0]).is_loopback
            except ValueError:
                trusted = False
            if remote in trusted_ips:
                trusted = True
        candidate = forwarded.split(",")[0].strip() if trusted and forwarded else remote
        if not candidate:
            return None
        try:
            return str(ipaddress.ip_address(candidate.split("%", 1)[0]))
        except ValueError:
            return None

    def record(self, request, response, precomputed_payload=None):
        parts = [part for part in request.path.split("/") if part]
        module = ""
        entity_type = ""
        entity_id = ""
        if parts and parts[0] == "api":
            module = parts[1] if len(parts) > 1 else ""
            entity_type = parts[2] if len(parts) > 2 else ""
            if len(parts) > 3 and parts[3].isdigit():
                entity_id = parts[3]
        else:
            module = parts[0] if parts else ""

        method = request.method.upper()
        read_method = method in SAFE_METHODS
        if not (
            method in MUTATING_METHODS
            or (read_method and module in SENSITIVE_READ_MODULES)
        ):
            return
        action = "READ" if read_method else method

        user = getattr(request, "user", None)
        actor = user if user and getattr(user, "is_authenticated", False) else None
        AuditEvent.objects.create(
            actor=actor,
            actor_username=getattr(actor, "username", "") or "anonymous",
            action=action,
            module=module[:64],
            entity_type=entity_type[:100],
            entity_id=entity_id[:64],
            summary=f"{method} {request.path}"[:255],
            changes=self.payload(request, precomputed_payload),
            ip_address=self.client_ip(request),
            user_agent=request.META.get("HTTP_USER_AGENT", "")[:255],
            status_code=getattr(response, "status_code", None),
        )
