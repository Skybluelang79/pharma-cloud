from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"boms", views.BillOfMaterialsViewSet, basename="bom")
router.register(r"bom-items", views.BOMItemViewSet, basename="bom-item")
router.register(r"equipment", views.EquipmentViewSet, basename="equipment")
router.register(r"orders", views.ProductionOrderViewSet, basename="production-order")
router.register(r"bmrs", views.BatchManufacturingRecordViewSet, basename="bmr")
router.register(r"material-issues", views.MaterialIssueViewSet, basename="material-issue")

urlpatterns = [
    path("", views.index, name="manufacturing-index"),
    path("summary/", views.summary, name="manufacturing-summary"),
    path("", include(router.urls)),
]

