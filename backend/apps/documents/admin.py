from django.contrib import admin
from .models import Document, DocumentApproval, DocumentVersion, TrainingRecord


@admin.register(Document)
class DocumentAdmin(admin.ModelAdmin):
    list_display = ("document_number", "title", "document_type", "status", "current_version", "effective_date", "owner")
    list_filter = ("status", "document_type", "department")
    search_fields = ("document_number", "title")


@admin.register(DocumentVersion)
class DocumentVersionAdmin(admin.ModelAdmin):
    list_display = ("document", "version", "file_reference", "created_by", "created_at")
    search_fields = ("document__document_number", "version")


@admin.register(DocumentApproval)
class DocumentApprovalAdmin(admin.ModelAdmin):
    list_display = ("document", "version", "approver", "role", "status", "signed_at")
    list_filter = ("status", "role")


@admin.register(TrainingRecord)
class TrainingRecordAdmin(admin.ModelAdmin):
    list_display = ("document", "trainee", "status", "assigned_date", "due_date", "completed_date")
    list_filter = ("status",)
    search_fields = ("document__document_number", "trainee__username")

