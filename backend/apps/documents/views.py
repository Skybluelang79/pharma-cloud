import os

from django.http import FileResponse
from rest_framework import status, viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.parsers import FormParser, MultiPartParser
from rest_framework.permissions import AllowAny, IsAuthenticated
from apps.accounts.permissions import ModuleRolePermission
from rest_framework.response import Response

from .models import Document, DocumentApproval, DocumentVersion, TrainingRecord
from .serializers import (
    DocumentApprovalSerializer,
    DocumentSerializer,
    DocumentVersionSerializer,
    TrainingRecordSerializer,
)
from .services import MAX_UPLOAD_SIZE, make_effective, record_decision


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response({
        "app": "documents",
        "status": "ready",
        "endpoints": ["/records/", "/versions/", "/approvals/", "/training/", "/summary/"],
    })


class DocumentViewSet(viewsets.ModelViewSet):
    queryset = Document.objects.select_related("organization", "owner").prefetch_related("versions", "approvals").all()
    serializer_class = DocumentSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "documents"

    @action(detail=True, methods=["post"], url_path="effective", permission_classes=[IsAuthenticated, ModuleRolePermission])
    def effective(self, request, pk=None):
        document = self.get_object()
        ready, error = make_effective(document)
        if not ready:
            return Response({"detail": error}, status=status.HTTP_400_BAD_REQUEST)
        return Response(DocumentSerializer(document, context={"request": request}).data)


class DocumentVersionViewSet(viewsets.ModelViewSet):
    queryset = DocumentVersion.objects.select_related("document", "created_by").all()
    serializer_class = DocumentVersionSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "documents"

    def perform_create(self, serializer):
        serializer.save(created_by=self.request.user if self.request.user.is_authenticated else None)

    @action(detail=True, methods=["post"], url_path="upload", parser_classes=[MultiPartParser, FormParser], permission_classes=[IsAuthenticated, ModuleRolePermission])
    def upload(self, request, pk=None):
        version = self.get_object()
        uploaded = request.FILES.get("file")
        if uploaded is None:
            return Response({"detail": "No file was provided."}, status=status.HTTP_400_BAD_REQUEST)
        if uploaded.size > MAX_UPLOAD_SIZE:
            return Response({"detail": "File exceeds the 20MB size limit."}, status=status.HTTP_400_BAD_REQUEST)
        version.file = uploaded
        version.save(update_fields=["file"])
        return Response(self.get_serializer(version).data)

    @action(detail=True, methods=["get"], url_path="download", permission_classes=[IsAuthenticated, ModuleRolePermission])
    def download(self, request, pk=None):
        version = self.get_object()
        if not version.file:
            return Response({"detail": "No file is attached to this version."}, status=status.HTTP_400_BAD_REQUEST)
        filename = os.path.basename(version.file.name)
        handle = version.file.open("rb")
        return FileResponse(handle, as_attachment=True, filename=filename)


class DocumentApprovalViewSet(viewsets.ModelViewSet):
    queryset = DocumentApproval.objects.select_related("document", "version", "approver").all()
    serializer_class = DocumentApprovalSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "documents"

    def _decide(self, request, decision):
        approval = self.get_object()
        comments = request.data.get("comments") if hasattr(request.data, "get") else None
        done, error = record_decision(approval, request.user, decision, comments)
        if not done:
            return Response({"detail": error}, status=status.HTTP_400_BAD_REQUEST)
        return Response(self.get_serializer(approval).data)

    @action(detail=True, methods=["post"], url_path="approve", permission_classes=[IsAuthenticated, ModuleRolePermission])
    def approve(self, request, pk=None):
        return self._decide(request, "approved")

    @action(detail=True, methods=["post"], url_path="reject", permission_classes=[IsAuthenticated, ModuleRolePermission])
    def reject(self, request, pk=None):
        return self._decide(request, "rejected")


class TrainingRecordViewSet(viewsets.ModelViewSet):
    queryset = TrainingRecord.objects.select_related("document", "trainee", "trainer").all()
    serializer_class = TrainingRecordSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "documents"


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def summary(request):
    return Response({
        "total_documents": Document.objects.count(),
        "effective_documents": Document.objects.filter(status="effective").count(),
        "pending_approvals": DocumentApproval.objects.filter(status="pending").count(),
        "pending_training": TrainingRecord.objects.filter(status__in=["assigned", "in_progress", "overdue"]).count(),
    })

# RBAC module marker for function-based summary views
try:
    summary.module_name = "documents"
    if hasattr(summary, 'cls'):
        summary.cls.module_name = "documents"
except Exception:
    pass
