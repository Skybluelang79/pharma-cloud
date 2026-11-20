from django.contrib import admin
from .models import Organization


@admin.register(Organization)
class OrganizationAdmin(admin.ModelAdmin):
    list_display = ("name", "code", "license_number", "is_active", "created_at")
    list_filter = ("is_active",)
    search_fields = ("name", "code", "license_number")

