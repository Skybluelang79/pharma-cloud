<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('ai');
$config = app_config();
$pageTitle = 'AI Assistant';
$token = $_SESSION['access_token'] ?? null;
$error = null;

function h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $message = trim((string)($_POST['message'] ?? ''));
    $conversationId = (int)($_POST['conversation_id'] ?? 0);
    if ($message === '') {
        $error = 'Message is required.';
    } else {
        $payload = ['message' => $message];
        if ($conversationId > 0) $payload['conversation_id'] = $conversationId;
        $resp = api_request('POST', '/ai/chat/', $payload, $token);
        if ($resp['ok'] && is_array($resp['data'])) {
            $newId = (int)($resp['data']['conversation_id'] ?? $conversationId);
            header('Location: /ai/?conversation=' . $newId);
            exit;
        }
        $error = $resp['error'] ?: 'The AI assistant could not respond right now.';
    }
}

$conversations = api_list(api_request('GET', '/ai/conversations/', null, $token));
$activeId = (int)($_GET['conversation'] ?? ($conversations[0]['id'] ?? 0));
$activeConversation = null;
$messages = [];
foreach ($conversations as $c) { if ((int)($c['id'] ?? 0) === $activeId) { $activeConversation = $c; break; } }
if ($activeConversation === null && $conversations) { $activeConversation = $conversations[0]; $activeId = (int)($activeConversation['id'] ?? 0); }
if ($activeId > 0) {
    $messages = api_list(api_request('GET', "/ai/conversations/{$activeId}/messages/", null, $token));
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
    .ai-layout{display:grid;grid-template-columns:300px 1fr;gap:1rem;min-height:65vh}
    .ai-list{max-height:70vh;overflow:auto}
    .ai-item{display:block;padding:.85rem 1rem;border-bottom:1px solid var(--border);text-decoration:none;color:inherit}
    .ai-item:hover{background:#f8fafc}.ai-item.active{background:var(--teal-soft);border-left:3px solid var(--teal)}
    .ai-messages{height:52vh;overflow:auto;padding:1rem;background:#f8fafc;border:1px solid var(--border);border-radius:12px}
    .ai-bubble{max-width:82%;padding:.85rem 1rem;border-radius:14px;margin-bottom:.75rem;white-space:normal}
    .ai-bubble.user{margin-left:auto;background:var(--navy);color:#fff}
    .ai-bubble.assistant{background:#fff;border:1px solid var(--border)}
    .ai-meta{font-size:.72rem;opacity:.75;margin-top:.35rem}
    .ai-suggestions button{white-space:normal;text-align:left}
    @media (max-width:991.98px){.ai-layout{grid-template-columns:1fr}.ai-messages{height:45vh}}
  </style>
</head>
<body><div class="app-shell d-flex"><?php include __DIR__ . '/../components/sidebar.php'; ?><div class="main flex-grow-1">
<?php include __DIR__ . '/../components/header.php'; ?>
<main class="content container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="h4 mb-1">AI Assistant</h2><p class="text-muted mb-0">Guided answers with read-only inventory lookups. Uses your configured AI provider when available, otherwise built-in guidance.</p></div>
    <div class="d-flex gap-2">
      <a class="btn btn-sm btn-outline-warning" href="/support/"><i class="bi bi-person-up me-1"></i>Talk to a human</a>
      <a class="btn btn-sm btn-outline-secondary" href="/ai/"><i class="bi bi-plus-lg me-1"></i>New chat</a>
    </div>
  </div>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo h($error); ?></div><?php endif; ?>
  <div class="ai-layout">
    <div class="card ai-list">
      <div class="card-header bg-white"><strong>Conversations</strong></div>
      <div class="list-group list-group-flush">
        <?php if (!$conversations): ?><div class="p-3 text-muted small">No conversations yet. Ask a question to start.</div><?php endif; ?>
        <?php foreach ($conversations as $c): $cid=(int)($c['id']??0); ?>
          <a class="ai-item <?php echo $cid===$activeId?'active':''; ?>" href="/ai/?conversation=<?php echo $cid; ?>">
            <div class="fw-semibold small"><?php echo h($c['title'] ?: 'Conversation'); ?></div>
            <div class="small text-muted mt-1"><?php echo h($c['last_message']['content'] ?? 'No messages'); ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-header bg-white"><strong><?php echo h($activeConversation['title'] ?? 'New conversation'); ?></strong></div>
      <div class="card-body">
        <div class="ai-messages" id="aiMessages">
          <?php if (!$messages): ?>
            <div class="ai-bubble assistant">
              <div><strong>Pharma Cloud Assistant</strong><div class="mt-2">I can help with inventory, quality/CAPA, regulatory, manufacturing, clinical, distribution, documents, CRM, and audit workflows. What do you need help with?</div></div>
            </div>
          <?php endif; ?>
          <?php foreach ($messages as $m): $role = $m['role'] ?? 'assistant'; if ($role === 'system') continue; ?>
            <div class="ai-bubble <?php echo $role === 'user' ? 'user' : 'assistant'; ?>">
              <div><?php echo nl2br(h($m['content'] ?? '')); ?></div>
              <div class="ai-meta"><?php echo $role === 'user' ? 'You' : 'Assistant'; ?> · <?php echo h($m['created_at'] ?? ''); ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if (!is_read_only_user()): ?>
          <div class="ai-suggestions d-flex flex-wrap gap-2 mt-3">
            <?php foreach (['What is currently low on stock?','Which batches expire in the next 30 days?','How do I record a stock receipt?','What should a deviation report include?','How can I prepare for an audit?'] as $s): ?>
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('aiMessage').value=<?php echo json_encode($s); ?>;document.getElementById('aiMessage').focus();"><?php echo h($s); ?></button>
            <?php endforeach; ?>
          </div>
          <form method="post" class="mt-3">
            <?php echo csrf_field(); ?><input type="hidden" name="conversation_id" value="<?php echo (int)$activeId; ?>">
            <div class="d-flex gap-2">
              <textarea id="aiMessage" class="form-control" name="message" rows="2" placeholder="Ask about a workflow, record, or compliance task..." required></textarea>
              <button class="btn btn-teal align-self-end" type="submit"><i class="bi bi-send"></i></button>
            </div>
          </form>
        <?php else: ?><div class="text-muted small mt-3">Read-only access.</div><?php endif; ?>
      </div>
    </div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
<script>const am=document.getElementById('aiMessages'); if(am) am.scrollTop=am.scrollHeight;</script>
</body></html>
