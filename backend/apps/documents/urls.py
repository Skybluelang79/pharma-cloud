from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"records", views.DocumentViewSet, basename="document")
router.register(r"versions", views.DocumentVersionViewSet, basename="document-version")
router.register(r"approvals", views.DocumentApprovalViewSet, basename="document-approval")
router.register(r"training", views.TrainingRecordViewSet, basename="training-record")

urlpatterns = [
    path("", views.index, name="documents-index"),
    path("summary/", views.summary, name="documents-summary"),
    path("", include(router.urls)),
]

