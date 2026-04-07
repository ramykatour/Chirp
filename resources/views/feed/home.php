<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header">
  <h1>Home</h1>
</div>

<!-- Inline compose -->
<div class="compose-area" id="inline-compose">
  <img src="<?= avatar_url($viewer['avatar_url'] ?? null) ?>" class="avatar" alt="">
  <div>
    <textarea
      class="compose-input"
      placeholder="What's happening?"
      maxlength="280"
      rows="2"
      id="home-compose-text"
    ></textarea>
    <div class="compose-footer">
      <label class="icon-btn" title="Add image">
        <input type="file" id="home-media-input" accept="image/*" style="display:none">
        <svg viewBox="0 0 24 24" width="20"><rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.8" fill="none"/><circle cx="8.5" cy="8.5" r="1.5" stroke="currentColor" fill="none"/><path d="M21 15l-5-5L5 21" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
      </label>
      <div id="home-preview-wrap" style="display:none;margin-left:8px">
        <img id="home-img-preview" style="height:40px;border-radius:6px;border:1px solid var(--border)" alt="">
        <button id="home-remove-media" style="color:var(--red);font-size:18px;margin-left:4px;background:none;border:none;cursor:pointer">×</button>
      </div>
      <div style="flex:1"></div>
      <button class="btn-primary" id="home-submit" disabled>Chirp</button>
    </div>
  </div>
</div>

<!-- Feed tabs -->
<div class="tabs">
  <button class="tab-btn active" data-tab="for-you">For you</button>
  <button class="tab-btn" data-tab="following">Following</button>
</div>

<!-- Feed container -->
<div id="feed-container" data-endpoint="/api/v1/feed">
  <!-- Posts loaded by JS -->
</div>
<div class="loading-posts" id="feed-loader">
  <div class="spinner"></div>
</div>

<?php
// Right sidebar
ob_start();
?>
<div class="search-bar">
  <svg viewBox="0 0 24 24" width="18" height="18"><circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="m21 21-4.35-4.35" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
  <input id="search-input" type="text" placeholder="Search Chirp">
  <input type="hidden" id="search-type" value="posts">
</div>

<div class="tabs" style="margin-bottom:12px;border-radius:var(--r);overflow:hidden;border:1px solid var(--border)">
  <button class="tab-btn active" onclick="setSearchType('posts',this)">Posts</button>
  <button class="tab-btn" onclick="setSearchType('users',this)">People</button>
</div>

<div id="search-results"></div>

<?php if (!empty($trending)): ?>
<div class="widget">
  <div class="widget-title">Trending</div>
  <?php foreach ($trending as $tag): ?>
  <a href="/explore?tag=<?= urlencode($tag['tag']) ?>" class="widget-row">
    <div class="widget-row-info">
      <div class="trending-tag">#<?= htmlspecialchars($tag['tag']) ?></div>
      <div class="trending-count"><?= format_count((int)$tag['posts_count']) ?> posts</div>
    </div>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($suggested)): ?>
<div class="widget">
  <div class="widget-title">Who to follow</div>
  <?php foreach ($suggested as $u): ?>
  <div class="widget-row">
    <a href="/<?= htmlspecialchars($u['username']) ?>">
      <img src="<?= avatar_url($u['avatar_url']) ?>" class="avatar-sm" alt="">
    </a>
    <div class="widget-row-info">
      <div class="widget-row-name">
        <a href="/<?= htmlspecialchars($u['username']) ?>"><?= htmlspecialchars($u['display_name']) ?></a>
        <?php if ($u['is_verified']): ?><span class="verified-badge">✓</span><?php endif; ?>
      </div>
      <div class="widget-row-sub">@<?= htmlspecialchars($u['username']) ?></div>
    </div>
    <button class="btn-follow" data-follow-id="<?= $u['id'] ?>" data-following="0">Follow</button>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php
$rightSidebar = ob_get_clean();
?>

<script>
function setSearchType(type, btn) {
  document.getElementById('search-type').value = type;
  document.querySelectorAll('.tabs .tab-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  const q = document.getElementById('search-input').value.trim();
  if (q) runSearch();
}

// Home page compose with media
const homeText    = document.getElementById('home-compose-text');
const homeSubmit  = document.getElementById('home-submit');
const homeMedia   = document.getElementById('home-media-input');
const homePreview = document.getElementById('home-preview-wrap');
const homeImg     = document.getElementById('home-img-preview');
let   homeFile    = null;

homeText?.addEventListener('input', () => {
  homeSubmit.disabled = !homeText.value.trim() && !homeFile;
});

homeMedia?.addEventListener('change', e => {
  homeFile = e.target.files[0];
  if (!homeFile) return;
  const r = new FileReader();
  r.onload = ev => { homeImg.src = ev.target.result; homePreview.style.display = 'flex'; };
  r.readAsDataURL(homeFile);
  homeSubmit.disabled = false;
});

document.getElementById('home-remove-media')?.addEventListener('click', () => {
  homeFile = null;
  homeMedia.value = '';
  homePreview.style.display = 'none';
  homeSubmit.disabled = !homeText.value.trim();
});

homeSubmit?.addEventListener('click', async () => {
  const content = homeText.value.trim();
  if (!content && !homeFile) return;
  homeSubmit.disabled = true;
  homeSubmit.textContent = 'Posting…';
  const fd = new FormData();
  if (content) fd.append('content', content);
  if (homeFile) fd.append('media', homeFile);
  try {
    const res = await api('POST', '/api/v1/posts', fd, true);
    if (res.post) {
      homeText.value = '';
      homeFile = null;
      homePreview.style.display = 'none';
      homeMedia.value = '';
      const feed = document.getElementById('feed-container');
      const card = buildPostCard(res.post);
      feed.insertAdjacentHTML('afterbegin', card);
      attachPostActions(feed.firstElementChild);
      feed.firstElementChild.dataset.bound = '1';
      showToast('Chirped! ✓');
    } else { showToast(res.error || 'Failed to post', 'error'); }
  } catch { showToast('Network error', 'error'); }
  finally { homeSubmit.disabled = false; homeSubmit.textContent = 'Chirp'; }
});

// Tab switching
document.querySelectorAll('.tabs .tab-btn[data-tab]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tabs .tab-btn[data-tab]').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const endpoint = btn.dataset.tab === 'following'
      ? '/api/v1/feed?filter=following' : '/api/v1/feed';
    window.resetFeed(endpoint);
  });
});
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
