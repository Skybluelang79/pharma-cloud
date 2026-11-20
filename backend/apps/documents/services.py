from django.db import transaction
from django.utils import timezone

MAX_UPLOAD_SIZE = 20 * 1024 * 1024


def required_approvals_met(document):
    approvals = document.approvals.all()
    if not approvals.exists():
        return False, "No approvals are configured for this document."
    if approvals.exclude(status="approved").exists():
        return False, "All required approvals must be approved before the document can become effective."
    return True, None


def make_effective(document):
    ready, error = required_approvals_met(document)
    if not ready:
        return False, error
    document.status = "effective"
    document.save(update_fields=["status", "updated_at"])
    return True, None


@transaction.atomic
def record_decision(approval, user, decision, comments=None):
    if approval.status != "pending":
        return False, "This approval has already been acted on."
    if approval.document.owner_id == user.pk:
        return False, "The document owner cannot approve or reject their own document."
    approval.approver = user
    approval.status = decision
    approval.signed_at = timezone.now()
    approval.signature_meaning = "Approved" if decision == "approved" else "Rejected"
    if comments is not None:
        approval.comments = comments
    approval.save(update_fields=["approver", "status", "signed_at", "signature_meaning", "comments"])
    if decision == "approved":
        make_effective(approval.document)
    return True, None
