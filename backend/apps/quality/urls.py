from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"deviations", views.DeviationViewSet, basename="deviation")
router.register(r"capas", views.CAPAViewSet, basename="capa")
router.register(r"change-controls", views.ChangeControlViewSet, basename="change-control")
router.register(r"inspections", views.QualityInspectionViewSet, basename="inspection")

urlpatterns = [
    path("", views.index, name="quality-index"),
    path("summary/", views.summary, name="quality-summary"),
    path("", include(router.urls)),
]

