from rest_framework import serializers
from .models import BatchManufacturingRecord, BillOfMaterials, BOMItem, Equipment, MaterialIssue, ProductionOrder


class BOMItemSerializer(serializers.ModelSerializer):
    material_product_name = serializers.CharField(source="material_product.name", read_only=True)

    class Meta:
        model = BOMItem
        fields = "__all__"
        read_only_fields = ["id"]


class BillOfMaterialsSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    items = BOMItemSerializer(many=True, read_only=True)

    class Meta:
        model = BillOfMaterials
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "created_by"]


class EquipmentSerializer(serializers.ModelSerializer):
    class Meta:
        model = Equipment
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]


class ProductionOrderSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    bom_number = serializers.CharField(source="bom.bom_number", read_only=True)
    assigned_to_name = serializers.CharField(source="assigned_to.username", read_only=True)

    class Meta:
        model = ProductionOrder
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "status", "actual_start_date", "actual_end_date"]


class BatchManufacturingRecordSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    prepared_by_name = serializers.CharField(source="prepared_by.username", read_only=True)
    reviewed_by_name = serializers.CharField(source="reviewed_by.username", read_only=True)

    class Meta:
        model = BatchManufacturingRecord
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "prepared_by", "reviewed_by", "status", "approved_at"]


class MaterialIssueSerializer(serializers.ModelSerializer):
    material_name = serializers.CharField(source="material_product.name", read_only=True)

    class Meta:
        model = MaterialIssue
        fields = "__all__"
        read_only_fields = ["id", "issued_at", "issued_by"]

