from rest_framework import serializers

from .models import AIConversation, AIMessage


class AIMessageSerializer(serializers.ModelSerializer):
    class Meta:
        model = AIMessage
        fields = ["id", "role", "content", "created_at"]
        read_only_fields = fields


class AIConversationSerializer(serializers.ModelSerializer):
    message_count = serializers.IntegerField(source="messages.count", read_only=True)
    last_message = serializers.SerializerMethodField()

    class Meta:
        model = AIConversation
        fields = ["id", "title", "created_at", "updated_at", "message_count", "last_message"]
        read_only_fields = ["id", "created_at", "updated_at", "message_count", "last_message"]

    def get_last_message(self, obj):
        msg = obj.messages.order_by("-created_at").first()
        return {"role": msg.role, "content": msg.content[:140], "created_at": msg.created_at} if msg else None
