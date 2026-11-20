from django.db.models import Q
from rest_framework import viewsets
from rest_framework.decorators import api_view, permission_classes
from rest_framework.permissions import IsAuthenticated
from rest_framework.response import Response

from apps.accounts.permissions import ModuleRolePermission

from .models import Account, CatalogItem, Hcp, Relationship, Representative, SupportCase
from .serializers import (
    AccountSerializer,
    CatalogItemSerializer,
    HcpSerializer,
    RelationshipSerializer,
    RepresentativeSerializer,
    SupportCaseSerializer,
)


def apply_search(queryset, request, fields):
    search = request.query_params.get("search") or request.query_params.get("q")
    if not search:
        return queryset
    query = Q()
    for field in fields:
        query |= Q(**{f"{field}__icontains": search})
    return queryset.filter(query).distinct()


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def index(request):
    return Response({"app": "crm", "status": "ready"})


index.cls.module_name = "crm"
index.module_name = "crm"


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def summary(request):
    return Response(
        {
            "accounts": Account.objects.count(),
            "active_accounts": Account.objects.filter(status="active").count(),
            "prospect_accounts": Account.objects.filter(status="prospect").count(),
            "hcps": Hcp.objects.count(),
            "consented_hcps": Hcp.objects.filter(consent_contact=True).count(),
            "representatives": Representative.objects.count(),
            "relationships": Relationship.objects.count(),
            "catalog_items": CatalogItem.objects.count(),
            "active_catalog_items": CatalogItem.objects.filter(is_active=True).count(),
            "support_cases": SupportCase.objects.count(),
            "open_support_cases": SupportCase.objects.filter(status__in=["open", "in_progress"]).count(),
            "resolved_support_cases": SupportCase.objects.filter(status="resolved").count(),
        }
    )


summary.module_name = "crm"
if hasattr(summary, "cls"):
    summary.cls.module_name = "crm"


class AccountViewSet(viewsets.ModelViewSet):
    serializer_class = AccountSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "crm"

    def get_queryset(self):
        queryset = Account.objects.select_related("owner", "organization").all()
        return apply_search(
            queryset,
            self.request,
            ["name", "region", "contact_email", "phone", "owner__username", "organization__name"],
        )


class HcpViewSet(viewsets.ModelViewSet):
    serializer_class = HcpSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "crm"

    def get_queryset(self):
        queryset = Hcp.objects.select_related("account").all()
        return apply_search(
            queryset,
            self.request,
            ["first_name", "last_name", "specialty", "role", "email", "account__name"],
        )


class RepresentativeViewSet(viewsets.ModelViewSet):
    serializer_class = RepresentativeSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "crm"

    def get_queryset(self):
        queryset = Representative.objects.select_related("user", "manager").all()
        return apply_search(
            queryset,
            self.request,
            ["user__username", "user__first_name", "user__last_name", "territory", "manager__username"],
        )


class RelationshipViewSet(viewsets.ModelViewSet):
    serializer_class = RelationshipSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "crm"

    def get_queryset(self):
        queryset = Relationship.objects.select_related("hcp", "representative", "representative__user").all()
        return apply_search(
            queryset,
            self.request,
            [
                "hcp__first_name",
                "hcp__last_name",
                "representative__user__username",
                "relationship_type",
                "strength",
                "notes",
            ],
        )


class CatalogItemViewSet(viewsets.ModelViewSet):
    serializer_class = CatalogItemSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "crm"

    def get_queryset(self):
        queryset = CatalogItem.objects.all()
        return apply_search(queryset, self.request, ["name", "sku", "description"])


class SupportCaseViewSet(viewsets.ModelViewSet):
    serializer_class = SupportCaseSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "crm"

    def get_queryset(self):
        queryset = SupportCase.objects.select_related("account", "hcp", "assigned_to").all()
        return apply_search(
            queryset,
            self.request,
            ["case_number", "subject", "description", "status", "priority", "account__name", "hcp__last_name"],
        )
