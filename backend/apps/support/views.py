from django.utils import timezone
from rest_framework import status, viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.permissions import IsAuthenticated
from rest_framework.response import Response

from apps.accounts.permissions import ModuleRolePermission
from apps.accounts.roles import get_user_role_names, is_super_admin

from .models import ChatMessage, ChatThread
from .serializers import ChatMessageSerializer, ChatThreadSerializer


STAFF_ROLES = {"Super Admin", "Company Admin"}


def _is_staff_user(user):
    names = set(get_user_role_names(user))
    return bool(user and (user.is_superuser or names.intersection(STAFF_ROLES)))


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def index(request):
    return Response({"app": "support", "status": "ready", "endpoints": ["/threads/", "/threads/<id>/messages/"]})


index.cls.module_name = "support"
index.module_name = "support"


class ChatThreadViewSet(viewsets.ModelViewSet):
    serializer_class = ChatThreadSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "support"
    http_method_names = ["get", "post", "patch", "head", "options"]

    def get_queryset(self):
        qs = ChatThread.objects.select_related("created_by", "assigned_to").prefetch_related("messages")
        if _is_staff_user(self.request.user):
            status_filter = self.request.query_params.get("status")
            if status_filter:
                qs = qs.filter(status=status_filter)
            mine = self.request.query_params.get("mine")
            if mine and mine.lower() in ("1", "true", "yes"):
                qs = qs.filter(created_by=self.request.user)
            return qs
        return qs.filter(created_by=self.request.user)

    def perform_create(self, serializer):
        serializer.save(created_by=self.request.user)

    @action(detail=True, methods=["get", "post"], url_path="messages")
    def messages(self, request, pk=None):
        thread = self.get_object()
        if request.method.lower() == "get":
            msgs = thread.messages.select_related("sender").all()
            if not _is_staff_user(request.user):
                msgs = msgs.filter(is_internal=False)
            return Response(ChatMessageSerializer(msgs, many=True).data)

        body = (request.data.get("body") or "").strip()
        if not body:
            return Response({"body": ["Message body is required."]}, status=status.HTTP_400_BAD_REQUEST)
        is_internal = bool(request.data.get("is_internal")) and _is_staff_user(request.user)
        sender_type = "staff" if _is_staff_user(request.user) and thread.created_by_id != request.user.id else "user"
        msg = ChatMessage.objects.create(
            thread=thread,
            sender=request.user,
            sender_type=sender_type,
            body=body[:5000],
            is_internal=is_internal,
        )
        thread.last_message_at = timezone.now()
        update_fields = ["last_message_at", "updated_at"]
        if sender_type == "staff" and thread.status == "open":
            thread.status = "pending"
            update_fields.append("status")
        thread.save(update_fields=update_fields)
        return Response(ChatMessageSerializer(msg).data, status=status.HTTP_201_CREATED)

    @action(detail=True, methods=["post"], url_path="status")
    def set_status(self, request, pk=None):
        thread = self.get_object()
        new_status = request.data.get("status")
        valid = {c[0] for c in ChatThread.STATUS_CHOICES}
        if new_status not in valid:
            return Response({"status": [f"Must be one of: {', '.join(sorted(valid))}"]}, status=status.HTTP_400_BAD_REQUEST)
        if not _is_staff_user(request.user) and thread.created_by_id != request.user.id:
            return Response({"detail": "Not allowed."}, status=status.HTTP_403_FORBIDDEN)
        if not _is_staff_user(request.user) and new_status not in {"closed", "open"}:
            return Response({"detail": "Not allowed."}, status=status.HTTP_403_FORBIDDEN)
        thread.status = new_status
        thread.save(update_fields=["status", "updated_at"])
        return Response(ChatThreadSerializer(thread).data)
