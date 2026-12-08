from django.utils import timezone
from rest_framework import status, viewsets
from rest_framework.decorators import action, api_view, permission_classes
from rest_framework.permissions import IsAuthenticated
from rest_framework.response import Response

from apps.accounts.permissions import ModuleRolePermission

from .models import AIConversation, AIMessage
from .serializers import AIConversationSerializer, AIMessageSerializer
from .services import generate_assistant_reply


@api_view(["GET"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def index(request):
    return Response({"app": "ai", "status": "ready", "endpoints": ["/conversations/", "/chat/"]})


index.cls.module_name = "ai"
index.module_name = "ai"


@api_view(["POST"])
@permission_classes([IsAuthenticated, ModuleRolePermission])
def chat(request):
    message = (request.data.get("message") or "").strip()
    conversation_id = request.data.get("conversation_id")
    if not message:
        return Response({"message": ["Message is required."]}, status=status.HTTP_400_BAD_REQUEST)

    conversation = None
    if conversation_id:
        conversation = AIConversation.objects.filter(id=conversation_id, user=request.user).first()
    if conversation is None:
        conversation = AIConversation.objects.create(user=request.user, title=message[:80])

    history = list(conversation.messages.order_by("created_at").values("role", "content"))
    AIMessage.objects.create(conversation=conversation, role="user", content=message[:4000])
    reply, mode = generate_assistant_reply(message, history, user=request.user)
    assistant_msg = AIMessage.objects.create(conversation=conversation, role="assistant", content=reply)
    conversation.updated_at = timezone.now()
    if not conversation.title:
        conversation.title = message[:80]
    conversation.save(update_fields=["updated_at", "title"])

    return Response({
        "conversation_id": conversation.id,
        "mode": mode,
        "message": AIMessageSerializer(assistant_msg).data,
    })


chat.module_name = "ai"
if hasattr(chat, "cls"):
    chat.cls.module_name = "ai"


class AIConversationViewSet(viewsets.ReadOnlyModelViewSet):
    serializer_class = AIConversationSerializer
    permission_classes = [IsAuthenticated, ModuleRolePermission]
    module_name = "ai"

    def get_queryset(self):
        return AIConversation.objects.filter(user=self.request.user).prefetch_related("messages")

    @action(detail=True, methods=["get"], url_path="messages")
    def messages(self, request, pk=None):
        conversation = self.get_object()
        msgs = conversation.messages.order_by("created_at")
        return Response(AIMessageSerializer(msgs, many=True).data)
