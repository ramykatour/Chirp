<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header" style="display:flex;align-items:center;gap:12px">
  <a href="/admin" class="icon-btn">
    <svg viewBox="0 0 24 24" width="20"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
  </a>
  <h1>Reports</h1>
</div>

<!-- Status tabs -->
<div class="tabs">
  <?php foreach (['pending','reviewed','actioned','dismissed'] as $s): ?>
  <a href="?status=<?= $s ?>" class="tab-btn <?= $status === $s ? 'active' : '' ?>"><?= ucfirst($s) ?></a>
  <?php endforeach; ?>
</div>

<?php if (empty($reports)): ?>
<div class="empty-state">
  <h2>No <?= $status ?> reports</h2>
  <p>All clear!</p>
</div>
<?php else: ?>
<div class="widget" style="margin:20px">
  <?php foreach ($reports as $r): ?>
  <div class="widget-row" style="flex-direction:column;align-items:flex-start;gap:8px;padding:16px" id="report-<?= $r['id'] ?>">
    <div style="display:flex;align-items:center;gap:8px;width:100%;flex-wrap:wrap">
      <span style="background:var(--bg3);padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500"><?= htmlspecialchars($r['target_type']) ?> #<?= $r['target_id'] ?></span>
      <span style="font-size:13px;color:var(--text-muted)">reported by @<?= htmlspecialchars($r['reporter_username']) ?></span>
      <span style="font-size:12px;color:var(--text-dim);margin-left:auto"><?= time_ago($r['created_at']) ?></span>
      <?php if ($r['status'] !== 'pending'): ?>
      <span style="background:var(--green-bg);color:var(--green);font-size:12px;padding:2px 8px;border-radius:4px"><?= $r['status'] ?></span>
      <?php endif; ?>
    </div>
    <div style="font-size:14px"><strong>Reason:</strong> <?= htmlspecialchars($r['reason']) ?></div>
    <?php if ($r['detail']): ?>
    <div style="font-size:13px;color:var(--text-muted);background:var(--bg3);padding:8px 12px;border-radius:var(--r-sm);width:100%">
      <?= htmlspecialchars($r['detail']) ?>
    </div>
    <?php endif; ?>
    <?php if ($r['status'] === 'pending'): ?>
    <div style="display:flex;gap:8px;margin-top:4px">
      <button class="btn-ghost" style="font-size:13px"
              onclick="reviewReport(<?= $r['id'] ?>,'dismissed')">Dismiss</button>
      <button class="btn-ghost" style="font-size:13px;color:var(--amber)"
              onclick="reviewReport(<?= $r['id'] ?>,'reviewed')">Mark reviewed</button>
      <button class="btn-danger" style="font-size:13px"
              onclick="reviewReport(<?= $r['id'] ?>,'actioned')">Action &amp; close</button>
      <?php if ($r['target_type'] === 'post'): ?>
      <button class="btn-danger" style="font-size:13px;background:var(--amber)"
              onclick="removePost(<?= $r['target_id'] ?>,<?= $r['id'] ?>)">Remove post</button>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<!-- Pagination -->
<div style="display:flex;justify-content:center;gap:12px;padding:16px">
  <?php if ($page > 1): ?>
  <a href="?page=<?= $page-1 ?>&status=<?= $status ?>" class="btn-ghost">← Previous</a>
  <?php endif; ?>
  <?php if (count($reports) === 20): ?>
  <a href="?page=<?= $page+1 ?>&status=<?= $status ?>" class="btn-ghost">Next →</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<script>
async function reviewReport(id, action) {
  const res = await api('PUT', `/api/v1/admin/reports/${id}`, { action });
  if (res.message) {
    const row = document.getElementById('report-' + id);
    if (row) row.style.opacity = '.4';
    showToast('Report ' + action);
  }
}
async function removePost(postId, reportId) {
  if (!confirm('Remove this post permanently?')) return;
  await api('DELETE', `/api/v1/admin/posts/${postId}`);
  await reviewReport(reportId, 'actioned');
}
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
