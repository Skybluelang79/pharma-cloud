import uuid

from apps.audit.models import AuditEvent


def test_inventory_post_creates_audit_event(db, pharmacist_client, pharmacist_user):
    payload = {
        "name": f"Audit Product {uuid.uuid4().hex[:8]}",
        "sku": f"SKU-{uuid.uuid4().hex[:12]}",
        "barcode": f"BC-{uuid.uuid4().hex[:12]}",
        "reorder_level": 0,
    }

    response = pharmacist_client.post(
        "/api/inventory/products/",
        payload,
        format="json",
    )

    assert response.status_code == 201

    event = (
        AuditEvent.objects.filter(
            action="POST",
            module="inventory",
            summary__contains="/api/inventory/products/",
        )
        .order_by("-created_at")
        .first()
    )

    assert event is not None
    assert event.actor_username == pharmacist_user.username
    assert event.actor == pharmacist_user


def test_login_audit_changes_omit_sensitive_fields(pharmacist_client):
    event = (
        AuditEvent.objects.filter(
            action="POST",
            summary__contains="/api/accounts/token/",
        )
        .order_by("-created_at")
        .first()
    )

    assert event is not None

    changes = str(event.changes).lower()

    for field in ("password", "token", "refresh", "access"):
        assert field not in changes


def test_audit_events_endpoint_is_read_only(super_admin_client):
    for method in ("post", "patch", "delete"):
        response = getattr(super_admin_client, method)(
            "/api/audit/events/",
            {},
            format="json",
        )
        assert response.status_code == 405


def test_auditor_can_get_audit_events(auditor_client):
    response = auditor_client.get("/api/audit/events/")

    assert response.status_code == 200
