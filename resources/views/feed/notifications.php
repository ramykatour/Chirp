<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header" style="display:flex;align-items:center;justify-content:space-between">
  <h1>Notifications</h1>
  <button class="btn-ghost" style="font-size:13px" id="mark-all-read">Mark all read</button>
</div>

<div id="notif-container">
  <div class="loading-posts"><div class="spinner"></div></div>
</div>

<script>
async function loadNotifications() {
  const res = await api('GET', '/api/v1/notifications');
  const container = document.getElementById('notif-container');
  if (!res.notifications?.length) {
    container.innerHTML = '<div class="empty-state"><h2>All caught up</h2><p>You have no notifications yet.</p></div>';
    return;
  }
  container.innerHTML = res.notifications.map(n => notifHTML(n)).join('');
}

function notifHTML(n) {
  const icons = {
    like:    { cls:'notif-like',   svg:'<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" fill="currentColor"/>' },
    follow:  { cls:'notif-follow', svg:'<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="2" fill="none"/><circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="2" fill="none"/>' },
    reply:   { cls:'notif-reply',  svg:'<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="2" fill="none"/>' },
    repost:  { cls:'notif-repost', svg:'<path d="M17 1l4 4-4 4M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4M21 13v2a4 4 0 0 1-4 4H3" stroke="currentColor" stroke-width="2" fill="none"/>' },
    mention: { cls:'notif-mention',svg:'<circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="2" fill="none"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94" stroke="currentColor" stroke-width="2" fill="none"/>' },
    dm:      { cls:'notif-follow', svg:'<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="2" fill="none"/>' },
  };
  const { cls, svg } = icons[n.type] || icons.mention;

  const messages = {
    like:    'liked your post',
    follow:  'followed you',
    reply:   'replied to your post',
    repost:  'reposted your post',
    mention: 'mentioned you',
    dm:      'sent you a message',
  };

  const snippet = n.post_content
    ? `<div style="color:var(--text-muted);font-size:13px;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:300px">${n.post_content.substring(0,80)}…</div>` : '';

  const link = n.post_id ? `/post/${n.post_id}` : `/${n.actor_username}`;

  return `<a href="${link}" class="notif-item${n.is_read ? '' : ' unread'}">
    <div class="notif-icon ${cls}">
      <svg viewBox="0 0 24 24" width="18" height="18">${svg}</svg>
    </div>
    <div style="flex:1;min-width:0">
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
        <img src="${n.actor_avatar || '/public/img/default-avatar.svg'}" class="avatar-sm" style="width:28px;height:28px" alt="">
        <span class="notif-text"><strong>${n.actor_name || n.actor_username}</strong> ${messages[n.type] || ''}</span>
      </div>
      ${snippet}
      <div class="notif-time">${n.time_ago}</div>
    </div>
  </a>`;
}

document.getElementById('mark-all-read')?.addEventListener('click', async () => {
  await api('POST', '/api/v1/notifications/read-all');
  document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
  const badge = document.getElementById('notif-badge');
  if (badge) badge.style.display = 'none';
  showToast('All notifications marked as read');
});

loadNotifications();
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
