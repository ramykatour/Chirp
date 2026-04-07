<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header" style="display:flex;align-items:center;gap:12px">
  <button onclick="history.back()" class="icon-btn">
    <svg viewBox="0 0 24 24" width="20"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>
  </button>
  <h1>Post</h1>
</div>

<!-- Main post -->
<article class="post-card" style="padding:20px;border-bottom:2px solid var(--border)" data-id="<?= $post['id'] ?>" data-bound="1">
  <div class="post-left">
    <a href="/<?= htmlspecialchars($post['username']) ?>">
      <img class="avatar" src="<?= htmlspecialchars($post['avatar_url']) ?>" alt="">
    </a>
  </div>
  <div class="post-body">
    <div class="post-header">
      <a href="/<?= htmlspecialchars($post['username']) ?>" class="post-name" style="font-size:16px">
        <?= htmlspecialchars($post['display_name']) ?>
      </a>
      <?php if ($post['is_verified']): ?><span class="verified-badge">✓</span><?php endif; ?>
      <span class="post-handle">@<?= htmlspecialchars($post['username']) ?></span>
    </div>

    <div class="post-content" style="font-size:20px;margin-top:12px;margin-bottom:12px">
      <?= preg_replace(
        ['/#(\w+)/u','/@(\w+)/'],
        ['<a class="hashtag" href="/explore?tag=$1">#$1</a>','<a class="mention" href="/$1">@$1</a>'],
        htmlspecialchars($post['content'] ?? '')
      ) ?>
    </div>

    <?php if (!empty($post['media_urls'])): ?>
    <div class="post-media" style="margin-bottom:12px">
      <img src="<?= htmlspecialchars($post['media_urls'][0]) ?>" alt="">
    </div>
    <?php endif; ?>

    <div style="font-size:14px;color:var(--text-muted);padding:12px 0;border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
      <?= date('g:i A · M j, Y', strtotime($post['created_at'])) ?>
      &nbsp;·&nbsp;
      <span style="color:var(--text)"><?= format_count((int)$post['views_count']) ?></span> views
    </div>

    <div style="display:flex;gap:20px;padding:12px 0;border-bottom:1px solid var(--border);font-size:14px">
      <span><strong><?= format_count((int)$post['reposts_count']) ?></strong> <span style="color:var(--text-muted)">Reposts</span></span>
      <span><strong><?= format_count((int)$post['likes_count']) ?></strong> <span style="color:var(--text-muted)">Likes</span></span>
      <span><strong><?= format_count((int)$post['bookmarks_count']) ?></strong> <span style="color:var(--text-muted)">Bookmarks</span></span>
    </div>

    <div class="post-actions" style="padding:4px 0;border-bottom:1px solid var(--border)">
      <button class="post-action reply-btn" data-id="<?= $post['id'] ?>" title="Reply">
        <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
      </button>
      <button class="post-action repost-btn" data-id="<?= $post['id'] ?>" title="Repost">
        <svg viewBox="0 0 24 24"><path d="M17 1l4 4-4 4M3 11V9a4 4 0 0 1 4-4h14M7 23l-4-4 4-4M21 13v2a4 4 0 0 1-4 4H3" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
      </button>
      <button class="post-action like-btn <?= $post['liked_by_viewer'] ? 'liked' : '' ?>"
              data-id="<?= $post['id'] ?>" data-liked="<?= $post['liked_by_viewer'] ? '1':'0' ?>">
        <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" stroke="currentColor" stroke-width="1.8" fill="<?= $post['liked_by_viewer'] ? 'currentColor':'none' ?>"/></svg>
      </button>
      <button class="post-action bookmark-btn <?= $post['bookmarked_by_viewer'] ? 'bookmarked':'' ?>"
              data-id="<?= $post['id'] ?>" data-saved="<?= $post['bookmarked_by_viewer'] ? '1':'0' ?>">
        <svg viewBox="0 0 24 24"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="<?= $post['bookmarked_by_viewer'] ? 'currentColor':'none' ?>"/></svg>
      </button>
      <button class="post-action report-btn post-action-more" data-id="<?= $post['id'] ?>" data-type="post">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
      </button>
    </div>
  </div>
