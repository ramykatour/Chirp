/* Chirp — app.js */
'use strict';

const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

// ── API helper ─────────────────────────────────────────────────────────────
async function api(method, url, data = null, isForm = false) {
  const opts = {
    method,
    headers: { 'X-CSRF-Token': CSRF, 'Accept': 'application/json' },
  };
  if (data && !isForm) {
    opts.headers['Content-Type'] = 'application/json';
    opts.body = JSON.stringify(data);
  } else if (data && isForm) {
    opts.body = data; // FormData
  }
  const res = await fetch(url, opts);
  return res.json();
}

// ── Notifications polling ───────────────────────────────────────────────────
const notifBadge = document.getElementById('notif-badge');
const dmBadge    = document.getElementById('dm-badge');

async function pollBadges() {
  try {
    const [n, d] = await Promise.all([
      api('GET', '/api/v1/notifications/count'),
      api('GET', '/api/v1/messages/unread-count'),
    ]);
    if (notifBadge) {
      notifBadge.textContent = n.count || '';
      notifBadge.style.display = n.count ? 'flex' : 'none';
    }
    if (dmBadge) {
      dmBadge.textContent = d.count || '';
      dmBadge.style.display = d.count ? 'flex' : 'none';
    }
  } catch {}
}
pollBadges();
setInterval(pollBadges, 30000);

// ── User menu ──────────────────────────────────────────────────────────────
const trigger = document.getElementById('user-menu-trigger');
const menu    = document.getElementById('user-menu');
if (trigger && menu) {
  trigger.addEventListener('click', (e) => {
    e.stopPropagation();
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
  });
  document.addEventListener('click', () => { if (menu) menu.style.display = 'none'; });
}

// ── Compose modal ──────────────────────────────────────────────────────────
const composeModal = document.getElementById('compose-modal');
const composeText  = document.getElementById('compose-text');
const charCount    = document.getElementById('char-count');
const charRing     = document.getElementById('ring-progress');
const submitBtn    = document.getElementById('submit-compose');
const mediaInput   = document.getElementById('media-upload');
const previewWrap  = document.getElementById('compose-preview');
const previewImg   = document.getElementById('compose-img-preview');
let   selectedFile = null;

document.getElementById('open-compose')?.addEventListener('click', () => {
  composeModal.style.display = 'flex';
  composeText?.focus();
});
document.getElementById('close-compose')?.addEventListener('click', closeCompose);
composeModal?.addEventListener('click', (e) => { if (e.target === composeModal) closeCompose(); });

function closeCompose() {
  composeModal.style.display = 'none';
  if (composeText) composeText.value = '';
  updateCharCount();
  selectedFile = null;
  if (previewWrap) previewWrap.style.display = 'none';
}

composeText?.addEventListener('input', updateCharCount);

function updateCharCount() {
  const len = composeText?.value.length ?? 0;
  if (charCount) charCount.textContent = len;
  if (submitBtn) submitBtn.disabled = len === 0 && !selectedFile;
  if (charRing) {
    const circ = 88;
    const progress = Math.min(len / 280, 1);
    charRing.style.strokeDashoffset = circ - (circ * progress);
    charRing.style.stroke = len > 260 ? 'var(--red)' : 'var(--accent)';
  }
}

mediaInput?.addEventListener('change', (e) => {
  const file = e.target.files[0];
  if (!file) return;
  selectedFile = file;
  const reader = new FileReader();
  reader.onload = (ev) => {
    if (previewImg) previewImg.src = ev.target.result;
    if (previewWrap) previewWrap.style.display = 'block';
  };
  reader.readAsDataURL(file);
  if (submitBtn) submitBtn.disabled = false;
});

document.getElementById('remove-media')?.addEventListener('click', () => {
  selectedFile = null;
  if (mediaInput) mediaInput.value = '';
  if (previewWrap) previewWrap.style.display = 'none';
  updateCharCount();
});

submitBtn?.addEventListener('click', async () => {
  const content = composeText?.value.trim() ?? '';
  if (!content && !selectedFile) return;

  submitBtn.disabled = true;
  submitBtn.textContent = 'Posting…';

  const fd = new FormData();
  fd.append('content', content);
  if (selectedFile) fd.append('media', selectedFile);

  const replyTo = document.getElementById('compose-reply-to')?.value;
  if (replyTo) fd.append('reply_to_id', replyTo);

  try {
    const res = await api('POST', '/api/v1/posts', fd, true);
    if (res.post) {
      closeCompose();
      // Prepend to feed if on home
      const feed = document.getElementById('feed-container');
      if (feed) {
        const card = buildPostCard(res.post);
        feed.insertAdjacentHTML('afterbegin', card);
        attachPostActions(feed.firstElementChild);
      } else {
        window.location.reload();
      }
    } else {
      alert(res.error || 'Failed to post');
    }
  } catch { alert('Network error'); }
  finally {
    submitBtn.disabled = false;
    submitBtn.textContent = 'Chirp';
  }
});

