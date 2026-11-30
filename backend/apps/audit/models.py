import hashlib
import hmac
import json

from django.conf import settings
from django.db import models


class AuditEvent(models.Model):
    actor = models.ForeignKey(
        settings.AUTH_USER_MODEL,
        null=True,
        blank=True,
        on_delete=models.SET_NULL,
        related_name="audit_events",
    )
    actor_username = models.CharField(max_length=150, blank=True)
    action = models.CharField(max_length=16)
    module = models.CharField(max_length=64, blank=True)
    entity_type = models.CharField(max_length=100, blank=True)
    entity_id = models.CharField(max_length=64, blank=True)
    summary = models.CharField(max_length=255)
    changes = models.JSONField(default=dict, blank=True)
    ip_address = models.GenericIPAddressField(null=True, blank=True)
    user_agent = models.CharField(max_length=255, blank=True)
    status_code = models.IntegerField(null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    signature = models.CharField(max_length=64, blank=True)
    previous_signature = models.CharField(max_length=64, blank=True)

    class Meta:
        ordering = ["-created_at"]
        indexes = [
            models.Index(fields=["created_at"]),
            models.Index(fields=["module", "created_at"]),
        ]

    def canonical_payload(self):
        return {
            "actor_username": self.actor_username,
            "action": self.action,
            "module": self.module,
            "entity_type": self.entity_type,
            "entity_id": self.entity_id,
            "summary": self.summary,
            "changes": self.changes or {},
            "previous_signature": self.previous_signature,
        }

    def save(self, *args, **kwargs):
        if not self.pk:
            self.previous_signature = (
                AuditEvent.objects.order_by("-id")
                .values_list("signature", flat=True)
                .first()
                or ""
            )
        self.signature = self.compute_signature()
        super().save(*args, **kwargs)

    def compute_signature(self):
        canonical = json.dumps(
            self.canonical_payload(),
            sort_keys=True,
            separators=(",", ":"),
            ensure_ascii=False,
            default=str,
        )
        key = str(settings.SECRET_KEY).encode("utf-8")
        return hmac.new(key, canonical.encode("utf-8"), hashlib.sha256).hexdigest()

    def __str__(self):
        return f"{self.created_at:%Y-%m-%d %H:%M} {self.action} {self.summary}"
