from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"studies", views.ClinicalStudyViewSet, basename="clinical-study")
router.register(r"sites", views.ResearchSiteViewSet, basename="research-site")
router.register(r"investigators", views.InvestigatorViewSet, basename="investigator")
router.register(r"participants", views.StudyParticipantViewSet, basename="participant")
router.register(r"milestones", views.StudyMilestoneViewSet, basename="milestone")
router.register(r"documents", views.StudyDocumentViewSet, basename="clinical-document")
router.register(r"adverse-events", views.AdverseEventViewSet, basename="adverse-event")

urlpatterns = [
    path("", views.index, name="clinical-index"),
    path("summary/", views.summary, name="clinical-summary"),
    path("", include(router.urls)),
]

