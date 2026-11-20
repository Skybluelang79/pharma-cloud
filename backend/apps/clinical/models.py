from django.conf import settings
from django.db import models


class ClinicalStudy(models.Model):
    PHASE_CHOICES = [("I", "Phase I"), ("II", "Phase II"), ("III", "Phase III"), ("IV", "Phase IV"), ("observational", "Observational")]
    STATUS_CHOICES = [("planned", "Planned"), ("recruiting", "Recruiting"), ("active", "Active"), ("suspended", "Suspended"), ("completed", "Completed"), ("terminated", "Terminated")]

    organization = models.ForeignKey("organizations.Organization", on_delete=models.CASCADE, null=True, blank=True, related_name="clinical_studies")
    study_id = models.CharField(max_length=50, unique=True)
    title = models.CharField(max_length=255)
    protocol_number = models.CharField(max_length=100, blank=True)
    phase = models.CharField(max_length=20, choices=PHASE_CHOICES, default="I")
    therapeutic_area = models.CharField(max_length=100, blank=True)
    sponsor = models.CharField(max_length=255, blank=True)
    principal_investigator = models.CharField(max_length=255, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="planned")
    start_date = models.DateField(null=True, blank=True)
    end_date = models.DateField(null=True, blank=True)
    target_enrollment = models.PositiveIntegerField(null=True, blank=True)
    description = models.TextField(blank=True)
    created_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="created_studies")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]
        verbose_name_plural = "Clinical studies"

    def __str__(self):
        return f"{self.study_id} - {self.title}"


class ResearchSite(models.Model):
    STATUS_CHOICES = [("active", "Active"), ("inactive", "Inactive"), ("pending", "Pending")]

    study = models.ForeignKey(ClinicalStudy, on_delete=models.CASCADE, related_name="sites")
    site_number = models.CharField(max_length=50)
    name = models.CharField(max_length=255)
    institution = models.CharField(max_length=255, blank=True)
    country = models.CharField(max_length=100, blank=True)
    city = models.CharField(max_length=100, blank=True)
    address = models.TextField(blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="pending")
    activation_date = models.DateField(null=True, blank=True)
    contact_name = models.CharField(max_length=255, blank=True)
    contact_email = models.EmailField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["site_number"]
        unique_together = ("study", "site_number")

    def __str__(self):
        return f"{self.study.study_id} - {self.site_number}"


class Investigator(models.Model):
    ROLE_CHOICES = [("principal", "Principal Investigator"), ("sub", "Sub-Investigator"), ("coordinator", "Study Coordinator"), ("other", "Other")]

    study = models.ForeignKey(ClinicalStudy, on_delete=models.CASCADE, related_name="investigators")
    site = models.ForeignKey(ResearchSite, on_delete=models.SET_NULL, null=True, blank=True, related_name="investigators")
    name = models.CharField(max_length=255)
    role = models.CharField(max_length=30, choices=ROLE_CHOICES, default="principal")
    specialty = models.CharField(max_length=100, blank=True)
    email = models.EmailField(blank=True)
    phone = models.CharField(max_length=50, blank=True)
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["name"]

    def __str__(self):
        return f"{self.name} ({self.study.study_id})"


class StudyParticipant(models.Model):
    STATUS_CHOICES = [("screening", "Screening"), ("enrolled", "Enrolled"), ("active", "Active"), ("completed", "Completed"), ("withdrawn", "Withdrawn"), ("screen_failure", "Screen Failure")]

    study = models.ForeignKey(ClinicalStudy, on_delete=models.CASCADE, related_name="participants")
    site = models.ForeignKey(ResearchSite, on_delete=models.SET_NULL, null=True, blank=True, related_name="participants")
    participant_id = models.CharField(max_length=50)
    initials = models.CharField(max_length=10, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="screening")
    enrollment_date = models.DateField(null=True, blank=True)
    completion_date = models.DateField(null=True, blank=True)
    notes = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["participant_id"]
        unique_together = ("study", "participant_id")

    def __str__(self):
        return f"{self.study.study_id} - {self.participant_id}"


class StudyMilestone(models.Model):
    STATUS_CHOICES = [("pending", "Pending"), ("in_progress", "In Progress"), ("completed", "Completed"), ("delayed", "Delayed")]

    study = models.ForeignKey(ClinicalStudy, on_delete=models.CASCADE, related_name="milestones")
    name = models.CharField(max_length=255)
    description = models.TextField(blank=True)
    planned_date = models.DateField(null=True, blank=True)
    actual_date = models.DateField(null=True, blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="pending")

    class Meta:
        ordering = ["planned_date"]

    def __str__(self):
        return f"{self.study.study_id} - {self.name}"


class StudyDocument(models.Model):
    DOC_TYPES = [("protocol", "Protocol"), ("consent", "Informed Consent"), ("report", "Report"), ("amendment", "Amendment"), ("correspondence", "Correspondence"), ("other", "Other")]

    study = models.ForeignKey(ClinicalStudy, on_delete=models.CASCADE, related_name="documents")
    title = models.CharField(max_length=255)
    document_type = models.CharField(max_length=30, choices=DOC_TYPES, default="other")
    version = models.CharField(max_length=20, default="1.0")
    document_date = models.DateField(null=True, blank=True)
    notes = models.TextField(blank=True)
    uploaded_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.study.study_id} - {self.title}"


class AdverseEvent(models.Model):
    SEVERITY_CHOICES = [("mild", "Mild"), ("moderate", "Moderate"), ("severe", "Severe"), ("life_threatening", "Life-threatening"), ("fatal", "Fatal")]
    SERIOUSNESS_CHOICES = [("non_serious", "Non-serious"), ("serious", "Serious")]
    STATUS_CHOICES = [("reported", "Reported"), ("under_review", "Under Review"), ("follow_up", "Follow-up"), ("resolved", "Resolved"), ("closed", "Closed")]

    study = models.ForeignKey(ClinicalStudy, on_delete=models.CASCADE, related_name="adverse_events")
    site = models.ForeignKey(ResearchSite, on_delete=models.SET_NULL, null=True, blank=True, related_name="adverse_events")
    participant = models.ForeignKey(StudyParticipant, on_delete=models.SET_NULL, null=True, blank=True, related_name="adverse_events")
    event_number = models.CharField(max_length=50, unique=True)
    event_term = models.CharField(max_length=255)
    description = models.TextField()
    onset_date = models.DateField(null=True, blank=True)
    resolution_date = models.DateField(null=True, blank=True)
    severity = models.CharField(max_length=20, choices=SEVERITY_CHOICES, default="mild")
    seriousness = models.CharField(max_length=20, choices=SERIOUSNESS_CHOICES, default="non_serious")
    related_to_drug = models.BooleanField(default=False)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default="reported")
    reported_by = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.SET_NULL, null=True, blank=True, related_name="reported_adverse_events")
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        ordering = ["-created_at"]

    def __str__(self):
        return f"{self.event_number} - {self.event_term}"

