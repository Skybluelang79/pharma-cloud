import binascii
import logging

from django.conf import settings
from django.contrib.auth import get_user_model
from django.contrib.auth.password_validation import validate_password
from django.contrib.auth.tokens import default_token_generator
from django.core.exceptions import ValidationError as DjangoValidationError
from django.core.mail import send_mail
from django.utils import timezone
from django.utils.encoding import force_bytes, force_str
from django.utils.http import urlsafe_base64_decode, urlsafe_base64_encode
from rest_framework import status, viewsets
from rest_framework.decorators import action, api_view, permission_classes, throttle_scope
from rest_framework.permissions import AllowAny, IsAuthenticated
from rest_framework.response import Response
from rest_framework_simplejwt.exceptions import TokenError
from rest_framework_simplejwt.token_blacklist.models import BlacklistedToken, OutstandingToken
from rest_framework_simplejwt.tokens import RefreshToken
from rest_framework_simplejwt.views import TokenObtainPairView, TokenRefreshView, TokenVerifyView

from .permissions import IsAdminOrCompanyAdmin
from .roles import ALL_ROLES, SUPER_ADMIN, is_super_admin
from .serializers import RegisterSerializer, RoleSerializer, UserRoleUpdateSerializer, UserSerializer

User = get_user_model()
logger = logging.getLogger(__name__)


def _revoke_user_tokens(user):
    outstanding = OutstandingToken.objects.filter(user=user, expires_at__gt=timezone.now())
    for token in outstanding:
        BlacklistedToken.objects.get_or_create(token=token)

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
    return Response({"app": "accounts", "status": "ready", "endpoints": ["/register/", "/password-reset/", "/password-reset/confirm/", "/token/", "/token/refresh/", "/me/", "/roles/", "/users/"]})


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


@api_view(["POST"])
@permission_classes([AllowAny])
@throttle_scope("password_reset")
def password_reset_request(request):
    email = str(request.data.get("email", "")).strip()
    users = User.objects.filter(email__iexact=email, is_active=True) if email else User.objects.none()
    response_body = {
        "detail": "If an account exists for that email, a password reset link has been sent."
    }
    for user in users:
        uid = urlsafe_base64_encode(force_bytes(user.pk))
        token = default_token_generator.make_token(user)
        reset_path = f"/reset_password.php?uid={uid}&token={token}"
        reset_url = f"{settings.FRONTEND_URL.rstrip('/')}{reset_path}"
        if settings.DEBUG:
            response_body["uid"] = uid
            response_body["token"] = token
            response_body["reset_url"] = reset_path
            continue
        try:
            send_mail(
                "Reset your Pharma Cloud password",
                f"Use this link to reset your password: {reset_url}\n\nIf you did not request it, ignore this email.",
                settings.DEFAULT_FROM_EMAIL,
                [user.email],
                fail_silently=False,
            )
        except Exception:
            logger.exception("Password reset email failed for user id %s", user.pk)
    return Response(response_body)


@api_view(["POST"])
@permission_classes([AllowAny])
@throttle_scope("password_reset")
def password_reset_confirm(request):
    uid = request.data.get("uid")
    token = request.data.get("token")
    password = request.data.get("password")
    try:
        user_id = force_str(urlsafe_base64_decode(uid))
        user = User.objects.get(pk=user_id, is_active=True)
    except (TypeError, ValueError, OverflowError, binascii.Error, User.DoesNotExist):
        return Response(
            {"detail": "Invalid or expired password reset link."},
            status=status.HTTP_400_BAD_REQUEST,
        )
    if not isinstance(token, str) or not default_token_generator.check_token(user, token):
        return Response(
            {"detail": "Invalid or expired password reset link."},
            status=status.HTTP_400_BAD_REQUEST,
        )
    if not isinstance(password, str) or not password:
        return Response(
            {"password": ["A new password is required."]},
            status=status.HTTP_400_BAD_REQUEST,
        )
    try:
        validate_password(password, user)
    except DjangoValidationError as exc:
        return Response({"password": list(exc.messages)}, status=status.HTTP_400_BAD_REQUEST)
    user.set_password(password)
    user.save(update_fields=["password"])
    _revoke_user_tokens(user)
    return Response({"detail": "Password reset successfully."})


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

