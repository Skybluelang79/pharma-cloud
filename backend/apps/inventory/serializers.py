from rest_framework import serializers
from .models import Batch, Product, StockMovement, Warehouse


class ProductSerializer(serializers.ModelSerializer):
    total_on_hand = serializers.DecimalField(max_digits=12, decimal_places=2, read_only=True, required=False)
    is_low_stock = serializers.SerializerMethodField()

    class Meta:
        model = Product
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]

    def get_is_low_stock(self, obj):
        total = getattr(obj, "total_on_hand", None)
        if total is None:
            return None
        try:
            return float(total) <= float(obj.reorder_level)
        except Exception:
            return None


class WarehouseSerializer(serializers.ModelSerializer):
    class Meta:
        model = Warehouse
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]


class BatchSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    warehouse_name = serializers.CharField(source="warehouse.name", read_only=True)

    class Meta:
        model = Batch
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]


class StockMovementSerializer(serializers.ModelSerializer):
    class Meta:
        model = StockMovement
        fields = "__all__"
        read_only_fields = ["id", "created_at"]

