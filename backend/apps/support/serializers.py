from rest_framework import serializers

from .models import ChatThread, ChatMessage


class ChatMessageSerializer(serializers.ModelSerializer):
    sender_name = serializers.CharField(source="sender.username", read_only=True)

    class Meta:
        model = ChatMessage
        fields = ["id", "thread", "sender", "sender_name", "sender_type", "body", "is_internal", "created_at"]
        read_only_fields = ["id", "thread", "sender", "sender_name", "sender_type", "created_at"]


class ChatThreadSerializer(serializers.ModelSerializer):
    created_by_name = serializers.CharField(source="created_by.username", read_only=True)
    assigned_to_name = serializers.CharField(source="assigned_to.username", read_only=True)
    message_count = serializers.IntegerField(source="messages.count", read_only=True)
    last_message = serializers.SerializerMethodField()

    class Meta:
        model = ChatThread
        fields = [
            "id", "subject", "status", "priority", "created_by", "created_by_name",
            "assigned_to", "assigned_to_name", "created_at", "updated_at", "last_message_at",
            "message_count", "last_message",
        ]
        read_only_fields = ["id", "created_by", "created_by_name", "created_at", "updated_at", "last_message_at", "message_count", "last_message"]

    def get_last_message(self, obj):
        msg = obj.messages.order_by("-created_at").first()
        if not msg:
            return None
        return {"body": msg.body[:140], "sender_type": msg.sender_type, "created_at": msg.created_at}
