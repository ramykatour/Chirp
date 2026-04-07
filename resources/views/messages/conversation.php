<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div style="height:calc(100vh - 57px);display:flex;flex-direction:column;overflow:hidden">

  <!-- Chat header -->
  <div style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;flex-shrink:0">
    <button onclick="history.back()" class="icon-btn">
      <svg viewBox="0 0 24 24" width="20"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
    </button>
    <a href="/<?= htmlspecialchars($other['username']) ?>">
      <img src="<?= avatar_url($other['avatar_url']) ?>" class="avatar-sm" alt="">
    </a>
    <div>
      <div style="font-weight:500;font-size:15px">
        <a href="/<?= htmlspecialchars($other['username']) ?>"><?= htmlspecialchars($other['display_name']) ?></a>
        <?php if ($other['is_verified']): ?><span class="verified-badge">✓</span><?php endif; ?>
      </div>
      <div style="font-size:12px;color:var(--text-muted)">@<?= htmlspecialchars($other['username']) ?></div>
    </div>
  </div>

  <!-- Messages area -->
  <div class="chat-messages" id="chat-messages">
    <div style="text-align:center;padding:20px">
      <div class="spinner"></div>
    </div>
  </div>

  <!-- Input area -->
  <div class="chat-input-area">
    <textarea class="chat-input" id="msg-input" placeholder="Start a message…" rows="1"
              onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMessage()}"
              oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px'"></textarea>
    <button class="btn-primary" id="send-btn" onclick="sendMessage()" disabled>
      <svg viewBox="0 0 24 24" width="18"><line x1="22" y1="2" x2="11" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><polygon points="22 2 15 22 11 13 2 9 22 2" stroke="currentColor" stroke-width="2" fill="none" stroke-linejoin="round"/></svg>
    </button>
  </div>
</div>

<script>
const otherId   = <?= (int)$other['id'] ?>;
const myId      = <?= (int)$viewer['id'] ?>;
const chatEl    = document.getElementById('chat-messages');
const msgInput  = document.getElementById('msg-input');
const sendBtn   = document.getElementById('send-btn');
let   lastMsgId = 0;

msgInput.addEventListener('input', () => { sendBtn.disabled = !msgInput.value.trim(); });

async function loadMessages() {
  const res  = await api('GET', `/api/v1/messages/${otherId}`);
  const msgs = res.messages || [];
  chatEl.innerHTML = msgs.length ? msgs.map(renderMsg).join('') :
    '<div style="text-align:center;color:var(--text-muted);font-size:14px;padding:32px">No messages yet. Say hello!</div>';
  if (msgs.length) { lastMsgId = msgs[msgs.length-1].id; chatEl.scrollTop = chatEl.scrollHeight; }
}

async function pollNewMessages() {
  if (!lastMsgId) return;
  const res = await api('GET', `/api/v1/messages/${otherId}?after=${lastMsgId}`);
  const msgs = (res.messages || []).filter(m => m.id > lastMsgId);
  if (msgs.length) {
    const atBottom = chatEl.scrollHeight - chatEl.scrollTop - chatEl.clientHeight < 80;
    msgs.forEach(m => { chatEl.insertAdjacentHTML('beforeend', renderMsg(m)); lastMsgId = Math.max(lastMsgId, m.id); });
    if (atBottom) chatEl.scrollTop = chatEl.scrollHeight;
  }
}

function renderMsg(m) {
  const mine = m.sender_id === myId;
  return `<div style="display:flex;justify-content:${mine?'flex-end':'flex-start'};gap:8px;align-items:flex-end">
    ${!mine ? `<img src="${m.sender_avatar||'/public/img/default-avatar.svg'}" style="width:28px;height:28px;border-radius:50%;flex-shrink:0" alt="">` : ''}
    <div>
      <div class="chat-bubble ${mine?'bubble-out':'bubble-in'}">${escHtml(m.content)}</div>
      <div style="font-size:11px;color:var(--text-dim);margin-top:3px;text-align:${mine?'right':'left'}">${m.time_ago||''}</div>
    </div>
  </div>`;
}

async function sendMessage() {
  const content = msgInput.value.trim();
  if (!content) return;
  sendBtn.disabled = true;
  try {
    const res = await api('POST', '/api/v1/messages', { receiver_id: otherId, content });
    if (res.id) {
      msgInput.value = '';
      msgInput.style.height = 'auto';
      chatEl.insertAdjacentHTML('beforeend', `
        <div style="display:flex;justify-content:flex-end">
          <div><div class="chat-bubble bubble-out">${escHtml(content)}</div>
          <div style="font-size:11px;color:var(--text-dim);margin-top:3px;text-align:right">just now</div></div>
        </div>`);
      chatEl.scrollTop = chatEl.scrollHeight;
      lastMsgId = res.id;
    }
  } catch { showToast('Failed to send', 'error'); }
  finally { sendBtn.disabled = false; }
}

function escHtml(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

loadMessages();
setInterval(pollNewMessages, 5000);
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
