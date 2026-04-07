<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title ?? 'Chirp') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/public/css/app.css">
<script src="/public/js/theme.js"></script>
<meta name="csrf-token" content="<?= csrf_token() ?>">
</head>
<body>

<div class="layout">
  <!-- Sidebar nav -->
  <nav class="sidebar" id="sidebar">
    <a href="/" class="brand">
      <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M6 8L14 16L6 24M14 16L22 8M14 16L22 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <span>Chirp</span>
    </a>

    <ul class="nav-links">
      <li><a href="/" class="nav-item <?= ($_SERVER['REQUEST_URI']==='/')?'active':'' ?>">
        <svg viewBox="0 0 24 24"><path d="M3 12L12 3L21 12V21H15V15H9V21H3V12Z" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linejoin="round"/></svg>
        <span>Home</span>
      </a></li>
      <li><a href="/explore" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/explore')?'active':'' ?>">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="m21 21-4.35-4.35" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span>Explore</span>
      </a></li>
      <li><a href="/notifications" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/notifications')?'active':'' ?>" id="nav-notifs">
        <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linejoin="round"/></svg>
        <span>Notifications</span>
        <span class="badge" id="notif-badge" style="display:none"></span>
      </a></li>
      <li><a href="/messages" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/messages')?'active':'' ?>">
        <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linejoin="round"/></svg>
        <span>Messages</span>
        <span class="badge" id="dm-badge" style="display:none"></span>
      </a></li>
      <li><a href="/bookmarks" class="nav-item <?= str_starts_with($_SERVER['REQUEST_URI'],'/bookmarks')?'active':'' ?>">
        <svg viewBox="0 0 24 24"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linejoin="round"/></svg>
        <span>Bookmarks</span>
      </a></li>
      <?php if (!empty($viewer['is_admin'])): ?>
      <li><a href="/admin" class="nav-item">
        <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linejoin="round"/></svg>
        <span>Admin</span>
      </a></li>
      <?php endif; ?>
      <li><a href="/<?= htmlspecialchars($viewer['username'] ?? '') ?>" class="nav-item">
        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="1.8" fill="none"/><circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="1.8" fill="none"/></svg>
        <span>Profile</span>
      </a></li>
      <li>
        <button class="nav-item" data-toggle-theme style="width:100%;background:none;border:none;text-align:left;cursor:pointer;color:var(--text)">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="5" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
          <span>Theme</span>
        </button>
      </li>
    </ul>

    <button class="compose-btn" id="open-compose">
      <svg viewBox="0 0 24 24" width="18" height="18"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round"/></svg>
      <span>Chirp</span>
    </button>

    <!-- User card -->
    <div class="user-card" id="user-menu-trigger">
      <img src="<?= avatar_url($viewer['avatar_url'] ?? null) ?>" alt="avatar" class="avatar-sm">
      <div class="user-card-info">
        <span class="user-card-name"><?= htmlspecialchars($viewer['display_name'] ?? '') ?>
          <?php if (!empty($viewer['is_verified'])): ?><span class="verified-badge">✓</span><?php endif; ?>
        </span>
        <span class="user-card-handle">@<?= htmlspecialchars($viewer['username'] ?? '') ?></span>
      </div>
      <svg viewBox="0 0 24 24" width="16" height="16" class="ml-auto op-50"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
    </div>
    <div class="user-menu" id="user-menu" style="display:none">
      <a href="/<?= htmlspecialchars($viewer['username'] ?? '') ?>">View profile</a>
      <a href="/settings/profile">Edit profile</a>
      <a href="/settings/account">Account settings</a>
      <a href="/api/docs" style="color:var(--text-muted);font-size:13px">API docs</a>
      <form method="POST" action="/logout"><input type="hidden" name="_token" value="<?= csrf_token() ?>"><button type="submit">Sign out @<?= htmlspecialchars($viewer['username'] ?? '') ?></button></form>
    </div>
  </nav>

  <!-- Main content slot -->
  <main class="main-content">
    <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="flash flash-success"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
    <?php unset($_SESSION['flash_success']); endif; ?>
