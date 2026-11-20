from django.contrib.auth.models import Group
from django.core.management.base import BaseCommand

from apps.accounts.roles import ALL_ROLES


class Command(BaseCommand):
    help = "Create/update default Pharma Cloud RBAC role groups"

    def handle(self, *args, **options):
        for role in ALL_ROLES:
            group, created = Group.objects.get_or_create(name=role)
            action = "Created" if created else "Exists"
            self.stdout.write(f"{action}: {group.name}")
        self.stdout.write(self.style.SUCCESS(f"Seeded {len(ALL_ROLES)} roles."))
