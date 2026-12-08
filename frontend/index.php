<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
start_app_session();

if (current_user()) {
    header('Location: /dashboard.php');
    exit;
}

$config = app_config();
$appName = (string) ($config['app_name'] ?? 'Pharma Cloud');

$modules = [
    ['Inventory', 'bi-box-seam', 'Products, batches, expiry and cold-chain stock.'],
    ['Quality (QMS)', 'bi-shield-check', 'Deviations, CAPA and non-conformance control.'],
    ['Regulatory', 'bi-file-earmark-text', 'Submissions, licences and renewal tracking.'],
    ['Manufacturing', 'bi-gear-wide-connected', 'Work orders, batches and production records.'],
    ['Clinical', 'bi-clipboard2-pulse', 'Trials, participants and protocol oversight.'],
    ['Distribution', 'bi-truck', 'Shipments, cold chain and chain of custody.'],
    ['Documents', 'bi-folder2-open', 'Controlled versions, approvals and training.'],
    ['CRM & Sales', 'bi-people', 'Accounts, HCPs and customer support cases.'],
    ['Audit', 'bi-journal-check', 'Immutable, filterable audit trails.'],
    ['AI Assistant', 'bi-robot', 'Guided answers and read-only data lookups.'],
];
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Pharma Cloud unifies inventory, quality, regulatory, manufacturing, clinical and distribution workflows in one validated, role-based workspace.">
  <meta name="theme-color" content="#060f1e">
  <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
  <title><?php echo htmlspecialchars($appName, ENT_QUOTES, 'UTF-8'); ?> - The operating system for modern pharma teams</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
  <link rel="stylesheet" href="/assets/css/landing.css">
</head>
<body class="landing-body">
<a class="landing-skip" href="#main">Skip to content</a>
<canvas id="landing-canvas" class="landing-canvas" aria-hidden="true"></canvas>
<div class="landing-glow landing-glow-a" aria-hidden="true"></div>
<div class="landing-glow landing-glow-b" aria-hidden="true"></div>

<header class="landing-nav" id="landingNav">
  <div class="container-xl d-flex align-items-center justify-content-between gap-3">
    <a class="landing-brand" href="/index.php" aria-label="<?php echo htmlspecialchars($appName, ENT_QUOTES, 'UTF-8'); ?> home">
      <img src="/assets/img/logo.svg" alt="">
      <span><?php echo htmlspecialchars($appName, ENT_QUOTES, 'UTF-8'); ?></span>
    </a>
    <nav class="landing-links d-none d-lg-flex" aria-label="Primary">
      <a href="#platform">Platform</a>
      <a href="#modules">Modules</a>
      <a href="#workflow">How it works</a>
      <a href="#security">Security</a>
    </nav>
    <div class="landing-actions">
      <a class="landing-signin d-none d-sm-inline-flex" href="/login.php">Sign in</a>
      <a class="btn btn-teal landing-cta" href="/signup.php">Get started <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
      <button class="landing-menu-btn d-lg-none" type="button" id="landingMenuBtn" aria-expanded="false" aria-controls="landingMobileMenu" aria-label="Toggle menu"><i class="bi bi-list" aria-hidden="true"></i></button>
    </div>
  </div>
  <div class="landing-mobile-menu" id="landingMobileMenu" hidden>
    <div class="container-xl">
      <a href="#platform">Platform</a>
      <a href="#modules">Modules</a>
      <a href="#workflow">How it works</a>
      <a href="#security">Security</a>
      <a href="/login.php">Sign in</a>
    </div>
  </div>
</header>

