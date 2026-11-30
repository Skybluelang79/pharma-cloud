from django.conf import settings
from django.contrib.auth import get_user_model
from rest_framework import status, viewsets
from rest_framework.decorators import action, api_view, permission_classes, throttle_scope
from rest_framework.permissions import AllowAny, IsAuthenticated
from rest_framework.response import Response
from rest_framework_simplejwt.exceptions import TokenError
from rest_framework_simplejwt.tokens import RefreshToken
from rest_framework_simplejwt.views import TokenObtainPairView, TokenRefreshView, TokenVerifyView

from .permissions import IsAdminOrCompanyAdmin
from .roles import ALL_ROLES, SUPER_ADMIN, is_super_admin
from .serializers import RegisterSerializer, RoleSerializer, UserRoleUpdateSerializer, UserSerializer

User = get_user_model()

ROLE_DESCRIPTIONS = {
    "Super Admin": "Entire platform configuration",
    "Company Admin": "Company users and settings",
    "Pharmacist": "Medicine and product records",
    "Quality Manager": "Quality and compliance",
    "Regulatory Officer": "Licenses and submissions",
    "Production Manager": "Manufacturing operations",
    "Warehouse Manager": "Inventory and stock",
    "Clinical Researcher": "Clinical studies",
    "Sales Representative": "CRM and customer records",
    "Auditor": "Read-only audit access",
    "Viewer": "Read-only access across operational modules",
}


class ThrottledTokenObtainPairView(TokenObtainPairView):
    throttle_scope = "auth"


class ThrottledTokenRefreshView(TokenRefreshView):
    throttle_scope = "auth"


class ThrottledTokenVerifyView(TokenVerifyView):
    throttle_scope = "auth"


@api_view(["GET"])
@permission_classes([AllowAny])
def index(request):
    return Response({"app": "accounts", "status": "ready", "endpoints": ["/register/", "/token/", "/token/refresh/", "/me/", "/roles/", "/users/"]})


@api_view(["POST"])
@permission_classes([AllowAny])
@throttle_scope("register")
def register(request):
    if not settings.ALLOW_PUBLIC_REGISTRATION:
        return Response(
            {"detail": "Public registration is disabled."},
            status=status.HTTP_403_FORBIDDEN,
        )
    serializer = RegisterSerializer(data=request.data)
    if serializer.is_valid():
        user = serializer.save()
        return Response(
            {"detail": "Account created.", "user": UserSerializer(user).data},
            status=status.HTTP_201_CREATED,
        )
    return Response(serializer.errors, status=status.HTTP_400_BAD_REQUEST)


@api_view(["GET"])
@permission_classes([IsAuthenticated])
def me(request):
    return Response(UserSerializer(request.user).data)


@api_view(["POST"])
@permission_classes([IsAuthenticated])
@throttle_scope("auth")
def logout(request):
    refresh = request.data.get("refresh")
    if not refresh:
        return Response({"detail": "Refresh token required."}, status=status.HTTP_400_BAD_REQUEST)
    try:
        token = RefreshToken(refresh)
    except (TokenError, TypeError, ValueError):
        return Response({"detail": "Invalid or expired refresh token."}, status=status.HTTP_400_BAD_REQUEST)
    token_user_id = token.payload.get("user_id")
    if token_user_id is None or str(token_user_id) != str(request.user.id):
        return Response(
            {"detail": "Refresh token does not belong to the current user."},
            status=status.HTTP_403_FORBIDDEN,
        )
    try:
        token.blacklist()
    except (TokenError, TypeError, ValueError):
        return Response({"detail": "Invalid or expired refresh token."}, status=status.HTTP_400_BAD_REQUEST)
    return Response(status=status.HTTP_205_RESET_CONTENT)


@api_view(["GET"])
@permission_classes([IsAuthenticated, IsAdminOrCompanyAdmin])
def roles_list(request):
    data = [{"name": r, "description": ROLE_DESCRIPTIONS.get(r, "")} for r in ALL_ROLES]
    return Response(RoleSerializer(data, many=True).data)


class UserAdminViewSet(viewsets.ReadOnlyModelViewSet):
    queryset = User.objects.all().order_by("id")
    serializer_class = UserSerializer
    permission_classes = [IsAuthenticated, IsAdminOrCompanyAdmin]
    module_name = "accounts"

    @action(detail=True, methods=["post", "put"], url_path="set-roles")
    def set_roles(self, request, pk=None):
        user = self.get_object()
        requested_roles = request.data.get("roles", []) if isinstance(request.data, dict) else []
        if not isinstance(requested_roles, list):
            requested_roles = []
        if not is_super_admin(request.user) and (
            SUPER_ADMIN in requested_roles
            or (request.user.pk is not None and request.user.pk == user.pk)
        ):
            return Response(
                {"detail": "Only Super Admin may assign Super Admin or change their own roles."},
                status=status.HTTP_403_FORBIDDEN,
            )
        serializer = UserRoleUpdateSerializer(
            data=request.data,
            context={"actor": request.user, "target": user},
        )
        serializer.is_valid(raise_exception=True)
        serializer.update(user, serializer.validated_data)
        return Response(UserSerializer(user).data)

