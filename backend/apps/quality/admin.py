from django.contrib import admin
from .models import CAPA, ChangeControl, Deviation, QualityInspection


@admin.register(Deviation)
class DeviationAdmin(admin.ModelAdmin):
    list_display = ("deviation_number", "title", "severity", "status", "department", "due_date", "reported_by")
    list_filter = ("status", "severity", "department")
    search_fields = ("deviation_number", "title", "description")


@admin.register(CAPA)
class CAPAAdmin(admin.ModelAdmin):
    list_display = ("capa_number", "title", "capa_type", "status", "owner", "due_date")
    list_filter = ("status", "capa_type")
    search_fields = ("capa_number", "title", "source")


@admin.register(ChangeControl)
class ChangeControlAdmin(admin.ModelAdmin):
    list_display = ("change_number", "title", "change_type", "status", "requested_by", "implementation_date")
    list_filter = ("status", "change_type")
    search_fields = ("change_number", "title", "affected_areas")


@admin.register(QualityInspection)
class QualityInspectionAdmin(admin.ModelAdmin):
    list_display = ("inspection_number", "title", "inspection_type", "result", "inspector", "inspection_date")
    list_filter = ("inspection_type", "result")
    search_fields = ("inspection_number", "title")

