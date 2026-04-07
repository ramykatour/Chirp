<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header" style="display:flex;align-items:center;justify-content:space-between">
  <h1>Admin Dashboard</h1>
  <span style="font-size:13px;color:var(--text-muted)"><?= date('M j, Y · g:i A') ?></span>
</div>

<!-- Stats grid -->
<div class="admin-stats">
  <?php
  $statDefs = [
    ['Active users',    $stats['users'],        'var(--accent)'],
    ['Posts today',     $stats['posts_today'],  'var(--green)'],
    ['Open reports',    $stats['reports_open'], $stats['reports_open'] > 0 ? 'var(--red)' : 'var(--text-muted)'],
    ['Spam flagged',    $stats['spam_flagged'], $stats['spam_flagged'] > 0 ? 'var(--amber)' : 'var(--text-muted)'],
    ['New users (7d)',  $stats['new_users_7d'], 'var(--green)'],
    ['Total likes',     $stats['total_likes'],  'var(--accent)'],
  ];
  foreach ($statDefs as [$label, $val, $color]):
  ?>
  <div class="stat-card">
    <div class="stat-card-num" style="color:<?= $color ?>"><?= format_count((int)$val) ?></div>
    <div class="stat-card-label"><?= $label ?></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Quick nav -->
<div style="display:flex;gap:12px;padding:0 20px 16px">
  <a href="/admin/users" class="btn-ghost">Manage Users</a>
  <a href="/admin/reports" class="btn-ghost">View Reports</a>
  <a href="/admin/reports?status=actioned" class="btn-ghost">Actioned</a>
</div>

<!-- Recent reports -->
<?php if (!empty($recentReports)): ?>
<div style="padding:0 20px 20px">
  <h2 style="font-family:var(--font-head);font-size:16px;margin-bottom:12px;display:flex;align-items:center;gap:8px">
    <span style="width:8px;height:8px;border-radius:50%;background:var(--red);display:inline-block"></span>
    Pending Reports
  </h2>
  <div class="widget">
    <?php foreach ($recentReports as $report): ?>
    <div class="widget-row" style="flex-direction:column;align-items:flex-start;gap:6px;padding:14px 16px">
      <div style="display:flex;align-items:center;gap:8px;width:100%">
        <span style="font-size:12px;background:var(--red-bg);color:var(--red);padding:2px 8px;border-radius:4px;font-weight:500"><?= htmlspecialchars($report['target_type']) ?></span>
        <span style="font-size:13px;color:var(--text-muted)">by @<?= htmlspecialchars($report['reporter_username']) ?></span>
        <span style="font-size:12px;color:var(--text-dim);margin-left:auto"><?= time_ago($report['created_at']) ?></span>
      </div>
      <div style="font-size:14px">Reason: <strong><?= htmlspecialchars($report['reason']) ?></strong></div>
      <?php if ($report['detail']): ?>
      <div style="font-size:13px;color:var(--text-muted)"><?= htmlspecialchars($report['detail']) ?></div>
      <?php endif; ?>
      <div style="display:flex;gap:8px;margin-top:4px">
        <button class="btn-ghost" style="font-size:12px;padding:4px 12px"
                onclick="reviewReport(<?= $report['id'] ?>,'dismissed')">Dismiss</button>
        <button class="btn-danger" style="font-size:12px;padding:4px 12px"
                onclick="reviewReport(<?= $report['id'] ?>,'actioned')">Action</button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Spam flagged posts -->
<?php if (!empty($spamPosts)): ?>
<div style="padding:0 20px 20px">
  <h2 style="font-family:var(--font-head);font-size:16px;margin-bottom:12px;display:flex;align-items:center;gap:8px">
    <span style="width:8px;height:8px;border-radius:50%;background:var(--amber);display:inline-block"></span>
    Spam Flagged Posts
  </h2>
  <div class="widget">
    <?php foreach ($spamPosts as $post): ?>
    <div class="widget-row" style="flex-direction:column;align-items:flex-start;gap:6px;padding:14px 16px">
      <div style="display:flex;align-items:center;gap:8px;width:100%">
        <span style="font-size:12px;background:var(--amber-bg);color:var(--amber);padding:2px 8px;border-radius:4px">
          spam <?= round($post['spam_score'] * 100) ?>%
        </span>
        <a href="/<?= htmlspecialchars($post['username']) ?>" style="font-size:13px;color:var(--accent2)">@<?= htmlspecialchars($post['username']) ?></a>
        <span style="font-size:12px;color:var(--text-dim);margin-left:auto"><?= time_ago($post['created_at']) ?></span>
      </div>
      <div style="font-size:14px;color:var(--text-muted)"><?= htmlspecialchars(substr($post['content'], 0, 120)) ?><?= strlen($post['content']) > 120 ? '…' : '' ?></div>
      <button class="btn-danger" style="font-size:12px;padding:4px 12px"
              onclick="removePost(<?= $post['id'] ?>, this)">Remove post</button>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<script>
async function reviewReport(id, action) {
  const res = await api('PUT', `/api/v1/admin/reports/${id}`, { action });
  if (res.message) { showToast('Report ' + action); location.reload(); }
}
async function removePost(id, btn) {
  if (!confirm('Remove this post?')) return;
  const res = await api('DELETE', `/api/v1/admin/posts/${id}`);
  if (res.message) { btn.closest('.widget-row').style.opacity = '.3'; showToast('Post removed'); }
}
async function suspendUser(id, reason) {
  const r = prompt('Suspension reason:', reason || 'Policy violation');
  if (!r) return;
  const res = await api('POST', `/api/v1/admin/users/${id}/suspend`, { reason: r });
  if (res.message) showToast('User suspended');
}
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
