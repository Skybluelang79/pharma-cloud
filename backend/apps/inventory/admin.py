from django.contrib import admin
from .models import Batch, Product, StockMovement, Warehouse


@admin.register(Product)
class ProductAdmin(admin.ModelAdmin):
    list_display = ("name", "sku", "generic_name", "dosage_form", "strength", "organization", "is_active")
    list_filter = ("dosage_form", "is_active", "requires_cold_chain", "organization")
    search_fields = ("name", "generic_name", "sku", "manufacturer")


@admin.register(Warehouse)
class WarehouseAdmin(admin.ModelAdmin):
    list_display = ("name", "code", "location", "organization", "is_cold_storage", "is_active")
    list_filter = ("is_active", "is_cold_storage", "organization")
    search_fields = ("name", "code", "location")


@admin.register(Batch)
class BatchAdmin(admin.ModelAdmin):
    list_display = ("batch_number", "product", "warehouse", "expiry_date", "quantity_on_hand", "status")
    list_filter = ("status", "warehouse", "expiry_date")
    search_fields = ("batch_number", "lot_number", "product__name", "product__sku")


@admin.register(StockMovement)
class StockMovementAdmin(admin.ModelAdmin):
    list_display = ("created_at", "movement_type", "batch", "quantity", "from_warehouse", "to_warehouse", "performed_by")
    list_filter = ("movement_type", "created_at")
    search_fields = ("batch__batch_number", "reference", "reason")

