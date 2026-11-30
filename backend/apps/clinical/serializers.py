from rest_framework import serializers

from .models import (
    AdverseEvent,
    ClinicalStudy,
    Investigator,
    ResearchSite,
    StudyDocument,
    StudyMilestone,
    StudyParticipant,
)


class ClinicalStudySerializer(serializers.ModelSerializer):
    created_by_name = serializers.CharField(source="created_by.username", read_only=True)

    class Meta:
        model = ClinicalStudy
        fields = [
            "id",
            "organization",
            "study_id",
            "title",
            "protocol_number",
            "phase",
            "therapeutic_area",
            "sponsor",
            "principal_investigator",
            "status",
            "start_date",
            "end_date",
            "target_enrollment",
            "description",
            "created_by",
            "created_by_name",
            "created_at",
            "updated_at",
        ]
        read_only_fields = ["id", "organization", "created_by", "created_at", "updated_at"]


class ResearchSiteSerializer(serializers.ModelSerializer):
    study_title = serializers.CharField(source="study.title", read_only=True)

    class Meta:
        model = ResearchSite
        fields = [
            "id",
            "study",
            "site_number",
            "name",
            "institution",
            "country",
            "city",
            "address",
            "status",
            "activation_date",
            "contact_name",
            "contact_email",
            "study_title",
            "created_at",
        ]
        read_only_fields = ["id", "study_title", "created_at"]


class InvestigatorSerializer(serializers.ModelSerializer):
    study_title = serializers.CharField(source="study.title", read_only=True)
    site_name = serializers.CharField(source="site.name", read_only=True)

    class Meta:
        model = Investigator
        fields = [
            "id",
            "study",
            "site",
            "name",
            "role",
            "specialty",
            "email",
            "phone",
            "is_active",
            "study_title",
            "site_name",
            "created_at",
        ]
        read_only_fields = ["id", "study_title", "site_name", "created_at"]

    def validate(self, attrs):
        study = attrs.get("study") or getattr(self.instance, "study", None)
        site = attrs.get("site") or getattr(self.instance, "site", None)
        if site and study and site.study_id != study.pk:
            raise serializers.ValidationError({"site": "Site does not belong to the selected study."})
        return attrs


class StudyParticipantSerializer(serializers.ModelSerializer):
    study_title = serializers.CharField(source="study.title", read_only=True)
    site_name = serializers.CharField(source="site.name", read_only=True)

    class Meta:
        model = StudyParticipant
        fields = [
            "id",
            "study",
            "site",
            "participant_id",
            "initials",
            "status",
            "enrollment_date",
            "completion_date",
            "notes",
            "study_title",
            "site_name",
            "created_at",
        ]
        read_only_fields = ["id", "study_title", "site_name", "created_at"]

    def validate(self, attrs):
        study = attrs.get("study") or getattr(self.instance, "study", None)
        site = attrs.get("site") or getattr(self.instance, "site", None)
        if site and study and site.study_id != study.pk:
            raise serializers.ValidationError({"site": "Site does not belong to the selected study."})
        return attrs


class StudyMilestoneSerializer(serializers.ModelSerializer):
    class Meta:
        model = StudyMilestone
        fields = [
            "id",
            "study",
            "name",
            "description",
            "planned_date",
            "actual_date",
            "status",
        ]
        read_only_fields = ["id"]


class StudyDocumentSerializer(serializers.ModelSerializer):
    uploaded_by_name = serializers.CharField(source="uploaded_by.username", read_only=True)

    class Meta:
        model = StudyDocument
        fields = [
            "id",
            "study",
            "title",
            "document_type",
            "version",
            "document_date",
            "notes",
            "uploaded_by",
            "uploaded_by_name",
            "created_at",
        ]
        read_only_fields = ["id", "uploaded_by", "uploaded_by_name", "created_at"]


class AdverseEventSerializer(serializers.ModelSerializer):
    study_title = serializers.CharField(source="study.title", read_only=True)
    reported_by_name = serializers.CharField(source="reported_by.username", read_only=True)

    class Meta:
        model = AdverseEvent
        fields = [
            "id",
            "study",
            "site",
            "participant",
            "event_number",
            "event_term",
            "description",
            "onset_date",
            "resolution_date",
            "severity",
            "seriousness",
            "related_to_drug",
            "status",
            "reported_by",
            "reported_by_name",
            "study_title",
            "created_at",
            "updated_at",
        ]
        read_only_fields = [
            "id",
            "reported_by",
            "reported_by_name",
            "study_title",
            "created_at",
            "updated_at",
        ]

    def validate(self, attrs):
        study = attrs.get("study") or getattr(self.instance, "study", None)
        site = attrs.get("site") or getattr(self.instance, "site", None)
        participant = attrs.get("participant") or getattr(self.instance, "participant", None)
        if site and study and site.study_id != study.pk:
            raise serializers.ValidationError({"site": "Site does not belong to the selected study."})
        if participant and study and participant.study_id != study.pk:
            raise serializers.ValidationError({"participant": "Participant does not belong to the selected study."})
        if participant and site and participant.site_id and participant.site_id != site.pk:
            raise serializers.ValidationError({"participant": "Participant is enrolled at a different site."})
        return attrs
