from django.urls import include, path
from rest_framework.routers import DefaultRouter

from . import views

router = DefaultRouter()
router.register(r"", views.NotificationViewSet, basename="notification")

urlpatterns = [
    path("status/", views.index, name="notifications-index"),
    path("", include(router.urls)),
]
