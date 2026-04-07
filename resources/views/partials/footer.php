  </main>

  <!-- Right sidebar slot (yielded by child views) -->
  <?php if (!empty($rightSidebar)): ?>
  <aside class="right-sidebar">
    <?= $rightSidebar ?>
  </aside>
  <?php endif; ?>
</div>

<!-- Compose modal -->
<div class="modal-overlay" id="compose-modal" style="display:none" role="dialog" aria-modal="true">
  <div class="compose-modal">
    <div class="compose-header">
      <button class="icon-btn" id="close-compose" aria-label="Close">
        <svg viewBox="0 0 24 24" width="20"><path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      </button>
    </div>
    <div class="compose-body">
      <img src="<?= avatar_url($viewer['avatar_url'] ?? null) ?>" class="avatar" alt="">
      <div class="compose-right">
        <textarea id="compose-text" placeholder="What's happening?" maxlength="280" rows="3"></textarea>
        <div class="compose-char-count"><span id="char-count">0</span>/280</div>

        <div id="compose-preview" class="media-preview" style="display:none">
          <img id="compose-img-preview" src="" alt="preview">
          <button class="remove-media" id="remove-media">×</button>
        </div>

        <div class="compose-actions">
          <label class="icon-btn" title="Add image">
            <input type="file" id="media-upload" accept="image/*" style="display:none">
            <svg viewBox="0 0 24 24" width="20"><rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.8" fill="none"/><circle cx="8.5" cy="8.5" r="1.5" stroke="currentColor" fill="none"/><path d="M21 15l-5-5L5 21" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linejoin="round"/></svg>
          </label>
          <div style="flex:1"></div>
          <div class="char-ring" id="char-ring">
            <svg viewBox="0 0 36 36" width="28"><circle cx="18" cy="18" r="14" fill="none" stroke="var(--border)" stroke-width="3"/><circle cx="18" cy="18" r="14" fill="none" stroke="var(--accent)" stroke-width="3" stroke-dasharray="88 88" stroke-dashoffset="88" stroke-linecap="round" transform="rotate(-90 18 18)" id="ring-progress"/></svg>
          </div>
          <button class="btn-primary" id="submit-compose" disabled>Chirp</button>
        </div>

        <div id="compose-reply-field" style="display:none;margin-top:8px">
          <input type="number" id="compose-reply-to" placeholder="Reply to post ID (optional)" style="background:var(--bg2);border:1px solid var(--border);color:var(--text);padding:6px 10px;border-radius:8px;width:100%">
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Report modal -->
<div class="modal-overlay" id="report-modal" style="display:none">
  <div class="compose-modal" style="max-width:400px">
    <div class="compose-header">
      <strong>Report content</strong>
      <button class="icon-btn" id="close-report">
        <svg viewBox="0 0 24 24" width="18"><path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      </button>
    </div>
    <div style="padding:16px">
      <input type="hidden" id="report-target-id">
      <input type="hidden" id="report-target-type">
      <label style="display:block;margin-bottom:8px;color:var(--text-muted);font-size:14px">Reason</label>
      <select id="report-reason" style="width:100%;padding:10px;background:var(--bg2);border:1px solid var(--border);color:var(--text);border-radius:8px;margin-bottom:12px">
        <option value="spam">Spam</option>
        <option value="harassment">Harassment</option>
        <option value="hate_speech">Hate speech</option>
        <option value="misinformation">Misinformation</option>
        <option value="violent_content">Violent content</option>
        <option value="other">Other</option>
      </select>
      <textarea id="report-detail" placeholder="Additional details (optional)" style="width:100%;padding:10px;background:var(--bg2);border:1px solid var(--border);color:var(--text);border-radius:8px;resize:vertical;min-height:80px"></textarea>
      <div style="display:flex;gap:8px;margin-top:12px;justify-content:flex-end">
        <button class="btn-ghost" id="cancel-report">Cancel</button>
        <button class="btn-danger" id="submit-report">Submit report</button>
      </div>
    </div>
  </div>
</div>

<script src="/public/js/app.js"></script>
</body>
</html>