// ── Infinite scroll feed loader ────────────────────────────────────────────
let feedPage = 0;
let feedLoading = false;
let feedDone = false;
const feedContainer = document.getElementById('feed-container');

// Expose reset so inline scripts (explore, profile tabs) can trigger a clean reload
window.resetFeed = function(endpoint) {
  if (!feedContainer) return;
  feedContainer.innerHTML = '';
  if (endpoint) feedContainer.dataset.endpoint = endpoint;
  feedPage    = 0;
  feedDone    = false;
  feedLoading = false;
  loadFeedPage();
};

if (feedContainer) {
  loadFeedPage();

  window.addEventListener('scroll', () => {
    if (feedLoading || feedDone) return;
    const scrolled = window.innerHeight + window.scrollY;
    const total    = document.body.offsetHeight;
    if (scrolled >= total - 400) loadFeedPage();
  });
}

async function loadFeedPage() {
  if (feedLoading || feedDone) return;
  feedLoading = true;
  const loader = document.getElementById('feed-loader');
  if (loader) loader.style.display = 'flex';

  try {
    const endpoint = feedContainer.dataset.endpoint || '/api/v1/feed';
    const res = await api('GET', `${endpoint}?page=${feedPage + 1}`);
    const posts = res.posts || res.results || [];

    if (!posts.length) {
      feedDone = true;
      if (loader) loader.style.display = 'none';
      if (feedPage === 0) {
        feedContainer.innerHTML = '<div class="empty-state"><h2>Nothing here yet</h2><p>Follow some people to see their posts.</p></div>';
      }
      return;
    }

    posts.forEach(post => {
      const html = buildPostCard(post);
      feedContainer.insertAdjacentHTML('beforeend', html);
    });

    feedContainer.querySelectorAll('.post-card:not([data-bound])').forEach(card => {
      attachPostActions(card);
      card.dataset.bound = '1';
    });

    feedPage++;
  } catch (e) { console.error('Feed load error:', e); }
  finally {
    feedLoading = false;
    const loader = document.getElementById('feed-loader');
    if (loader) loader.style.display = 'none';
  }
}

