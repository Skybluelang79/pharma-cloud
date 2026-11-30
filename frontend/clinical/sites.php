<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('clinical');
$config = app_config(); $pageTitle = 'Clinical - Research Sites'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'study' => $_POST['study'] ?? null,
        'site_number' => trim($_POST['site_number'] ?? ''),
        'name' => trim($_POST['name'] ?? ''),
        'institution' => trim($_POST['institution'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'city' => trim($_POST['city'] ?? ''),
        'status' => $_POST['status'] ?? 'pending',
        'activation_date' => $_POST['activation_date'] ?: null,
        'contact_name' => trim($_POST['contact_name'] ?? ''),
        'contact_email' => trim($_POST['contact_email'] ?? ''),
    ];
    $resp = api_request('POST', '/clinical/sites/', $payload, $token);
    if ($resp['ok']) $message = 'Research site created.'; else $error = $resp['error'] ?? 'Failed to create site.';
}
$studies = api_request('GET', '/clinical/studies/', null, $token);
$list = api_request('GET', '/clinical/sites/', null, $token);
$studyList = api_list($studies); $rows = api_list($list);
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo htmlspecialchars($config['app_name']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/app.css"></head>
<body><div class="app-shell d-flex"><?php include __DIR__ . '/../components/sidebar.php'; ?><div class="main flex-grow-1">
<?php include __DIR__ . '/../components/header.php'; ?>
<main class="content container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Research Sites</h2><p class="text-muted mb-0">Manage clinical trial sites, institutions, activation, and contacts.</p></div><a class="btn btn-outline-secondary btn-sm" href="/clinical/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Site</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">Study *</label><select name="study" class="form-select form-select-sm" required><option value="">Select study</option><?php foreach($studyList as $s): ?><option value="<?php echo htmlspecialchars((string)$s['id']); ?>"><?php echo htmlspecialchars(($s['study_id']??'').' - '.($s['title']??'')); ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Site No. *</label><input name="site_number" class="form-control form-control-sm" required></div><div class="col-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="pending">Pending</option><option value="active">Active</option><option value="inactive">Inactive</option></select></div></div>
        <div class="mb-2"><label class="form-label">Site name *</label><input name="name" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Institution</label><input name="institution" class="form-control form-control-sm"></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Country</label><input name="country" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">City</label><input name="city" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Activation date</label><input type="date" name="activation_date" class="form-control form-control-sm"></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Contact name</label><input name="contact_name" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Contact email</label><input type="email" name="contact_email" class="form-control form-control-sm"></div></div>
        <button class="btn btn-teal w-100 mt-2" type="submit">Create site</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Study</th><th>Site No.</th><th>Name/Institution</th><th>Location</th><th>Status</th><th>Activation</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No sites found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): ?><tr>
        <td><?php echo htmlspecialchars($r['study_title']??(string)($r['study']??'')); ?></td><td><code><?php echo htmlspecialchars($r['site_number']??''); ?></code></td>
        <td><div><?php echo htmlspecialchars($r['name']??''); ?></div><div class="small text-muted"><?php echo htmlspecialchars($r['institution']??''); ?></div></td>
        <td><?php echo htmlspecialchars(trim(($r['city']??'').(($r['country']??'')?', '.($r['country']??''):''),', ')); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td><td><?php echo htmlspecialchars($r['activation_date']??'—'); ?></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

