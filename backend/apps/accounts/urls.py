from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"users", views.UserAdminViewSet, basename="user-admin")

urlpatterns = [
    path("", views.index, name="accounts-index"),
    path("register/", views.register, name="accounts-register"),
    path("password-reset/", views.password_reset_request, name="accounts-password-reset"),
    path("password-reset/confirm/", views.password_reset_confirm, name="accounts-password-reset-confirm"),
    path("token/", views.ThrottledTokenObtainPairView.as_view(), name="token-obtain-pair"),
    path("token/refresh/", views.ThrottledTokenRefreshView.as_view(), name="token-refresh"),
    path("token/verify/", views.ThrottledTokenVerifyView.as_view(), name="token-verify"),
    path("logout/", views.logout, name="accounts-logout"),
    path("me/", views.me, name="accounts-me"),
    path("roles/", views.roles_list, name="accounts-roles"),
    path("", include(router.urls)),
]

