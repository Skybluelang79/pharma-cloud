from datetime import timedelta
from decimal import Decimal

from django.contrib.auth import get_user_model
from django.db.models import F, Q, Sum, Value
from django.db.models.functions import Coalesce
from django.utils import timezone

from apps.accounts.roles import (
    PHARMACIST,
    QUALITY_MANAGER,
    REGULATORY_OFFICER,
    WAREHOUSE_MANAGER,
)
from apps.clinical.models import AdverseEvent
from apps.documents.models import TrainingRecord
from apps.distribution.models import ColdChainLog
from apps.inventory.models import Batch, Product
from apps.regulatory.models import DrugLicense

from .models import Notification

User = get_user_model()


def users_for_roles(roles):
    return User.objects.filter(is_active=True).filter(
        Q(is_superuser=True) | Q(groups__name__in=roles)
    ).distinct()


def create_notification(recipient, module, title, message, severity="info", link="", event_key=""):
    if recipient is None:
        return None
    defaults = {
        "module": module,
        "title": title[:255],
        "message": message,
        "severity": severity,
        "link": link[:255],
    }
    if event_key:
        notification, _ = Notification.objects.update_or_create(
            recipient=recipient,
            event_key=event_key[:255],
            defaults=defaults,
        )
        return notification
    return Notification.objects.create(recipient=recipient, **defaults)


def notify_roles(roles, module, title, message, severity="info", link="", event_key=""):
    created = []
    for user in users_for_roles(roles):
        notification = create_notification(
            user,
            module,
            title,
            message,
            severity=severity,
            link=link,
            event_key=event_key,
        )
        if notification:
            created.append(notification)
    return created


def run_alert_checks():
    today = timezone.localdate()
    counts = {
        "expiring_batches": 0,
        "low_stock_products": 0,
        "expiring_licenses": 0,
        "overdue_training": 0,
        "cold_chain_excursions": 0,
        "serious_adverse_events": 0,
    }

    for batch in Batch.objects.filter(
        status="released",
        expiry_date__gte=today,
        expiry_date__lte=today + timedelta(days=30),
    ).select_related("product"):
        counts["expiring_batches"] += len(notify_roles(
            [PHARMACIST, WAREHOUSE_MANAGER],
            "inventory",
            f"Batch {batch.batch_number} expiring {batch.expiry_date}",
            f"{batch.product.name} ({batch.product.sku}) expires on {batch.expiry_date}. Quantity on hand: {batch.quantity_on_hand}.",
            severity="warning",
            link="/inventory/batches.php",
            event_key=f"batch-expiry-{batch.id}-{today.isoformat()}",
        ))

    low_stock = Product.objects.filter(is_active=True, reorder_level__gt=0).annotate(
        stock=Coalesce(Sum("batches__quantity_on_hand"), Value(Decimal("0")))
    ).filter(stock__lte=F("reorder_level"))
    for product in low_stock:
        counts["low_stock_products"] += len(notify_roles(
            [PHARMACIST, WAREHOUSE_MANAGER],
            "inventory",
            f"Low stock: {product.name}",
            f"{product.name} ({product.sku}) has {product.stock} on hand with reorder level {product.reorder_level}.",
            severity="warning",
            link="/inventory/index.php",
            event_key=f"low-stock-{product.id}-{today.isoformat()}",
        ))

    for license_record in DrugLicense.objects.filter(status="active", expiry_date__gte=today):
        threshold = today + timedelta(days=license_record.renewal_reminder_days or 0)
        if license_record.expiry_date <= threshold:
            counts["expiring_licenses"] += len(notify_roles(
                [REGULATORY_OFFICER],
                "regulatory",
                f"License {license_record.license_number} expiring",
                f"{license_record.license_number} ({license_record.holder_name}) expires on {license_record.expiry_date}.",
                severity="warning",
                link="/regulatory/licenses.php",
                event_key=f"license-expiry-{license_record.id}-{today.isoformat()}",
            ))

    for record in TrainingRecord.objects.filter(
        status__in=["assigned", "in_progress"],
        due_date__lt=today,
    ).select_related("document", "trainee"):
        counts["overdue_training"] += len(create_notification(
            record.trainee,
            "documents",
            f"Training overdue: {record.document.document_number}",
            f"Training for {record.document.document_number} was due on {record.due_date}.",
            severity="warning",
            link="/documents/training.php",
            event_key=f"training-overdue-{record.id}-{today.isoformat()}",
        ))

    for log in ColdChainLog.objects.filter(
        within_range=False,
        recorded_at__gte=timezone.now() - timedelta(days=1),
    ).select_related("shipment"):
        counts["cold_chain_excursions"] += len(notify_roles(
            [WAREHOUSE_MANAGER, QUALITY_MANAGER],
            "distribution",
            f"Cold chain excursion: {log.shipment.shipment_number}",
            f"Temperature {log.temperature_c} C recorded at {log.recorded_at} for shipment {log.shipment.shipment_number}.",
            severity="critical",
            link="/distribution/cold_chain.php",
            event_key=f"cold-chain-{log.id}",
        ))

    for event in AdverseEvent.objects.filter(
        seriousness="serious",
        created_at__gte=timezone.now() - timedelta(days=7),
    ).select_related("study"):
        counts["serious_adverse_events"] += len(notify_roles(
            [QUALITY_MANAGER],
            "clinical",
            f"Serious adverse event: {event.event_number}",
            f"Serious adverse event reported for study {event.study.title}.",
            severity="critical",
            link="/clinical/adverse_events.php",
            event_key=f"serious-ae-{event.id}",
        ))

    return counts
