from django.core.management.base import BaseCommand

from apps.notifications.services import run_alert_checks


class Command(BaseCommand):
    help = "Create notifications for expiring stock, licenses, overdue training and other alerts."

    def handle(self, *args, **options):
        counts = run_alert_checks()
        for name, count in counts.items():
            self.stdout.write(f"{name}: {count}")
        self.stdout.write(self.style.SUCCESS("Alert check complete."))
