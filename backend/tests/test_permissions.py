import uuid

import pytest


def product_payload():
    return {
        "name": f"Permission Product {uuid.uuid4().hex[:8]}",
        "sku": f"SKU-{uuid.uuid4().hex[:12]}",
        "barcode": f"BC-{uuid.uuid4().hex[:12]}",
        "reorder_level": 0,
    }


def test_auditor_cannot_post_inventory_product(auditor_client):
    response = auditor_client.post(
        "/api/inventory/products/",
        product_payload(),
        format="json",
    )

    assert response.status_code == 403


def test_auditor_cannot_access_notifications(auditor_client):
    response = auditor_client.get("/api/notifications/")

    assert response.status_code == 403


def test_pharmacist_can_post_inventory_product(pharmacist_client):
    response = pharmacist_client.post(
        "/api/inventory/products/",
        product_payload(),
        format="json",
    )

    assert response.status_code == 201


@pytest.mark.parametrize(
    "path",
    [
        "/api/inventory/products/",
        "/api/notifications/",
        "/api/audit/events/",
    ],
)
def test_unauthenticated_requests_get_401(anonymous_client, path):
    response = anonymous_client.get(path)

    assert response.status_code == 401
