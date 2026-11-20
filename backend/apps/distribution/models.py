from django.conf import settings
from django.db import models


class Supplier(models.Model):
    STATUS_CHOICES = [("active", "Active"), ("inactive", "Inactive"), ("pending", "Pending Approval"), ("blocked", "Blocked")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="suppliers")
    name = models.CharField(max_length=255)
    supplier_code = models.CharField(max_length=50, unique=True)
    contact_person = models.CharField(max_length=255, blank=True)
    email = models.EmailField(blank=True)
    phone = models.CharField(max_length=50, blank=True)
    address = models.TextField(blank=True)
    country = models.CharField(max_length=100, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="pending")
    qualification_status = models.CharField(max_length=100, blank=True)
    notes = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["name"]

    def __str__(self):
        return f"{self.supplier_code} - {self.name}"


class PurchaseOrder(models.Model):
    STATUS_CHOICES = [("draft", "Draft"), ("submitted", "Submitted"), ("approved", "Approved"), ("ordered", "Ordered"), ("partially_received", "Partially Received"), ("received", "Received"), ("cancelled", "Cancelled")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="purchase_orders")
    po_number = models.CharField(max_length=50, unique=True)
    supplier = models.ForeignKey(Supplier, on_delete=models.PROTECT, related_name="purchase_orders")
    status = models.CharField(max_length=30, choices=STATUS_CHOICES, default="draft")
    order_date = models.DateField(null=True, blank=True)
    expected_delivery_date = models.DateField(null=True, blank=True)
    total_amount = models.DecimalField(max_digits=14, decimal_places=2, null=True, blank=True)
    currency = models.CharField(max_length=10, default="USD")
    notes = models.TextField(blank=True)
    created_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="created_purchase_orders")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.po_number} - {self.supplier.name}"


class Shipment(models.Model):
    STATUS_CHOICES = [("planned", "Planned"), ("dispatched", "Dispatched"), ("in_transit", "In Transit"), ("delivered", "Delivered"), ("delayed", "Delayed"), ("returned", "Returned"), ("cancelled", "Cancelled")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="shipments")
    shipment_number = models.CharField(max_length=50, unique=True)
    purchase_order = models.ForeignKey(PurchaseOrder, on_delete=models.SET_NULL, null=True, blank=True, related_name="shipments")
    supplier = models.ForeignKey(Supplier, on_delete=models.SET_NULL, null=True, blank=True, related_name="shipments")
    origin = models.CharField(max_length=255, blank=True)
    destination = models.CharField(max_length=255, blank=True)
    carrier = models.CharField(max_length=255, blank=True)
    tracking_number = models.CharField(max_length=100, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="planned")
    requires_cold_chain = models.BooleanField(default=False)
    dispatched_at = models.DateTimeField(null=True, blank=True)
    expected_delivery_at = models.DateTimeField(null=True, blank=True)
    delivered_at = models.DateTimeField(null=True, blank=True)
    notes = models.TextField(blank=True)
    created_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="created_shipments")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.shipment_number} ({self.status})"


class ColdChainLog(models.Model):
    shipment = models.ForeignKey(Shipment, on_delete=models.CASCADE, related_name="cold_chain_logs")
    recorded_at = models.DateTimeField()
    temperature_c = models.DecimalField(max_digits=5, decimal_places=2)
    humidity_percent = models.DecimalField(max_digits=5, decimal_places=2, null=True, blank=True)
    location = models.CharField(max_length=255, blank=True)
    within_range = models.BooleanField(default=True)
    notes = models.CharField(max_length=255, blank=True)
    recorded_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True)

    class Meta:
        ordering = ["-recorded_at"]

    def __str__(self):
        return f"{self.shipment.shipment_number} @ {self.recorded_at}: {self.temperature_c}C"


class ProductRecall(models.Model):
    SEVERITY_CHOICES = [("class_i", "Class I"), ("class_ii", "Class II"), ("class_iii", "Class III")]
    STATUS_CHOICES = [("initiated", "Initiated"), ("in_progress", "In Progress"), ("completed", "Completed"), ("closed", "Closed")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="recalls")
    recall_number = models.CharField(max_length=50, unique=True)
    product = models.ForeignKey("inventory.Product", on_delete=models.PROTECT, related_name="recalls")
    batch = models.ForeignKey("inventory.Batch", on_delete=models.SET_NULL, null=True, blank=True, related_name="recalls")
    reason = models.TextField()
    severity = models.CharField(max_length=20, choices=SEVERITY_CHOICES, default="class_ii")
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="initiated")
    initiated_date = models.DateField(null=True, blank=True)
    closed_date = models.DateField(null=True, blank=True)
    quantity_affected = models.DecimalField(max_digits=12, decimal_places=2, null=True, blank=True)
    actions_taken = models.TextField(blank=True)
    regulatory_notified = models.BooleanField(default=False)
    created_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="created_recalls")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.recall_number} - {self.product.name}"

