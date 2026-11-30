from rest_framework import viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.permissions import AllowAny, IsAuthenticated
from apps.accounts.permissions import ModuleRolePermission
from apps.organizations.workflow import ImmutableRecordMixin
from rest_framework.response import Response

from .models import CAPA, ChangeControl, Deviation, QualityInspection
from .services import (
    transition_capa,
    transition_change_control,
    transition_deviation,
    transition_inspection,
)
from .serializers import (
    CAPASerializer,
    ChangeControlSerializer,
    DeviationSerializer,
    QualityInspectionSerializer,
)


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response(
        {
            "app": "quality",
            "status": "ready",
            "endpoints": ["/deviations/", "/capas/", "/change-controls/", "/inspections/", "/summary/"],
        }
    )


class DeviationViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = Deviation.objects.select_related("organization", "product", "batch", "reported_by", "assigned_to").all()
    serializer_class = DeviationSerializer
    immutable_states = ("closed", "approved", "rejected")
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "quality"

    def perform_create(self, serializer):
        serializer.save(reported_by=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="submit")
    def submit(self, request, pk=None):
        deviation = transition_deviation(self.get_object(), "submit", request.user)
        return Response(self.get_serializer(deviation).data)

    @action(detail=True, methods=["post"], url_path="review")
    def review(self, request, pk=None):
        deviation = transition_deviation(self.get_object(), "review", request.user)
        return Response(self.get_serializer(deviation).data)

    @action(detail=True, methods=["post"], url_path="close")
    def close(self, request, pk=None):
        deviation = transition_deviation(self.get_object(), "close", request.user)
        return Response(self.get_serializer(deviation).data)


class CAPAViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = CAPA.objects.select_related("organization", "deviation", "owner").all()
    serializer_class = CAPASerializer
    immutable_states = ("closed", "approved", "cancelled")
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "quality"

    def perform_create(self, serializer):
        serializer.save(owner=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="submit")
    def submit(self, request, pk=None):
        capa = transition_capa(self.get_object(), "submit", request.user)
        return Response(self.get_serializer(capa).data)

    @action(detail=True, methods=["post"], url_path="approve")
    def approve(self, request, pk=None):
        capa = transition_capa(self.get_object(), "approve", request.user)
        return Response(self.get_serializer(capa).data)

    @action(detail=True, methods=["post"], url_path="close")
    def close(self, request, pk=None):
        capa = transition_capa(self.get_object(), "close", request.user)
        return Response(self.get_serializer(capa).data)


class ChangeControlViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = ChangeControl.objects.select_related("organization", "requested_by", "approved_by").all()
    serializer_class = ChangeControlSerializer
    immutable_states = ("approved", "implemented", "closed", "rejected")
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "quality"

    def perform_create(self, serializer):
        serializer.save(requested_by=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="submit")
    def submit(self, request, pk=None):
        change = transition_change_control(self.get_object(), "submit", request.user)
        return Response(self.get_serializer(change).data)

    @action(detail=True, methods=["post"], url_path="approve")
    def approve(self, request, pk=None):
        change = transition_change_control(self.get_object(), "approve", request.user)
        return Response(self.get_serializer(change).data)

    @action(detail=True, methods=["post"], url_path="reject")
    def reject(self, request, pk=None):
        change = transition_change_control(self.get_object(), "reject", request.user)
        return Response(self.get_serializer(change).data)

    @action(detail=True, methods=["post"], url_path="complete")
    def complete(self, request, pk=None):
        change = transition_change_control(self.get_object(), "complete", request.user)
        return Response(self.get_serializer(change).data)


class QualityInspectionViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = QualityInspection.objects.select_related("organization", "product", "batch", "inspector").all()
    serializer_class = QualityInspectionSerializer
    immutable_states = ("pass", "fail", "conditional")
    state_field = "result"
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "quality"

    def perform_create(self, serializer):
        serializer.save(inspector=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="complete")
    def complete(self, request, pk=None):
        inspection = transition_inspection(self.get_object(), "complete", request.data.get("result"))
        return Response(self.get_serializer(inspection).data)


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def summary(request):
    return Response({
        "open_deviations": Deviation.objects.exclude(status__in=["closed", "rejected"]).count(),
        "open_capas": CAPA.objects.exclude(status__in=["closed", "cancelled"]).count(),
        "pending_changes": ChangeControl.objects.filter(status__in=["draft", "submitted", "impact_assessment", "pending_approval"]).count(),
        "pending_inspections": QualityInspection.objects.filter(result="pending").count(),
    })

# RBAC module marker for function-based summary views
try:
    summary.module_name = "quality"
    if hasattr(summary, 'cls'):
        summary.cls.module_name = "quality"
except Exception:
    pass
