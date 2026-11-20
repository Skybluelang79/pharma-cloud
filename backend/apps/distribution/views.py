from rest_framework import viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.permissions import AllowAny, IsAuthenticated
from apps.accounts.permissions import ModuleRolePermission
from rest_framework.response import Response

from .models import ColdChainLog, ProductRecall, PurchaseOrder, Shipment, Supplier
from .serializers import (
    ColdChainLogSerializer,
    ProductRecallSerializer,
    PurchaseOrderSerializer,
    ShipmentSerializer,
    SupplierSerializer,
)


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response({
        "app": "distribution",
        "status": "ready",
        "endpoints": ["/suppliers/", "/purchase-orders/", "/shipments/", "/cold-chain-logs/", "/recalls/", "/summary/"],
    })


class SupplierViewSet(viewsets.ModelViewSet):
    queryset = Supplier.objects.select_related("organization").all()
    serializer_class = SupplierSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "distribution"


class PurchaseOrderViewSet(viewsets.ModelViewSet):
    queryset = PurchaseOrder.objects.select_related("supplier", "organization", "created_by").all()
    serializer_class = PurchaseOrderSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "distribution"

    def perform_create(self, serializer):
        serializer.save(created_by=self.request.user if self.request.user.is_authenticated else None)


class ShipmentViewSet(viewsets.ModelViewSet):
    queryset = Shipment.objects.select_related("purchase_order", "supplier", "organization", "created_by").all()
    serializer_class = ShipmentSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "distribution"

    def perform_create(self, serializer):
        serializer.save(created_by=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=False, methods=["get"], url_path="in-transit")
    def in_transit(self, request):
        qs = self.get_queryset().filter(status__in=["planned", "dispatched", "in_transit", "delayed"])
        return Response(self.get_serializer(qs, many=True).data)


class ColdChainLogViewSet(viewsets.ModelViewSet):
    queryset = ColdChainLog.objects.select_related("shipment", "recorded_by").all()
    serializer_class = ColdChainLogSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "distribution"

    def perform_create(self, serializer):
        serializer.save(recorded_by=self.request.user if self.request.user.is_authenticated else None)


class ProductRecallViewSet(viewsets.ModelViewSet):
    queryset = ProductRecall.objects.select_related("product", "batch", "organization", "created_by").all()
    serializer_class = ProductRecallSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "distribution"

    def perform_create(self, serializer):
        serializer.save(created_by=self.request.user if self.request.user.is_authenticated else None)


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def summary(request):
    return Response({
        "active_suppliers": Supplier.objects.filter(status="active").count(),
        "open_purchase_orders": PurchaseOrder.objects.exclude(status__in=["received", "cancelled"]).count(),
        "shipments_in_transit": Shipment.objects.filter(status__in=["dispatched", "in_transit", "delayed"]).count(),
        "open_recalls": ProductRecall.objects.exclude(status__in=["completed", "closed"]).count(),
    })

# RBAC module marker for function-based summary views
try:
    summary.module_name = "distribution"
    if hasattr(summary, 'cls'):
        summary.cls.module_name = "distribution"
except Exception:
    pass
