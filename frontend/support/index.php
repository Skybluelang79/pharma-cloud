<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('support');
$config = app_config();
$pageTitle = 'Support Chat';
$token = $_SESSION['access_token'] ?? null;
$user = current_user();
$error = null;
$notice = null;

function h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? '';
    if ($action === 'create_thread') {
        $subject = trim((string)($_POST['subject'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $priority = (string)($_POST['priority'] ?? 'medium');
        if ($subject === '' || $body === '') {
            $error = 'Subject and message are required.';
        } else {
            $resp = api_request('POST', '/support/threads/', ['subject' => $subject, 'priority' => $priority], $token);
            if ($resp['ok'] && is_array($resp['data'])) {
                $threadId = (int)($resp['data']['id'] ?? 0);
                $msg = api_request('POST', "/support/threads/{$threadId}/messages/", ['body' => $body], $token);
                if ($msg['ok']) {
                    header('Location: /support/?thread=' . $threadId);
                    exit;
                }
                $error = $msg['error'] ?: 'Thread created but message could not be sent.';
            } else {
                $error = $resp['error'] ?: 'Could not create support thread.';
            }
        }
    } elseif ($action === 'send_message') {
        $threadId = (int)($_POST['thread_id'] ?? 0);
        $body = trim((string)($_POST['body'] ?? ''));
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
        $threadId = (int)($_POST['thread_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $resp = api_request('POST', "/support/threads/{$threadId}/status/", ['status' => $status], $token);
        if ($resp['ok']) { header('Location: /support/?thread=' . $threadId); exit; }
        $error = $resp['error'] ?: 'Could not update status.';
    }
}

$threadsResp = api_request('GET', '/support/threads/', null, $token);
$threads = api_list($threadsResp);
$activeId = (int)($_GET['thread'] ?? ($threads[0]['id'] ?? 0));
$activeThread = null;
$messages = [];
foreach ($threads as $t) { if ((int)($t['id'] ?? 0) === $activeId) { $activeThread = $t; break; } }
if ($activeThread === null && $threads) { $activeThread = $threads[0]; $activeId = (int)($activeThread['id'] ?? 0); }
if ($activeId > 0) {
    $msgResp = api_request('GET', "/support/threads/{$activeId}/messages/", null, $token);
    $messages = api_list($msgResp);
}
?>
<!doctype html>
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
    .chat-bubble.staff,.chat-bubble.system{background:#fff;border:1px solid var(--border)}
    .chat-meta{font-size:.72rem;opacity:.8;margin-top:.25rem}
    @media (max-width:991.98px){.chat-layout{grid-template-columns:1fr}.chat-messages{height:45vh}}
  </style>
</head>
<body><div class="app-shell d-flex"><?php include __DIR__ . '/../components/sidebar.php'; ?><div class="main flex-grow-1">
<?php include __DIR__ . '/../components/header.php'; ?>
<main class="content container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="h4 mb-1">Support Chat</h2><p class="text-muted mb-0">Message the support team and track requests in real time.</p></div>
  </div>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo h($error); ?></div><?php endif; ?>
  <div class="chat-layout">
    <div class="card chat-threads">
      <div class="card-header bg-white"><strong>Conversations</strong></div>
      <div class="list-group list-group-flush">
        <?php if (!$threads): ?><div class="p-3 text-muted small">No conversations yet.</div><?php endif; ?>
        <?php foreach ($threads as $t): $tid=(int)($t['id']??0); ?>
          <a class="chat-thread-item <?php echo $tid===$activeId?'active':''; ?>" href="/support/?thread=<?php echo $tid; ?>">
            <div class="d-flex justify-content-between gap-2"><span class="fw-semibold small"><?php echo h($t['subject'] ?? ''); ?></span><span class="badge text-bg-<?php echo ($t['status']??'')==='open'?'success':(($t['status']??'')==='resolved'?'secondary':'warning'); ?>"><?php echo h($t['status'] ?? ''); ?></span></div>
            <div class="small text-muted mt-1"><?php echo h(($t['last_message']['body'] ?? 'No messages yet')); ?></div>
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
      <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
        <div>
          <strong><?php echo h($activeThread['subject'] ?? 'Select a conversation'); ?></strong>
          <?php if ($activeThread): ?><div class="small text-muted">#<?php echo h($activeThread['id']); ?> · <?php echo h($activeThread['priority'] ?? ''); ?> priority</div><?php endif; ?>
        </div>
        <?php if ($activeThread && !is_read_only_user()): ?>
          <form method="post" class="d-flex gap-2 align-items-center">
            <?php echo csrf_field(); ?><input type="hidden" name="action" value="set_status"><input type="hidden" name="thread_id" value="<?php echo (int)$activeId; ?>">
            <select class="form-select form-select-sm" name="status" style="width:auto">
              <?php foreach (['open','pending','resolved','closed'] as $s): ?><option value="<?php echo $s; ?>" <?php echo (($activeThread['status']??'')===$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-secondary" type="submit">Update</button>
          </form>
        <?php endif; ?>
      </div>
      <div class="card-body">
        <div class="chat-messages" id="chatMessages">
          <?php if (!$activeThread): ?><div class="text-muted">Start a new conversation to contact support.</div><?php endif; ?>
          <?php foreach ($messages as $m): $mine = (($m['sender'] ?? null) == ($user['id'] ?? null)); ?>
            <div class="chat-bubble <?php echo $mine ? 'user' : h($m['sender_type'] ?? 'staff'); ?>">
              <div><?php echo nl2br(h($m['body'] ?? '')); ?></div>
              <div class="chat-meta"><?php echo h($m['sender_name'] ?? ($m['sender_type'] ?? '')); ?> · <?php echo h($m['created_at'] ?? ''); ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if ($activeThread && !is_read_only_user()): ?>
          <form method="post" class="mt-3">
            <?php echo csrf_field(); ?><input type="hidden" name="action" value="send_message"><input type="hidden" name="thread_id" value="<?php echo (int)$activeId; ?>">
            <div class="d-flex gap-2">
              <textarea class="form-control" name="body" rows="2" placeholder="Type your message..." required></textarea>
              <button class="btn btn-teal align-self-end" type="submit"><i class="bi bi-send"></i></button>
            </div>
          </form>
        <?php elseif ($activeThread): ?>
          <div class="text-muted small mt-3">Read-only access.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
<script>
const cm=document.getElementById('chatMessages'); if(cm) cm.scrollTop=cm.scrollHeight;
setInterval(function(){
  const ta=document.querySelector('textarea[name="body"]');
  if(ta && ta.value.trim()!=='') return;
  if(document.visibilityState!=='visible') return;
  const url=new URL(window.location.href); url.searchParams.set('_ts', Date.now());
  fetch(url.toString(), {credentials:'same-origin'}).then(r=>r.text()).then(html=>{
    const doc=new DOMParser().parseFromString(html,'text/html');
    const next=doc.getElementById('chatMessages'); const cur=document.getElementById('chatMessages');
    if(next && cur && next.innerHTML !== cur.innerHTML){ cur.innerHTML=next.innerHTML; cur.scrollTop=cur.scrollHeight; }
  }).catch(()=>{});
}, 10000);
</script>
</body></html>
