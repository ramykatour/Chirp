<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><title>Server Error — Chirp</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700&family=DM+Sans:opsz,wght@9..40,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/public/css/app.css">
</head>
<body>
<div style="min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:40px">
  <div style="font-family:var(--font-head);font-size:96px;font-weight:700;color:var(--red);opacity:.3;line-height:1">500</div>
  <h1 style="font-family:var(--font-head);font-size:28px;margin-top:16px">Something went wrong</h1>
  <p style="color:var(--text-muted);margin-top:8px;margin-bottom:24px">We're working on it. Please try again in a moment.</p>
  <?php if (!empty($debug) && !empty($error)): ?>
  <pre style="background:var(--bg2);border:1px solid var(--border);border-radius:8px;padding:16px;text-align:left;font-size:12px;max-width:700px;overflow:auto;color:var(--red)"><?= htmlspecialchars($error->getMessage() . "\n" . $error->getTraceAsString()) ?></pre>
  <?php endif; ?>
  <a href="/" class="btn-primary" style="display:inline-block;padding:12px 24px;border-radius:50px;background:var(--accent);color:white;font-family:var(--font-head);font-weight:600;margin-top:16px">Go home</a>
</div>
</body>
</html>
