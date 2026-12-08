from django.urls import include, path
from rest_framework.routers import DefaultRouter

from . import views

router = DefaultRouter()
router.register(r"threads", views.ChatThreadViewSet, basename="support-thread")

urlpatterns = [
    path("status/", views.index, name="support-index"),
    path("", include(router.urls)),
]
