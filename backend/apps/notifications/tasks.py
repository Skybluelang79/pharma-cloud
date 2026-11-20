from celery import shared_task

from .services import run_alert_checks


@shared_task(ignore_result=True)
def check_alerts():
    return run_alert_checks()