// ── Build post card HTML ────────────────────────────────────────────────────
function buildPostCard(p) {
  const media = (p.media_urls && p.media_urls.length)
    ? `<div class="post-media"><img src="${p.media_urls[0]}" loading="lazy" alt="post media"></div>` : '';

  const content = (p.content || '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/#(\w+)/g, '<a class="hashtag" href="/explore?tag=$1">#$1</a>')
    .replace(/@(\w+)/g, '<a class="mention" href="/$1">@$1</a>');

  const repostBar = p.repost_of_id
    ? `<div class="post-repost-bar">
        <svg viewBox="0 0 24 24" width="14"><path d="M17 1l4 4-4 4M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4M21 13v2a4 4 0 0 1-4 4H3" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
        ${escHtml(p.username)} reposted
       </div>` : '';

  const verifiedBadge = p.is_verified
    ? '<span class="verified-badge" title="Verified">✓</span>' : '';

  return `<article class="post-card" data-id="${p.id}" data-bound="1">
    ${repostBar}
    <div class="post-left">
      <a href="/${escHtml(p.username)}"><img class="avatar" src="${escHtml(p.avatar_url || '/public/img/default-avatar.svg')}" alt="" loading="lazy"></a>
    </div>
    <div class="post-body">
      <div class="post-header">
        <a href="/${escHtml(p.username)}" class="post-name">${escHtml(p.display_name || p.username)}</a>
        ${verifiedBadge}
        <span class="post-handle">@${escHtml(p.username)}</span>
        <span class="post-handle">·</span>
        <span class="post-time">${escHtml(p.time_ago || '')}</span>
      </div>
      <a href="/post/${p.id}" class="post-content">${content}</a>
      ${media}
      <div class="post-actions">
        <button class="post-action reply-btn" data-id="${p.id}" title="Reply">
          <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
          <span class="reply-count">${escHtml(p.replies_fmt || p.replies_count || '0')}</span>
        </button>
        <button class="post-action repost-btn" data-id="${p.id}" title="Repost">
          <svg viewBox="0 0 24 24"><path d="M17 1l4 4-4 4M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4M21 13v2a4 4 0 0 1-4 4H3" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
          <span class="repost-count">${escHtml(p.reposts_fmt || p.reposts_count || '0')}</span>
        </button>
        <button class="post-action like-btn ${p.liked_by_viewer ? 'liked' : ''}" data-id="${p.id}" data-liked="${p.liked_by_viewer ? '1' : '0'}" title="Like">
          <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" stroke="currentColor" stroke-width="1.8" fill="${p.liked_by_viewer ? 'currentColor' : 'none'}"/></svg>
          <span class="like-count">${escHtml(p.likes_fmt || p.likes_count || '0')}</span>
        </button>
        <button class="post-action bookmark-btn ${p.bookmarked_by_viewer ? 'bookmarked' : ''}" data-id="${p.id}" data-saved="${p.bookmarked_by_viewer ? '1' : '0'}" title="Bookmark">
          <svg viewBox="0 0 24 24"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="${p.bookmarked_by_viewer ? 'currentColor' : 'none'}"/></svg>
        </button>
        <button class="post-action post-action-more report-btn" data-id="${p.id}" data-type="post" title="More">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
        </button>
      </div>
    </div>
  </article>`;
}

function escHtml(str) {
  return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Attach events to post cards ────────────────────────────────────────────
function attachPostActions(card) {
  card.querySelector('.like-btn')?.addEventListener('click', async (e) => {
    e.stopPropagation();
    const btn   = e.currentTarget;
    const id    = btn.dataset.id;
    const liked = btn.dataset.liked === '1';
    const method = liked ? 'DELETE' : 'POST';
    const res    = await api(method, `/api/v1/posts/${id}/like`);
    btn.dataset.liked = liked ? '0' : '1';
    btn.classList.toggle('liked', !liked);
    const svg = btn.querySelector('path');
    if (svg) svg.setAttribute('fill', liked ? 'none' : 'currentColor');
    const cnt = btn.querySelector('.like-count');
    if (cnt && res.likes_count != null) cnt.textContent = res.likes_count;
  });

  card.querySelector('.bookmark-btn')?.addEventListener('click', async (e) => {
    e.stopPropagation();
    const btn   = e.currentTarget;
    const id    = btn.dataset.id;
    const saved = btn.dataset.saved === '1';
    await api(saved ? 'DELETE' : 'POST', `/api/v1/posts/${id}/bookmark`);
    btn.dataset.saved = saved ? '0' : '1';
    btn.classList.toggle('bookmarked', !saved);
    const svg = btn.querySelector('path');
    if (svg) svg.setAttribute('fill', saved ? 'none' : 'currentColor');
  });

  card.querySelector('.repost-btn')?.addEventListener('click', async (e) => {
    e.stopPropagation();
    const id  = e.currentTarget.dataset.id;
    const res = await api('POST', `/api/v1/posts/${id}/repost`);
    if (res.reposted) showToast('Reposted!');
    else if (res.error) showToast(res.error, 'error');
  });

  card.querySelector('.reply-btn')?.addEventListener('click', (e) => {
    e.stopPropagation();
    const id = e.currentTarget.dataset.id;
    composeModal.style.display = 'flex';
    const ri = document.getElementById('compose-reply-to');
    if (ri) { ri.value = id; ri.parentElement.style.display = 'block'; }
    composeText?.focus();
  });

  card.querySelector('.report-btn')?.addEventListener('click', (e) => {
    e.stopPropagation();
    openReportModal(e.currentTarget.dataset.id, 'post');
  });
}

// Attach to initially rendered cards
document.querySelectorAll('.post-card:not([data-bound])').forEach(card => {
  attachPostActions(card);
  card.dataset.bound = '1';
});

// ── Follow buttons ─────────────────────────────────────────────────────────
document.querySelectorAll('[data-follow-id]').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id       = btn.dataset.followId;
    const following = btn.dataset.following === '1';
    const method   = following ? 'DELETE' : 'POST';
    await api(method, `/api/v1/users/${id}/follow`);
    btn.dataset.following = following ? '0' : '1';
    btn.textContent = following ? 'Follow' : 'Following';
    btn.classList.toggle('following', !following);
  });
});

// ── Report modal ───────────────────────────────────────────────────────────
const reportModal = document.getElementById('report-modal');
function openReportModal(id, type) {
  document.getElementById('report-target-id').value = id;
  document.getElementById('report-target-type').value = type;
  reportModal.style.display = 'flex';
}
document.getElementById('close-report')?.addEventListener('click', () => { reportModal.style.display = 'none'; });
document.getElementById('cancel-report')?.addEventListener('click', () => { reportModal.style.display = 'none'; });
document.getElementById('submit-report')?.addEventListener('click', async () => {
  const targetId   = document.getElementById('report-target-id').value;
  const targetType = document.getElementById('report-target-type').value;
  const reason     = document.getElementById('report-reason').value;
  const detail     = document.getElementById('report-detail').value;
  const res = await api('POST', '/api/v1/reports', { target_id: targetId, target_type: targetType, reason, detail });
  reportModal.style.display = 'none';
  showToast(res.message || res.error || 'Submitted', res.error ? 'error' : 'success');
});

