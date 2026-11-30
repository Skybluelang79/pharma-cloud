from rest_framework.exceptions import PermissionDenied, ValidationError


class ImmutableRecordMixin:
    immutable_states = ()
    state_field = "status"

    def is_final(self, instance):
        state = getattr(instance, self.state_field, None)
        return state in self.immutable_states

    def ensure_mutable(self, instance):
        if self.is_final(instance):
            raise ValidationError({"detail": "This record is finalized and cannot be modified or deleted."})

    def perform_update(self, serializer):
        self.ensure_mutable(serializer.instance)
        return super().perform_update(serializer)

    def destroy(self, request, *args, **kwargs):
        self.ensure_mutable(self.get_object())
        return super().destroy(request, *args, **kwargs)


def ensure_distinct_actor(instance, actor, fields, message=None):
    if actor is None or not getattr(actor, "is_authenticated", False):
        return
    for field in fields:
        if getattr(instance, f"{field}_id", None) == actor.pk:
            raise PermissionDenied(
                message or "The submitter or owner cannot approve, review, or close their own record."
            )
