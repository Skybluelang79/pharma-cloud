from django.contrib import admin
from .models import BatchManufacturingRecord, BillOfMaterials, BOMItem, Equipment, MaterialIssue, ProductionOrder


class BOMItemInline(admin.TabularInline):
    model = BOMItem
    extra = 1


@admin.register(BillOfMaterials)
class BillOfMaterialsAdmin(admin.ModelAdmin):
    list_display = ("bom_number", "product", "version", "status", "effective_date")
    list_filter = ("status",)
    search_fields = ("bom_number", "product__name")
    inlines = [BOMItemInline]


@admin.register(Equipment)
class EquipmentAdmin(admin.ModelAdmin):
    list_display = ("equipment_code", "name", "equipment_type", "status", "next_maintenance_date")
    list_filter = ("status", "equipment_type")
    search_fields = ("equipment_code", "name")


@admin.register(ProductionOrder)
class ProductionOrderAdmin(admin.ModelAdmin):
    list_display = ("order_number", "product", "planned_quantity", "produced_quantity", "status", "priority", "planned_start_date")
    list_filter = ("status", "priority")
    search_fields = ("order_number", "product__name")


@admin.register(BatchManufacturingRecord)
class BatchManufacturingRecordAdmin(admin.ModelAdmin):
    list_display = ("bmr_number", "product", "batch", "status", "manufacturing_date", "prepared_by")
    list_filter = ("status",)
    search_fields = ("bmr_number", "product__name")


@admin.register(MaterialIssue)
class MaterialIssueAdmin(admin.ModelAdmin):
    list_display = ("production_order", "material_product", "batch", "quantity_issued", "issued_at")
    list_filter = ("issued_at",)

