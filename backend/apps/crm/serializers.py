from rest_framework import serializers

from .models import Account, CatalogItem, Hcp, Relationship, Representative, SupportCase


class AccountSerializer(serializers.ModelSerializer):
    owner_username = serializers.CharField(source="owner.username", read_only=True)
    organization_name = serializers.CharField(source="organization.name", read_only=True)

    class Meta:
        model = Account
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]


class HcpSerializer(serializers.ModelSerializer):
    account_name = serializers.CharField(source="account.name", read_only=True)

    class Meta:
        model = Hcp
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]


class RepresentativeSerializer(serializers.ModelSerializer):
    user_username = serializers.CharField(source="user.username", read_only=True)
    manager_username = serializers.CharField(source="manager.username", read_only=True)

    class Meta:
        model = Representative
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]


class RelationshipSerializer(serializers.ModelSerializer):
    hcp_name = serializers.SerializerMethodField()
    representative_name = serializers.SerializerMethodField()

    class Meta:
        model = Relationship
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]

    def get_hcp_name(self, obj):
        return str(obj.hcp) if obj.hcp_id else ""

    def get_representative_name(self, obj):
        return str(obj.representative) if obj.representative_id else ""


class CatalogItemSerializer(serializers.ModelSerializer):
    class Meta:
        model = CatalogItem
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]


class SupportCaseSerializer(serializers.ModelSerializer):
    account_name = serializers.CharField(source="account.name", read_only=True)
    hcp_name = serializers.SerializerMethodField()
    assigned_to_username = serializers.CharField(source="assigned_to.username", read_only=True)

    class Meta:
        model = SupportCase
        fields = "__all__"
        read_only_fields = ["id", "created_at", "updated_at"]

    def get_hcp_name(self, obj):
        return str(obj.hcp) if obj.hcp_id else ""
