<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header">
  <h1>Messages</h1>
</div>

<div class="messages-layout" style="height:calc(100vh - 57px)">
  <!-- Conversation list -->
  <div class="conversation-list" id="convo-list">
    <div class="loading-posts"><div class="spinner"></div></div>
  </div>

  <!-- Empty state when no conversation selected -->
  <div class="chat-area" id="no-convo-selected" style="align-items:center;justify-content:center">
    <div style="text-align:center;color:var(--text-muted)">
      <svg viewBox="0 0 24 24" width="48" style="margin:0 auto 16px;opacity:.3"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
      <p>Select a conversation to start messaging</p>
    </div>
  </div>
</div>

<script>
async function loadConversations() {
  const res = await api('GET', '/api/v1/conversations');
  const list = document.getElementById('convo-list');
  const convos = res.conversations || [];
  if (!convos.length) {
    list.innerHTML = '<div class="empty-state" style="padding:32px 16px"><p>No messages yet.</p></div>';
    return;
  }
  list.innerHTML = convos.map(c => `
    <a href="/messages/${c.username}" class="convo-item">
      <img src="${c.avatar_url || '/public/img/default-avatar.svg'}" class="avatar-sm" alt="">
      <div style="flex:1;min-width:0">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <span style="font-weight:500;font-size:14px">${c.display_name || c.username}${c.is_verified ? '<span class="verified-badge" style="margin-left:4px">✓</span>' : ''}</span>
          <span style="font-size:12px;color:var(--text-muted)">${c.time_ago || ''}</span>
        </div>
        <div style="font-size:13px;color:var(--text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
          ${c.last_message || ''}
        </div>
      </div>
      ${c.unread_count > 0 ? `<span class="badge">${c.unread_count}</span>` : ''}
    </a>`).join('');
}
loadConversations();
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