</article>

<!-- Reply compose -->
<div class="compose-area">
  <img src="<?= avatar_url($viewer['avatar_url'] ?? null) ?>" class="avatar" alt="">
  <div>
    <textarea class="compose-input" id="reply-text" placeholder="Post your reply" maxlength="280" rows="2"></textarea>
    <div class="compose-footer">
      <div style="flex:1"></div>
      <button class="btn-primary" id="reply-submit" disabled>Reply</button>
    </div>
  </div>
</div>

<!-- Replies -->
<div id="replies-container">
  <?php foreach ($replies as $reply): ?>
  <article class="post-card reply-card" data-id="<?= $reply['id'] ?>" data-bound="1">
    <div class="post-left">
      <a href="/<?= htmlspecialchars($reply['username']) ?>">
        <img class="avatar" src="<?= htmlspecialchars($reply['avatar_url']) ?>" alt="" loading="lazy">
      </a>
    </div>
    <div class="post-body">
      <div class="post-header">
        <a href="/<?= htmlspecialchars($reply['username']) ?>" class="post-name"><?= htmlspecialchars($reply['display_name']) ?></a>
        <?php if ($reply['is_verified']): ?><span class="verified-badge">✓</span><?php endif; ?>
        <span class="post-handle">@<?= htmlspecialchars($reply['username']) ?></span>
        <span class="post-handle">·</span>
        <span class="post-time"><?= time_ago($reply['created_at']) ?></span>
      </div>
      <a href="/post/<?= $reply['id'] ?>" class="post-content">
        <?= preg_replace(['/#(\w+)/u','/@(\w+)/'],['<a class="hashtag" href="/explore?tag=$1">#$1</a>','<a class="mention" href="/$1">@$1</a>'], htmlspecialchars($reply['content'] ?? '')) ?>
      </a>
      <div class="post-actions">
        <button class="post-action like-btn <?= $reply['liked_by_viewer'] ? 'liked':'' ?>"
                data-id="<?= $reply['id'] ?>" data-liked="<?= $reply['liked_by_viewer'] ? '1':'0' ?>">
          <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" stroke="currentColor" stroke-width="1.8" fill="<?= $reply['liked_by_viewer'] ? 'currentColor':'none' ?>"/></svg>
          <span class="like-count"><?= format_count((int)$reply['likes_count']) ?></span>
        </button>
        <button class="post-action report-btn post-action-more" data-id="<?= $reply['id'] ?>" data-type="post">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
        </button>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
  <?php if (empty($replies)): ?>
  <div class="empty-state"><p>No replies yet. Be the first!</p></div>
  <?php endif; ?>
</div>

<script>
const replyText   = document.getElementById('reply-text');
const replySubmit = document.getElementById('reply-submit');
const postId      = <?= $post['id'] ?>;

replyText?.addEventListener('input', () => {
  replySubmit.disabled = !replyText.value.trim();
});

replySubmit?.addEventListener('click', async () => {
  const content = replyText.value.trim();
  if (!content) return;
  replySubmit.disabled = true;
  replySubmit.textContent = 'Posting…';
  const fd = new FormData();
  fd.append('content', content);
  fd.append('reply_to_id', postId);
  try {
    const res = await api('POST', '/api/v1/posts', fd, true);
    if (res.post) {
      replyText.value = '';
      const container = document.getElementById('replies-container');
      const empty = container.querySelector('.empty-state');
      if (empty) empty.remove();
      container.insertAdjacentHTML('afterbegin', buildPostCard(res.post));
      attachPostActions(container.firstElementChild);
      container.firstElementChild.dataset.bound = '1';
      showToast('Reply posted!');
      // Update reply count on main post
      const replyCnt = document.querySelector('.reply-btn span');
      if (replyCnt) replyCnt.textContent = parseInt(replyCnt.textContent || 0) + 1;
    } else { showToast(res.error || 'Failed', 'error'); }
  } catch { showToast('Network error', 'error'); }
  finally { replySubmit.disabled = false; replySubmit.textContent = 'Reply'; }
});
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
