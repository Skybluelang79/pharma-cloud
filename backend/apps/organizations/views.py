from rest_framework import viewsets
from rest_framework.decorators import api_view, permission_classes
from rest_framework.permissions import AllowAny, IsAuthenticated
from rest_framework.response import Response

from apps.accounts.permissions import ModuleRolePermission

from .models import Organization
from .serializers import OrganizationSerializer


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response({"app": "organizations", "status": "ready"})


class OrganizationViewSet(viewsets.ModelViewSet):
    queryset = Organization.objects.all()
    serializer_class = OrganizationSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "organizations"

