<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('notifications');
$config = app_config();
$pageTitle = 'Notifications';
$token = $_SESSION['access_token'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all_read') {
        api_request('POST', '/notifications/mark-all-read/', [], $token);
    } elseif ($action === 'mark_read') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            api_request('POST', '/notifications/' . $id . '/mark-read/', [], $token);
        }
    }
    header('Location: /notifications/');
    exit;
}

$scope = ($_GET['scope'] ?? '') === 'unread' ? '?unread=true' : '';
$resp = api_request('GET', '/notifications/' . $scope, null, $token);
$items = api_list($resp);

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function notification_safe_link($value): ?string
{
    if (!is_string($value) || $value === '' || preg_match('/[\x00-\x1F\x7F]/', $value)) {
        return null;
    }
    if (!str_starts_with($value, '/') || str_starts_with($value, '//') || str_contains($value, '\\')) {
        return null;
    }
    return $value;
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
</head>
<body><div class="app-shell d-flex"><?php include __DIR__ . '/../components/sidebar.php'; ?><div class="main flex-grow-1">
<?php include __DIR__ . '/../components/header.php'; ?>
<main class="content container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="h4 mb-1">Notifications</h2><p class="text-muted mb-0">Alerts for expiring stock, licenses, training and quality events.</p></div>
    <div class="d-flex gap-2">
      <a class="btn btn-sm btn-outline-secondary" href="/notifications/"><?php echo ($scope === '') ? 'All' : 'Show all'; ?></a>
      <a class="btn btn-sm btn-outline-secondary" href="/notifications/?scope=unread">Unread</a>
      <?php if (!is_read_only_user()): ?><form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="mark_all_read"><button class="btn btn-sm btn-teal">Mark all read</button></form><?php endif; ?>
    </div>
  </div>
  <?php if (!$resp['ok']): ?><div class="alert alert-warning py-2"><?php echo h($resp['error'] ?: 'Notifications unavailable.'); ?></div><?php endif; ?>
  <div class="list-group">
    <?php if (!$items): ?><div class="list-group-item text-muted">No notifications to show.</div><?php endif; ?>
    <?php foreach ($items as $item): ?>
      <?php $severity = $item['severity'] ?? 'info'; ?>
      <div class="list-group-item d-flex justify-content-between align-items-start gap-3 <?php echo empty($item['is_read']) ? 'list-group-item-light' : ''; ?>">
        <div>
          <div class="fw-semibold">
            <span class="badge text-bg-<?php echo $severity === 'critical' ? 'danger' : ($severity === 'warning' ? 'warning' : 'info'); ?>"><?php echo h($severity); ?></span>
            <?php echo h($item['title'] ?? ''); ?>
            <?php if (empty($item['is_read'])): ?><span class="badge text-bg-primary">new</span><?php endif; ?>
          </div>
          <div class="small text-muted"><?php echo h($item['message'] ?? ''); ?></div>
          <div class="small text-muted mt-1"><?php echo h($item['module'] ?? ''); ?> · <?php echo h($item['created_at'] ?? ''); ?></div>
        </div>
        <div class="d-flex flex-column gap-1">
          <?php $link = notification_safe_link($item['link'] ?? null); ?>
          <?php if ($link !== null): ?><a class="btn btn-sm btn-outline-secondary" href="<?php echo h($link); ?>">Open</a><?php endif; ?>
          <?php if (empty($item['is_read']) && !is_read_only_user()): ?>
            <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="mark_read"><input type="hidden" name="id" value="<?php echo h($item['id'] ?? ''); ?>"><button class="btn btn-sm btn-outline-primary">Mark read</button></form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
