from django.contrib import admin
from .models import AdverseEvent, ClinicalStudy, Investigator, ResearchSite, StudyDocument, StudyMilestone, StudyParticipant


@admin.register(ClinicalStudy)
class ClinicalStudyAdmin(admin.ModelAdmin):
    list_display = ("study_id", "title", "phase", "status", "sponsor", "start_date")
    list_filter = ("phase", "status")
    search_fields = ("study_id", "title", "protocol_number", "sponsor")


@admin.register(ResearchSite)
class ResearchSiteAdmin(admin.ModelAdmin):
    list_display = ("site_number", "name", "study", "country", "status")
    list_filter = ("status", "country")
    search_fields = ("site_number", "name", "institution")


@admin.register(Investigator)
class InvestigatorAdmin(admin.ModelAdmin):
    list_display = ("name", "study", "site", "role", "is_active")
    list_filter = ("role", "is_active")
    search_fields = ("name", "email")


@admin.register(StudyParticipant)
class StudyParticipantAdmin(admin.ModelAdmin):
    list_display = ("participant_id", "study", "site", "status", "enrollment_date")
    list_filter = ("status",)
    search_fields = ("participant_id", "initials")


@admin.register(StudyMilestone)
class StudyMilestoneAdmin(admin.ModelAdmin):
    list_display = ("study", "name", "status", "planned_date", "actual_date")
    list_filter = ("status",)


@admin.register(StudyDocument)
class StudyDocumentAdmin(admin.ModelAdmin):
    list_display = ("title", "study", "document_type", "version", "document_date")
    list_filter = ("document_type",)
    search_fields = ("title",)


@admin.register(AdverseEvent)
class AdverseEventAdmin(admin.ModelAdmin):
    list_display = ("event_number", "event_term", "study", "severity", "seriousness", "status", "onset_date")
    list_filter = ("severity", "seriousness", "status")
    search_fields = ("event_number", "event_term")

