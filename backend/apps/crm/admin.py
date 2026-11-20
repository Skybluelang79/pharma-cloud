from django.contrib import admin

from .models import Account, CatalogItem, Hcp, Relationship, Representative, SupportCase


@admin.register(Account)
class AccountAdmin(admin.ModelAdmin):
    list_display = ("name", "account_type", "region", "status", "owner", "organization")
    list_filter = ("account_type", "status", "region", "organization")
    search_fields = ("name", "region", "contact_email", "phone")


@admin.register(Hcp)
class HcpAdmin(admin.ModelAdmin):
    list_display = ("first_name", "last_name", "specialty", "role", "account", "consent_contact")
    list_filter = ("consent_contact", "specialty", "account")
    search_fields = ("first_name", "last_name", "specialty", "role", "email")


@admin.register(Representative)
class RepresentativeAdmin(admin.ModelAdmin):
    list_display = ("user", "territory", "quota", "manager")
    list_filter = ("territory", "manager")
    search_fields = ("user__username", "user__first_name", "user__last_name", "territory")


@admin.register(Relationship)
class RelationshipAdmin(admin.ModelAdmin):
    list_display = ("hcp", "representative", "relationship_type", "strength", "last_interaction")
    list_filter = ("relationship_type", "strength", "last_interaction")
    search_fields = ("hcp__first_name", "hcp__last_name", "representative__user__username", "notes")


@admin.register(CatalogItem)
class CatalogItemAdmin(admin.ModelAdmin):
    list_display = ("name", "sku", "price", "is_active")
    list_filter = ("is_active",)
    search_fields = ("name", "sku", "description")


@admin.register(SupportCase)
class SupportCaseAdmin(admin.ModelAdmin):
    list_display = ("case_number", "subject", "account", "hcp", "status", "priority", "assigned_to")
    list_filter = ("status", "priority", "opened_at", "resolved_at")
    search_fields = ("case_number", "subject", "description", "account__name")
