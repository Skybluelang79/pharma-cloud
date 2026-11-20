import uuid
from datetime import timedelta
from decimal import Decimal

from django.utils import timezone


def test_barcode_lookup_by_exact_barcode(pharmacist_client):
    sku = f"SKU-{uuid.uuid4().hex[:12]}"
    barcode = f"BC-{uuid.uuid4().hex[:16]}"

    created = pharmacist_client.post(
        "/api/inventory/products/",
        {
            "name": f"Barcode Product {uuid.uuid4().hex[:8]}",
            "sku": sku,
            "barcode": barcode,
            "reorder_level": 0,
        },
        format="json",
    )

    assert created.status_code == 201

    found = pharmacist_client.get(
        "/api/inventory/products/by-barcode/",
        {"barcode": barcode},
    )

    assert found.status_code == 200
    assert found.json()["sku"] == sku
    assert found.json()["barcode"] == barcode

    missing = pharmacist_client.get(
        "/api/inventory/products/by-barcode/",
        {"barcode": f"{barcode}-x"},
    )

    assert missing.status_code == 404


def test_expiring_batches_within_days(
    pharmacist_client,
    product_factory,
    warehouse_factory,
    batch_factory,
):
    product = product_factory()
    warehouse = warehouse_factory()
    today = timezone.localdate()

    near = batch_factory(
        product=product,
        warehouse=warehouse,
        expiry_date=today + timedelta(days=5),
        quantity_on_hand=Decimal("10"),
        status="released",
    )
    far = batch_factory(
        product=product,
        warehouse=warehouse,
        expiry_date=today + timedelta(days=60),
        quantity_on_hand=Decimal("10"),
        status="released",
    )

    response = pharmacist_client.get(
        "/api/inventory/batches/expiring/",
        {"days": 30},
    )

    assert response.status_code == 200
    batch_ids = [item["id"] for item in response.json()["results"]]
    assert near.id in batch_ids
    assert far.id not in batch_ids


def test_low_stock_endpoint(pharmacist_client, product_factory, warehouse_factory, batch_factory):
    product = product_factory(reorder_level=Decimal("100"))
    warehouse = warehouse_factory()
    batch_factory(
        product=product,
        warehouse=warehouse,
        quantity_on_hand=Decimal("10"),
        status="released",
    )

    response = pharmacist_client.get("/api/inventory/products/low-stock/")

    assert response.status_code == 200
    product_ids = [item["id"] for item in response.json()]
    assert product.id in product_ids


def test_stock_movement_receipt_and_issue_update_quantity(
    pharmacist_client,
    product_factory,
    warehouse_factory,
    batch_factory,
):
    product = product_factory(reorder_level=Decimal("0"))
    warehouse = warehouse_factory()
    batch = batch_factory(
        product=product,
        warehouse=warehouse,
        quantity_on_hand=Decimal("10"),
        status="released",
    )

    receipt = pharmacist_client.post(
        "/api/inventory/movements/",
        {
            "batch": batch.id,
            "movement_type": "receipt",
            "quantity": "50",
            "to_warehouse": warehouse.id,
            "reference": f"REC-{uuid.uuid4().hex[:8]}",
        },
        format="json",
    )

    assert receipt.status_code == 201
    batch.refresh_from_db()
    assert batch.quantity_on_hand == Decimal("60")

    issue = pharmacist_client.post(
        "/api/inventory/movements/",
        {
            "batch": batch.id,
            "movement_type": "issue",
            "quantity": "20",
            "from_warehouse": warehouse.id,
            "reference": f"ISS-{uuid.uuid4().hex[:8]}",
        },
        format="json",
    )

    assert issue.status_code == 201
    batch.refresh_from_db()
    assert batch.quantity_on_hand == Decimal("40")


def test_fefo_returns_earliest_expiry_first(
    pharmacist_client,
    product_factory,
    warehouse_factory,
    batch_factory,
):
    product = product_factory()
    warehouse = warehouse_factory()
    today = timezone.localdate()

    later = batch_factory(
        product=product,
        warehouse=warehouse,
        expiry_date=today + timedelta(days=60),
        quantity_on_hand=Decimal("10"),
        status="released",
    )
    earlier = batch_factory(
        product=product,
        warehouse=warehouse,
        expiry_date=today + timedelta(days=5),
        quantity_on_hand=Decimal("10"),
        status="released",
    )

    response = pharmacist_client.get(
        "/api/inventory/batches/fefo/",
        {"product": product.id, "warehouse": warehouse.id},
    )

    assert response.status_code == 200
    batch_numbers = [item["batch_number"] for item in response.json()]
    assert batch_numbers[0] == earlier.batch_number
    assert batch_numbers.index(earlier.batch_number) < batch_numbers.index(later.batch_number)
