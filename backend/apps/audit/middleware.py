import json
import logging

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
}
MUTATING_METHODS = {"POST", "PUT", "PATCH", "DELETE"}


class AuditMiddleware:
    def __init__(self, get_response):
        self.get_response = get_response

    def __call__(self, request):
        response = self.get_response(request)
        if request.method.upper() in MUTATING_METHODS:
            try:
                self.record(request, response)
            except Exception:
                logger.exception("Failed to write audit event")
        return response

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
    def payload(request):
        data = {}
        if request.content_type == "application/json":
            try:
                parsed = json.loads(request.body or b"{}")
                if isinstance(parsed, dict):
                    data = parsed
            except (ValueError, TypeError):
                data = {}
        else:
            values = {key: request.POST.getlist(key) for key in request.POST}
            data = {key: item[0] if len(item) == 1 else item for key, item in values.items()}
        return AuditMiddleware.sanitize(data)

    @staticmethod
    def client_ip(request):
        forwarded = request.META.get("HTTP_X_FORWARDED_FOR", "")
        if forwarded:
            return forwarded.split(",")[0].strip()[:45]
        return request.META.get("REMOTE_ADDR")

    def record(self, request, response):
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
        if module in ("audit", "notifications"):
            return

        user = getattr(request, "user", None)
        actor = user if user and getattr(user, "is_authenticated", False) else None

        AuditEvent.objects.create(
            actor=actor,
            actor_username=getattr(actor, "username", "") or "anonymous",
            action=request.method.upper(),
            module=module[:64],
            entity_type=entity_type[:100],
            entity_id=entity_id[:64],
            summary=f"{request.method.upper()} {request.path}"[:255],
            changes=self.payload(request),
            ip_address=self.client_ip(request),
            user_agent=request.META.get("HTTP_USER_AGENT", "")[:255],
            status_code=getattr(response, "status_code", None),
        )
