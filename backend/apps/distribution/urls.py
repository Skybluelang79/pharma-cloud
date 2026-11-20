from django.urls import include, path
from rest_framework.routers import DefaultRouter
from . import views

router = DefaultRouter()
router.register(r"suppliers", views.SupplierViewSet, basename="supplier")
router.register(r"purchase-orders", views.PurchaseOrderViewSet, basename="purchase-order")
router.register(r"shipments", views.ShipmentViewSet, basename="shipment")
router.register(r"cold-chain-logs", views.ColdChainLogViewSet, basename="cold-chain-log")
router.register(r"recalls", views.ProductRecallViewSet, basename="recall")

urlpatterns = [
    path("", views.index, name="distribution-index"),
    path("summary/", views.summary, name="distribution-summary"),
    path("", include(router.urls)),
]

