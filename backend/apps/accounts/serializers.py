from django.contrib.auth import get_user_model
from django.contrib.auth.models import Group
from rest_framework import serializers

from .roles import ALL_ROLES, get_user_role_names

User = get_user_model()


class UserSerializer(serializers.ModelSerializer):
    roles = serializers.SerializerMethodField()
    primary_role = serializers.SerializerMethodField()

    class Meta:
        model = User
        fields = ["id", "username", "email", "first_name", "last_name", "is_staff", "is_active", "is_superuser", "roles", "primary_role"]
        read_only_fields = ["id", "is_staff", "is_active", "is_superuser", "roles", "primary_role"]

    def get_roles(self, obj):
        return get_user_role_names(obj)

    def get_primary_role(self, obj):
        roles = get_user_role_names(obj)
        return roles[0] if roles else None


class UserRoleUpdateSerializer(serializers.Serializer):
    roles = serializers.ListField(child=serializers.CharField(), allow_empty=True)

    def validate_roles(self, value):
        invalid = [r for r in value if r not in ALL_ROLES]
        if invalid:
            raise serializers.ValidationError(f"Invalid roles: {', '.join(invalid)}")
        return value

    def update(self, instance, validated_data):
        role_names = validated_data.get("roles", [])
        groups = list(Group.objects.filter(name__in=role_names))
        instance.groups.set(groups)
        # keep staff flag in sync for platform admins
        instance.is_staff = any(r in ("Super Admin", "Company Admin") for r in role_names) or instance.is_superuser
        instance.save(update_fields=["is_staff"])
        return instance


class RoleSerializer(serializers.Serializer):
    name = serializers.CharField()
    description = serializers.CharField()

