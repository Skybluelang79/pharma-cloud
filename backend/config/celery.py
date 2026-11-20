import os
from celery import Celery

os.environ.setdefault("DJANGO_SETTINGS_MODULE", "config.settings")

app = Celery("pharma_cloud")
app.config_from_object("django.conf:settings", namespace="CELERY")
app.conf.beat_schedule = {
    "check-alerts-hourly": {
        "task": "apps.notifications.tasks.check_alerts",
        "schedule": 3600.0,
    },
}
app.autodiscover_tasks()


@app.task(bind=True, ignore_result=True)
def debug_task(self):
    print(f"Request: {self.request!r}")
