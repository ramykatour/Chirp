<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header">
  <h1>Bookmarks</h1>
  <div class="page-header-sub">@<?= htmlspecialchars($viewer['username']) ?></div>
</div>

<?php if (empty($posts)): ?>
<div class="empty-state">
  <svg viewBox="0 0 24 24" width="48" style="margin:0 auto 16px;opacity:.3"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
  <h2>No bookmarks yet</h2>
  <p>Save posts to read later by clicking the bookmark icon.</p>
</div>
<?php else: ?>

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
      <button class="post-action like-btn <?= $post['liked_by_viewer'] ? 'liked':'' ?>"
              data-id="<?= $post['id'] ?>" data-liked="<?= $post['liked_by_viewer'] ? '1':'0' ?>">
        <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" stroke="currentColor" stroke-width="1.8" fill="<?= $post['liked_by_viewer'] ? 'currentColor':'none' ?>"/></svg>
        <span class="like-count"><?= format_count((int)$post['likes_count']) ?></span>
      </button>
      <button class="post-action bookmark-btn bookmarked" data-id="<?= $post['id'] ?>" data-saved="1">
        <svg viewBox="0 0 24 24"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="currentColor"/></svg>
      </button>
    </div>
  </div>
</article>
<?php endforeach; ?>

<?php endif; ?>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
