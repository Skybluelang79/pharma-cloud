from django.contrib import admin

from .models import Notification


@admin.register(Notification)
class NotificationAdmin(admin.ModelAdmin):
    list_display = ("created_at", "recipient", "module", "severity", "title", "is_read")
    list_filter = ("module", "severity", "is_read")
    search_fields = ("title", "message", "recipient__username")
    date_hierarchy = "created_at"
