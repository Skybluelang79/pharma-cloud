from rest_framework import serializers
from .models import ColdChainLog, ProductRecall, PurchaseOrder, Shipment, Supplier


class SupplierSerializer(serializers.ModelSerializer):
    class Meta:
        model = Supplier
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]


class PurchaseOrderSerializer(serializers.ModelSerializer):
    supplier_name = serializers.CharField(source="supplier.name", read_only=True)
    created_by_name = serializers.CharField(source="created_by.username", read_only=True)

    class Meta:
        model = PurchaseOrder
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "created_by"]


class ShipmentSerializer(serializers.ModelSerializer):
    supplier_name = serializers.CharField(source="supplier.name", read_only=True)
    po_number = serializers.CharField(source="purchase_order.po_number", read_only=True)

    class Meta:
        model = Shipment
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "created_by"]


class ColdChainLogSerializer(serializers.ModelSerializer):
    shipment_number = serializers.CharField(source="shipment.shipment_number", read_only=True)

    class Meta:
        model = ColdChainLog
        fields = "__all__"
        read_only_fields = ["id"]


class ProductRecallSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    batch_number = serializers.CharField(source="batch.batch_number", read_only=True)
    created_by_name = serializers.CharField(source="created_by.username", read_only=True)

    class Meta:
        model = ProductRecall
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "created_by"]

