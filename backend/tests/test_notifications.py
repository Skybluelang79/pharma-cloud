import uuid
from decimal import Decimal

from apps.notifications.models import Notification
from apps.notifications.services import create_notification, run_alert_checks


def test_create_notification_deduplicates_by_event_key(db, pharmacist_user):
    event_key = f"dedupe-{uuid.uuid4().hex}"

    first = create_notification(
        pharmacist_user,
        "inventory",
        "Original title",
        "Original message",
        event_key=event_key,
    )
    second = create_notification(
        pharmacist_user,
        "inventory",
        "Updated title",
        "Updated message",
        event_key=event_key,
    )

    assert second.pk == first.pk
    assert Notification.objects.filter(recipient=pharmacist_user, event_key=event_key).count() == 1

    second.refresh_from_db()
    assert second.title == "Updated title"
    assert second.message == "Updated message"


def test_run_alert_checks_creates_low_stock_notification_for_pharmacist(
    db,
    pharmacist_user,
    product_factory,
    warehouse_factory,
    batch_factory,
):
    product = product_factory(
        name=f"Low Stock {uuid.uuid4().hex[:8]}",
        reorder_level=Decimal("50"),
    )
    warehouse = warehouse_factory()
    batch_factory(
        product=product,
        warehouse=warehouse,
        quantity_on_hand=Decimal("10"),
        status="released",
    )

    counts = run_alert_checks()

    assert counts["low_stock_products"] >= 1

    notification = Notification.objects.filter(
        recipient=pharmacist_user,
        title__contains=product.name,
    ).first()

    assert notification is not None
    assert notification.module == "inventory"
    assert notification.severity == "warning"


def test_unread_count_and_mark_all_read(pharmacist_client, pharmacist_user):
    create_notification(
        pharmacist_user,
        "inventory",
        "Unread alert",
        "Unread message",
        event_key=f"unread-{uuid.uuid4().hex}",
    )

    unread = pharmacist_client.get("/api/notifications/unread/")

    assert unread.status_code == 200
    assert unread.json()["count"] == 1

    marked = pharmacist_client.post(
        "/api/notifications/mark-all-read/",
        {},
        format="json",
    )

    assert marked.status_code == 200
    assert marked.json()["updated"] == 1
    assert pharmacist_client.get("/api/notifications/unread/").json()["count"] == 0


def test_other_user_cannot_see_notification(user_factory, auth_client, pharmacist_user):
    notification = create_notification(
        pharmacist_user,
        "inventory",
        "Private alert",
        "Private message",
        event_key=f"private-{uuid.uuid4().hex}",
    )
    other_user = user_factory(role="Pharmacist")
    other_client, _ = auth_client(other_user)

    listing = other_client.get("/api/notifications/")

    assert listing.status_code == 200
    assert all(item["title"] != notification.title for item in listing.json())

    detail = other_client.get(f"/api/notifications/{notification.pk}/")

    assert detail.status_code == 404
