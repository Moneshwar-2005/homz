<?php
/**
 * Smart Dashboard V11 — Fluid SaaS Edition
 * Two-column: Strategic Left | Operational Right Rail
 */

$selCity   = $currentParams['city']   ?? '';
$selBranch = $currentParams['branch'] ?? '';

$hour = (int) date('H');
$greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
$firstName = explode(' ', $_SESSION['employee_name'] ?? 'Executive')[0];

$pendingCount   = count($pendingApprovals ?? []);
$submitCount    = count($mySubmissions   ?? []);
?><link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

<style>
/* ── Modern SaaS Design System ──────────────────────── */
:root {
  --s-bg: #f8fafc;
  --s-card: #ffffff;
  --s-ink: #0f172a;
  --s-ink-soft: #475569;
  --s-muted: #94a3b8;
  --s-primary: #4f46e5; /* Professional Indigo */
  --s-primary-soft: rgba(79, 70, 229, 0.08);
  --s-border: #e2e8f0;
  --s-radius: 16px;
  --s-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
  --font-display: 'Outfit', sans-serif;
  --font-base: 'Plus Jakarta Sans', sans-serif;
}

body {
  background: var(--s-bg);
  font-family: var(--font-base);
  color: var(--s-ink);
  -webkit-font-smoothing: antialiased;
}

/* ── Layout ─────────────────────────────────────────── */
.sdb {
  display: grid;
  grid-template-columns: 1fr 380px;
  gap: 2.5rem;
  padding: 2.5rem 2rem;
  max-width: 1540px;
  margin: 0 auto;
  min-height: calc(100vh - 60px);
}

/* ── Top bar & Filters ──────────────────────────────── */
.sdb-topbar {
  grid-column: 1/-1;
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.5rem;
}

.filter-chip {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  background: var(--s-card);
  border: 1px solid var(--s-border);
  border-radius: 100px;
  padding: 6px 18px;
  box-shadow: var(--s-shadow);
}

.filter-chip select {
  border: none;
  background: transparent;
  font-size: .8rem;
  font-weight: 700;
  color: var(--s-ink);
  cursor: pointer;
  outline: none;
}

.date-stamp {
  font-size: .75rem;
  font-weight: 800;
  color: var(--s-muted);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}

/* ── Hero section ──────────────────────────── */
.hero-area {
  margin: 2rem 0 3rem;
}

.hero-meta {
  font-size: .72rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .15em;
  color: var(--s-primary);
  margin-bottom: 0.8rem;
}

.hero-name {
  font-family: var(--font-display);
  font-size: clamp(2.5rem, 5vw, 3.8rem);
  font-weight: 900;
  line-height: 1.1;
  color: var(--s-ink);
  letter-spacing: -0.04em;
  margin-bottom: 1.5rem;
}

.hero-name em {
  font-style: normal;
  color: var(--s-muted);
}

.hero-sub {
  font-size: 1rem;
  color: var(--s-ink-soft);
  max-width: 550px;
  line-height: 1.6;
}

.hero-sub strong {
  font-weight: 800;
  color: var(--s-primary);
}

/* ── Sections ──────────────────────────────────────── */
.sec-label {
  font-size: .75rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .12em;
  color: var(--s-muted);
  margin-bottom: 1.25rem;
}

/* ── Action Pillars ────────────────────────────────── */
.action-pillars {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1rem;
  margin-bottom: 4rem;
}

.pillar {
  background: var(--s-card);
  border: 1px solid var(--s-border);
  border-radius: var(--s-radius);
  padding: 1.75rem 1.5rem;
  text-decoration: none;
  color: var(--s-ink);
  transition: all 0.3s ease;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.pillar:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
  border-color: var(--s-primary);
}

.pillar-icon {
  width: 48px;
  height: 48px;
  background: var(--s-bg);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
  color: var(--s-ink-soft);
  transition: all 0.3s ease;
}

.pillar:hover .pillar-icon {
  background: var(--s-primary);
  color: #fff;
}

.pillar-title {
  font-size: .95rem;
  font-weight: 800;
}

.pillar-desc {
  font-size: .75rem;
  color: var(--s-muted);
  line-height: 1.5;
}

.pillar-primary {
  background: var(--s-primary);
  border-color: var(--s-primary);
  color: #fff;
}

.pillar-primary .pillar-icon {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
}

.pillar-primary .pillar-desc {
  color: rgba(255, 255, 255, 0.8);
}

.pillar-primary:hover {
  background: #4338ca;
  border-color: #4338ca;
}

.shortcut-badge {
    margin-top: auto;
    font-size: 0.65rem;
    font-weight: 800;
    opacity: 0.7;
    letter-spacing: 0.05em;
}

