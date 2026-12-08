from django.contrib import admin

from .models import ChatMessage, ChatThread


@admin.register(ChatThread)
class ChatThreadAdmin(admin.ModelAdmin):
    list_display = ("id", "subject", "status", "priority", "created_by", "assigned_to", "updated_at")
    list_filter = ("status", "priority")
    search_fields = ("subject", "created_by__username")


@admin.register(ChatMessage)
class ChatMessageAdmin(admin.ModelAdmin):
    list_display = ("id", "thread", "sender", "sender_type", "is_internal", "created_at")
    list_filter = ("sender_type", "is_internal")
