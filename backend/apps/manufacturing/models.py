from django.conf import settings
from django.db import models


class BillOfMaterials(models.Model):
    STATUS_CHOICES = [("draft", "Draft"), ("active", "Active"), ("obsolete", "Obsolete")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="boms")
    product = models.ForeignKey("inventory.Product", on_delete=models.PROTECT, related_name="boms")
    bom_number = models.CharField(max_length=50, unique=True)
    version = models.CharField(max_length=20, default="1.0")
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="draft")
    effective_date = models.DateField(null=True, blank=True)
    notes = models.TextField(blank=True)
    created_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="created_boms")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.bom_number} - {self.product.name} v{self.version}"


class BOMItem(models.Model):
    bom = models.ForeignKey(BillOfMaterials, on_delete=models.CASCADE, related_name="items")
    material_product = models.ForeignKey("inventory.Product", on_delete=models.PROTECT, related_name="bom_usages", null=True, blank=True)
    material_name = models.CharField(max_length=255, blank=True)
    quantity = models.DecimalField(max_digits=12, decimal_places=4)
    unit = models.CharField(max_length=50, default="units")
    notes = models.CharField(max_length=255, blank=True)

    def __str__(self):
        return f"{self.bom.bom_number}: {self.material_name or getattr(self.material_product, 'name', '')}"


class Equipment(models.Model):
    STATUS_CHOICES = [("available", "Available"), ("in_use", "In Use"), ("maintenance", "Maintenance"), ("out_of_service", "Out of Service")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="equipment")
    name = models.CharField(max_length=255)
    equipment_code = models.CharField(max_length=50, unique=True)
    equipment_type = models.CharField(max_length=100, blank=True)
    location = models.CharField(max_length=255, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="available")
    last_maintenance_date = models.DateField(null=True, blank=True)
    next_maintenance_date = models.DateField(null=True, blank=True)
    calibration_due_date = models.DateField(null=True, blank=True)
    notes = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["name"]

    def __str__(self):
        return f"{self.equipment_code} - {self.name}"


class ProductionOrder(models.Model):
    STATUS_CHOICES = [
        ("planned", "Planned"),
        ("released", "Released"),
        ("in_progress", "In Progress"),
        ("on_hold", "On Hold"),
        ("completed", "Completed"),
        ("cancelled", "Cancelled"),
    ]
    PRIORITY_CHOICES = [("low", "Low"), ("medium", "Medium"), ("high", "High"), ("urgent", "Urgent")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="production_orders")
    order_number = models.CharField(max_length=50, unique=True)
    product = models.ForeignKey("inventory.Product", on_delete=models.PROTECT, related_name="production_orders")
    bom = models.ForeignKey(BillOfMaterials, on_delete=models.SET_NULL, null=True, blank=True, related_name="production_orders")
    planned_quantity = models.DecimalField(max_digits=12, decimal_places=2)
    produced_quantity = models.DecimalField(max_digits=12, decimal_places=2, default=0)
    unit = models.CharField(max_length=50, default="units")
    priority = models.CharField(max_length=20, choices=PRIORITY_CHOICES, default="medium")
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="planned")
    planned_start_date = models.DateField(null=True, blank=True)
    planned_end_date = models.DateField(null=True, blank=True)
    actual_start_date = models.DateField(null=True, blank=True)
    actual_end_date = models.DateField(null=True, blank=True)
    assigned_to = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="production_orders")
    notes = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.order_number} - {self.product.name}"


class BatchManufacturingRecord(models.Model):
    STATUS_CHOICES = [("draft", "Draft"), ("in_progress", "In Progress"), ("qa_review", "QA Review"), ("approved", "Approved"), ("released", "Released"), ("rejected", "Rejected")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="bmrs")
    bmr_number = models.CharField(max_length=50, unique=True)
    production_order = models.ForeignKey(ProductionOrder, on_delete=models.SET_NULL, null=True, blank=True, related_name="bmrs")
    product = models.ForeignKey("inventory.Product", on_delete=models.PROTECT, related_name="bmrs")
    batch = models.ForeignKey("inventory.Batch", on_delete=models.SET_NULL, null=True, blank=True, related_name="bmrs")
    batch_size = models.DecimalField(max_digits=12, decimal_places=2, null=True, blank=True)
    yield_quantity = models.DecimalField(max_digits=12, decimal_places=2, null=True, blank=True)
    manufacturing_date = models.DateField(null=True, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="draft")
    steps_summary = models.TextField(blank=True)
    quality_check_results = models.TextField(blank=True)
    deviations_noted = models.TextField(blank=True)
    prepared_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="prepared_bmrs")
    reviewed_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="reviewed_bmrs")
    approved_at = models.DateTimeField(null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]
        verbose_name = "Batch Manufacturing Record"
        verbose_name_plural = "Batch Manufacturing Records"

    def __str__(self):
        return f"{self.bmr_number} - {self.product.name}"


class MaterialIssue(models.Model):
    production_order = models.ForeignKey(ProductionOrder, on_delete=models.CASCADE, related_name="material_issues")
    material_product = models.ForeignKey("inventory.Product", on_delete=models.PROTECT, related_name="material_issues", null=True, blank=True)
    batch = models.ForeignKey("inventory.Batch", on_delete=models.SET_NULL, null=True, blank=True, related_name="material_issues")
    quantity_issued = models.DecimalField(max_digits=12, decimal_places=4)
    unit = models.CharField(max_length=50, default="units")
    issued_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True)
    issued_at = models.DateTimeField(auto_now_add=True)
    notes = models.CharField(max_length=255, blank=True)

    class Meta:
        ordering = ["-issued_at"]

    def __str__(self):
        return f"Issue to {self.production_order.order_number}"

