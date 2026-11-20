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
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "created_by"]


class ResearchSiteSerializer(serializers.ModelSerializer):
    study_title = serializers.CharField(source="study.title", read_only=True)

    class Meta:
        model = ResearchSite
        fields = "__all__"
        read_only_fields = ["id", "created_at"]


class InvestigatorSerializer(serializers.ModelSerializer):
    study_title = serializers.CharField(source="study.title", read_only=True)
    site_name = serializers.CharField(source="site.name", read_only=True)

    class Meta:
        model = Investigator
        fields = "__all__"
        read_only_fields = ["id", "created_at"]


class StudyParticipantSerializer(serializers.ModelSerializer):
    study_title = serializers.CharField(source="study.title", read_only=True)
    site_name = serializers.CharField(source="site.name", read_only=True)

    class Meta:
        model = StudyParticipant
        fields = "__all__"
        read_only_fields = ["id", "created_at"]


class StudyMilestoneSerializer(serializers.ModelSerializer):
    class Meta:
        model = StudyMilestone
        fields = "__all__"
        read_only_fields = ["id"]


class StudyDocumentSerializer(serializers.ModelSerializer):
    uploaded_by_name = serializers.CharField(source="uploaded_by.username", read_only=True)

    class Meta:
        model = StudyDocument
        fields = "__all__"
        read_only_fields = ["id", "created_at", "uploaded_by"]


class AdverseEventSerializer(serializers.ModelSerializer):
    study_title = serializers.CharField(source="study.title", read_only=True)
    reported_by_name = serializers.CharField(source="reported_by.username", read_only=True)

    class Meta:
        model = AdverseEvent
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at", "reported_by"]

