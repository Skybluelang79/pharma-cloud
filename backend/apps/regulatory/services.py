from datetime import timedelta

from django.utils import timezone
from django.utils.dateparse import parse_date
from rest_framework.exceptions import ValidationError

SUBMISSION_TRANSITIONS = {
    "submit": (("draft",), "submitted"),
    "approve": (("submitted", "acknowledged", "under_review"), "approved"),
}

DECISION_TRANSITIONS = {
    "approved": "approved",
    "rejected": "rejected",
    "withdrawn": "withdrawn",
}

DECISION_SOURCES = ("submitted", "acknowledged", "under_review", "query_received")


def _parse_date(value, label):
    if value in (None, ""):
        return timezone.localdate()
    parsed = parse_date(str(value))
    if parsed is None:
        raise ValidationError({"detail": "Invalid " + label + "."})
    return parsed


def transition_submission(submission, action, data=None):
    data = data or {}
    if action == "decision":
        decision = str(data.get("decision") or "").strip().lower()
        if decision not in DECISION_TRANSITIONS:
            raise ValidationError({"detail": "Invalid decision."})
        if submission.status not in DECISION_SOURCES:
            raise ValidationError({"detail": "Cannot decide a submission in status '" + submission.status + "'."})
        submission.status = DECISION_TRANSITIONS[decision]
        submission.decision_date = _parse_date(data.get("decision_date"), "decision_date")
    else:
        rule = SUBMISSION_TRANSITIONS.get(action)
        if rule is None:
            raise ValidationError({"detail": "Unknown workflow action."})
        sources, target = rule
        if submission.status not in sources:
            raise ValidationError({"detail": "Cannot " + action + " submission in status '" + submission.status + "'."})
        submission.status = target
        if action == "submit":
            submission.submission_date = _parse_date(data.get("submission_date"), "submission_date")
        if action == "approve":
            submission.decision_date = _parse_date(data.get("decision_date"), "decision_date")
    submission.save()
    return submission


def approve_registration(registration):
    if registration.status not in ("submitted", "under_review"):
        raise ValidationError({"detail": "Cannot approve registration in status '" + registration.status + "'."})
    registration.status = "approved"
    registration.approval_date = timezone.localdate()
    registration.save()
    return registration


def renew_license(license_obj, data=None):
    data = data or {}
    if license_obj.status not in ("active", "expired", "pending"):
        raise ValidationError({"detail": "Cannot renew license in status '" + license_obj.status + "'."})
    license_obj.status = "active"
    license_obj.issue_date = timezone.localdate()
    license_obj.expiry_date = _parse_date(data.get("expiry_date"), "expiry_date") if data.get("expiry_date") else timezone.localdate() + timedelta(days=365)
    license_obj.save()
    return license_obj
