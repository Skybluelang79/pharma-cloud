from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"records", views.OrganizationViewSet, basename="organization")

urlpatterns = [
    path("", views.index, name="organizations-index"),
    path("", include(router.urls)),
]