/* ── Right Rail ────────────────────────────────────── */
.rail-card {
  background: var(--s-card);
  border: 1px solid var(--s-border);
  border-radius: var(--s-radius);
  margin-bottom: 2rem;
  overflow: hidden;
  box-shadow: var(--s-shadow);
}

.rail-head {
  padding: 1.25rem 1.5rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 1px solid var(--s-border);
}

.rail-title {
  font-size: .78rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .1em;
  color: var(--s-ink);
}

.rail-badge {
  background: var(--s-primary);
  color: #fff;
  font-size: .65rem;
  font-weight: 800;
  padding: 3px 9px;
  border-radius: 100px;
}

.req-list {
  display: flex;
  flex-direction: column;
}

.req-item-link {
  text-decoration: none;
  color: inherit;
  display: block;
}

.req-row {
  display: flex;
  align-items: center;
  padding: 1.1rem 1.5rem;
  gap: 1rem;
  transition: all 0.2s ease;
  border-bottom: 1px solid #f8fafc;
}

.req-item-link:hover .req-row {
  background: #f1f5f9;
}

.req-avatar {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
  flex-shrink: 0;
}

.req-av-action { background: #fee2e2; color: #b91c1c; }
.req-av-sub    { background: #eef2ff; color: #4f46e5; }

.req-text { flex: 1; min-width: 0; }
.req-proj { font-size: .85rem; font-weight: 800; color: var(--s-ink); margin-bottom: 2px; }
.req-type { font-size: .72rem; color: var(--s-muted); font-weight: 600; }

.stat-tag {
  font-size: .62rem;
  font-weight: 800;
  text-transform: uppercase;
  padding: 3px 10px;
  border-radius: 100px;
  white-space: nowrap;
}

.tag-pending  { background: #fffbeb; color: #92400e; border: 1px solid #fef3c7; }
.tag-approved { background: #f0fdf4; color: #15803d; border: 1px solid #dcfce7; }
.tag-rejected { background: #fef2f2; color: #b91c1c; border: 1px solid #fee2e2; }

@media(max-width: 1240px) {
  .sdb { grid-template-columns: 1fr; }
  .action-pillars { grid-template-columns: repeat(2, 1fr); }
}
</style>

<div class="sdb animate__animated animate__fadeIn">

  <!-- ── TOP BAR ── -->
  <div class="sdb-topbar">
    <div class="filter-chip">
      <form action="" method="GET" class="d-flex gap-1 align-items-center mb-0">
        <i class="bi bi-geo-alt" style="color:var(--s-primary);"></i>
        <select name="city" onchange="this.form.submit()">
          <option value="">All Regions</option>
          <?php foreach ($cities as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $selCity == $c['id'] ? 'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <span style="color:var(--s-border); margin: 0 5px;">|</span>
        <select name="branch" onchange="this.form.submit()">
          <option value="">Studio Branches</option>
          <?php foreach ($branches as $b): ?>
            <option value="<?= $b['id'] ?>" <?= $selBranch == $b['id'] ? 'selected':'' ?>><?= htmlspecialchars($b['branch_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
    <div class="date-stamp">
      <?= date('l, d F Y') ?>
    </div>
  </div>

  <!-- ── LEFT COLUMN ── -->
  <div class="sdb-left">

    <!-- Hero Area -->
    <div class="hero-area">
      <div class="hero-meta">Core Dashboard</div>
      <h1 class="hero-name">
        <?= $greeting ?>, <br>
        <em><?= htmlspecialchars($firstName) ?>.</em>
      </h1>
      <p class="hero-sub">
        You are managing <strong><?= $activeProjects ?? 0 ?> live projects</strong>. 
        <?php if ($pendingCount > 0): ?>
          There are <strong><?= $pendingCount ?> items</strong> requiring your authorization to move forward.
        <?php else: ?>
          All projects are up to date and proceeding as scheduled.
        <?php endif; ?>
      </p>
    </div>

    <!-- Quick Access -->
    <div class="sec-label">System Shortcuts</div>
    <div class="action-pillars">
      <a href="javascript:void(0)" class="pillar pillar-primary" onclick="new bootstrap.Modal('#smartSearchModal').show()">
        <div class="pillar-icon"><i class="bi bi-search"></i></div>
        <div class="pillar-title">Smart Search</div>
        <div class="pillar-desc">Instant access to projects and menus.</div>
        <div class="shortcut-badge">CTRL + K ↗</div>
      </a>

      <a href="<?= BASE_PATH ?>/projects?action=create" class="pillar">
        <div class="pillar-icon"><i class="bi bi-plus-lg"></i></div>
        <div class="pillar-title">New Project</div>
        <div class="pillar-desc">Open a fresh client engagement.</div>
      </a>

      <a href="<?= BASE_PATH ?>/projects" class="pillar">
        <div class="pillar-icon"><i class="bi bi-collection"></i></div>
        <div class="pillar-title">Portfolio</div>
        <div class="pillar-desc">Browse all active studio projects.</div>
      </a>

      <a href="<?= BASE_PATH ?>/projects/requests" class="pillar">
        <div class="pillar-icon"><i class="bi bi-send-check"></i></div>
        <div class="pillar-title">Raise Request</div>
        <div class="pillar-desc">Submit special approvals or discounts.</div>
      </a>
    </div>

    <!-- Analytics Summary -->
    <div style="display:flex; gap:3rem; margin-top: 2rem; background: #fff; padding: 2rem; border-radius: var(--s-radius); border: 1px solid var(--s-border);">
      <div style="flex: 1;">
         <div style="font-size:2rem; font-family:var(--font-display); font-weight:900; color:var(--s-ink);"><?= $activeProjects ?? 0 ?></div>
         <div style="font-size:.65rem; color:var(--s-muted); font-weight:900; text-transform:uppercase; letter-spacing:.1em;">Active Projects</div>
      </div>
      <div style="flex: 1;">
         <div style="font-size:2rem; font-family:var(--font-display); font-weight:900; color:var(--s-ink);"><?= $pendingEstimates ?? 0 ?></div>
         <div style="font-size:.65rem; color:var(--s-muted); font-weight:900; text-transform:uppercase; letter-spacing:.1em;">Estimates in Flow</div>
      </div>
      <div style="flex: 1;">
         <div style="font-size:2rem; font-family:var(--font-display); font-weight:900; color:var(--s-ink);"><?= $pendingRequests ?? 0 ?></div>
         <div style="font-size:.65rem; color:var(--s-muted); font-weight:900; text-transform:uppercase; letter-spacing:.1em;">Pending Requests</div>
      </div>
    </div>

  </div>

  <!-- ── RIGHT RAIL ── -->
  <div class="sdb-rail">

    <!-- Action Center -->
    <div class="rail-card">
      <div class="rail-head">
        <span class="rail-title">Action Center</span>
        <span class="rail-badge"><?= $pendingCount ?></span>
      </div>
      <div class="req-list">
        <?php if (empty($pendingApprovals)): ?>
          <div style="padding: 2.5rem 1.5rem; text-align: center; color: var(--s-muted); font-size: .8rem;">
            <em>All approvals clear.</em>
          </div>
        <?php else: foreach ($pendingApprovals as $r): ?>
          <a href="<?= BASE_PATH ?>/projects/requests?status=pending&search=<?= urlencode($r['project_reference'] ?? $r['project_name']) ?>" class="req-item-link">
            <div class="req-row">
              <div class="req-avatar req-av-action"><i class="bi bi-lightning-charge"></i></div>
              <div class="req-text">
                <div class="req-proj"><?= htmlspecialchars($r['project_name']) ?></div>
                <div class="req-type"><?= htmlspecialchars($r['request_type']) ?></div>
              </div>
              <span class="stat-tag tag-pending">View</span>
            </div>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Your Requests -->
    <div class="rail-card">
      <div class="rail-head">
        <span class="rail-title">Your Requests</span>
        <span class="rail-badge"><?= $submitCount ?></span>
      </div>
      <div class="req-list">
        <?php if (empty($mySubmissions)): ?>
          <div style="padding: 2.5rem 1.5rem; text-align: center; color: var(--s-muted); font-size: .8rem;">
            <em>No submissions.</em>
          </div>
        <?php else: foreach ($mySubmissions as $r): ?>
          <?php
            $tagClass = match($r['request_status']) {
              'approved' => 'tag-approved',
              'rejected' => 'tag-rejected',
              default    => 'tag-pending'
            };
            $linkStatus = match($r['request_status']) {
                'approved' => 'approved',
                'rejected' => 'rejected',
                default => 'all'
            };
          ?>
          <a href="<?= BASE_PATH ?>/projects/requests?status=<?= $linkStatus ?>&search=<?= urlencode($r['project_reference'] ?? $r['project_name']) ?>" class="req-item-link">
            <div class="req-row">
              <div class="req-avatar req-av-sub"><i class="bi bi-send"></i></div>
              <div class="req-text">
                <div class="req-proj"><?= htmlspecialchars($r['project_name']) ?></div>
                <div class="req-type"><?= htmlspecialchars($r['request_type']) ?> · <?= date('M d', strtotime($r['created_at'])) ?></div>
              </div>
              <span class="stat-tag <?= $tagClass ?>"><?= ucfirst($r['request_status']) ?></span>
            </div>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>

  </div>

</div>