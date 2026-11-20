from rest_framework import serializers
from .models import DrugLicense, ProductRegistration, RegulatorySubmission


class ProductRegistrationSerializer(serializers.ModelSerializer):
    responsible_person_name = serializers.CharField(source="responsible_person.username", read_only=True)
    product_display = serializers.CharField(source="product.name", read_only=True)

    class Meta:
        model = ProductRegistration
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "responsible_person", "status", "approval_date"]


class RegulatorySubmissionSerializer(serializers.ModelSerializer):
    prepared_by_name = serializers.CharField(source="prepared_by.username", read_only=True)
    registration_number_ref = serializers.CharField(source="registration.registration_number", read_only=True)

    class Meta:
        model = RegulatorySubmission
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "prepared_by", "status", "decision_date"]


class DrugLicenseSerializer(serializers.ModelSerializer):
    managed_by_name = serializers.CharField(source="managed_by.username", read_only=True)

    class Meta:
        model = DrugLicense
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "managed_by", "status"]

