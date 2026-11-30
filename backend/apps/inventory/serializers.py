from decimal import Decimal

from rest_framework import serializers

from .models import Batch, Product, StockMovement, Warehouse


class ProductSerializer(serializers.ModelSerializer):
    total_on_hand = serializers.DecimalField(max_digits=12, decimal_places=2, read_only=True, required=False)
    is_low_stock = serializers.SerializerMethodField()

    class Meta:
        model = Product
        fields = [
            "id",
            "organization",
            "name",
            "generic_name",
            "sku",
            "barcode",
            "dosage_form",
            "strength",
            "unit",
            "reorder_level",
            "manufacturer",
            "description",
            "requires_cold_chain",
            "is_active",
            "total_on_hand",
            "is_low_stock",
            "created_at",
            "updated_at",
        ]
        read_only_fields = ["id", "organization", "created_at", "updated_at", "total_on_hand", "is_low_stock"]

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
        fields = [
            "id",
            "organization",
            "name",
            "code",
            "location",
            "is_cold_storage",
            "is_active",
            "created_at",
            "updated_at",
        ]
        read_only_fields = ["id", "organization", "created_at", "updated_at"]


class BatchSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    warehouse_name = serializers.CharField(source="warehouse.name", read_only=True)

    class Meta:
        model = Batch
        fields = [
            "id",
            "product",
            "warehouse",
            "batch_number",
            "lot_number",
            "manufacture_date",
            "expiry_date",
            "quantity_on_hand",
            "unit_cost",
            "status",
            "product_name",
            "warehouse_name",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "quantity_on_hand",
            "status",
            "product_name",
            "warehouse_name",
            "created_at",
            "updated_at",
        ]


class StockMovementSerializer(serializers.ModelSerializer):
    destination_batch = serializers.PrimaryKeyRelatedField(
        queryset=Batch.objects.all(), write_only=True, required=False
    )

    class Meta:
        model = StockMovement
        fields = [
            "id",
            "batch",
            "movement_type",
            "quantity",
            "from_warehouse",
            "to_warehouse",
            "destination_batch",
            "reference",
            "reason",
            "performed_by",
            "created_at",
        ]
        read_only_fields = ["id", "performed_by", "created_at"]

    def validate_quantity(self, value):
        if Decimal(str(value)) <= 0:
            raise serializers.ValidationError("Quantity must be greater than zero.")
        return value

    def validate(self, attrs):
        movement_type = attrs.get("movement_type")
        batch = attrs.get("batch")
        from_warehouse = attrs.get("from_warehouse")
        to_warehouse = attrs.get("to_warehouse")
        if movement_type == "transfer_out":
            if from_warehouse is None:
                raise serializers.ValidationError({"from_warehouse": "Source warehouse is required for a transfer out."})
            if to_warehouse is None:
                raise serializers.ValidationError({"to_warehouse": "Destination warehouse is required for a transfer out."})
            if batch is not None and from_warehouse.pk != batch.warehouse_id:
                raise serializers.ValidationError({"from_warehouse": "Source warehouse must match the batch warehouse."})
        if movement_type == "transfer_in":
            if to_warehouse is None:
                raise serializers.ValidationError({"to_warehouse": "Destination warehouse is required for a transfer in."})
            if batch is not None and to_warehouse.pk != batch.warehouse_id:
                raise serializers.ValidationError({"to_warehouse": "Transfer in must target a batch in the destination warehouse."})
        return attrs
