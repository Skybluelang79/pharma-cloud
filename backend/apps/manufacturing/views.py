from django.db import transaction
from rest_framework import viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.exceptions import ValidationError
from rest_framework.permissions import AllowAny, IsAuthenticated
from apps.accounts.permissions import ModuleRolePermission
from apps.inventory.services import apply_stock_movement
from apps.organizations.workflow import ImmutableRecordMixin
from rest_framework.response import Response

from .models import BatchManufacturingRecord, BillOfMaterials, BOMItem, Equipment, MaterialIssue, ProductionOrder
from .services import transition_bmr, transition_order
from .serializers import (
    BatchManufacturingRecordSerializer,
    BillOfMaterialsSerializer,
    BOMItemSerializer,
    EquipmentSerializer,
    MaterialIssueSerializer,
    ProductionOrderSerializer,
)


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response({
        "app": "manufacturing",
        "status": "ready",
        "endpoints": ["/boms/", "/bom-items/", "/equipment/", "/orders/", "/bmrs/", "/material-issues/", "/summary/"],
    })


class BillOfMaterialsViewSet(viewsets.ModelViewSet):
    queryset = BillOfMaterials.objects.select_related("product", "organization", "created_by").prefetch_related("items").all()
    serializer_class = BillOfMaterialsSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "manufacturing"

    def perform_create(self, serializer):
        serializer.save(created_by=self.request.user if self.request.user.is_authenticated else None)


class BOMItemViewSet(viewsets.ModelViewSet):
    queryset = BOMItem.objects.select_related("bom", "material_product").all()
    serializer_class = BOMItemSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "manufacturing"


class EquipmentViewSet(viewsets.ModelViewSet):
    queryset = Equipment.objects.select_related("organization").all()
    serializer_class = EquipmentSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "manufacturing"


class ProductionOrderViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = ProductionOrder.objects.select_related("product", "bom", "organization", "assigned_to").all()
    serializer_class = ProductionOrderSerializer
    immutable_states = ("completed", "cancelled")
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "manufacturing"

    @action(detail=True, methods=["post"], url_path="start")
    def start(self, request, pk=None):
        order = transition_order(self.get_object(), "start")
        return Response(self.get_serializer(order).data)

    @action(detail=True, methods=["post"], url_path="complete")
    def complete(self, request, pk=None):
        order = transition_order(self.get_object(), "complete")
        return Response(self.get_serializer(order).data)


class BatchManufacturingRecordViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = BatchManufacturingRecord.objects.select_related("production_order", "product", "batch", "prepared_by", "reviewed_by").all()
    serializer_class = BatchManufacturingRecordSerializer
    immutable_states = ("approved", "released", "rejected")
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "manufacturing"

    def perform_create(self, serializer):
        serializer.save(prepared_by=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="review")
    def review(self, request, pk=None):
        bmr = transition_bmr(self.get_object(), "review", request.user)
        return Response(self.get_serializer(bmr).data)

    @action(detail=True, methods=["post"], url_path="approve")
    def approve(self, request, pk=None):
        bmr = transition_bmr(self.get_object(), "approve", request.user)
        return Response(self.get_serializer(bmr).data)

    @action(detail=True, methods=["post"], url_path="release")
    def release(self, request, pk=None):
        bmr = transition_bmr(self.get_object(), "release", request.user)
        return Response(self.get_serializer(bmr).data)


class MaterialIssueViewSet(ImmutableRecordMixin, viewsets.ModelViewSet):
    queryset = MaterialIssue.objects.select_related("production_order", "material_product", "batch", "issued_by").all()
    serializer_class = MaterialIssueSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "manufacturing"

    def is_final(self, instance):
        return True

    @transaction.atomic
    def perform_create(self, serializer):
        validated = dict(serializer.validated_data)
        batch = validated.get("batch")
        if batch is None:
            raise ValidationError({"batch": "A batch is required to issue material from inventory."})
        apply_stock_movement(
            batch=batch,
            movement_type="issue",
            quantity=validated["quantity_issued"],
            from_warehouse=batch.warehouse,
            performed_by=self.request.user if self.request.user.is_authenticated else None,
            reference=f"Material issue - {validated['production_order'].order_number}",
        )
        serializer.save(issued_by=self.request.user if self.request.user.is_authenticated else None)


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def summary(request):
    return Response({
        "active_boms": BillOfMaterials.objects.filter(status="active").count(),
        "open_orders": ProductionOrder.objects.exclude(status__in=["completed", "cancelled"]).count(),
        "bmrs_in_review": BatchManufacturingRecord.objects.filter(status__in=["qa_review", "in_progress"]).count(),
        "equipment_due_maintenance": Equipment.objects.filter(status="maintenance").count(),
        "total_equipment": Equipment.objects.count(),
    })

# RBAC module marker for function-based summary views
try:
    summary.module_name = "manufacturing"
    if hasattr(summary, 'cls'):
        summary.cls.module_name = "manufacturing"
except Exception:
    pass
