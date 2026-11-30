from decimal import Decimal

from django.db import transaction
from django.db.models import F, Sum, Value
from django.db.models.functions import Coalesce
from django.utils import timezone
from rest_framework import status, viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.exceptions import ValidationError
from rest_framework.permissions import AllowAny, IsAuthenticated
from apps.accounts.permissions import ModuleRolePermission
from apps.accounts.roles import PHARMACIST, WAREHOUSE_MANAGER
from apps.notifications.services import notify_roles
from rest_framework.response import Response

from .models import Batch, Product, StockMovement, Warehouse
from .services import apply_stock_movement
from .serializers import (
    BatchSerializer,
    ProductSerializer,
    StockMovementSerializer,
    WarehouseSerializer,
)


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response(
        {
            "app": "inventory",
            "status": "ready",
            "endpoints": [
                "/products/", "/products/low-stock/", "/products/by-barcode/?barcode=",
                "/warehouses/", "/batches/", "/batches/expiring/", "/batches/fefo/",
                "/movements/",
            ],
        }
    )


def _days_param(request, default=30):
    raw = request.query_params.get("days", default)
    try:
        days = int(raw)
    except (TypeError, ValueError):
        raise ValidationError({"days": "days must be a non-negative integer."})
    if days < 0 or days > 3650:
        raise ValidationError({"days": "days must be between 0 and 3650."})
    return days


class ProductViewSet(viewsets.ModelViewSet):
    serializer_class = ProductSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "inventory"

    def get_queryset(self):
        qs = Product.objects.select_related("organization").all()
        qs = qs.annotate(
            total_on_hand=Coalesce(Sum("batches__quantity_on_hand"), Value(Decimal("0")))
        )
        barcode = self.request.query_params.get("barcode")
        if barcode:
            qs = qs.filter(barcode=barcode)
        search = self.request.query_params.get("search")
        if search:
            from django.db.models import Q
            qs = qs.filter(Q(name__icontains=search) | Q(generic_name__icontains=search) | Q(sku__icontains=search))
        return qs

    @action(detail=False, methods=["get"], url_path="low-stock")
    def low_stock(self, request):
        qs = self.get_queryset().filter(total_on_hand__lte=F("reorder_level"))
        serializer = self.get_serializer(qs, many=True)
        return Response(serializer.data)

    @action(detail=False, methods=["get"], url_path="alerts")
    def alerts(self, request):
        days = _days_param(request)
        today = timezone.localdate()
        cutoff = today.fromordinal(today.toordinal() + days)
        low_stock = self.get_queryset().filter(total_on_hand__lte=F("reorder_level"))
        expiring = Batch.objects.select_related("product", "warehouse").filter(
            expiry_date__lte=cutoff, status__in=["quarantine", "released"], quantity_on_hand__gt=0
        ).order_by("expiry_date")
        return Response(
            {
                "low_stock_count": low_stock.count(),
                "expiring_count": expiring.count(),
                "days": days,
                "low_stock": ProductSerializer(low_stock[:20], many=True).data,
                "expiring": BatchSerializer(expiring[:20], many=True).data,
            }
        )

    @action(detail=False, methods=["get"], url_path="by-barcode")
    def by_barcode(self, request):
        code = request.query_params.get("barcode")
        if not code:
            return Response({"detail": "barcode query parameter is required"}, status=status.HTTP_400_BAD_REQUEST)
        try:
            product = self.get_queryset().get(barcode=code)
        except Product.DoesNotExist:
            return Response({"detail": "Product not found"}, status=status.HTTP_404_NOT_FOUND)
        return Response(self.get_serializer(product).data)


class WarehouseViewSet(viewsets.ModelViewSet):
    queryset = Warehouse.objects.select_related("organization").all()
    serializer_class = WarehouseSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "inventory"


class BatchViewSet(viewsets.ModelViewSet):
    queryset = Batch.objects.select_related("product", "warehouse").all()
    serializer_class = BatchSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "inventory"

    def get_queryset(self):
        qs = super().get_queryset()
        product = self.request.query_params.get("product")
        warehouse = self.request.query_params.get("warehouse")
        status_param = self.request.query_params.get("status")
        if product:
            qs = qs.filter(product_id=product)
        if warehouse:
            qs = qs.filter(warehouse_id=warehouse)
        if status_param:
            qs = qs.filter(status=status_param)
        return qs

    @action(detail=False, methods=["get"], url_path="expiring")
    def expiring(self, request):
        days = _days_param(request)
        today = timezone.localdate()
        cutoff = today.fromordinal(today.toordinal() + days)
        qs = self.get_queryset().filter(
            expiry_date__lte=cutoff, status__in=["quarantine", "released"], quantity_on_hand__gt=0
        ).order_by("expiry_date")
        serializer = self.get_serializer(qs, many=True)
        return Response({"days": days, "count": qs.count(), "results": serializer.data})

    @action(detail=False, methods=["get"], url_path="fefo")
    def fefo(self, request):
        """Return batches ordered by earliest expiry first (FEFO) for picking/issue."""
        product = request.query_params.get("product")
        warehouse = request.query_params.get("warehouse")
        qs = self.get_queryset().filter(status="released", quantity_on_hand__gt=0).order_by("expiry_date", "created_at")
        if product:
            qs = qs.filter(product_id=product)
        if warehouse:
            qs = qs.filter(warehouse_id=warehouse)
        serializer = self.get_serializer(qs, many=True)
        return Response(serializer.data)


class StockMovementViewSet(viewsets.ModelViewSet):
    queryset = StockMovement.objects.select_related("batch", "from_warehouse", "to_warehouse", "performed_by").all()
    serializer_class = StockMovementSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "inventory"
    http_method_names = ["get", "post", "head", "options"]

    @transaction.atomic
    def perform_create(self, serializer):
        validated = dict(serializer.validated_data)
        destination_batch = validated.pop("destination_batch", None)
        movement = apply_stock_movement(
            destination_batch=destination_batch,
            performed_by=self.request.user if self.request.user.is_authenticated else None,
            **validated,
        )
        serializer.instance = movement
        batch = movement.batch

        low_stock = Product.objects.filter(id=batch.product_id, is_active=True, reorder_level__gt=0).annotate(
            stock=Coalesce(Sum("batches__quantity_on_hand"), Value(Decimal("0")))
        ).filter(stock__lte=F("reorder_level")).first()
        if low_stock:
            notify_roles(
                [PHARMACIST, WAREHOUSE_MANAGER],
                "inventory",
                f"Low stock: {low_stock.name}",
                f"{low_stock.name} ({low_stock.sku}) has {low_stock.stock} on hand with reorder level {low_stock.reorder_level}.",
                severity="warning",
                link="/inventory/index.php",
                event_key=f"low-stock-{low_stock.id}-{timezone.localdate().isoformat()}",
            )


