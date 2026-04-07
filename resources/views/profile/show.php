<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header" style="display:flex;align-items:center;gap:12px">
  <button onclick="history.back()" class="icon-btn">
    <svg viewBox="0 0 24 24" width="20"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
  </button>
  <div>
    <h1><?= htmlspecialchars($profile['display_name']) ?></h1>
    <div class="page-header-sub"><?= format_count((int)$profile['posts_count']) ?> posts</div>
  </div>
</div>

<!-- Cover -->
<div class="profile-cover">
  <?php if ($profile['cover_url']): ?>
  <img src="/storage/uploads/avatars/<?= htmlspecialchars($profile['cover_url']) ?>" alt="">
  <?php endif; ?>
</div>

<div class="profile-info">
  <div class="profile-avatar-wrap">
    <img class="avatar-lg" src="<?= avatar_url($profile['avatar_url']) ?>" alt="">
    <div style="display:flex;gap:8px">
      <?php if ($isOwn): ?>
        <a href="/settings/profile" class="btn-ghost">Edit profile</a>
      <?php else: ?>
        <a href="/messages/<?= htmlspecialchars($profile['username']) ?>" class="btn-ghost">
          <svg viewBox="0 0 24 24" width="16" style="display:inline-block;vertical-align:middle;margin-right:4px"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="2" fill="none"/></svg>
          Message
        </a>
        <button class="btn-follow <?= $isFollowing ? 'following' : '' ?>"
                id="follow-btn"
                data-follow-id="<?= $profile['id'] ?>"
                data-following="<?= $isFollowing ? '1' : '0' ?>">
          <?= $isFollowing ? 'Following' : 'Follow' ?>
        </button>
      <?php endif; ?>
    </div>
  </div>

  <div class="profile-name">
    <?= htmlspecialchars($profile['display_name']) ?>
    <?php if ($profile['is_verified']): ?><span class="verified-badge">✓</span><?php endif; ?>
  </div>
  <div class="profile-handle">@<?= htmlspecialchars($profile['username']) ?></div>

  <?php if ($profile['bio']): ?>
  <div class="profile-bio"><?= htmlspecialchars($profile['bio']) ?></div>
  <?php endif; ?>

  <div class="profile-meta">
    <?php if ($profile['location']): ?>
    <span>
      <svg viewBox="0 0 24 24" width="14" style="display:inline;vertical-align:middle;margin-right:2px"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" stroke="currentColor" stroke-width="1.8" fill="none"/><circle cx="12" cy="10" r="3" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
      <?= htmlspecialchars($profile['location']) ?>
    </span>
    <?php endif; ?>
    <?php if ($profile['website']): ?>
    <a href="<?= htmlspecialchars($profile['website']) ?>" target="_blank" rel="noopener" style="color:var(--accent2)">
      <svg viewBox="0 0 24 24" width="14" style="display:inline;vertical-align:middle;margin-right:2px"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
      <?= htmlspecialchars($profile['website']) ?>
    </a>
    <?php endif; ?>
    <span style="color:var(--text-muted)">
      <svg viewBox="0 0 24 24" width="14" style="display:inline;vertical-align:middle;margin-right:2px"><rect x="3" y="4" width="18" height="18" rx="2" ry="2" stroke="currentColor" stroke-width="1.8" fill="none"/><line x1="16" y1="2" x2="16" y2="6" stroke="currentColor" stroke-width="1.8"/><line x1="8" y1="2" x2="8" y2="6" stroke="currentColor" stroke-width="1.8"/></svg>
      Joined <?= date('F Y', strtotime($profile['created_at'])) ?>
    </span>
  </div>

  <div class="profile-stats">
    <span class="stat-item">
      <span class="stat-num"><?= format_count((int)$profile['following_count']) ?></span>
      <a href="#" class="stat-label" onclick="showTab('following');return false">Following</a>
    </span>
    <span class="stat-item">
      <span class="stat-num"><?= format_count((int)$profile['followers_count']) ?></span>
      <a href="#" class="stat-label" onclick="showTab('followers');return false">Followers</a>
    </span>
  </div>
</div>

<!-- Profile tabs -->
<div class="tabs">
  <button class="tab-btn active" onclick="showTab('posts',this)">Posts</button>
  <button class="tab-btn" onclick="showTab('replies',this)">Replies</button>
  <button class="tab-btn" onclick="showTab('likes',this)">Likes</button>
  <button class="tab-btn" onclick="showTab('followers',this)">Followers</button>
  <button class="tab-btn" onclick="showTab('following',this)">Following</button>
</div>

