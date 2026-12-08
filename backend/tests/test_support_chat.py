from datetime import timedelta
from decimal import Decimal

import pytest
from django.utils import timezone

from apps.ai import services as ai_services
from apps.support.models import ChatMessage, ChatThread


def create_thread(client, subject="Need help"):
    response = client.post(
        "/api/support/threads/",
        {"subject": subject, "priority": "medium"},
        format="json",
    )
    assert response.status_code == 201, response.content
    return response.json()


@pytest.mark.django_db
def test_ai_first_reply_is_created_for_user_message(auth_client, pharmacist_user, monkeypatch):
    calls = {}

    def fake_reply(message, history, user=None):
        calls["message"] = message
        calls["user_id"] = getattr(user, "id", None)
        return "Here is a grounded answer.", "llm"

    monkeypatch.setattr("apps.support.views.generate_assistant_reply", fake_reply)

    client, _ = auth_client(pharmacist_user)
    thread = create_thread(client)
    response = client.post(
        f"/api/support/threads/{thread['id']}/messages/",
        {"body": "Which batches expire soon?"},
        format="json",
    )

    assert response.status_code == 201
    data = response.json()
    assert data["message"]["sender_type"] == "user"
    assert data["reply"]["sender_type"] == "ai"
    assert data["reply"]["body"] == "Here is a grounded answer."
    assert data["status"] == "open"
    assert calls["message"] == "Which batches expire soon?"
    assert calls["user_id"] == pharmacist_user.id
    assert ChatMessage.objects.filter(thread_id=thread["id"], sender_type="ai").count() == 1


@pytest.mark.django_db
def test_escalation_pauses_ai_and_marks_pending(auth_client, pharmacist_user, monkeypatch):
    client, _ = auth_client(pharmacist_user)
    thread = create_thread(client)

    response = client.post(f"/api/support/threads/{thread['id']}/escalate/", {}, format="json")
    assert response.status_code == 200
    assert response.json()["status"] == "pending"
    assert response.json()["message"]["sender_type"] == "system"

    def fail_if_called(*args, **kwargs):
        raise AssertionError("AI should not be called after escalation")

    monkeypatch.setattr("apps.support.views.generate_assistant_reply", fail_if_called)

    response = client.post(
        f"/api/support/threads/{thread['id']}/messages/",
        {"body": "Human please"},
        format="json",
    )

    assert response.status_code == 201
    data = response.json()
    assert data["reply"] is None
    assert data["status"] == "pending"
    assert ChatMessage.objects.filter(thread_id=thread["id"], sender_type="ai").count() == 0


@pytest.mark.django_db
def test_staff_can_see_all_threads_and_claim(auth_client, pharmacist_user, super_admin_user):
    owner_client, _ = auth_client(pharmacist_user)
    thread = create_thread(owner_client, "Owner thread")

    staff_client, _ = auth_client(super_admin_user)
    listing = staff_client.get("/api/support/threads/")
    assert listing.status_code == 200
    assert any(item["id"] == thread["id"] for item in listing.json())

    response = staff_client.post(f"/api/support/threads/{thread['id']}/claim/", {}, format="json")
    assert response.status_code == 200
    payload = response.json()
    assert payload["assigned_to"] == super_admin_user.id
    assert payload["status"] == "pending"

    thread_obj = ChatThread.objects.get(pk=thread["id"])
    assert thread_obj.assigned_to_id == super_admin_user.id


@pytest.mark.django_db
def test_non_owner_cannot_read_messages(auth_client, user_factory, pharmacist_user):
    owner_client, _ = auth_client(pharmacist_user)
    thread = create_thread(owner_client)

    other_client, _ = auth_client(user_factory(role="Pharmacist"))
    response = other_client.get(f"/api/support/threads/{thread['id']}/messages/")
    assert response.status_code == 404


@pytest.mark.django_db
def test_messages_polling_returns_only_new_messages(auth_client, pharmacist_user, monkeypatch):
    monkeypatch.setattr("apps.support.views.generate_assistant_reply", lambda *args, **kwargs: ("AI reply", "llm"))

    client, _ = auth_client(pharmacist_user)
    thread = create_thread(client)

    first = client.post(
        f"/api/support/threads/{thread['id']}/messages/",
        {"body": "first"},
        format="json",
    ).json()
    first_max = max(first["message"]["id"], first["reply"]["id"])

    second = client.post(
        f"/api/support/threads/{thread['id']}/messages/",
        {"body": "second"},
        format="json",
    ).json()
    assert second["message"]["id"] > first_max

    response = client.get(f"/api/support/threads/{thread['id']}/messages/?after={first_max}")
    assert response.status_code == 200
    payload = response.json()
    assert payload
    assert all(message["id"] > first_max for message in payload)
    bodies = [message["body"] for message in payload]
    assert "second" in bodies
    assert "first" not in bodies


@pytest.mark.django_db
def test_read_only_context_is_gated_and_contains_inventory(
    pharmacist_user,
    user_factory,
    product_factory,
    warehouse_factory,
    batch_factory,
):
    product = product_factory(name="Low Stock Amoxicillin", reorder_level=Decimal("100"))
    batch_factory(
        product,
        warehouse_factory(),
        quantity_on_hand=Decimal("5"),
        status="released",
        expiry_date=timezone.localdate() + timedelta(days=10),
    )

    context = ai_services.build_read_only_context(pharmacist_user)
    assert "Low Stock Amoxicillin" in context
    assert "Batches expiring within 30 days" in context

    auditor = user_factory(role="Auditor")
    assert ai_services.build_read_only_context(auditor) == ""


@pytest.mark.django_db
def test_completion_payload_includes_read_only_context(
    settings,
    monkeypatch,
    pharmacist_user,
    product_factory,
    warehouse_factory,
    batch_factory,
):
    settings.AI_API_KEY = "test-key"
    product = product_factory(name="Context Product", reorder_level=Decimal("50"))
    batch_factory(
        product,
        warehouse_factory(),
        quantity_on_hand=Decimal("2"),
        expiry_date=timezone.localdate() + timedelta(days=5),
    )

    captured = {}

    def fake_completion(payload, api_key, base_url, timeout):
        captured["payload"] = payload
        captured["api_key"] = api_key
        captured["base_url"] = base_url
        return "Grounded answer"

    monkeypatch.setattr(ai_services, "_request_completion", fake_completion)

    reply, mode = ai_services.generate_assistant_reply("What is low?", [], user=pharmacist_user)

    assert reply == "Grounded answer"
    assert mode == "llm"
    system_prompt = captured["payload"]["messages"][0]["content"]
    assert "Context Product" in system_prompt
    assert captured["api_key"] == "test-key"


@pytest.mark.django_db
def test_ai_completion_failure_returns_fallback(settings, monkeypatch, pharmacist_user):
    settings.AI_API_KEY = "test-key"

    def fail(*args, **kwargs):
        raise RuntimeError("network down")

    monkeypatch.setattr(ai_services, "_request_completion", fail)

    reply, mode = ai_services.generate_assistant_reply("hello", [], user=pharmacist_user)
    assert mode == "fallback"
    assert "Pharma Cloud" in reply
