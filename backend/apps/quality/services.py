from django.utils import timezone
from rest_framework.exceptions import ValidationError

from apps.organizations.workflow import ensure_distinct_actor

DEVIATION_TRANSITIONS = {
    "submit": ("open", "investigation"),
    "review": ("investigation", "pending_approval"),
    "close": ("pending_approval", "closed"),
}

CAPA_TRANSITIONS = {
    "submit": ("open", "in_progress"),
    "approve": ("in_progress", "verification"),
    "close": ("verification", "closed"),
}

CHANGE_CONTROL_TRANSITIONS = {
    "submit": ("draft", "submitted"),
    "approve": ("submitted", "approved"),
    "reject": ("submitted", "rejected"),
    "complete": ("approved", "closed"),
}


def _transition(instance, action, transitions, label):
    rule = transitions.get(action)
    if rule is None:
        raise ValidationError({"detail": "Unknown workflow action."})
    source, target = rule
    if instance.status != source:
        raise ValidationError({"detail": "Cannot " + action + " " + label + " in status '" + instance.status + "'."})
    instance.status = target


def transition_deviation(deviation, action, user=None):
    _transition(deviation, action, DEVIATION_TRANSITIONS, "deviation")
    if action in ("review", "close"):
        ensure_distinct_actor(deviation, user, ("reported_by",))
    if action == "review" and deviation.assigned_to_id is None and user is not None and user.is_authenticated:
        deviation.assigned_to = user
    if action == "close":
        deviation.closed_at = timezone.now()
    deviation.save()
    return deviation


def transition_capa(capa, action, user=None):
    _transition(capa, action, CAPA_TRANSITIONS, "CAPA")
    if action in ("approve", "close"):
        ensure_distinct_actor(capa, user, ("owner",))
    if action == "submit" and capa.owner_id is None and user is not None and user.is_authenticated:
        capa.owner = user
    if action == "close":
        capa.completed_date = timezone.localdate()
    capa.save()
    return capa


def transition_change_control(change, action, user=None):
    _transition(change, action, CHANGE_CONTROL_TRANSITIONS, "change control")
    if action in ("approve", "reject", "complete"):
        ensure_distinct_actor(change, user, ("requested_by",))
    if action == "complete":
        ensure_distinct_actor(change, user, ("approved_by",))
    if action == "approve" and user is not None and user.is_authenticated:
        change.approved_by = user
    if action == "complete" and change.implementation_date is None:
        change.implementation_date = timezone.localdate()
    change.save()
    return change


def transition_inspection(inspection, action, result=None):
    if action != "complete":
        raise ValidationError({"detail": "Unknown workflow action."})
    if inspection.result != "pending":
        raise ValidationError({"detail": "Cannot complete inspection in result '" + inspection.result + "'."})
    if result not in (None, "pass", "fail", "conditional"):
        raise ValidationError({"detail": "Invalid inspection result."})
    inspection.result = result or "pass"
    inspection.save()
    return inspection
