from rest_framework import viewsets
from rest_framework.decorators import api_view, permission_classes
from rest_framework.permissions import AllowAny, IsAuthenticated
from apps.accounts.permissions import ModuleRolePermission
from rest_framework.response import Response

from .models import (
    AdverseEvent,
    ClinicalStudy,
    Investigator,
    ResearchSite,
    StudyDocument,
    StudyMilestone,
    StudyParticipant,
)
from .serializers import (
    AdverseEventSerializer,
    ClinicalStudySerializer,
    InvestigatorSerializer,
    ResearchSiteSerializer,
    StudyDocumentSerializer,
    StudyMilestoneSerializer,
    StudyParticipantSerializer,
)


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response({
        "app": "clinical",
        "status": "ready",
        "endpoints": ["/studies/", "/sites/", "/investigators/", "/participants/", "/milestones/", "/documents/", "/adverse-events/", "/summary/"],
    })


class ClinicalStudyViewSet(viewsets.ModelViewSet):
    queryset = ClinicalStudy.objects.select_related("organization", "created_by").all()
    serializer_class = ClinicalStudySerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "clinical"

    def perform_create(self, serializer):
        serializer.save(created_by=self.request.user if self.request.user.is_authenticated else None)


class ResearchSiteViewSet(viewsets.ModelViewSet):
    queryset = ResearchSite.objects.select_related("study").all()
    serializer_class = ResearchSiteSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "clinical"


class InvestigatorViewSet(viewsets.ModelViewSet):
    queryset = Investigator.objects.select_related("study", "site").all()
    serializer_class = InvestigatorSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "clinical"


class StudyParticipantViewSet(viewsets.ModelViewSet):
    queryset = StudyParticipant.objects.select_related("study", "site").all()
    serializer_class = StudyParticipantSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "clinical"


class StudyMilestoneViewSet(viewsets.ModelViewSet):
    queryset = StudyMilestone.objects.select_related("study").all()
    serializer_class = StudyMilestoneSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "clinical"


class StudyDocumentViewSet(viewsets.ModelViewSet):
    queryset = StudyDocument.objects.select_related("study", "uploaded_by").all()
    serializer_class = StudyDocumentSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "clinical"

    def perform_create(self, serializer):
        serializer.save(uploaded_by=self.request.user if self.request.user.is_authenticated else None)


class AdverseEventViewSet(viewsets.ModelViewSet):
    queryset = AdverseEvent.objects.select_related("study", "site", "participant", "reported_by").all()
    serializer_class = AdverseEventSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "clinical"

    def perform_create(self, serializer):
        serializer.save(reported_by=self.request.user if self.request.user.is_authenticated else None)


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def summary(request):
    return Response({
        "total_studies": ClinicalStudy.objects.count(),
        "active_studies": ClinicalStudy.objects.filter(status__in=["recruiting", "active"]).count(),
        "open_adverse_events": AdverseEvent.objects.exclude(status__in=["resolved", "closed"]).count(),
        "enrolled_participants": StudyParticipant.objects.filter(status__in=["enrolled", "active"]).count(),
    })

# RBAC module marker for function-based summary views
try:
    summary.module_name = "clinical"
    if hasattr(summary, 'cls'):
        summary.cls.module_name = "clinical"
except Exception:
    pass
