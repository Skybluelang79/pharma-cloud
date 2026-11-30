from rest_framework import serializers

from .models import AuditEvent


class AuditEventSerializer(serializers.ModelSerializer):
    class Meta:
        model = AuditEvent
        fields = [
            "id",
            "actor",
            "actor_username",
            "action",
            "module",
            "entity_type",
            "entity_id",
            "summary",
            "changes",
            "ip_address",
            "user_agent",
            "status_code",
            "created_at",
            "signature",
            "previous_signature",
        ]
        read_only_fields = fields
