from django.conf import settings
from django.db import models


class Document(models.Model):
    DOC_TYPES = [("sop", "SOP"), ("policy", "Policy"), ("protocol", "Protocol"), ("report", "Report"), ("form", "Form"), ("manual", "Manual"), ("specification", "Specification"), ("other", "Other")]
    STATUS_CHOICES = [("draft", "Draft"), ("in_review", "In Review"), ("approved", "Approved"), ("effective", "Effective"), ("superseded", "Superseded"), ("archived", "Archived"), ("obsolete", "Obsolete")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="documents")
    document_number = models.CharField(max_length=50, unique=True)
    title = models.CharField(max_length=255)
    document_type = models.CharField(max_length=30, choices=DOC_TYPES, default="other")
    department = models.CharField(max_length=100, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="draft")
    current_version = models.CharField(max_length=20, default="1.0")
    effective_date = models.DateField(null=True, blank=True)
    review_due_date = models.DateField(null=True, blank=True)
    expiry_date = models.DateField(null=True, blank=True)
    description = models.TextField(blank=True)
    owner = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="owned_documents")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.document_number} - {self.title}"


class DocumentVersion(models.Model):
    document = models.ForeignKey(Document, on_delete=models.CASCADE, related_name="versions")
    version = models.CharField(max_length=20)
    change_summary = models.TextField(blank=True)
    file_reference = models.CharField(max_length=255, blank=True, help_text="Storage path/key or URL")
    file = models.FileField(upload_to='documents/%Y/%m/', null=True, blank=True)
    created_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]
        unique_together = ("document", "version")

    def __str__(self):
        return f"{self.document.document_number} v{self.version}"


class DocumentApproval(models.Model):
    STATUS_CHOICES = [("pending", "Pending"), ("approved", "Approved"), ("rejected", "Rejected")]
    ROLE_CHOICES = [("author", "Author"), ("reviewer", "Reviewer"), ("approver", "Approver"), ("qa", "QA")]

    document = models.ForeignKey(Document, on_delete=models.CASCADE, related_name="approvals")
    version = models.ForeignKey(DocumentVersion, on_delete=models.SET_NULL, null=True, blank=True, related_name="approvals")
    approver = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="document_approvals")
    role = models.CharField(max_length=20, choices=ROLE_CHOICES, default="approver")
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="pending")
    comments = models.TextField(blank=True)
    signed_at = models.DateTimeField(null=True, blank=True)
    signature_meaning = models.CharField(max_length=255, blank=True, help_text="e.g. Authored, Reviewed, Approved")
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.document.document_number} - {self.role} ({self.status})"


class TrainingRecord(models.Model):
    STATUS_CHOICES = [("assigned", "Assigned"), ("in_progress", "In Progress"), ("completed", "Completed"), ("overdue", "Overdue"), ("waived", "Waived")]

    document = models.ForeignKey(Document, on_delete=models.CASCADE, related_name="training_records")
    trainee = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE, related_name="training_records")
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="assigned")
    assigned_date = models.DateField(null=True, blank=True)
    due_date = models.DateField(null=True, blank=True)
    completed_date = models.DateField(null=True, blank=True)
    score = models.DecimalField(max_digits=5, decimal_places=2, null=True, blank=True)
    trainer = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="conducted_trainings")
    notes = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.document.document_number} - {self.trainee}"

