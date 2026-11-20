from unittest.mock import patch

from apps.notifications.tasks import check_alerts
from config.celery import app


def test_beat_schedule_contains_check_alerts():
    entry = app.conf.beat_schedule.get("check-alerts-hourly")

    assert entry is not None
    assert entry["task"] == "apps.notifications.tasks.check_alerts"


def test_check_alerts_calls_run_alert_checks():
    with patch("apps.notifications.tasks.run_alert_checks") as run_alert_checks:
        check_alerts()

    run_alert_checks.assert_called_once_with()
