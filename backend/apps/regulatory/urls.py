from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"registrations", views.ProductRegistrationViewSet, basename="registration")
router.register(r"submissions", views.RegulatorySubmissionViewSet, basename="submission")
router.register(r"licenses", views.DrugLicenseViewSet, basename="license")

urlpatterns = [
    path("", views.index, name="regulatory-index"),
    path("summary/", views.summary, name="regulatory-summary"),
    path("", include(router.urls)),
]

