<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('distribution');
$config = app_config(); $pageTitle = 'Distribution - Suppliers'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'name' => trim($_POST['name'] ?? ''),
        'supplier_code' => trim($_POST['supplier_code'] ?? ''),
        'contact_person' => trim($_POST['contact_person'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'status' => $_POST['status'] ?? 'pending',
        'qualification_status' => trim($_POST['qualification_status'] ?? ''),
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    $resp = api_request('POST', '/distribution/suppliers/', $payload, $token);
    if ($resp['ok']) $message = 'Supplier created.'; else $error = $resp['error'] ?? 'Failed to create supplier.';
}
$list = api_request('GET', '/distribution/suppliers/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Suppliers</h2><p class="text-muted mb-0">Manage supplier registry, qualification, and contact details.</p></div><a class="btn btn-outline-secondary btn-sm" href="/distribution/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Supplier</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Code *</label><input name="supplier_code" class="form-control form-control-sm" required></div><div class="col-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="pending">Pending Approval</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="blocked">Blocked</option></select></div></div>
        <div class="mb-2"><label class="form-label">Name *</label><input name="name" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Contact person</label><input name="contact_person" class="form-control form-control-sm"></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control form-control-sm"></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Country</label><input name="country" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Qualification</label><input name="qualification_status" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Address</label><textarea name="address" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <button class="btn btn-teal w-100" type="submit">Create supplier</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Code</th><th>Name</th><th>Contact</th><th>Country</th><th>Qualification</th><th>Status</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No suppliers found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): ?><tr>
        <td><code><?php echo htmlspecialchars($r['supplier_code']??''); ?></code></td><td><?php echo htmlspecialchars($r['name']??''); ?></td>
        <td><div><?php echo htmlspecialchars($r['contact_person']??'—'); ?></div><div class="small text-muted"><?php echo htmlspecialchars($r['email']??''); ?></div></td>
        <td><?php echo htmlspecialchars($r['country']??'—'); ?></td><td><?php echo htmlspecialchars($r['qualification_status']??'—'); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

