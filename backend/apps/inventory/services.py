from decimal import Decimal

from django.db import transaction
from django.db.models import F
from rest_framework.exceptions import ValidationError

from .models import Batch, StockMovement

DECREMENT_TYPES = ("issue", "transfer_out", "disposal")
INCREMENT_TYPES = ("receipt", "transfer_in", "return", "adjustment")


def _quantity(value):
    try:
        amount = Decimal(str(value))
    except (TypeError, ValueError):
        raise ValidationError({"quantity": "Quantity must be a positive number."})
    if amount <= 0:
        raise ValidationError({"quantity": "Quantity must be greater than zero."})
    return amount


@transaction.atomic
def apply_stock_movement(
    batch,
    movement_type,
    quantity,
    from_warehouse=None,
    to_warehouse=None,
    destination_batch=None,
    performed_by=None,
    reference="",
    reason="",
):
    amount = _quantity(quantity)
    locked = Batch.objects.select_for_update().get(pk=batch.pk)

    if movement_type not in DECREMENT_TYPES + INCREMENT_TYPES:
        raise ValidationError({"movement_type": "Unsupported movement type."})

    if movement_type in ("issue", "transfer_out") and from_warehouse is None:
        raise ValidationError({"from_warehouse": "Source warehouse is required for this movement."})
    if movement_type in ("issue", "transfer_out", "disposal") and from_warehouse is not None:
        if from_warehouse.pk != locked.warehouse_id:
            raise ValidationError({"from_warehouse": "Source warehouse does not match the batch warehouse."})

    destination = None
    if movement_type == "transfer_out":
        if to_warehouse is None:
            raise ValidationError({"to_warehouse": "Destination warehouse is required for a transfer out."})
        destination = destination_batch
        if destination is not None:
            if destination.product_id != locked.product_id:
                raise ValidationError({"destination_batch": "Destination batch must be for the same product."})
            if destination.warehouse_id != to_warehouse.pk:
                raise ValidationError({"destination_batch": "Destination batch must be in the destination warehouse."})
            if destination.pk == locked.pk:
                raise ValidationError({"destination_batch": "Source and destination batches must differ."})
            destination = Batch.objects.select_for_update().get(pk=destination.pk)
        else:
            destination = (
                Batch.objects.select_for_update()
                .filter(
                    product_id=locked.product_id,
                    warehouse_id=to_warehouse.pk,
                    batch_number=locked.batch_number,
                )
                .first()
            )
        if destination is None:
            raise ValidationError(
                {"destination_batch": "No matching batch exists in the destination warehouse; supply destination_batch."}
            )

    if movement_type == "transfer_in" and to_warehouse is not None:
        if to_warehouse.pk != locked.warehouse_id:
            raise ValidationError({"to_warehouse": "Transfer in must target a batch in the destination warehouse."})

    if movement_type in DECREMENT_TYPES:
        updated = Batch.objects.filter(
            pk=locked.pk,
            quantity_on_hand__gte=amount,
        ).update(quantity_on_hand=F("quantity_on_hand") - amount)
        if not updated:
            available = Batch.objects.filter(pk=locked.pk).values_list("quantity_on_hand", flat=True).first()
            raise ValidationError(
                {"quantity": f"Insufficient stock: {available} available, {amount} requested."}
            )
        if destination is not None:
            Batch.objects.filter(pk=destination.pk).update(quantity_on_hand=F("quantity_on_hand") + amount)
    else:
        Batch.objects.filter(pk=locked.pk).update(quantity_on_hand=F("quantity_on_hand") + amount)

    locked.refresh_from_db()
    if locked.quantity_on_hand == 0 and locked.status == "released":
        Batch.objects.filter(pk=locked.pk, status="released", quantity_on_hand=0).update(status="depleted")

    return StockMovement.objects.create(
        batch=locked,
        movement_type=movement_type,
        quantity=amount,
        from_warehouse=from_warehouse,
        to_warehouse=to_warehouse,
        reference=reference or "",
        reason=reason or "",
        performed_by=performed_by,
    )
