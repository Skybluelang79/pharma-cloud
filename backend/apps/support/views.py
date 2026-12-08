from django.utils import timezone
from rest_framework import status, viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.permissions import IsAuthenticated
from rest_framework.response import Response

from apps.accounts.permissions import ModuleRolePermission
from apps.accounts.roles import get_user_role_names
from apps.ai.services import generate_assistant_reply

from .models import ChatMessage, ChatThread
from .serializers import ChatMessageSerializer, ChatThreadSerializer


STAFF_ROLES = {"Super Admin", "Company Admin"}


def _is_staff_user(user):
    names = set(get_user_role_names(user))
    return bool(user and (user.is_superuser or names.intersection(STAFF_ROLES)))


def _history_for_ai(thread, limit=12):
    messages = (
        thread.messages.exclude(sender_type="system")
        .exclude(is_internal=True)
        .order_by("-created_at", "-id")[:limit]
    )
    return [
        {"role": "user" if msg.sender_type == "user" else "assistant", "content": msg.body}
        for msg in reversed(list(messages))
    ]


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def index(request):
    return Response(
        {
            "app": "support",
            "status": "ready",
            "endpoints": [
                "/threads/",
                "/threads/<id>/messages/",
                "/threads/<id>/escalate/",
                "/threads/<id>/claim/",
            ],
        }
    )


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

    def _ai_should_reply(self, thread):
        return thread.status == "open" and thread.assigned_to_id is None

    @action(detail=True, methods=["get", "post"], url_path="messages")
    def messages(self, request, pk=None):
        thread = self.get_object()

        if request.method.lower() == "get":
            messages = thread.messages.select_related("sender").all()
            if not _is_staff_user(request.user):
                messages = messages.filter(is_internal=False)
            after = request.query_params.get("after")
            if after not in (None, ""):
                try:
                    after_id = int(after)
                except (TypeError, ValueError):
                    return Response({"after": ["Must be an integer message id."]}, status=status.HTTP_400_BAD_REQUEST)
                messages = messages.filter(id__gt=after_id)
            return Response(ChatMessageSerializer(messages, many=True).data)

        body = (request.data.get("body") or "").strip()
        if not body:
            return Response({"body": ["Message body is required."]}, status=status.HTTP_400_BAD_REQUEST)
        is_internal = bool(request.data.get("is_internal")) and _is_staff_user(request.user)
        sender_type = "staff" if _is_staff_user(request.user) and thread.created_by_id != request.user.id else "user"

        history = _history_for_ai(thread) if sender_type == "user" and not is_internal else []
        message = ChatMessage.objects.create(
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

        ai_message = None
        mode = None
        if sender_type == "user" and not is_internal and self._ai_should_reply(thread):
            reply, mode = generate_assistant_reply(body, history, user=request.user)
            ai_message = ChatMessage.objects.create(
                thread=thread,
                sender=None,
                sender_type="ai",
                body=(reply or "").strip()[:5000],
            )
            thread.last_message_at = timezone.now()
            thread.save(update_fields=["last_message_at", "updated_at"])

        return Response(
            {
                "message": ChatMessageSerializer(message).data,
                "reply": ChatMessageSerializer(ai_message).data if ai_message else None,
                "mode": mode,
                "status": thread.status,
            },
            status=status.HTTP_201_CREATED,
        )

    @action(detail=True, methods=["post"], url_path="escalate")
    def escalate(self, request, pk=None):
        thread = self.get_object()
        if not _is_staff_user(request.user) and thread.created_by_id != request.user.id:
            return Response({"detail": "Not allowed."}, status=status.HTTP_403_FORBIDDEN)
        if thread.status in ("resolved", "closed"):
            return Response({"detail": "This conversation is closed."}, status=status.HTTP_400_BAD_REQUEST)
        if thread.status == "pending" and thread.assigned_to_id is not None:
            return Response(
                {"status": thread.status, "assigned_to": thread.assigned_to_id, "message": None},
                status=status.HTTP_200_OK,
            )

        thread.status = "pending"
        thread.save(update_fields=["status", "updated_at"])
        notice = ChatMessage.objects.create(
            thread=thread,
            sender_type="system",
            body="A human support agent has been requested. The AI assistant will pause until an agent joins.",
        )
        thread.last_message_at = timezone.now()
        thread.save(update_fields=["last_message_at", "updated_at"])
        return Response({"status": thread.status, "message": ChatMessageSerializer(notice).data})

    @action(detail=True, methods=["post"], url_path="claim")
    def claim(self, request, pk=None):
        if not _is_staff_user(request.user):
            return Response({"detail": "Staff privileges required."}, status=status.HTTP_403_FORBIDDEN)
        thread = self.get_object()
        if thread.status in ("resolved", "closed"):
            return Response({"detail": "This conversation is closed."}, status=status.HTTP_400_BAD_REQUEST)
        if thread.assigned_to_id and thread.assigned_to_id != request.user.id:
            return Response({"detail": "This conversation is already assigned."}, status=status.HTTP_400_BAD_REQUEST)

        thread.assigned_to = request.user
        thread.status = "pending"
        thread.save(update_fields=["assigned_to", "status", "updated_at"])
        notice = ChatMessage.objects.create(
            thread=thread,
            sender_type="system",
            body=f"Support agent {request.user.username} joined the conversation.",
        )
        thread.last_message_at = timezone.now()
        thread.save(update_fields=["last_message_at", "updated_at"])
        return Response(
            {
                "status": thread.status,
                "assigned_to": thread.assigned_to_id,
                "assigned_to_name": request.user.username,
                "message": ChatMessageSerializer(notice).data,
            }
        )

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
