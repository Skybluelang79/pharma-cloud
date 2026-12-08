from django.contrib import admin
from django.urls import include, path
from django.http import JsonResponse
from drf_spectacular.views import SpectacularAPIView, SpectacularSwaggerView
from rest_framework.permissions import IsAuthenticated


def health(request):
    return JsonResponse({"status": "ok", "service": "pharma-cloud-api"})


urlpatterns = [
    path("admin/", admin.site.urls),
    path("api/schema/", SpectacularAPIView.as_view(permission_classes=[IsAuthenticated]), name="schema"),
    path("api/docs/", SpectacularSwaggerView.as_view(url_name="schema", permission_classes=[IsAuthenticated]), name="swagger-ui"),
    path("api/health/", health),
    path("api/accounts/", include("apps.accounts.urls")),
    path("api/organizations/", include("apps.organizations.urls")),
    path("api/inventory/", include("apps.inventory.urls")),
    path("api/quality/", include("apps.quality.urls")),
    path("api/regulatory/", include("apps.regulatory.urls")),
    path("api/manufacturing/", include("apps.manufacturing.urls")),
    path("api/clinical/", include("apps.clinical.urls")),
    path("api/distribution/", include("apps.distribution.urls")),
    path("api/documents/", include("apps.documents.urls")),
    path("api/crm/", include("apps.crm.urls")),
    path("api/audit/", include("apps.audit.urls")),
    path("api/notifications/", include("apps.notifications.urls")),
    path("api/support/", include("apps.support.urls")),
    path("api/ai/", include("apps.ai.urls")),
]
