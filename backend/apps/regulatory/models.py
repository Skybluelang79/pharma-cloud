from django.conf import settings
from django.db import models


class ProductRegistration(models.Model):
    STATUS_CHOICES = [
        ("draft", "Draft"),
        ("submitted", "Submitted"),
        ("under_review", "Under Review"),
        ("approved", "Approved"),
        ("rejected", "Rejected"),
        ("suspended", "Suspended"),
        ("expired", "Expired"),
    ]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="product_registrations")
    product = models.ForeignKey("inventory.Product", on_delete=models.SET_NULL, null=True, blank=True, related_name="registrations")
    registration_number = models.CharField(max_length=100, unique=True)
    product_name = models.CharField(max_length=255)
    regulatory_authority = models.CharField(max_length=255, help_text="e.g. NAFDAC, FDA, EMA")
    country = models.CharField(max_length=100, blank=True)
    application_date = models.DateField(null=True, blank=True)
    approval_date = models.DateField(null=True, blank=True)
    expiry_date = models.DateField(null=True, blank=True)
    status = models.CharField(max_length=30, choices=STATUS_CHOICES, default="draft")
    dossier_reference = models.CharField(max_length=255, blank=True)
    notes = models.TextField(blank=True)
    responsible_person = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="product_registrations")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.registration_number} - {self.product_name}"


class RegulatorySubmission(models.Model):
    TYPE_CHOICES = [
        ("initial", "Initial Application"),
        ("variation", "Variation"),
        ("renewal", "Renewal"),
        ("amendment", "Amendment"),
        ("response", "Response to Query"),
        ("other", "Other"),
    ]
    STATUS_CHOICES = [
        ("draft", "Draft"),
        ("submitted", "Submitted"),
        ("acknowledged", "Acknowledged"),
        ("under_review", "Under Review"),
        ("query_received", "Query Received"),
        ("approved", "Approved"),
        ("rejected", "Rejected"),
        ("withdrawn", "Withdrawn"),
    ]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="submissions")
    registration = models.ForeignKey(ProductRegistration, on_delete=models.SET_NULL, null=True, blank=True, related_name="submissions")
    submission_number = models.CharField(max_length=100, unique=True)
    submission_type = models.CharField(max_length=30, choices=TYPE_CHOICES, default="initial")
    title = models.CharField(max_length=255)
    regulatory_authority = models.CharField(max_length=255)
    submission_date = models.DateField(null=True, blank=True)
    due_date = models.DateField(null=True, blank=True)
    decision_date = models.DateField(null=True, blank=True)
    status = models.CharField(max_length=30, choices=STATUS_CHOICES, default="draft")
    reference_number = models.CharField(max_length=100, blank=True)
    summary = models.TextField(blank=True)
    prepared_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="submissions")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.submission_number} - {self.title}"


class DrugLicense(models.Model):
    TYPE_CHOICES = [
        ("manufacturing", "Manufacturing License"),
        ("import", "Import License"),
        ("distribution", "Distribution License"),
        ("pharmacy", "Pharmacy License"),
        ("product", "Product License"),
        ("establishment", "Establishment License"),
        ("other", "Other"),
    ]
    STATUS_CHOICES = [
        ("active", "Active"),
        ("pending", "Pending"),
        ("expired", "Expired"),
        ("suspended", "Suspended"),
        ("revoked", "Revoked"),
    ]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="licenses")
    license_number = models.CharField(max_length=100, unique=True)
    license_type = models.CharField(max_length=30, choices=TYPE_CHOICES, default="other")
    holder_name = models.CharField(max_length=255)
    issuing_authority = models.CharField(max_length=255)
    country = models.CharField(max_length=100, blank=True)
    issue_date = models.DateField(null=True, blank=True)
    original_issue_date = models.DateField(null=True, blank=True)
    expiry_date = models.DateField(null=True, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="pending")
    renewal_reminder_days = models.IntegerField(default=60)
    notes = models.TextField(blank=True)
    managed_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="managed_licenses")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["expiry_date"]

    def __str__(self):
        return f"{self.license_number} - {self.holder_name}"

