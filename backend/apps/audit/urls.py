from django.urls import include, path
from rest_framework.routers import DefaultRouter

from . import views

router = DefaultRouter()
router.register(r"events", views.AuditEventViewSet, basename="audit-event")

urlpatterns = [
    path("", views.index, name="audit-index"),
    path("", include(router.urls)),
]