<main id="main">
  <section class="hero">
    <div class="container-xl">
      <div class="row align-items-center g-5">
        <div class="col-lg-6">
          <span class="hero-badge reveal"><span class="hero-dot" aria-hidden="true"></span> GxP-ready pharmaceutical operations</span>
          <h1 class="reveal">The operating system for <span class="grad">modern pharma teams</span>.</h1>
          <p class="hero-lead reveal">Unify inventory, quality, regulatory, manufacturing, clinical, distribution, documents, CRM and audit in one validated, role-based workspace built for regulated operations.</p>
          <div class="hero-actions reveal">
            <a class="btn btn-teal btn-lg" href="/signup.php">Start your workspace</a>
            <a class="btn btn-outline-light btn-lg" href="/login.php">Sign in</a>
          </div>
          <ul class="hero-points reveal">
            <li><i class="bi bi-shield-check" aria-hidden="true"></i> Immutable audit trails</li>
            <li><i class="bi bi-diagram-3" aria-hidden="true"></i> End-to-end traceability</li>
            <li><i class="bi bi-robot" aria-hidden="true"></i> AI assistance built in</li>
          </ul>
        </div>
        <div class="col-lg-6">
          <div class="hero-visual reveal">
            <div class="hero-3d" id="hero-3d" role="img" aria-label="Interactive 3D visualization of a connected pharmaceutical data network">
              <div class="hero-3d-fallback" aria-hidden="true"><span></span><span></span><span></span></div>
            </div>
            <div class="hero-card hero-card-top">
              <div class="hc-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></div>
              <div>
                <div class="hc-label">Batch release</div>
                <div class="hc-value">98.6% <span class="hc-up">+2.4%</span></div>
              </div>
            </div>
            <div class="hero-card hero-card-bottom">
              <div class="hc-row"><span>Expiry risk</span><strong>12 batches</strong></div>
              <div class="hc-bar"><span style="width:38%"></span></div>
              <div class="hc-row hc-muted"><span>Audit coverage</span><strong>100%</strong></div>
            </div>
          </div>
        </div>
      </div>
      <div class="hero-stats reveal">
        <div><strong>10</strong><span>integrated modules</span></div>
        <div><strong>100%</strong><span>auditable actions</span></div>
        <div><strong>24/7</strong><span>role-based access</span></div>
        <div><strong>1</strong><span>validated workspace</span></div>
      </div>
    </div>
  </section>

  <section class="platform" id="platform">
    <div class="container-xl">
      <div class="row align-items-center g-5">
        <div class="col-lg-5">
          <span class="section-eyebrow reveal">Live operations canvas</span>
          <h2 class="reveal">A command center rendered for clarity.</h2>
          <p class="section-lead reveal">Operational signals drawn on canvas - inventory accuracy, batch throughput and release velocity - so teams act before issues become deviations.</p>
          <ul class="feature-list">
            <li class="reveal"><i class="bi bi-activity" aria-hidden="true"></i><div><strong>Signal over noise</strong><span>High-signal metrics for quality, supply and compliance leaders.</span></div></li>
            <li class="reveal"><i class="bi bi-layers" aria-hidden="true"></i><div><strong>Connected records</strong><span>Every batch, document and approval linked end to end.</span></div></li>
            <li class="reveal"><i class="bi bi-lightning-charge" aria-hidden="true"></i><div><strong>Faster decisions</strong><span>Surface risk before it reaches a patient or a regulator.</span></div></li>
          </ul>
        </div>
        <div class="col-lg-7">
          <div class="ops-panel reveal">
            <div class="ops-head">
              <div class="ops-title"><span class="ops-dot" aria-hidden="true"></span> Operations overview</div>
              <span class="ops-pill">Live</span>
            </div>
            <div class="ops-canvas-wrap">
              <canvas id="ops-canvas" role="img" aria-label="Animated chart showing inventory accuracy and monthly batch releases"></canvas>
            </div>
            <div class="ops-legend">
              <span><i style="background:#5eead4"></i> Inventory accuracy</span>
              <span><i style="background:#60a5fa"></i> Release velocity</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="modules" id="modules">
    <div class="container-xl">
      <div class="section-head">
        <span class="section-eyebrow reveal">One connected platform</span>
        <h2 class="reveal">Every regulated workflow, in one place.</h2>
        <p class="section-lead reveal">Replace disconnected spreadsheets and siloed tools with a single source of truth your teams can audit and trust.</p>
      </div>
      <div class="module-grid">
        <?php foreach ($modules as $module): ?>
          <article class="module-card reveal">
            <span class="module-icon"><i class="bi <?php echo htmlspecialchars($module[1], ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i></span>
            <h3><?php echo htmlspecialchars($module[0], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($module[2], ENT_QUOTES, 'UTF-8'); ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="workflow" id="workflow">
    <div class="container-xl">
      <div class="section-head">
        <span class="section-eyebrow reveal">How it works</span>
        <h2 class="reveal">From sign-up to audited operations in three steps.</h2>
      </div>
      <div class="workflow-grid">
        <article class="workflow-step reveal">
          <span class="step-number">01</span>
          <h3>Create your workspace</h3>
          <p>Register your team and assign roles that match your quality and operations structure.</p>
        </article>
        <article class="workflow-step reveal">
          <span class="step-number">02</span>
          <h3>Configure your modules</h3>
          <p>Enable inventory, quality, regulatory and the rest of your operating stack in minutes.</p>
        </article>
        <article class="workflow-step reveal">
          <span class="step-number">03</span>
          <h3>Operate with confidence</h3>
          <p>Every action is role-checked and written to an immutable audit trail for inspection readiness.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="security" id="security">
    <div class="container-xl">
      <div class="security-panel reveal">
        <div class="row align-items-center g-4">
          <div class="col-lg-6">
            <span class="section-eyebrow">Security and compliance</span>
            <h2>Built for regulated teams from the first line of code.</h2>
            <p class="section-lead">JWT sessions, CSRF protection, role-based access and read-only roles keep sensitive pharmaceutical data protected and traceable.</p>
          </div>
          <div class="col-lg-6">
            <div class="security-grid">
              <span><i class="bi bi-shield-lock" aria-hidden="true"></i> Role-based access</span>
              <span><i class="bi bi-journal-check" aria-hidden="true"></i> Immutable audit trail</span>
              <span><i class="bi bi-key" aria-hidden="true"></i> JWT sessions</span>
              <span><i class="bi bi-bug" aria-hidden="true"></i> CSRF protection</span>
              <span><i class="bi bi-eye-slash" aria-hidden="true"></i> Read-only roles</span>
              <span><i class="bi bi-lock" aria-hidden="true"></i> Encrypted transport</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="final-cta">
    <div class="container-xl">
      <div class="cta-panel reveal">
        <h2>Bring every regulated workflow into one workspace.</h2>
        <p>Start with the modules you need today and scale into a fully auditable operating system for your quality, supply and compliance teams.</p>
        <div class="cta-actions">
          <a class="btn btn-teal btn-lg" href="/signup.php">Create your workspace</a>
          <a class="btn btn-outline-light btn-lg" href="/login.php">Sign in</a>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="landing-footer">
  <div class="container-xl">
    <div class="row g-4 align-items-start">
      <div class="col-lg-4">
        <a class="landing-brand" href="/index.php">
          <img src="/assets/img/logo.svg" alt="">
          <span><?php echo htmlspecialchars($appName, ENT_QUOTES, 'UTF-8'); ?></span>
        </a>
        <p class="footer-tagline">One validated workspace for pharmaceutical inventory, quality, regulatory and clinical operations.</p>
      </div>
      <div class="col-6 col-lg-2 offset-lg-2">
        <h4>Platform</h4>
        <a href="#modules">Modules</a>
        <a href="#platform">Operations canvas</a>
        <a href="#security">Security</a>
      </div>
      <div class="col-6 col-lg-2">
        <h4>Get started</h4>
        <a href="/signup.php">Create account</a>
        <a href="/login.php">Sign in</a>
        <a href="/forgot_password.php">Reset password</a>
      </div>
      <div class="col-lg-2">
        <h4>Workspace</h4>
        <a href="/dashboard.php">Dashboard</a>
        <a href="/support/">Support chat</a>
        <a href="/ai/">AI assistant</a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($appName, ENT_QUOTES, 'UTF-8'); ?>. All rights reserved.</span>
      <span>Designed for GxP-aligned operations.</span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/landing.js"></script>
<script type="module" src="/assets/js/landing-3d.js"></script>
</body>
</html>
