from django.urls import include, path
from rest_framework.routers import DefaultRouter
from rest_framework_simplejwt.views import TokenObtainPairView, TokenRefreshView, TokenVerifyView
from . import views

router = DefaultRouter()
router.register(r"users", views.UserAdminViewSet, basename="user-admin")

urlpatterns = [
    path("", views.index, name="accounts-index"),
    path("register/", views.register, name="accounts-register"),
    path("token/", TokenObtainPairView.as_view(), name="token-obtain-pair"),
    path("token/refresh/", TokenRefreshView.as_view(), name="token-refresh"),
    path("token/verify/", TokenVerifyView.as_view(), name="token-verify"),
    path("logout/", views.logout, name="accounts-logout"),
    path("me/", views.me, name="accounts-me"),
    path("roles/", views.roles_list, name="accounts-roles"),
    path("", include(router.urls)),
]

