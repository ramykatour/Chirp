<?php require BASE_PATH . '/resources/views/partials/header.php'; ?>

<div class="page-header" style="display:flex;align-items:center;gap:12px">
  <button onclick="history.back()" class="icon-btn">
    <svg viewBox="0 0 24 24" width="20"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
  </button>
  <h1>Account Settings</h1>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
<div class="flash flash-success" style="margin:12px 20px"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
<?php unset($_SESSION['flash_success']); endif; ?>

<?php if (!empty($_SESSION['flash_error'])): ?>
<div class="flash flash-error" style="margin:12px 20px"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
<?php unset($_SESSION['flash_error']); endif; ?>

<!-- Navigation tabs -->
<div style="display:flex;border-bottom:1px solid var(--border);padding:0 20px;gap:4px">
  <a href="/settings/profile" style="padding:12px 16px;font-size:14px;color:var(--text-muted);border-bottom:2px solid transparent">Profile</a>
  <a href="/settings/account" style="padding:12px 16px;font-size:14px;color:var(--text);border-bottom:2px solid var(--accent)">Account</a>
</div>

<div style="padding:24px 20px;max-width:520px">

  <!-- Account info -->
  <div class="widget" style="margin-bottom:20px">
    <div class="widget-title">Account information</div>
    <div style="padding:16px">
      <div class="form-group">
        <label class="form-label">Username</label>
        <div style="background:var(--bg3);border:1px solid var(--border2);padding:12px 14px;border-radius:var(--r-sm);color:var(--text-muted)">
          @<?= htmlspecialchars($user['username']) ?>
          <span style="font-size:12px;margin-left:8px;color:var(--text-dim)">(cannot be changed)</span>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Email address</label>
        <div style="background:var(--bg3);border:1px solid var(--border2);padding:12px 14px;border-radius:var(--r-sm);color:var(--text-muted)">
          <?= htmlspecialchars($user['email']) ?>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Member since</label>
        <div style="background:var(--bg3);border:1px solid var(--border2);padding:12px 14px;border-radius:var(--r-sm);color:var(--text-muted)">
          <?= date('F j, Y', strtotime($user['created_at'])) ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Change password -->
  <div class="widget" style="margin-bottom:20px">
    <div class="widget-title">Change password</div>
    <form method="POST" action="/settings/password" style="padding:16px">
      <input type="hidden" name="_token" value="<?= csrf_token() ?>">
      <div class="form-group">
        <label class="form-label">Current password</label>
        <input class="form-input" type="password" name="current_password" required autocomplete="current-password">
      </div>
      <div class="form-group">
        <label class="form-label">New password</label>
        <input class="form-input" type="password" name="new_password" minlength="8" required autocomplete="new-password">
      </div>
      <div class="form-group">
        <label class="form-label">Confirm new password</label>
        <input class="form-input" type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
      </div>
      <button type="submit" class="btn-primary">Update password</button>
    </form>
  </div>

  <!-- Sessions / security info -->
  <div class="widget" style="margin-bottom:20px">
    <div class="widget-title">Security</div>
    <div style="padding:16px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <div>
          <div style="font-size:14px;font-weight:500">Active sessions</div>
          <div style="font-size:13px;color:var(--text-muted)">You're currently logged in on this device.</div>
        </div>
        <form method="POST" action="/logout">
          <input type="hidden" name="_token" value="<?= csrf_token() ?>">
          <button type="submit" class="btn-ghost" style="font-size:13px">Sign out</button>
        </form>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center">
        <div>
          <div style="font-size:14px;font-weight:500">Two-factor authentication</div>
          <div style="font-size:13px;color:var(--text-muted)">Add an extra layer of security.</div>
        </div>
        <span style="font-size:12px;background:var(--bg4);color:var(--text-muted);padding:4px 10px;border-radius:50px">Coming soon</span>
      </div>
    </div>
  </div>

  <!-- Danger zone -->
  <div class="widget" style="border-color:rgba(240,80,96,0.3)">
    <div class="widget-title" style="color:var(--red);border-color:rgba(240,80,96,0.2)">Danger zone</div>
    <div style="padding:16px">
      <div style="display:flex;justify-content:space-between;align-items:center">
        <div>
          <div style="font-size:14px;font-weight:500">Delete account</div>
          <div style="font-size:13px;color:var(--text-muted)">Permanently delete your account and all your data. This cannot be undone.</div>
        </div>
        <button class="btn-danger" id="delete-account-btn" style="white-space:nowrap;margin-left:16px">Delete account</button>
      </div>
    </div>
  </div>
</div>

<!-- Delete account modal -->
<div class="modal-overlay" id="delete-modal" style="display:none">
  <div class="compose-modal" style="max-width:420px">
    <div class="compose-header">
      <strong style="color:var(--red)">Delete your account?</strong>
      <button class="icon-btn" onclick="document.getElementById('delete-modal').style.display='none'">
        <svg viewBox="0 0 24 24" width="18"><path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      </button>
    </div>
    <div style="padding:20px">
      <p style="color:var(--text-muted);font-size:14px;margin-bottom:16px">
        This will permanently delete your account, posts, messages, and all associated data.
        <strong style="color:var(--text)">This action cannot be undone.</strong>
      </p>
      <div class="form-group">
        <label class="form-label">Enter your password to confirm</label>
        <input class="form-input" type="password" id="delete-password" placeholder="Your current password">
      </div>
      <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px">
        <button class="btn-ghost" onclick="document.getElementById('delete-modal').style.display='none'">Cancel</button>
        <button class="btn-danger" id="confirm-delete">Yes, delete my account</button>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('delete-account-btn')?.addEventListener('click', () => {
  document.getElementById('delete-modal').style.display = 'flex';
  document.getElementById('delete-password').focus();
});

document.getElementById('confirm-delete')?.addEventListener('click', async () => {
  const pw  = document.getElementById('delete-password').value;
  const btn = document.getElementById('confirm-delete');
  if (!pw) { showToast('Please enter your password', 'error'); return; }
  btn.disabled = true;
  btn.textContent = 'Deleting…';
  const res = await api('POST', '/api/v1/settings/delete', { password: pw });
  if (res.message) {
    showToast('Account deleted. Goodbye.');
    setTimeout(() => { window.location.href = '/login'; }, 1500);
  } else {
    showToast(res.error || 'Failed', 'error');
    btn.disabled = false;
    btn.textContent = 'Yes, delete my account';
  }
});
</script>

<?php require BASE_PATH . '/resources/views/partials/footer.php'; ?>
