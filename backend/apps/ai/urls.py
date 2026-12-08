from django.urls import include, path
from rest_framework.routers import DefaultRouter

from . import views

router = DefaultRouter()
router.register(r"conversations", views.AIConversationViewSet, basename="ai-conversation")

urlpatterns = [
    path("status/", views.index, name="ai-index"),
    path("chat/", views.chat, name="ai-chat"),
    path("", include(router.urls)),
]
