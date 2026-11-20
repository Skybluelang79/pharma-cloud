from django.conf import settings
from django.db import models


class Deviation(models.Model):
    STATUS_CHOICES = [
        ("open", "Open"),
        ("investigation", "Under Investigation"),
        ("pending_approval", "Pending Approval"),
        ("closed", "Closed"),
        ("rejected", "Rejected"),
    ]
    SEVERITY_CHOICES = [("minor", "Minor"), ("major", "Major"), ("critical", "Critical")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="deviations")
    title = models.CharField(max_length=255)
    deviation_number = models.CharField(max_length=50, unique=True)
    description = models.TextField()
    department = models.CharField(max_length=100, blank=True)
    product = models.ForeignKey("inventory.Product", on_delete=models.SET_NULL, null=True, blank=True, related_name="deviations")
    batch = models.ForeignKey("inventory.Batch", on_delete=models.SET_NULL, null=True, blank=True, related_name="deviations")
    severity = models.CharField(max_length=20, choices=SEVERITY_CHOICES, default="minor")
    status = models.CharField(max_length=30, choices=STATUS_CHOICES, default="open")
    root_cause = models.TextField(blank=True)
    corrective_action = models.TextField(blank=True)
    preventive_action = models.TextField(blank=True)
    reported_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="reported_deviations")
    assigned_to = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="assigned_deviations")
    due_date = models.DateField(null=True, blank=True)
    closed_at = models.DateTimeField(null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.deviation_number} - {self.title}"


class CAPA(models.Model):
    TYPE_CHOICES = [("corrective", "Corrective"), ("preventive", "Preventive"), ("both", "Corrective & Preventive")]
    STATUS_CHOICES = [
        ("open", "Open"),
        ("in_progress", "In Progress"),
        ("verification", "Verification"),
        ("closed", "Closed"),
        ("cancelled", "Cancelled"),
    ]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="capas")
    capa_number = models.CharField(max_length=50, unique=True)
    title = models.CharField(max_length=255)
    capa_type = models.CharField(max_length=20, choices=TYPE_CHOICES, default="corrective")
    source = models.CharField(max_length=255, blank=True, help_text="e.g. deviation, audit, complaint")
    deviation = models.ForeignKey(Deviation, on_delete=models.SET_NULL, null=True, blank=True, related_name="capas")
    problem_description = models.TextField()
    root_cause_analysis = models.TextField(blank=True)
    action_plan = models.TextField(blank=True)
    effectiveness_check = models.TextField(blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="open")
    owner = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="owned_capas")
    due_date = models.DateField(null=True, blank=True)
    completed_date = models.DateField(null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]
        verbose_name = "CAPA"
        verbose_name_plural = "CAPAs"

    def __str__(self):
        return f"{self.capa_number} - {self.title}"


class ChangeControl(models.Model):
    STATUS_CHOICES = [
        ("draft", "Draft"),
        ("submitted", "Submitted"),
        ("impact_assessment", "Impact Assessment"),
        ("pending_approval", "Pending Approval"),
        ("approved", "Approved"),
        ("implemented", "Implemented"),
        ("closed", "Closed"),
        ("rejected", "Rejected"),
    ]
    TYPE_CHOICES = [("process", "Process"), ("equipment", "Equipment"), ("document", "Document"), ("material", "Material"), ("system", "System"), ("other", "Other")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="change_controls")
    change_number = models.CharField(max_length=50, unique=True)
    title = models.CharField(max_length=255)
    change_type = models.CharField(max_length=30, choices=TYPE_CHOICES, default="other")
    description = models.TextField()
    justification = models.TextField(blank=True)
    impact_assessment = models.TextField(blank=True)
    affected_areas = models.CharField(max_length=255, blank=True)
    status = models.CharField(max_length=30, choices=STATUS_CHOICES, default="draft")
    requested_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="requested_changes")
    approved_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="approved_changes")
    implementation_date = models.DateField(null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.change_number} - {self.title}"


class QualityInspection(models.Model):
    TYPE_CHOICES = [("incoming", "Incoming"), ("in_process", "In-Process"), ("final", "Final"), ("supplier", "Supplier"), ("routine", "Routine")]
    RESULT_CHOICES = [("pending", "Pending"), ("pass", "Pass"), ("fail", "Fail"), ("conditional", "Conditional")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="inspections")
    inspection_number = models.CharField(max_length=50, unique=True)
    inspection_type = models.CharField(max_length=20, choices=TYPE_CHOICES, default="routine")
    title = models.CharField(max_length=255)
    product = models.ForeignKey("inventory.Product", on_delete=models.SET_NULL, null=True, blank=True, related_name="inspections")
    batch = models.ForeignKey("inventory.Batch", on_delete=models.SET_NULL, null=True, blank=True, related_name="inspections")
    checklist = models.TextField(blank=True, help_text="Checklist items or criteria")
    findings = models.TextField(blank=True)
    result = models.CharField(max_length=20, choices=RESULT_CHOICES, default="pending")
    inspector = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="inspections")
    inspection_date = models.DateField(null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.inspection_number} - {self.title}"

