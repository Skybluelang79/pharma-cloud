from rest_framework import serializers
from django.urls import reverse

from .models import Document, DocumentApproval, DocumentVersion, TrainingRecord


class DocumentVersionSerializer(serializers.ModelSerializer):
    created_by_name = serializers.CharField(source="created_by.username", read_only=True)
    file = serializers.SerializerMethodField()
    file_url = serializers.SerializerMethodField()

    class Meta:
        model = DocumentVersion
        fields = [
            "id",
            "document",
            "version",
            "change_summary",
            "file_reference",
            "file",
            "file_url",
            "created_by",
            "created_by_name",
            "created_at",
        ]
        read_only_fields = ["id", "created_at", "created_by", "file", "file_url"]

    def get_file(self, obj):
        return obj.file.name if obj.file else None

    def get_file_url(self, obj):
        if not obj.file:
            return None
        return reverse("document-version-download", args=[obj.pk])


class DocumentApprovalSerializer(serializers.ModelSerializer):
    approver_name = serializers.CharField(source="approver.username", read_only=True)

    class Meta:
        model = DocumentApproval
        fields = [
            "id",
            "document",
            "version",
            "approver",
            "approver_name",
            "role",
            "status",
            "comments",
            "signed_at",
            "signature_meaning",
            "created_at",
        ]
        read_only_fields = [
            "id",
            "created_at",
            "approver",
            "status",
            "signed_at",
            "signature_meaning",
        ]


class DocumentSerializer(serializers.ModelSerializer):
    owner_name = serializers.CharField(source="owner.username", read_only=True)
    versions = DocumentVersionSerializer(many=True, read_only=True)
    approvals = DocumentApprovalSerializer(many=True, read_only=True)

    class Meta:
        model = Document
        fields = [
            "id",
            "organization",
            "document_number",
            "title",
            "document_type",
            "department",
            "status",
            "current_version",
            "effective_date",
            "review_due_date",
            "expiry_date",
            "description",
            "owner",
            "owner_name",
            "versions",
            "approvals",
            "created_at",
            "updated_at",
        ]
        read_only_fields = ["id", "created_at", "updated_at", "status"]


class TrainingRecordSerializer(serializers.ModelSerializer):
    document_number = serializers.CharField(source="document.document_number", read_only=True)
    document_title = serializers.CharField(source="document.title", read_only=True)
    trainee_name = serializers.CharField(source="trainee.username", read_only=True)
    trainer_name = serializers.CharField(source="trainer.username", read_only=True)

    class Meta:
        model = TrainingRecord
        fields = [
            "id",
            "document",
            "document_number",
            "document_title",
            "trainee",
            "trainee_name",
            "status",
            "assigned_date",
            "due_date",
            "completed_date",
            "score",
            "trainer",
            "trainer_name",
            "notes",
            "created_at",
        ]
        read_only_fields = ["id", "created_at"]
