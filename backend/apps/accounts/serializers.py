from django.contrib.auth import get_user_model
from django.contrib.auth.models import Group
from django.contrib.auth.password_validation import validate_password
from rest_framework import serializers

from .roles import (
    ALL_ROLES,
    COMPANY_ADMIN,
    SUPER_ADMIN,
    VIEWER,
    get_primary_role,
    get_user_role_names,
    is_super_admin,
)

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
        return get_primary_role(get_user_role_names(obj))


class UserRoleUpdateSerializer(serializers.Serializer):
    roles = serializers.ListField(child=serializers.CharField(), allow_empty=True)

    def validate_roles(self, value):
        invalid = [r for r in value if r not in ALL_ROLES]
        if invalid:
            raise serializers.ValidationError(f"Invalid roles: {', '.join(invalid)}")
        actor = self.context.get("actor")
        target = self.context.get("target") or self.context.get("target_user")
        if actor is not None and not is_super_admin(actor):
            if SUPER_ADMIN in value:
                raise serializers.ValidationError("Only Super Admin can assign Super Admin.")
            if (
                target is not None
                and getattr(actor, "pk", None) is not None
                and actor.pk == getattr(target, "pk", None)
            ):
                raise serializers.ValidationError("You cannot change your own roles.")
        return value

    def update(self, instance, validated_data):
        role_names = validated_data.get("roles", [])
        groups = list(Group.objects.filter(name__in=role_names))
        instance.groups.set(groups)
        actor = self.context.get("actor")
        staff_granted = is_super_admin(actor) and any(
            r in (SUPER_ADMIN, COMPANY_ADMIN) for r in role_names
        )
        instance.is_staff = bool(staff_granted or instance.is_superuser)
        instance.save(update_fields=["is_staff"])
        return instance


class RoleSerializer(serializers.Serializer):
    name = serializers.CharField()
    description = serializers.CharField()


class RegisterSerializer(serializers.ModelSerializer):
    password = serializers.CharField(write_only=True, min_length=8, style={"input_type": "password"})

    class Meta:
        model = User
        fields = ["username", "email", "first_name", "last_name", "password"]
        extra_kwargs = {
            "email": {"required": True},
            "first_name": {"required": True},
            "last_name": {"required": True},
        }

    def validate(self, attrs):
        password = attrs.get("password")
        if password:
            candidate = User(
                username=attrs.get("username", ""),
                email=attrs.get("email", ""),
                first_name=attrs.get("first_name", ""),
                last_name=attrs.get("last_name", ""),
            )
            validate_password(password, user=candidate)
        return attrs

    def create(self, validated_data):
        password = validated_data.pop("password")
        user = User(is_active=True, **validated_data)
        user.set_password(password)
        user.save()
        group, _ = Group.objects.get_or_create(name=VIEWER)
        user.groups.add(group)
        return user