// ── Inline compose area (home page) ────────────────────────────────────────
const inlineCompose = document.getElementById('inline-compose');
if (inlineCompose) {
  const ta  = inlineCompose.querySelector('textarea');
  const btn = inlineCompose.querySelector('.btn-primary');
  ta?.addEventListener('input', () => { if (btn) btn.disabled = !ta.value.trim(); });
  btn?.addEventListener('click', async () => {
    const content = ta.value.trim();
    if (!content) return;
    btn.disabled = true;
    const fd = new FormData();
    fd.append('content', content);
    const res = await api('POST', '/api/v1/posts', fd, true);
    if (res.post) {
      ta.value = '';
      btn.disabled = true;
      const feed = document.getElementById('feed-container');
      if (feed) { feed.insertAdjacentHTML('afterbegin', buildPostCard(res.post)); attachPostActions(feed.firstElementChild); feed.firstElementChild.dataset.bound = '1'; }
      showToast('Chirped!');
    } else { showToast(res.error || 'Failed', 'error'); btn.disabled = false; }
  });
}

// ── Search ─────────────────────────────────────────────────────────────────
const searchInput = document.getElementById('search-input');
let   searchTimer = null;
searchInput?.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(runSearch, 350);
});

async function runSearch() {
  const q    = searchInput?.value.trim();
  const type = document.getElementById('search-type')?.value || 'posts';
  const out  = document.getElementById('search-results');
  if (!q || !out) return;
  out.innerHTML = '<div class="loading-posts"><div class="spinner"></div></div>';
  try {
    const res = await api('GET', `/api/v1/users/search?q=${encodeURIComponent(q)}&type=${type}`);
    if (!res.results?.length) {
      out.innerHTML = '<div class="empty-state"><p>No results for "' + escHtml(q) + '"</p></div>';
      return;
    }
    if (type === 'posts') {
      out.innerHTML = res.results.map(buildPostCard).join('');
      out.querySelectorAll('.post-card').forEach(c => { attachPostActions(c); c.dataset.bound = '1'; });
    } else if (type === 'hashtags') {
      out.innerHTML = res.results.map(h => `
        <a href="/explore?tag=${encodeURIComponent(h.tag)}" class="widget-row">
          <div class="notif-icon" style="background:var(--accent-bg);color:var(--accent2);font-size:18px;font-weight:700">#</div>
          <div class="widget-row-info">
            <div class="widget-row-name">#${escHtml(h.tag)}</div>
            <div class="widget-row-sub">${h.posts_count || 0} posts</div>
          </div>
        </a>`).join('');
    } else {
      out.innerHTML = res.results.map(u => `
        <div class="widget-row">
          <a href="/${escHtml(u.username)}"><img src="${escHtml(u.avatar_url || '/public/img/default-avatar.svg')}" class="avatar-sm" alt=""></a>
          <div class="widget-row-info">
            <div class="widget-row-name">
              <a href="/${escHtml(u.username)}">${escHtml(u.display_name || u.username)}</a>
              ${u.is_verified ? '<span class="verified-badge">✓</span>' : ''}
            </div>
            <div class="widget-row-sub">@${escHtml(u.username)}</div>
            ${u.bio ? `<div class="text-sm text-muted" style="margin-top:2px">${escHtml(u.bio.substring(0,80))}</div>` : ''}
          </div>
          <button class="btn-follow" data-follow-id="${u.id}" data-following="0">Follow</button>
        </div>`).join('');
      out.querySelectorAll('[data-follow-id]').forEach(btn => {
        btn.addEventListener('click', async () => {
          const id = btn.dataset.followId;
          const following = btn.dataset.following === '1';
          await api(following ? 'DELETE' : 'POST', `/api/v1/users/${id}/follow`);
          btn.dataset.following = following ? '0' : '1';
          btn.textContent = following ? 'Follow' : 'Following';
          btn.classList.toggle('following', !following);
        });
      });
    }
  } catch (e) {
    out.innerHTML = '<div class="empty-state"><p>Search failed. Please try again.</p></div>';
  }
}

// ── Toast notifications ─────────────────────────────────────────────────────
function showToast(msg, type = 'success') {
  const t = document.createElement('div');
  t.className = `flash flash-${type === 'error' ? 'error' : 'success'}`;
  t.style.cssText = 'position:fixed;bottom:80px;left:50%;transform:translateX(-50%);z-index:9999;min-width:200px;text-align:center;animation:modal-in 0.2s ease';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 3000);
}

// ── Dark mode toggle ───────────────────────────────────────────────────────
document.getElementById('theme-toggle')?.addEventListener('click', () => {
  const html = document.documentElement;
  html.dataset.theme = html.dataset.theme === 'dark' ? 'light' : 'dark';
});
