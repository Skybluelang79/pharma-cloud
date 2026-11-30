from django.utils import timezone
from rest_framework.exceptions import ValidationError

from apps.organizations.workflow import ensure_distinct_actor

ORDER_TRANSITIONS = {
    "start": (("planned", "released"), "in_progress"),
    "complete": (("in_progress",), "completed"),
}

BMR_TRANSITIONS = {
    "review": (("draft", "in_progress"), "qa_review"),
    "approve": (("qa_review",), "approved"),
    "release": (("approved",), "released"),
}


def _transition(instance, action, transitions, label):
    rule = transitions.get(action)
    if rule is None:
        raise ValidationError({"detail": "Unknown workflow action."})
    sources, target = rule
    if instance.status not in sources:
        raise ValidationError({"detail": "Cannot " + action + " " + label + " in status '" + instance.status + "'."})
    instance.status = target


def transition_order(order, action):
    _transition(order, action, ORDER_TRANSITIONS, "order")
    if action == "start" and order.actual_start_date is None:
        order.actual_start_date = timezone.localdate()
    if action == "complete":
        order.actual_end_date = timezone.localdate()
    order.save()
    return order


def transition_bmr(bmr, action, user=None):
    _transition(bmr, action, BMR_TRANSITIONS, "BMR")
    if action in ("review", "approve", "release"):
        ensure_distinct_actor(bmr, user, ("prepared_by",))
    if action in ("approve", "release"):
        ensure_distinct_actor(bmr, user, ("reviewed_by",))
    if action == "release" and bmr.approved_at is None:
        raise ValidationError({"detail": "BMR must be approved before release."})
    if action in ("review", "approve") and bmr.reviewed_by_id is None and user is not None and user.is_authenticated:
        bmr.reviewed_by = user
    if action == "approve":
        bmr.approved_at = timezone.now()
    bmr.save()
    return bmr
