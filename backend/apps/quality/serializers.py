from rest_framework import serializers
from .models import CAPA, ChangeControl, Deviation, QualityInspection


class DeviationSerializer(serializers.ModelSerializer):
    reported_by_name = serializers.CharField(source="reported_by.username", read_only=True)
    assigned_to_name = serializers.CharField(source="assigned_to.username", read_only=True)

    class Meta:
        model = Deviation
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "reported_by", "assigned_to", "status", "closed_at"]


class CAPASerializer(serializers.ModelSerializer):
    owner_name = serializers.CharField(source="owner.username", read_only=True)

    class Meta:
        model = CAPA
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "owner", "status", "completed_date"]


class ChangeControlSerializer(serializers.ModelSerializer):
    requested_by_name = serializers.CharField(source="requested_by.username", read_only=True)
    approved_by_name = serializers.CharField(source="approved_by.username", read_only=True)

    class Meta:
        model = ChangeControl
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "requested_by", "approved_by", "status"]


class QualityInspectionSerializer(serializers.ModelSerializer):
    inspector_name = serializers.CharField(source="inspector.username", read_only=True)

    class Meta:
        model = QualityInspection
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "inspector", "result"]

