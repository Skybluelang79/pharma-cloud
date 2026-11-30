from rest_framework import serializers

from .models import DrugLicense, ProductRegistration, RegulatorySubmission


class ProductRegistrationSerializer(serializers.ModelSerializer):
    responsible_person_name = serializers.CharField(source="responsible_person.username", read_only=True)
    product_display = serializers.CharField(source="product.name", read_only=True)

    class Meta:
        model = ProductRegistration
        fields = [
            "id",
            "organization",
            "product",
            "registration_number",
            "product_name",
            "regulatory_authority",
            "country",
            "application_date",
            "approval_date",
            "expiry_date",
            "status",
            "dossier_reference",
            "notes",
            "responsible_person",
            "responsible_person_name",
            "product_display",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "responsible_person",
            "status",
            "approval_date",
            "created_at",
            "updated_at",
        ]


class RegulatorySubmissionSerializer(serializers.ModelSerializer):
    prepared_by_name = serializers.CharField(source="prepared_by.username", read_only=True)
    registration_number_ref = serializers.CharField(source="registration.registration_number", read_only=True)

    class Meta:
        model = RegulatorySubmission
        fields = [
            "id",
            "organization",
            "registration",
            "submission_number",
            "submission_type",
            "title",
            "regulatory_authority",
            "submission_date",
            "due_date",
            "decision_date",
            "status",
            "reference_number",
            "summary",
            "prepared_by",
            "prepared_by_name",
            "registration_number_ref",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "prepared_by",
            "status",
            "decision_date",
            "created_at",
            "updated_at",
        ]


class DrugLicenseSerializer(serializers.ModelSerializer):
    managed_by_name = serializers.CharField(source="managed_by.username", read_only=True)

    class Meta:
        model = DrugLicense
        fields = [
            "id",
            "organization",
            "license_number",
            "license_type",
            "holder_name",
            "issuing_authority",
            "country",
            "issue_date",
            "original_issue_date",
            "expiry_date",
            "status",
            "renewal_reminder_days",
            "notes",
            "managed_by",
            "managed_by_name",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "managed_by",
            "original_issue_date",
            "status",
            "created_at",
            "updated_at",
        ]

    def validate(self, attrs):
        issue_date = attrs.get("issue_date") or getattr(self.instance, "issue_date", None)
        expiry_date = attrs.get("expiry_date") or getattr(self.instance, "expiry_date", None)
        if issue_date and expiry_date and expiry_date <= issue_date:
            raise serializers.ValidationError({"expiry_date": "Expiry date must be after the issue date."})
        return attrs
