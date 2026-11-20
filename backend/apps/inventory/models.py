from django.conf import settings
from django.db import models


class Product(models.Model):
    FORM_CHOICES = [
        ("tablet", "Tablet"),
        ("capsule", "Capsule"),
        ("syrup", "Syrup"),
        ("injection", "Injection"),
        ("cream", "Cream"),
        ("ointment", "Ointment"),
        ("drops", "Drops"),
        ("inhaler", "Inhaler"),
        ("other", "Other"),
    ]

    organization = models.ForeignKey(
        "organizations.Organization", on_delete=models.CASCADE, related_name="products", null=True, blank=True
    )
    name = models.CharField(max_length=255)
    generic_name = models.CharField(max_length=255, blank=True)
    sku = models.CharField(max_length=100, unique=True)
    barcode = models.CharField(max_length=100, unique=True, null=True, blank=True)
    dosage_form = models.CharField(max_length=50, choices=FORM_CHOICES, default="other")
    strength = models.CharField(max_length=100, blank=True)
    unit = models.CharField(max_length=50, default="units")
    reorder_level = models.DecimalField(max_digits=12, decimal_places=2, default=0)
    manufacturer = models.CharField(max_length=255, blank=True)
    description = models.TextField(blank=True)
    requires_cold_chain = models.BooleanField(default=False)
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["name"]

    def __str__(self):
        return f"{self.name} ({self.sku})"


class Warehouse(models.Model):
    organization = models.ForeignKey(
        "organizations.Organization", on_delete=models.CASCADE, related_name="warehouses", null=True, blank=True
    )
    name = models.CharField(max_length=255)
    code = models.CharField(max_length=50, unique=True)
    location = models.CharField(max_length=255, blank=True)
    is_cold_storage = models.BooleanField(default=False)
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["name"]

    def __str__(self):
        return f"{self.name} ({self.code})"


class Batch(models.Model):
    STATUS_CHOICES = [
        ("quarantine", "Quarantine"),
        ("released", "Released"),
        ("expired", "Expired"),
        ("recalled", "Recalled"),
        ("depleted", "Depleted"),
    ]

    product = models.ForeignKey(Product, on_delete=models.PROTECT, related_name="batches")
    warehouse = models.ForeignKey(Warehouse, on_delete=models.PROTECT, related_name="batches")
    batch_number = models.CharField(max_length=100)
    lot_number = models.CharField(max_length=100, blank=True)
    manufacture_date = models.DateField(null=True, blank=True)
    expiry_date = models.DateField()
    quantity_on_hand = models.DecimalField(max_digits=12, decimal_places=2, default=0)
    unit_cost = models.DecimalField(max_digits=12, decimal_places=2, null=True, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="quarantine")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["expiry_date", "batch_number"]
        unique_together = ("product", "batch_number")

    def __str__(self):
        return f"{self.product.sku} - {self.batch_number}"


class StockMovement(models.Model):
    MOVEMENT_TYPES = [
        ("receipt", "Receipt"),
        ("issue", "Issue"),
        ("transfer_in", "Transfer In"),
        ("transfer_out", "Transfer Out"),
        ("adjustment", "Adjustment"),
        ("return", "Return"),
        ("disposal", "Disposal"),
    ]

    batch = models.ForeignKey(Batch, on_delete=models.PROTECT, related_name="movements")
    movement_type = models.CharField(max_length=20, choices=MOVEMENT_TYPES)
    quantity = models.DecimalField(max_digits=12, decimal_places=2)
    from_warehouse = models.ForeignKey(
        Warehouse, on_delete=models.PROTECT, related_name="outgoing_movements", null=True, blank=True
    )
    to_warehouse = models.ForeignKey(
        Warehouse, on_delete=models.PROTECT, related_name="incoming_movements", null=True, blank=True
    )
    reference = models.CharField(max_length=100, blank=True)
    reason = models.TextField(blank=True)
    performed_by = models.ForeignKey(
        settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="stock_movements"
    )
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.movement_type} {self.quantity} ({self.batch})"

