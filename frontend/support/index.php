<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_module_access('support');

$config = app_config();
$pageTitle = 'Support Chat';
$token = $_SESSION['access_token'] ?? null;
$user = current_user();
$roles = user_roles();
$isStaff = (bool) array_intersect($roles, ['Super Admin', 'Company Admin']);
$currentUserId = (int) ($user['id'] ?? 0);
$readOnly = is_read_only_user();
$error = null;

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? '';
    $threadId = (int) ($_POST['thread_id'] ?? 0);

    if ($action === 'create_thread') {
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));
        $priority = (string) ($_POST['priority'] ?? 'medium');
        if ($subject === '' || $body === '') {
            $error = 'Subject and message are required.';
        } else {
            $resp = api_request('POST', '/support/threads/', ['subject' => $subject, 'priority' => $priority], $token);
            if ($resp['ok'] && is_array($resp['data'])) {
                $newThreadId = (int) ($resp['data']['id'] ?? 0);
                $msg = api_request('POST', "/support/threads/{$newThreadId}/messages/", ['body' => $body], $token);
                if ($msg['ok']) {
                    header('Location: /support/?thread=' . $newThreadId);
                    exit;
                }
                $error = $msg['error'] ?: 'Thread created but message could not be sent.';
            } else {
                $error = $resp['error'] ?: 'Could not create support thread.';
            }
        }
    } elseif ($action === 'send_message') {
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($threadId <= 0 || $body === '') {
            $error = 'Message is required.';
        } else {
            $resp = api_request('POST', "/support/threads/{$threadId}/messages/", ['body' => $body], $token);
            if ($resp['ok']) {
                header('Location: /support/?thread=' . $threadId);
                exit;
            }
            $error = $resp['error'] ?: 'Could not send message.';
        }
    } elseif ($action === 'set_status') {
        $status = (string) ($_POST['status'] ?? '');
        $resp = api_request('POST', "/support/threads/{$threadId}/status/", ['status' => $status], $token);
        if ($resp['ok']) {
            header('Location: /support/?thread=' . $threadId);
            exit;
        }
        $error = $resp['error'] ?: 'Could not update status.';
    } elseif ($action === 'escalate') {
        $resp = api_request('POST', "/support/threads/{$threadId}/escalate/", [], $token);
        if ($resp['ok']) {
            header('Location: /support/?thread=' . $threadId);
            exit;
        }
        $error = $resp['error'] ?: 'Could not escalate to a human agent.';
    } elseif ($action === 'claim') {
        $resp = api_request('POST', "/support/threads/{$threadId}/claim/", [], $token);
        if ($resp['ok']) {
            header('Location: /support/?thread=' . $threadId);
            exit;
        }
        $error = $resp['error'] ?: 'Could not claim this conversation.';
    }
}

$threadsResp = api_request('GET', '/support/threads/', null, $token);
$threads = api_list($threadsResp);
$activeId = (int) ($_GET['thread'] ?? ($threads[0]['id'] ?? 0));
$activeThread = null;
$messages = [];
foreach ($threads as $threadItem) {
    if ((int) ($threadItem['id'] ?? 0) === $activeId) {
        $activeThread = $threadItem;
        break;
    }
}
if ($activeThread === null && $threads) {
    $activeThread = $threads[0];
    $activeId = (int) ($activeThread['id'] ?? 0);
}
if ($activeId > 0) {
    $messages = api_list(api_request('GET', "/support/threads/{$activeId}/messages/", null, $token));
}

$lastMessageId = 0;
foreach ($messages as $messageItem) {
    $lastMessageId = max($lastMessageId, (int) ($messageItem['id'] ?? 0));
}

