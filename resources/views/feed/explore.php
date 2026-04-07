<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header">
  <h1>Explore</h1>
</div>

<!-- Search bar at top -->
<div style="padding:12px 20px;border-bottom:1px solid var(--border)">
  <div class="search-bar">
    <svg viewBox="0 0 24 24" width="18"><circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="m21 21-4.35-4.35" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
    <input id="search-input" type="text" placeholder="Search posts, people, hashtags…"
           value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
    <input type="hidden" id="search-type" value="<?= htmlspecialchars($_GET['type'] ?? 'posts') ?>">
  </div>
  <div class="tabs" style="border-radius:var(--r);overflow:hidden;border:1px solid var(--border)">
    <button class="tab-btn <?= ($_GET['type'] ?? 'posts') === 'posts' ? 'active' : '' ?>"
            onclick="setSearchType('posts',this)">Posts</button>
    <button class="tab-btn <?= ($_GET['type'] ?? '') === 'users' ? 'active' : '' ?>"
            onclick="setSearchType('users',this)">People</button>
    <button class="tab-btn <?= ($_GET['type'] ?? '') === 'hashtags' ? 'active' : '' ?>"
            onclick="setSearchType('hashtags',this)">Hashtags</button>
  </div>
</div>

<?php if (!empty($_GET['tag'])): ?>
<!-- Hashtag feed -->
<div class="page-header" style="position:relative">
  <h1 style="color:var(--accent2)">#<?= htmlspecialchars($_GET['tag']) ?></h1>
</div>
<div id="feed-container" data-endpoint="/api/v1/hashtags/<?= urlencode($_GET['tag']) ?>"></div>
<div class="loading-posts" id="feed-loader"><div class="spinner"></div></div>

<?php elseif (!empty($_GET['q'])): ?>
<!-- Search results -->
<div id="search-results"></div>

<?php else: ?>
<!-- Default explore: trending + viral posts -->

<?php if (!empty($trending)): ?>
<div style="padding:16px 20px;border-bottom:1px solid var(--border)">
  <h2 style="font-family:var(--font-head);font-size:16px;margin-bottom:12px">Trending today</h2>
  <div style="display:flex;flex-wrap:wrap;gap:8px">
    <?php foreach ($trending as $tag): ?>
    <a href="/explore?tag=<?= urlencode($tag['tag']) ?>"
       style="background:var(--accent-bg);color:var(--accent2);padding:6px 14px;border-radius:50px;font-size:14px;font-weight:500;border:1px solid var(--accent-bg2);transition:all .15s"
       onmouseover="this.style.background='var(--accent-bg2)'"
       onmouseout="this.style.background='var(--accent-bg)'">
      #<?= htmlspecialchars($tag['tag']) ?>
      <span style="opacity:.6;font-size:12px;margin-left:4px"><?= format_count((int)$tag['posts_count']) ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="page-header">
  <h1 style="font-size:16px">What's happening</h1>
</div>

<?php foreach ($posts as $post): ?>
<article class="post-card" data-id="<?= $post['id'] ?>" data-bound="1">
  <div class="post-left">
    <a href="/<?= htmlspecialchars($post['username']) ?>">
      <img class="avatar" src="<?= htmlspecialchars($post['avatar_url']) ?>" alt="" loading="lazy">
    </a>
  </div>
  <div class="post-body">
    <div class="post-header">
      <a href="/<?= htmlspecialchars($post['username']) ?>" class="post-name">
        <?= htmlspecialchars($post['display_name']) ?>
      </a>
      <?php if ($post['is_verified']): ?><span class="verified-badge">✓</span><?php endif; ?>
      <span class="post-handle">@<?= htmlspecialchars($post['username']) ?></span>
      <span class="post-handle">·</span>
      <span class="post-time"><?= time_ago($post['created_at']) ?></span>
    </div>
    <a href="/post/<?= $post['id'] ?>" class="post-content">
      <?= preg_replace(
        ['/#(\w+)/u', '/@(\w+)/'],
        ['<a class="hashtag" href="/explore?tag=$1">#$1</a>', '<a class="mention" href="/$1">@$1</a>'],
        htmlspecialchars($post['content'] ?? '')
      ) ?>
    </a>
    <?php if (!empty($post['media_urls'])): ?>
    <div class="post-media">
      <img src="<?= htmlspecialchars($post['media_urls'][0]) ?>" loading="lazy" alt="">
    </div>
    <?php endif; ?>
    <div class="post-actions">
      <button class="post-action reply-btn" data-id="<?= $post['id'] ?>">
        <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
        <span><?= format_count((int)$post['replies_count']) ?></span>
      </button>
      <button class="post-action repost-btn" data-id="<?= $post['id'] ?>">
        <svg viewBox="0 0 24 24"><path d="M17 1l4 4-4 4M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4M21 13v2a4 4 0 0 1-4 4H3" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
        <span><?= format_count((int)$post['reposts_count']) ?></span>
      </button>
      <button class="post-action like-btn <?= $post['liked_by_viewer'] ? 'liked' : '' ?>"
              data-id="<?= $post['id'] ?>" data-liked="<?= $post['liked_by_viewer'] ? '1' : '0' ?>">
        <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" stroke="currentColor" stroke-width="1.8" fill="<?= $post['liked_by_viewer'] ? 'currentColor' : 'none' ?>"/></svg>
        <span class="like-count"><?= format_count((int)$post['likes_count']) ?></span>
      </button>
      <button class="post-action bookmark-btn <?= $post['bookmarked_by_viewer'] ? 'bookmarked':'' ?>"
              data-id="<?= $post['id'] ?>" data-saved="<?= $post['bookmarked_by_viewer'] ? '1':'0' ?>">
        <svg viewBox="0 0 24 24"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="<?= $post['bookmarked_by_viewer'] ? 'currentColor':'none' ?>"/></svg>
      </button>
      <button class="post-action post-action-more report-btn" data-id="<?= $post['id'] ?>" data-type="post">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
      </button>
    </div>
  </div>
</article>
<?php endforeach; ?>

<?php if (empty($posts)): ?>
<div class="empty-state">
  <h2>Nothing here yet</h2>
  <p>Be the first to start the conversation.</p>
</div>
<?php endif; ?>
<?php endif; ?>

<script>
function setSearchType(type, btn) {
  document.getElementById('search-type').value = type;
  const allBtns = btn.parentElement.querySelectorAll('.tab-btn');
  allBtns.forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  const q = document.getElementById('search-input')?.value.trim();
  if (q) runSearch();
}

// Auto-run search if query param present
const initQ = <?= json_encode($_GET['q'] ?? '') ?>;
if (initQ) {
  setTimeout(() => {
    const inp = document.getElementById('search-input');
    if (inp) { inp.value = initQ; runSearch(); }
  }, 100);
}

// Hashtag feed: trigger reset once JS loads
<?php if (!empty($_GET['tag'])): ?>
document.addEventListener('DOMContentLoaded', () => {
  if (window.resetFeed) window.resetFeed();
});
<?php endif; ?>
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
