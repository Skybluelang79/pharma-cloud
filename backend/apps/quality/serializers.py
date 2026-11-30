from rest_framework import serializers

from .models import CAPA, ChangeControl, Deviation, QualityInspection


class DeviationSerializer(serializers.ModelSerializer):
    reported_by_name = serializers.CharField(source="reported_by.username", read_only=True)
    assigned_to_name = serializers.CharField(source="assigned_to.username", read_only=True)

    class Meta:
        model = Deviation
        fields = [
            "id",
            "organization",
            "title",
            "deviation_number",
            "description",
            "department",
            "product",
            "batch",
            "severity",
            "status",
            "root_cause",
            "corrective_action",
            "preventive_action",
            "reported_by",
            "reported_by_name",
            "assigned_to",
            "assigned_to_name",
            "due_date",
            "closed_at",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "reported_by",
            "assigned_to",
            "status",
            "closed_at",
            "created_at",
            "updated_at",
        ]

    def validate(self, attrs):
        batch = attrs.get("batch") or getattr(self.instance, "batch", None)
        product = attrs.get("product") or getattr(self.instance, "product", None)
        if batch and product and batch.product_id != product.pk:
            raise serializers.ValidationError({"batch": "Batch does not belong to the selected product."})
        return attrs


class CAPASerializer(serializers.ModelSerializer):
    owner_name = serializers.CharField(source="owner.username", read_only=True)

    class Meta:
        model = CAPA
        fields = [
            "id",
            "organization",
            "capa_number",
            "title",
            "capa_type",
            "source",
            "deviation",
            "problem_description",
            "root_cause_analysis",
            "action_plan",
            "effectiveness_check",
            "status",
            "owner",
            "owner_name",
            "due_date",
            "completed_date",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "owner",
            "status",
            "completed_date",
            "created_at",
            "updated_at",
        ]


class ChangeControlSerializer(serializers.ModelSerializer):
    requested_by_name = serializers.CharField(source="requested_by.username", read_only=True)
    approved_by_name = serializers.CharField(source="approved_by.username", read_only=True)

    class Meta:
        model = ChangeControl
        fields = [
            "id",
            "organization",
            "change_number",
            "title",
            "change_type",
            "description",
            "justification",
            "impact_assessment",
            "affected_areas",
            "status",
            "requested_by",
            "requested_by_name",
            "approved_by",
            "approved_by_name",
            "implementation_date",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "requested_by",
            "approved_by",
            "status",
            "implementation_date",
            "created_at",
            "updated_at",
        ]


class QualityInspectionSerializer(serializers.ModelSerializer):
    inspector_name = serializers.CharField(source="inspector.username", read_only=True)

    class Meta:
        model = QualityInspection
        fields = [
            "id",
            "organization",
            "inspection_number",
            "inspection_type",
            "title",
            "product",
            "batch",
            "checklist",
            "findings",
            "result",
            "inspector",
            "inspector_name",
            "inspection_date",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "organization",
            "inspector",
            "result",
            "created_at",
            "updated_at",
        ]

    def validate(self, attrs):
        batch = attrs.get("batch") or getattr(self.instance, "batch", None)
        product = attrs.get("product") or getattr(self.instance, "product", None)
        if batch and product and batch.product_id != product.pk:
            raise serializers.ValidationError({"batch": "Batch does not belong to the selected product."})
        return attrs
