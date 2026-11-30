from rest_framework import serializers

from .models import BatchManufacturingRecord, BillOfMaterials, BOMItem, Equipment, MaterialIssue, ProductionOrder


class BOMItemSerializer(serializers.ModelSerializer):
    material_product_name = serializers.CharField(source="material_product.name", read_only=True)

    class Meta:
        model = BOMItem
        fields = [
            "id",
            "bom",
            "material_product",
            "material_name",
            "quantity",
            "unit",
            "notes",
            "material_product_name",
        ]
        read_only_fields = ["id", "material_product_name"]


class BillOfMaterialsSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    items = BOMItemSerializer(many=True, read_only=True)

    class Meta:
        model = BillOfMaterials
        fields = [
            "id",
            "organization",
            "product",
            "bom_number",
            "version",
            "status",
            "effective_date",
            "notes",
            "created_by",
            "product_name",
            "items",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "created_by",
            "product_name",
            "items",
            "created_at",
            "updated_at",
        ]


class EquipmentSerializer(serializers.ModelSerializer):
    class Meta:
        model = Equipment
        fields = [
            "id",
            "organization",
            "name",
            "equipment_code",
            "equipment_type",
            "location",
            "status",
            "last_maintenance_date",
            "next_maintenance_date",
            "calibration_due_date",
            "notes",
            "created_at",
            "updated_at",
        ]
        read_only_fields = ["id", "organization", "created_at", "updated_at"]


class ProductionOrderSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    bom_number = serializers.CharField(source="bom.bom_number", read_only=True)
    assigned_to_name = serializers.CharField(source="assigned_to.username", read_only=True)

    class Meta:
        model = ProductionOrder
        fields = [
            "id",
            "organization",
            "order_number",
            "product",
            "bom",
            "planned_quantity",
            "produced_quantity",
            "unit",
            "priority",
            "status",
            "planned_start_date",
            "planned_end_date",
            "actual_start_date",
            "actual_end_date",
            "assigned_to",
            "assigned_to_name",
            "product_name",
            "bom_number",
            "notes",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "status",
            "actual_start_date",
            "actual_end_date",
            "assigned_to_name",
            "product_name",
            "bom_number",
            "created_at",
            "updated_at",
        ]

    def validate(self, attrs):
        product = attrs.get("product") or getattr(self.instance, "product", None)
        bom = attrs.get("bom") or getattr(self.instance, "bom", None)
        if bom and product and bom.product_id != product.pk:
            raise serializers.ValidationError({"bom": "BOM does not belong to the selected product."})
        return attrs


class BatchManufacturingRecordSerializer(serializers.ModelSerializer):
    product_name = serializers.CharField(source="product.name", read_only=True)
    prepared_by_name = serializers.CharField(source="prepared_by.username", read_only=True)
    reviewed_by_name = serializers.CharField(source="reviewed_by.username", read_only=True)

    class Meta:
        model = BatchManufacturingRecord
        fields = [
            "id",
            "organization",
            "bmr_number",
            "production_order",
            "product",
            "batch",
            "batch_size",
            "yield_quantity",
            "manufacturing_date",
            "status",
            "steps_summary",
            "quality_check_results",
            "deviations_noted",
            "prepared_by",
            "prepared_by_name",
            "reviewed_by",
            "reviewed_by_name",
            "approved_at",
            "product_name",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "prepared_by",
            "reviewed_by",
            "status",
            "approved_at",
            "product_name",
            "prepared_by_name",
            "reviewed_by_name",
            "created_at",
            "updated_at",
        ]

    def validate(self, attrs):
        product = attrs.get("product") or getattr(self.instance, "product", None)
        batch = attrs.get("batch") or getattr(self.instance, "batch", None)
        order = attrs.get("production_order") or getattr(self.instance, "production_order", None)
        if batch and product and batch.product_id != product.pk:
            raise serializers.ValidationError({"batch": "Batch does not belong to the selected product."})
        if order and product and order.product_id != product.pk:
            raise serializers.ValidationError({"production_order": "Order does not belong to the selected product."})
        if order and batch and order.bom_id:
            if order.bom.product_id != batch.product_id:
                raise serializers.ValidationError({"production_order": "Order BOM does not match the selected batch product."})
        return attrs


class MaterialIssueSerializer(serializers.ModelSerializer):
    material_name = serializers.CharField(source="material_product.name", read_only=True)

    class Meta:
        model = MaterialIssue
        fields = [
            "id",
            "production_order",
            "material_product",
            "material_name",
            "batch",
            "quantity_issued",
            "unit",
            "issued_by",
            "issued_at",
            "notes",
        ]
        read_only_fields = ["id", "issued_by", "issued_at", "material_name"]

    def validate(self, attrs):
        batch = attrs.get("batch") or getattr(self.instance, "batch", None)
        material_product = attrs.get("material_product") or getattr(self.instance, "material_product", None)
        if batch and material_product and batch.product_id != material_product.pk:
            raise serializers.ValidationError({"batch": "Batch does not belong to the issued material product."})
        return attrs
