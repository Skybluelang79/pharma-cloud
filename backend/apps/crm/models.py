from django.conf import settings
from django.db import models
from django.utils import timezone


class Account(models.Model):
    ACCOUNT_TYPE_CHOICES = [
        ("hospital", "Hospital"),
        ("pharmacy", "Pharmacy"),
        ("distributor", "Distributor"),
        ("clinic", "Clinic"),
    ]
    STATUS_CHOICES = [
        ("active", "Active"),
        ("inactive", "Inactive"),
        ("prospect", "Prospect"),
    ]

    name = models.CharField(max_length=255)
    account_type = models.CharField(max_length=30, choices=ACCOUNT_TYPE_CHOICES, default="hospital")
    region = models.CharField(max_length=120, blank=True)
    contact_email = models.EmailField(blank=True)
    phone = models.CharField(max_length=50, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="prospect")
    owner = models.ForeignKey(
        settings.AUTH_USER_MODEL,
        on_delete=models.SET_NULL,
        null=True,
        blank=True,
        related_name="crm_accounts",
    )
    organization = models.ForeignKey(
        "organizations.Organization",
        on_delete=models.SET_NULL,
        null=True,
        blank=True,
        related_name="crm_accounts",
    )
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["name"]

    def __str__(self):
        return self.name


class Hcp(models.Model):
    first_name = models.CharField(max_length=150)
    last_name = models.CharField(max_length=150)
    specialty = models.CharField(max_length=150, blank=True)
    role = models.CharField(max_length=150, blank=True)
    account = models.ForeignKey(
        Account,
        on_delete=models.SET_NULL,
        null=True,
        blank=True,
        related_name="hcps",
    )
    email = models.EmailField(blank=True)
    phone = models.CharField(max_length=50, blank=True)
    consent_contact = models.BooleanField(default=False)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["last_name", "first_name"]

    def __str__(self):
        return f"{self.first_name} {self.last_name}".strip() or "Unnamed HCP"


class Representative(models.Model):
    user = models.OneToOneField(
        settings.AUTH_USER_MODEL,
        on_delete=models.CASCADE,
        related_name="crm_representative",
    )
    territory = models.CharField(max_length=150, blank=True)
    quota = models.DecimalField(max_digits=14, decimal_places=2, default=0)
    manager = models.ForeignKey(
        settings.AUTH_USER_MODEL,
        on_delete=models.SET_NULL,
        null=True,
        blank=True,
        related_name="crm_direct_reports",
    )
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["territory", "id"]

    def __str__(self):
        return f"{self.user} ({self.territory})" if self.territory else str(self.user)


class Relationship(models.Model):
    RELATIONSHIP_TYPE_CHOICES = [
        ("professional", "Professional"),
        ("personal", "Personal"),
        ("referral", "Referral"),
        ("other", "Other"),
    ]
    STRENGTH_CHOICES = [
        ("weak", "Weak"),
        ("moderate", "Moderate"),
        ("strong", "Strong"),
    ]

    hcp = models.ForeignKey(Hcp, on_delete=models.CASCADE, related_name="relationships")
    representative = models.ForeignKey(Representative, on_delete=models.CASCADE, related_name="relationships")
    relationship_type = models.CharField(max_length=50, choices=RELATIONSHIP_TYPE_CHOICES, default="professional")
    strength = models.CharField(max_length=20, choices=STRENGTH_CHOICES, default="moderate")
    last_interaction = models.DateField(null=True, blank=True)
    notes = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-last_interaction", "-id"]

    def __str__(self):
        return f"{self.hcp} - {self.representative} ({self.relationship_type})"


class CatalogItem(models.Model):
    name = models.CharField(max_length=255)
    sku = models.CharField(max_length=100, unique=True)
    description = models.TextField(blank=True)
    price = models.DecimalField(max_digits=12, decimal_places=2, default=0)
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["name"]

    def __str__(self):
        return f"{self.name} ({self.sku})"


class SupportCase(models.Model):
    STATUS_CHOICES = [
        ("open", "Open"),
        ("in_progress", "In Progress"),
        ("resolved", "Resolved"),
        ("closed", "Closed"),
    ]
    PRIORITY_CHOICES = [
        ("low", "Low"),
        ("medium", "Medium"),
        ("high", "High"),
        ("critical", "Critical"),
    ]

    case_number = models.CharField(max_length=100, unique=True)
    account = models.ForeignKey(
        Account,
        on_delete=models.SET_NULL,
        null=True,
        blank=True,
        related_name="support_cases",
    )
    hcp = models.ForeignKey(
        Hcp,
        on_delete=models.SET_NULL,
        null=True,
        blank=True,
        related_name="support_cases",
    )
    subject = models.CharField(max_length=255)
    description = models.TextField(blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="open")
    priority = models.CharField(max_length=20, choices=PRIORITY_CHOICES, default="medium")
    assigned_to = models.ForeignKey(
        settings.AUTH_USER_MODEL,
        on_delete=models.SET_NULL,
        null=True,
        blank=True,
        related_name="crm_support_cases",
    )
    opened_at = models.DateTimeField(default=timezone.now)
    resolved_at = models.DateTimeField(null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-opened_at", "-id"]

    def __str__(self):
        return f"{self.case_number}: {self.subject}"
