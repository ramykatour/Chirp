<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title ?? 'Join Chirp') ?></title>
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

    <h1 class="auth-title">Create your account</h1>
    <p class="auth-sub">Join the conversation today.</p>

    <?php if (!empty($_SESSION['flash_error']) && ($_SESSION['flash_page'] ?? '') === 'register'): ?>
    <div class="flash flash-error"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
    <?php unset($_SESSION['flash_error'], $_SESSION['flash_page']); endif; ?>

    <form method="POST" action="/register">
      <input type="hidden" name="_token" value="<?= csrf_token() ?>">
      <div class="form-group">
        <label class="form-label" for="display_name">Display name</label>
        <input class="form-input" type="text" id="display_name" name="display_name" required
               placeholder="Your Name" maxlength="100" autocomplete="name">
      </div>
      <div class="form-group">
        <label class="form-label" for="username">Username</label>
        <input class="form-input" type="text" id="username" name="username" required
               placeholder="yourhandle" maxlength="50" pattern="[a-zA-Z0-9_]{3,50}"
               title="3–50 characters: letters, numbers, underscores only">
      </div>
      <div class="form-group">
        <label class="form-label" for="email">Email address</label>
        <input class="form-input" type="email" id="email" name="email" required
               placeholder="you@example.com" autocomplete="email">
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input class="form-input" type="password" id="password" name="password" required
               placeholder="At least 8 characters" minlength="8" autocomplete="new-password">
      </div>
      <button type="submit" class="auth-submit">Create account</button>
    </form>

    <p class="auth-link">Already have an account? <a href="/login">Sign in</a></p>
  </div>
</div>
</body>
</html>
