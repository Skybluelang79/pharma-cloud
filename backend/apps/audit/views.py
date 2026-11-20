from django.utils.dateparse import parse_date
from rest_framework import viewsets
from rest_framework.decorators import api_view, permission_classes
from rest_framework.permissions import IsAuthenticated
from rest_framework.response import Response

from apps.accounts.permissions import ModuleRolePermission

from .models import AuditEvent
from .serializers import AuditEventSerializer


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def index(request):
    return Response(
        {
            "app": "audit",
            "status": "ready",
            "message": "Audit trail is read-only for all roles.",
            "endpoints": ["/events/"],
        }
    )


index.cls.module_name = "audit"
index.module_name = "audit"


class AuditEventViewSet(viewsets.ReadOnlyModelViewSet):
    queryset = AuditEvent.objects.select_related("actor").all()
    serializer_class = AuditEventSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "audit"
    http_method_names = ["get", "head", "options"]

    def get_queryset(self):
        queryset = super().get_queryset()
        params = self.request.query_params
        module = params.get("module")
        action = params.get("action")
        actor = params.get("actor")
        search = params.get("q")
        date_from = params.get("date_from")
        date_to = params.get("date_to")

        if module:
            queryset = queryset.filter(module=module)
        if action:
            queryset = queryset.filter(action=action.upper())
        if actor:
            queryset = queryset.filter(actor_username__icontains=actor)
        if search:
            queryset = queryset.filter(summary__icontains=search)
        if date_from:
            parsed = parse_date(date_from)
            if parsed:
                queryset = queryset.filter(created_at__date__gte=parsed)
        if date_to:
            parsed = parse_date(date_to)
            if parsed:
                queryset = queryset.filter(created_at__date__lte=parsed)
        return queryset
