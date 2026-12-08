<?php
declare(strict_types=1);

function auth_page_start(string $title, string $subtitle, ?array $config = null): void
{
    $config = $config ?: app_config();
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?>">
  <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
  <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($config['app_name'], ENT_QUOTES, 'UTF-8'); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="auth-body">
<main class="auth-layout">
  <section class="auth-hero">
    <div class="auth-hero-inner">
      <a class="auth-brand" href="/index.php">
        <img src="/assets/img/logo.svg" alt="Pharma Cloud">
        <span>Pharma Cloud</span>
      </a>
      <div class="auth-eyebrow">Enterprise pharmaceutical operations</div>
      <h2>One professional workspace for every regulated workflow.</h2>
      <p class="auth-hero-copy">Inventory, quality, regulatory, manufacturing and clinical teams work from one auditable platform.</p>
      <ul class="auth-features">
        <li><i class="bi bi-shield-check"></i><span>Role-based access and immutable audit trails</span></li>
        <li><i class="bi bi-diagram-3"></i><span>Connected modules with end-to-end traceability</span></li>
        <li><i class="bi bi-clipboard2-check"></i><span>Validation-ready records and controlled documents</span></li>
      </ul>
      <div class="auth-trust">
        <span><i class="bi bi-lock"></i> Secure by design</span>
        <span><i class="bi bi-patch-check"></i> GxP aligned</span>
        <span><i class="bi bi-people"></i> Built for teams</span>
      </div>
    </div>
  </section>
  <section class="auth-panel">
    <div class="auth-card">
      <div class="auth-card-head">
        <img class="auth-logo d-lg-none" src="/assets/img/logo.svg" alt="Pharma Cloud">
        <h1><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?></p>
      </div>
<?php
}

function auth_page_end(): void
{
    ?>
    </div>
  </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
<?php
}
