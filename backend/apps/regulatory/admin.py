from django.contrib import admin
from .models import DrugLicense, ProductRegistration, RegulatorySubmission


@admin.register(ProductRegistration)
class ProductRegistrationAdmin(admin.ModelAdmin):
    list_display = ("registration_number", "product_name", "regulatory_authority", "country", "status", "expiry_date")
    list_filter = ("status", "regulatory_authority", "country")
    search_fields = ("registration_number", "product_name", "dossier_reference")


@admin.register(RegulatorySubmission)
class RegulatorySubmissionAdmin(admin.ModelAdmin):
    list_display = ("submission_number", "title", "submission_type", "regulatory_authority", "status", "submission_date")
    list_filter = ("status", "submission_type", "regulatory_authority")
    search_fields = ("submission_number", "title", "reference_number")


@admin.register(DrugLicense)
class DrugLicenseAdmin(admin.ModelAdmin):
    list_display = ("license_number", "license_type", "holder_name", "issuing_authority", "status", "expiry_date")
    list_filter = ("status", "license_type", "issuing_authority")
    search_fields = ("license_number", "holder_name")

