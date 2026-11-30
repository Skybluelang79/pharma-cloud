import hashlib

from rest_framework.throttling import ScopedRateThrottle as DRFScopedRateThrottle


class ScopedRateThrottle(DRFScopedRateThrottle):
    def get_cache_key(self, request, view):
        if request.user and request.user.is_authenticated:
            ident = f"user:{request.user.pk}"
        else:
            ident = f"ip:{self.get_ident(request)}"

        if self.scope == "auth":
            try:
                data = request.data
            except Exception:
                data = {}
            if isinstance(data, dict):
                username = data.get("username")
                if username:
                    ident = f"{ident}:username:{str(username)[:150]}"
                for key in ("refresh", "token"):
                    value = data.get(key)
                    if value:
                        digest = hashlib.sha256(str(value).encode("utf-8")).hexdigest()[:32]
                        ident = f"{ident}:{key}:{digest}"

        return self.cache_format % {"scope": self.scope, "ident": ident}
