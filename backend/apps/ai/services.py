import json
import urllib.error
import urllib.request

from django.conf import settings


SYSTEM_PROMPT = (
    "You are Pharma Cloud Assistant, a helpful AI agent for a pharmaceutical management platform. "
    "Help users with inventory, quality/QMS, regulatory, manufacturing, clinical, distribution, documents, CRM, and audit workflows. "
    "Be concise, practical, and safety-conscious. Do not invent regulatory approvals or compliance guarantees. "
    "If a question requires organization-specific data you do not have, explain what to check in the relevant module."
)


def _fallback_reply(message):
    text = (message or "").lower()
    if any(k in text for k in ["inventory", "stock", "batch", "expiry"]):
        return "For inventory: check Inventory for product/batch status, expiry dates, and low-stock alerts. I can help you decide what to record (receipt, issue, adjustment, transfer) if you share the scenario."
    if any(k in text for k in ["quality", "capa", "deviation", "nc", "nonconformance"]):
        return "For quality: log the event in Quality (QMS) with clear impact, root cause, and CAPA actions. I can help draft a deviation/CAPA summary if you provide details."
    if any(k in text for k in ["regulatory", "submission", "license"]):
        return "For regulatory: track submissions/licenses in Regulatory and monitor due dates. Share the product/market and I can suggest a checklist."
    if any(k in text for k in ["document", "sop", "version"]):
        return "For documents: use Documents for controlled versions, approvals, and training records. I can help outline an SOP structure."
    if any(k in text for k in ["audit", "trace"]):
        return "For audit readiness: confirm audit trail coverage, signatures/approvals, and document versions in the Audit/Documents modules."
    return "I can help with Pharma Cloud workflows (inventory, quality, regulatory, manufacturing, clinical, distribution, documents, CRM, audit). Ask a specific question and I’ll guide you step by step."


def generate_assistant_reply(user_message, history):
    api_key = getattr(settings, "AI_API_KEY", "")
    model = getattr(settings, "AI_MODEL", "gpt-4o-mini")
    base_url = getattr(settings, "AI_API_BASE_URL", "https://api.openai.com/v1").rstrip("/")
    if not api_key:
        return _fallback_reply(user_message), "fallback"

    messages = [{"role": "system", "content": SYSTEM_PROMPT}]
    for item in history[-12:]:
        role = item.get("role")
        content = (item.get("content") or "").strip()
        if role in ("user", "assistant") and content:
            messages.append({"role": role, "content": content[:4000]})
    messages.append({"role": "user", "content": (user_message or "")[:4000]})

    payload = {"model": model, "messages": messages, "temperature": 0.2, "max_tokens": 600}
    req = urllib.request.Request(
        f"{base_url}/chat/completions",
        data=json.dumps(payload).encode("utf-8"),
        headers={"Authorization": f"Bearer {api_key}", "Content-Type": "application/json"},
        method="POST",
    )
    try:
        with urllib.request.urlopen(req, timeout=20) as resp:
            data = json.loads(resp.read().decode("utf-8"))
        choice = (data.get("choices") or [{}])[0]
        content = ((choice.get("message") or {}).get("content") or "").strip()
        return (content or _fallback_reply(user_message)), "llm"
    except Exception:
        return _fallback_reply(user_message), "fallback"
