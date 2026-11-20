from django.contrib import admin
from .models import ColdChainLog, ProductRecall, PurchaseOrder, Shipment, Supplier


@admin.register(Supplier)
class SupplierAdmin(admin.ModelAdmin):
    list_display = ("supplier_code", "name", "country", "status", "qualification_status")
    list_filter = ("status", "country")
    search_fields = ("supplier_code", "name", "contact_person")


@admin.register(PurchaseOrder)
class PurchaseOrderAdmin(admin.ModelAdmin):
    list_display = ("po_number", "supplier", "status", "order_date", "expected_delivery_date", "total_amount")
    list_filter = ("status",)
    search_fields = ("po_number", "supplier__name")


@admin.register(Shipment)
class ShipmentAdmin(admin.ModelAdmin):
    list_display = ("shipment_number", "supplier", "status", "carrier", "tracking_number", "requires_cold_chain")
    list_filter = ("status", "requires_cold_chain")
    search_fields = ("shipment_number", "tracking_number", "carrier")


@admin.register(ColdChainLog)
class ColdChainLogAdmin(admin.ModelAdmin):
    list_display = ("shipment", "recorded_at", "temperature_c", "humidity_percent", "within_range", "location")
    list_filter = ("within_range",)


@admin.register(ProductRecall)
class ProductRecallAdmin(admin.ModelAdmin):
    list_display = ("recall_number", "product", "batch", "severity", "status", "initiated_date", "regulatory_notified")
    list_filter = ("severity", "status", "regulatory_notified")
    search_fields = ("recall_number", "product__name")

