<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title ?? 'Sign in — Chirp') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/public/css/app.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-brand">
      <svg viewBox="0 0 32 32" fill="none"><path d="M6 8L14 16L6 24M14 16L22 8M14 16L22 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
      Chirp
    </div>

    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-sub">Sign in to your account to continue.</p>

    <?php if (!empty($_SESSION['flash_error']) && ($_SESSION['flash_page'] ?? '') === 'login'): ?>
    <div class="flash flash-error"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
    <?php unset($_SESSION['flash_error'], $_SESSION['flash_page']); endif; ?>

    <form method="POST" action="/login">
      <input type="hidden" name="_token" value="<?= csrf_token() ?>">
      <div class="form-group">
        <label class="form-label" for="email">Email address</label>
        <input class="form-input" type="email" id="email" name="email" required autofocus autocomplete="email" placeholder="you@example.com">
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input class="form-input" type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
      </div>
      <button type="submit" class="auth-submit">Sign in</button>
    </form>

    <p class="auth-link">Don't have an account? <a href="/register">Join Chirp</a></p>

    <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border);font-size:13px;color:var(--text-muted);text-align:center">
      Demo accounts — password: <code style="background:var(--bg3);padding:2px 6px;border-radius:4px;color:var(--accent2)">password123</code><br>
      <span style="color:var(--accent2)">alice / bob / carol / dave</span> &nbsp;·&nbsp; Admin: <span style="color:var(--accent2)">admin</span>
    </div>
  </div>
</div>
</body>
</html>
