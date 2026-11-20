from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"products", views.ProductViewSet, basename="product")
router.register(r"warehouses", views.WarehouseViewSet, basename="warehouse")
router.register(r"batches", views.BatchViewSet, basename="batch")
router.register(r"movements", views.StockMovementViewSet, basename="stock-movement")

urlpatterns = [
    path("", views.index, name="inventory-index"),
    path("", include(router.urls)),
]