$activeStatus = (string) ($activeThread['status'] ?? '');
$activeAssigned = (int) ($activeThread['assigned_to'] ?? 0);
$activeAssignedName = (string) ($activeThread['assigned_to_name'] ?? '');
$canEscalate = $activeThread && !$readOnly && $activeStatus === 'open' && $activeAssigned === 0;
$canClaim = $activeThread && $isStaff && !in_array($activeStatus, ['resolved', 'closed'], true) && $activeAssigned === 0;
$canPost = $activeThread && !$readOnly && in_array($activeStatus, ['open', 'pending'], true);
$statusOptions = $isStaff ? ['open', 'pending', 'resolved', 'closed'] : ['open', 'closed'];
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($pageTitle); ?> - <?php echo h($config['app_name']); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
  <style>
    .chat-layout{display:grid;grid-template-columns:320px 1fr;gap:1rem;min-height:65vh}
    .chat-threads{max-height:70vh;overflow:auto}
    .chat-thread-item{display:block;padding:.85rem 1rem;border-bottom:1px solid var(--border);text-decoration:none;color:inherit}
    .chat-thread-item:hover{background:#f8fafc}.chat-thread-item.active{background:var(--teal-soft);border-left:3px solid var(--teal)}
    .chat-messages{height:52vh;overflow:auto;padding:1rem;background:#f8fafc;border:1px solid var(--border);border-radius:12px}
    .chat-bubble{max-width:78%;padding:.75rem 1rem;border-radius:14px;margin-bottom:.75rem}
    .chat-bubble.user{margin-left:auto;background:var(--navy);color:#fff}
    .chat-bubble.incoming{margin-right:auto;background:#fff;border:1px solid var(--border)}
    .chat-bubble.incoming.ai{background:var(--teal-soft);border-color:#bfe8e1}
    .chat-bubble.incoming.staff{background:#eef6ff;border-color:#cfe4ff}
    .chat-bubble.incoming.system{background:#f1f5f9;border-color:#e2e8f0;color:#475569;font-style:italic}
    .chat-text{white-space:pre-wrap}
    .chat-meta{font-size:.72rem;opacity:.8;margin-top:.25rem}
    .chat-status{font-size:.82rem;border-radius:10px;padding:.6rem .8rem;margin-bottom:.75rem;background:var(--teal-soft);color:#25645f}
    .chat-status.warning{background:#fff7ed;color:#9a3412}
    .chat-status.muted{background:#f1f5f9;color:#475569}
    @media (max-width:991.98px){.chat-layout{grid-template-columns:1fr}.chat-messages{height:45vh}}
  </style>
</head>
<body>
<div class="app-shell d-flex">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="main flex-grow-1">
    <?php include __DIR__ . '/../components/header.php'; ?>
    <main class="content container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h2 class="h4 mb-1">Support Chat</h2>
          <p class="text-muted mb-0">AI-first help with seamless escalation to a human support agent.</p>
        </div>
      </div>
      <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo h($error); ?></div><?php endif; ?>
      <div class="chat-layout">
        <div class="card chat-threads">
          <div class="card-header bg-white"><strong>Conversations</strong></div>
          <div class="list-group list-group-flush">
            <?php if (!$threads): ?><div class="p-3 text-muted small">No conversations yet.</div><?php endif; ?>
            <?php foreach ($threads as $threadItem): $tid = (int) ($threadItem['id'] ?? 0); ?>
              <a class="chat-thread-item <?php echo $tid === $activeId ? 'active' : ''; ?>" href="/support/?thread=<?php echo $tid; ?>">
                <div class="d-flex justify-content-between gap-2">
                  <span class="fw-semibold small"><?php echo h($threadItem['subject'] ?? ''); ?></span>
                  <span class="badge text-bg-<?php echo ($threadItem['status'] ?? '') === 'open' ? 'success' : (($threadItem['status'] ?? '') === 'resolved' ? 'secondary' : 'warning'); ?>"><?php echo h($threadItem['status'] ?? ''); ?></span>
                </div>
                <div class="small text-muted mt-1"><?php echo h($threadItem['last_message']['body'] ?? 'No messages yet'); ?></div>
              </a>
            <?php endforeach; ?>
          </div>
          <div class="p-3 border-top">
            <details>
              <summary class="small fw-semibold mb-2" style="cursor:pointer">New conversation</summary>
              <form method="post" class="mt-2">
                <?php echo csrf_field(); ?><input type="hidden" name="action" value="create_thread">
                <div class="mb-2"><input class="form-control form-control-sm" name="subject" placeholder="Subject" required maxlength="255"></div>
                <div class="mb-2"><select class="form-select form-select-sm" name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option></select></div>
                <div class="mb-2"><textarea class="form-control form-control-sm" name="body" rows="3" placeholder="How can we help?" required></textarea></div>
                <button class="btn btn-teal btn-sm w-100" type="submit">Start chat</button>
              </form>
            </details>
          </div>
        </div>

        <div class="card">
          <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <div>
              <strong><?php echo h($activeThread['subject'] ?? 'Select a conversation'); ?></strong>
              <?php if ($activeThread): ?>
                <div class="small text-muted">#<?php echo h($activeThread['id']); ?> &middot; <?php echo h($activeThread['priority'] ?? ''); ?> priority<?php if ($activeAssignedName !== ''): ?> &middot; agent: <?php echo h($activeAssignedName); ?><?php endif; ?></div>
              <?php endif; ?>
            </div>
            <?php if ($activeThread && !$readOnly): ?>
              <div class="d-flex gap-2 align-items-center flex-wrap">
                <?php if ($canEscalate): ?>
                  <form method="post" class="d-inline">
                    <?php echo csrf_field(); ?><input type="hidden" name="action" value="escalate"><input type="hidden" name="thread_id" value="<?php echo (int) $activeId; ?>">
                    <button class="btn btn-sm btn-outline-warning" type="submit"><i class="bi bi-person-up me-1"></i>Talk to a human</button>
                  </form>
                <?php endif; ?>
                <?php if ($canClaim): ?>
                  <form method="post" class="d-inline">
                    <?php echo csrf_field(); ?><input type="hidden" name="action" value="claim"><input type="hidden" name="thread_id" value="<?php echo (int) $activeId; ?>">
                    <button class="btn btn-sm btn-teal" type="submit"><i class="bi bi-person-check me-1"></i>Claim</button>
                  </form>
                <?php endif; ?>
                <form method="post" class="d-flex gap-2 align-items-center">
                  <?php echo csrf_field(); ?><input type="hidden" name="action" value="set_status"><input type="hidden" name="thread_id" value="<?php echo (int) $activeId; ?>">
                  <select class="form-select form-select-sm" name="status" style="width:auto">
                    <?php foreach ($statusOptions as $statusOption): ?>
                      <option value="<?php echo h($statusOption); ?>" <?php echo $activeStatus === $statusOption ? 'selected' : ''; ?>><?php echo h(ucfirst($statusOption)); ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-outline-secondary" type="submit">Update</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
          <div class="card-body">
            <?php if ($activeThread): ?>
              <?php if ($activeStatus === 'open' && $activeAssigned === 0): ?>
                <div class="chat-status">AI assistant is handling this chat. Ask a question anytime, or choose <strong>Talk to a human</strong>.</div>
              <?php elseif ($activeStatus === 'pending' && $activeAssigned > 0): ?>
                <div class="chat-status">Support agent <strong><?php echo h($activeAssignedName); ?></strong> is handling this chat.</div>
              <?php elseif ($activeStatus === 'pending'): ?>
                <div class="chat-status warning">Waiting for a human support agent. The AI assistant is paused.</div>
              <?php elseif (in_array($activeStatus, ['resolved', 'closed'], true)): ?>
                <div class="chat-status muted">This conversation is <?php echo h($activeStatus); ?>. Reopen it to continue.</div>
              <?php endif; ?>
            <?php endif; ?>
            <div class="chat-messages" id="chatMessages">
              <?php if (!$activeThread): ?><div class="text-muted">Start a new conversation to contact support.</div><?php endif; ?>
              <?php if ($activeThread && !$messages): ?><div class="text-muted">No messages yet. Say hello to get started.</div><?php endif; ?>
              <?php foreach ($messages as $message): ?>
                <?php
                $senderId = (int) ($message['sender'] ?? 0);
                $mine = $senderId > 0 && $senderId === $currentUserId;
                $type = preg_replace('/[^a-z]/', '', (string) ($message['sender_type'] ?? 'staff')) ?: 'staff';
                $bubbleClass = $mine ? 'user' : 'incoming ' . $type;
                if ($mine) {
                    $label = 'You';
                } elseif ($type === 'ai') {
                    $label = 'AI assistant';
                } elseif ($type === 'system') {
                    $label = 'System';
                } else {
                    $label = (string) ($message['sender_name'] ?? '');
                    if ($label === '') {
                        $label = $type === 'staff' ? 'Support agent' : 'User';
                    }
                }
                ?>
                <div class="chat-bubble <?php echo h($bubbleClass); ?>">
                  <div class="chat-text"><?php echo h($message['body'] ?? ''); ?></div>
                  <div class="chat-meta"><?php echo h($label); ?> &middot; <?php echo h($message['created_at'] ?? ''); ?></div>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if ($canPost): ?>
              <form method="post" class="mt-3">
                <?php echo csrf_field(); ?><input type="hidden" name="action" value="send_message"><input type="hidden" name="thread_id" value="<?php echo (int) $activeId; ?>">
                <div class="d-flex gap-2">
                  <textarea class="form-control" name="body" rows="2" placeholder="Type your message..." required></textarea>
                  <button class="btn btn-teal align-self-end" type="submit" aria-label="Send message"><i class="bi bi-send"></i></button>
                </div>
              </form>
            <?php elseif ($readOnly): ?>
              <div class="text-muted small mt-3">Read-only access.</div>
            <?php elseif ($activeThread): ?>
              <div class="text-muted small mt-3">Reopen the conversation to send a message.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
<script>
(function () {
  const messagesEl = document.getElementById('chatMessages');
  if (!messagesEl) return;
  messagesEl.scrollTop = messagesEl.scrollHeight;

  const threadId = <?php echo (int) $activeId; ?>;
  const currentUserId = <?php echo $currentUserId; ?>;
  let lastId = <?php echo (int) $lastMessageId; ?>;
  if (!threadId) return;

  function labelFor(message) {
    if (message.sender_type === 'ai') return 'AI assistant';
    if (message.sender_type === 'system') return 'System';
    if (message.sender_name) return message.sender_name;
    return message.sender_type === 'staff' ? 'Support agent' : 'User';
  }

  function bubbleClass(message) {
    const mine = message.sender && Number(message.sender) === currentUserId;
    if (mine) return 'user';
    const type = String(message.sender_type || 'staff').replace(/[^a-z]/g, '') || 'staff';
    return 'incoming ' + type;
  }

  function appendMessage(message) {
    const bubble = document.createElement('div');
    bubble.className = 'chat-bubble ' + bubbleClass(message);
    const text = document.createElement('div');
    text.className = 'chat-text';
    text.textContent = message.body || '';
    const meta = document.createElement('div');
    meta.className = 'chat-meta';
    meta.textContent = labelFor(message) + ' \u00b7 ' + (message.created_at || '');
    bubble.appendChild(text);
    bubble.appendChild(meta);
    messagesEl.appendChild(bubble);
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  let busy = false;
  async function poll() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const response = await fetch('/support/feed.php?thread=' + encodeURIComponent(threadId) + '&after=' + encodeURIComponent(lastId), {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin'
      });
      if (!response.ok) return;
      const data = await response.json();
      if (!Array.isArray(data.messages)) return;
      const fresh = data.messages
        .filter(function (message) { return Number(message.id) > lastId; })
        .sort(function (a, b) { return Number(a.id) - Number(b.id); });
      fresh.forEach(function (message) {
        appendMessage(message);
        lastId = Math.max(lastId, Number(message.id));
      });
    } catch (error) {
      /* transient network errors are ignored; next poll retries */
    } finally {
      busy = false;
    }
  }

  window.setInterval(poll, 4000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) poll();
  });
  window.setTimeout(poll, 1200);
})();
</script>
</body>
</html>