<!-- Posts tab (default) -->
<div id="tab-posts">
  <?php foreach ($posts as $post): ?>
  <article class="post-card" data-id="<?= $post['id'] ?>" data-bound="1">
    <div class="post-left">
      <a href="/<?= htmlspecialchars($post['username']) ?>">
        <img class="avatar" src="<?= htmlspecialchars($post['avatar_url']) ?>" alt="" loading="lazy">
      </a>
    </div>
    <div class="post-body">
      <div class="post-header">
        <a href="/<?= htmlspecialchars($post['username']) ?>" class="post-name"><?= htmlspecialchars($post['display_name']) ?></a>
        <?php if ($post['is_verified']): ?><span class="verified-badge">✓</span><?php endif; ?>
        <span class="post-handle">@<?= htmlspecialchars($post['username']) ?></span>
        <span class="post-handle">·</span>
        <span class="post-time"><?= time_ago($post['created_at']) ?></span>
      </div>
      <a href="/post/<?= $post['id'] ?>" class="post-content">
        <?= preg_replace(['/#(\w+)/u','/@(\w+)/'],['<a class="hashtag" href="/explore?tag=$1">#$1</a>','<a class="mention" href="/$1">@$1</a>'], htmlspecialchars($post['content'] ?? '')) ?>
      </a>
      <?php if (!empty($post['media_urls'])): ?>
      <div class="post-media"><img src="<?= htmlspecialchars($post['media_urls'][0]) ?>" loading="lazy" alt=""></div>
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
        <button class="post-action like-btn <?= $post['liked_by_viewer'] ? 'liked':'' ?>"
                data-id="<?= $post['id'] ?>" data-liked="<?= $post['liked_by_viewer'] ? '1':'0' ?>">
          <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" stroke="currentColor" stroke-width="1.8" fill="<?= $post['liked_by_viewer'] ? 'currentColor':'none' ?>"/></svg>
          <span class="like-count"><?= format_count((int)$post['likes_count']) ?></span>
        </button>
        <button class="post-action bookmark-btn <?= $post['bookmarked_by_viewer'] ? 'bookmarked':'' ?>"
                data-id="<?= $post['id'] ?>" data-saved="<?= $post['bookmarked_by_viewer'] ? '1':'0' ?>">
          <svg viewBox="0 0 24 24"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="<?= $post['bookmarked_by_viewer'] ? 'currentColor':'none' ?>"/></svg>
        </button>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
  <?php if (empty($posts)): ?>
  <div class="empty-state"><p>No posts yet.</p></div>
  <?php endif; ?>
</div>

<div id="tab-replies" style="display:none">
  <div id="replies-list"><div class="loading-posts"><div class="spinner"></div></div></div>
</div>
<div id="tab-likes" style="display:none">
  <div id="likes-list"><div class="loading-posts"><div class="spinner"></div></div></div>
</div>
<div id="tab-followers" style="display:none">
  <div id="followers-list"><div class="loading-posts"><div class="spinner"></div></div></div>
</div>
<div id="tab-following" style="display:none">
  <div id="following-list"><div class="loading-posts"><div class="spinner"></div></div></div>
</div>

<script>
const profileId = <?= (int)$profile['id'] ?>;
const loadedTabs = { posts: true };

function showTab(name, btn) {
  document.querySelectorAll('[id^="tab-"]').forEach(el => el.style.display = 'none');
  document.getElementById('tab-' + name).style.display = 'block';
  document.querySelectorAll('.tabs .tab-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  if (!loadedTabs[name]) { loadTab(name); loadedTabs[name] = true; }
}

async function loadTab(name) {
  const container = document.getElementById(name + '-list');
  if (!container) return;
  try {
    if (name === 'replies' || name === 'likes') {
      const endpoint = name === 'replies'
        ? `/api/v1/users/${profileId}/posts?replies=1`
        : `/api/v1/users/${profileId}/posts?likes=1`;
      const res = await api('GET', name === 'likes'
        ? `/api/v1/users/${profileId}/posts` : endpoint);
      const posts = res.posts || [];
      if (!posts.length) { container.innerHTML = '<div class="empty-state"><p>Nothing here yet.</p></div>'; return; }
      container.innerHTML = posts.map(buildPostCard).join('');
      container.querySelectorAll('.post-card').forEach(c => { attachPostActions(c); c.dataset.bound = '1'; });
    } else {
      const endpoint = name === 'followers'
        ? `/api/v1/users/${profileId}/followers`
        : `/api/v1/users/${profileId}/following`;
      const res = await api('GET', endpoint);
      const users = res.users || [];
      if (!users.length) { container.innerHTML = '<div class="empty-state"><p>None yet.</p></div>'; return; }
      container.innerHTML = users.map(u => `
        <div class="widget-row" style="padding:14px 20px">
          <a href="/${u.username}"><img src="${u.avatar_url || '/public/img/default-avatar.svg'}" class="avatar-sm" alt=""></a>
          <div class="widget-row-info">
            <div class="widget-row-name"><a href="/${u.username}">${u.display_name || u.username}</a>${u.is_verified ? '<span class="verified-badge" style="margin-left:4px">✓</span>' : ''}</div>
            <div class="widget-row-sub">@${u.username}</div>
            ${u.bio ? `<div style="font-size:13px;color:var(--text-muted);margin-top:2px">${u.bio.substring(0,80)}</div>` : ''}
          </div>
          <button class="btn-follow" data-follow-id="${u.id}" data-following="0">Follow</button>
        </div>`).join('');
      container.querySelectorAll('[data-follow-id]').forEach(btn => {
        btn.addEventListener('click', async () => {
          const fid = btn.dataset.followId;
          const following = btn.dataset.following === '1';
          await api(following ? 'DELETE' : 'POST', `/api/v1/users/${fid}/follow`);
          btn.dataset.following = following ? '0' : '1';
          btn.textContent = following ? 'Follow' : 'Following';
          btn.classList.toggle('following', !following);
        });
      });
    }
  } catch (e) { container.innerHTML = '<div class="empty-state"><p>Failed to load.</p></div>'; }
}

// Follow button on profile page
document.getElementById('follow-btn')?.addEventListener('click', async (e) => {
  const btn = e.currentTarget;
  const id = btn.dataset.followId;
  const following = btn.dataset.following === '1';
  await api(following ? 'DELETE' : 'POST', `/api/v1/users/${id}/follow`);
  btn.dataset.following = following ? '0' : '1';
  btn.textContent = following ? 'Follow' : 'Following';
  btn.classList.toggle('following', !following);
});
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
