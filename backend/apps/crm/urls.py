from django.urls import include, path
from rest_framework.routers import DefaultRouter

from . import views

router = DefaultRouter()
router.register(r"accounts", views.AccountViewSet, basename="crm-account")
router.register(r"hcps", views.HcpViewSet, basename="crm-hcp")
router.register(r"representatives", views.RepresentativeViewSet, basename="crm-representative")
router.register(r"relationships", views.RelationshipViewSet, basename="crm-relationship")
router.register(r"catalog-items", views.CatalogItemViewSet, basename="crm-catalog-item")
router.register(r"support-cases", views.SupportCaseViewSet, basename="crm-support-case")

urlpatterns = [
    path("", views.index, name="crm-index"),
    path("summary/", views.summary, name="crm-summary"),
    path("", include(router.urls)),
]
