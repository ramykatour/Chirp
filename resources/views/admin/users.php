<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header" style="display:flex;align-items:center;gap:12px">
  <a href="/admin" class="icon-btn">
    <svg viewBox="0 0 24 24" width="20"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
  </a>
  <h1>Users</h1>
</div>

<div style="padding:12px 20px;border-bottom:1px solid var(--border)">
  <form method="GET" action="/admin/users" style="display:flex;gap:10px">
    <div class="search-bar" style="flex:1;margin:0">
      <svg viewBox="0 0 24 24" width="18"><circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="m21 21-4.35-4.35" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
      <input type="text" name="q" placeholder="Search username or email…" value="<?= htmlspecialchars($q) ?>">
    </div>
    <button type="submit" class="btn-primary">Search</button>
  </form>
</div>

<div class="widget" style="margin:20px">
  <?php if (empty($users)): ?>
  <div class="empty-state" style="padding:32px">No users found.</div>
  <?php else: ?>
  <?php foreach ($users as $u): ?>
  <div class="widget-row" style="align-items:flex-start;flex-wrap:wrap;gap:8px;padding:14px 16px">
    <a href="/<?= htmlspecialchars($u['username']) ?>">
      <img src="<?= avatar_url($u['avatar_url']) ?>" class="avatar-sm" alt="">
    </a>
    <div style="flex:1;min-width:180px">
      <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
        <a href="/<?= htmlspecialchars($u['username']) ?>" style="font-weight:500"><?= htmlspecialchars($u['display_name']) ?></a>
        <?php if ($u['is_verified']): ?><span class="verified-badge">✓</span><?php endif; ?>
        <?php if ($u['is_admin']): ?><span style="background:var(--accent-bg);color:var(--accent2);font-size:11px;padding:1px 6px;border-radius:4px">admin</span><?php endif; ?>
        <?php if ($u['is_suspended']): ?><span style="background:var(--red-bg);color:var(--red);font-size:11px;padding:1px 6px;border-radius:4px">suspended</span><?php endif; ?>
      </div>
      <div style="font-size:13px;color:var(--text-muted)">@<?= htmlspecialchars($u['username']) ?> · <?= htmlspecialchars($u['email']) ?></div>
      <div style="font-size:12px;color:var(--text-dim);margin-top:2px">
        <?= format_count((int)$u['followers_count']) ?> followers ·
        <?= format_count((int)$u['posts_count']) ?> posts ·
        joined <?= date('M Y', strtotime($u['created_at'])) ?>
      </div>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <?php if (!$u['is_verified'] && !$u['is_admin']): ?>
      <button class="btn-ghost" style="font-size:12px;padding:4px 10px"
              onclick="verifyUser(<?= $u['id'] ?>, this)">Verify</button>
      <?php endif; ?>
      <?php if (!$u['is_suspended']): ?>
      <button class="btn-danger" style="font-size:12px;padding:4px 10px"
              onclick="suspendUser(<?= $u['id'] ?>, this)">Suspend</button>
      <?php else: ?>
      <button class="btn-ghost" style="font-size:12px;padding:4px 10px;color:var(--green)"
              onclick="reinstateUser(<?= $u['id'] ?>, this)">Reinstate</button>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Pagination -->
<div style="display:flex;justify-content:center;gap:12px;padding:16px">
  <?php if ($page > 1): ?>
  <a href="?page=<?= $page-1 ?>&q=<?= urlencode($q) ?>" class="btn-ghost">← Previous</a>
  <?php endif; ?>
  <?php if (count($users) === 20): ?>
  <a href="?page=<?= $page+1 ?>&q=<?= urlencode($q) ?>" class="btn-ghost">Next →</a>
  <?php endif; ?>
</div>

<script>
async function verifyUser(id, btn) {
  const res = await api('POST', `/api/v1/admin/users/${id}/verify`);
  if (res.message) { btn.textContent = 'Verified ✓'; btn.disabled = true; showToast('User verified'); }
}
async function suspendUser(id, btn) {
  const reason = prompt('Suspension reason:', 'Policy violation');
  if (!reason) return;
  const res = await api('POST', `/api/v1/admin/users/${id}/suspend`, { reason });
  if (res.message) { btn.closest('.widget-row').style.opacity = '.5'; showToast('User suspended'); }
}
async function reinstateUser(id, btn) {
  const res = await api('POST', `/api/v1/admin/users/${id}/reinstate`);
  if (res.message) { btn.closest('.widget-row').style.opacity = '1'; showToast('User reinstated'); }
}
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
