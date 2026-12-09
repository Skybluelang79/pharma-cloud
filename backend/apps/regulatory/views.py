from datetime import timedelta

from django.utils import timezone
from rest_framework import status, viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.permissions import AllowAny, IsAuthenticated
from apps.accounts.permissions import ModuleRolePermission
from apps.organizations.workflow import ImmutableRecordMixin
from rest_framework.response import Response

from .models import DrugLicense, ProductRegistration, RegulatorySubmission
from .services import approve_registration, renew_license, transition_submission
from .serializers import (
    DrugLicenseSerializer,
    ProductRegistrationSerializer,
    RegulatorySubmissionSerializer,
)


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response(
        {
            "app": "regulatory",
            "status": "ready",
            "endpoints": ["/registrations/", "/submissions/", "/licenses/", "/licenses/expiring/", "/summary/"],
        }
    )


class ProductRegistrationViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = ProductRegistration.objects.select_related("organization", "product", "responsible_person").all()
    serializer_class = ProductRegistrationSerializer
    immutable_states = ("approved", "suspended", "expired", "rejected")
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "regulatory"

    def perform_create(self, serializer):
        serializer.save(responsible_person=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="approve")
    def approve(self, request, pk=None):
        registration = approve_registration(self.get_object(), request.user)
        return Response(self.get_serializer(registration).data)


class RegulatorySubmissionViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = RegulatorySubmission.objects.select_related("organization", "registration", "prepared_by").all()
    serializer_class = RegulatorySubmissionSerializer
    immutable_states = ("submitted", "acknowledged", "under_review", "query_received", "approved", "rejected", "withdrawn")
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "regulatory"

    def perform_create(self, serializer):
        serializer.save(prepared_by=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="submit")
    def submit(self, request, pk=None):
        submission = transition_submission(self.get_object(), "submit", request.data, request.user)
        return Response(self.get_serializer(submission).data)

    @action(detail=True, methods=["post"], url_path="approve")
    def approve(self, request, pk=None):
        submission = transition_submission(self.get_object(), "approve", request.data, request.user)
        return Response(self.get_serializer(submission).data)

    @action(detail=True, methods=["post"], url_path="decision")
    def decision(self, request, pk=None):
        submission = transition_submission(self.get_object(), "decision", request.data, request.user)
        return Response(self.get_serializer(submission).data)


class DrugLicenseViewSet(viewsets.ModelViewSet):
    queryset = DrugLicense.objects.select_related("organization", "managed_by").all()
    serializer_class = DrugLicenseSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "regulatory"

    def perform_create(self, serializer):
        serializer.save(managed_by=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="renew")
    def renew(self, request, pk=None):
        license_obj = renew_license(self.get_object(), request.data)
        return Response(self.get_serializer(license_obj).data)

    @action(detail=False, methods=["get"], url_path="expiring")
    def expiring(self, request):
        try:
            days = int(request.query_params.get("days", 60))
        except (TypeError, ValueError):
            return Response(
                {"days": ["days must be an integer."]},
                status=status.HTTP_400_BAD_REQUEST,
            )
        cutoff = timezone.localdate() + timedelta(days=max(days, 0))
        qs = self.get_queryset().filter(expiry_date__isnull=False, expiry_date__lte=cutoff, status__in=["active", "pending"])
        return Response({"days": days, "count": qs.count(), "results": self.get_serializer(qs, many=True).data})


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def summary(request):
    soon = timezone.localdate() + timedelta(days=60)
    return Response({
        "total_registrations": ProductRegistration.objects.count(),
        "pending_submissions": RegulatorySubmission.objects.exclude(status__in=["approved", "rejected", "withdrawn"]).count(),
        "active_licenses": DrugLicense.objects.filter(status="active").count(),
        "licenses_expiring_soon": DrugLicense.objects.filter(expiry_date__isnull=False, expiry_date__lte=soon, status__in=["active", "pending"]).count(),
    })

# RBAC module marker for function-based summary views
try:
    summary.module_name = "regulatory"
    if hasattr(summary, 'cls'):
        summary.cls.module_name = "regulatory"
except Exception:
    pass
