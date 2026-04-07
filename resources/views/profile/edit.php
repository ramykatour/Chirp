<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header" style="display:flex;align-items:center;gap:12px">
  <button onclick="history.back()" class="icon-btn">
    <svg viewBox="0 0 24 24" width="20"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
  </button>
  <h1>Edit profile</h1>
  <button form="edit-form" type="submit" class="btn-primary" style="margin-left:auto">Save</button>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
<div class="flash flash-success" style="margin:12px 20px"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
<?php unset($_SESSION['flash_success']); endif; ?>

<?php if (!empty($_SESSION['flash_error'])): ?>
<div class="flash flash-error" style="margin:12px 20px"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
<?php unset($_SESSION['flash_error']); endif; ?>

<form id="edit-form" method="POST" action="/settings/profile" enctype="multipart/form-data">
  <input type="hidden" name="_token" value="<?= csrf_token() ?>">

  <!-- Cover preview -->
  <div style="position:relative">
    <div class="profile-cover" id="cover-preview" style="cursor:pointer" onclick="document.getElementById('cover-input').click()">
      <?php if ($user['cover_url']): ?>
      <img id="cover-img" src="/storage/uploads/avatars/<?= htmlspecialchars($user['cover_url']) ?>" alt="">
      <?php else: ?>
      <div id="cover-img" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:14px">
        Click to add cover photo
      </div>
      <?php endif; ?>
      <div style="position:absolute;inset:0;background:rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;opacity:0;transition:.15s" id="cover-overlay">
        <svg viewBox="0 0 24 24" width="28" style="color:white"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="2" fill="none"/><circle cx="12" cy="13" r="4" stroke="currentColor" stroke-width="2" fill="none"/></svg>
      </div>
    </div>
    <input type="file" name="cover" id="cover-input" accept="image/*" style="display:none">
  </div>

  <div style="padding:0 20px 20px">
    <!-- Avatar -->
    <div style="margin-top:-40px;margin-bottom:16px;position:relative;width:fit-content">
      <img id="avatar-preview" src="<?= avatar_url($user['avatar_url']) ?>" class="avatar-lg" alt="" style="cursor:pointer" onclick="document.getElementById('avatar-input').click()">
      <div style="position:absolute;bottom:0;right:0;background:var(--bg2);border:2px solid var(--bg);border-radius:50%;width:28px;height:28px;display:flex;align-items:center;justify-content:center;cursor:pointer" onclick="document.getElementById('avatar-input').click()">
        <svg viewBox="0 0 24 24" width="14"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="none"/><circle cx="12" cy="13" r="4" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
      </div>
      <input type="file" name="avatar" id="avatar-input" accept="image/*" style="display:none">
    </div>

    <div class="form-group">
      <label class="form-label">Display name</label>
      <input class="form-input" type="text" name="display_name" maxlength="100"
             value="<?= htmlspecialchars($user['display_name'] ?? '') ?>" placeholder="Your name">
    </div>
    <div class="form-group">
      <label class="form-label">Bio <span style="color:var(--text-dim);font-weight:400">(160 characters)</span></label>
      <textarea class="form-input" name="bio" maxlength="160" rows="3" style="resize:vertical"
                placeholder="Tell the world about yourself…"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
    </div>
    <div class="form-group">
      <label class="form-label">Website</label>
      <input class="form-input" type="url" name="website" maxlength="255"
             value="<?= htmlspecialchars($user['website'] ?? '') ?>" placeholder="https://yoursite.com">
    </div>
    <div class="form-group">
      <label class="form-label">Location</label>
      <input class="form-input" type="text" name="location" maxlength="100"
             value="<?= htmlspecialchars($user['location'] ?? '') ?>" placeholder="City, Country">
    </div>
  </div>
</form>

<script>
// Avatar preview
document.getElementById('avatar-input').addEventListener('change', e => {
  const f = e.target.files[0]; if (!f) return;
  const r = new FileReader();
  r.onload = ev => { document.getElementById('avatar-preview').src = ev.target.result; };
  r.readAsDataURL(f);
});
// Cover preview
const coverOverlay = document.getElementById('cover-overlay');
document.getElementById('cover-preview').addEventListener('mouseenter', () => { coverOverlay.style.opacity = '1'; });
document.getElementById('cover-preview').addEventListener('mouseleave', () => { coverOverlay.style.opacity = '0'; });
document.getElementById('cover-input').addEventListener('change', e => {
  const f = e.target.files[0]; if (!f) return;
  const r = new FileReader();
  r.onload = ev => {
    const el = document.getElementById('cover-img');
    if (el.tagName === 'IMG') { el.src = ev.target.result; }
    else { const img = document.createElement('img'); img.src = ev.target.result; img.id = 'cover-img'; el.replaceWith(img); }
  };
  r.readAsDataURL(f);
});
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
