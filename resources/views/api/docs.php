<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title ?? 'API Reference — Chirp') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/public/css/app.css">
<style>
  :root { --mono: 'JetBrains Mono', monospace; }
  .docs-layout { display: grid; grid-template-columns: 260px 1fr; min-height: 100vh; max-width: 1200px; margin: 0 auto; }
  .docs-nav { position: sticky; top: 0; height: 100vh; overflow-y: auto; padding: 24px 16px; border-right: 1px solid var(--border); }
  .docs-nav-brand { font-family: var(--font-head); font-size: 20px; font-weight: 700; color: var(--accent2); padding: 8px 12px 20px; display: flex; align-items: center; gap: 8px; }
  .docs-nav-section { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .08em; color: var(--text-dim); padding: 12px 12px 4px; }
  .docs-nav-link { display: flex; align-items: center; gap: 8px; padding: 7px 12px; border-radius: var(--r-sm); font-size: 13px; color: var(--text-muted); transition: all var(--transition); }
  .docs-nav-link:hover { background: var(--bg3); color: var(--text); }
  .docs-nav-link.active { background: var(--accent-bg); color: var(--accent2); }
  .method-badge { font-family: var(--mono); font-size: 10px; font-weight: 600; padding: 2px 5px; border-radius: 3px; flex-shrink: 0; }
  .GET    { background: rgba(74,222,128,.15); color: #4ade80; }
  .POST   { background: rgba(124,108,248,.15); color: #9f8ffc; }
  .PUT    { background: rgba(245,158,11,.15);  color: #f59e0b; }
  .DELETE { background: rgba(240,80,96,.15);   color: #f05060; }
  .docs-content { padding: 40px 48px; max-width: 860px; }
  .endpoint-card { background: var(--bg2); border: 1px solid var(--border); border-radius: var(--r); margin-bottom: 16px; overflow: hidden; }
  .endpoint-header { display: flex; align-items: center; gap: 12px; padding: 14px 16px; cursor: pointer; transition: background var(--transition); user-select: none; }
  .endpoint-header:hover { background: var(--bg3); }
  .endpoint-path { font-family: var(--mono); font-size: 14px; color: var(--text); }
  .endpoint-desc { font-size: 13px; color: var(--text-muted); margin-left: auto; }
  .endpoint-body { border-top: 1px solid var(--border); padding: 16px; display: none; }
  .endpoint-body.open { display: block; }
  .param-table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 8px; }
  .param-table th { text-align: left; padding: 6px 10px; background: var(--bg3); color: var(--text-muted); font-weight: 500; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; }
  .param-table td { padding: 8px 10px; border-bottom: 1px solid var(--border); vertical-align: top; }
  .param-name { font-family: var(--mono); color: var(--accent2); font-size: 13px; }
  .param-required { background: var(--red-bg); color: var(--red); font-size: 10px; padding: 1px 5px; border-radius: 3px; }
  .param-optional { background: var(--bg4); color: var(--text-muted); font-size: 10px; padding: 1px 5px; border-radius: 3px; }
  pre.code-block { background: var(--bg); border: 1px solid var(--border); border-radius: var(--r-sm); padding: 14px 16px; font-family: var(--mono); font-size: 12px; overflow-x: auto; margin-top: 10px; line-height: 1.6; }
  .code-key   { color: #9f8ffc; }
  .code-str   { color: #4ade80; }
  .code-num   { color: #f59e0b; }
  .code-bool  { color: #f05060; }
  .section-title { font-family: var(--font-head); font-size: 26px; font-weight: 700; margin: 0 0 6px; }
  .section-sub { color: var(--text-muted); margin-bottom: 24px; font-size: 15px; }
  .divider { border: none; border-top: 1px solid var(--border); margin: 32px 0; }
  .auth-box { background: var(--accent-bg); border: 1px solid var(--accent-bg2); border-radius: var(--r); padding: 16px 20px; margin-bottom: 24px; font-size: 14px; }
  .auth-box code { font-family: var(--mono); background: var(--bg2); padding: 2px 6px; border-radius: 4px; color: var(--accent2); }
  @media(max-width:700px) { .docs-layout { grid-template-columns: 1fr; } .docs-nav { display: none; } .docs-content { padding: 24px 20px; } }
</style>
</head>
<body>
<div class="docs-layout">

<!-- Left nav -->
<nav class="docs-nav">
  <div class="docs-nav-brand">
    <svg viewBox="0 0 32 32" fill="none" width="24"><path d="M6 8L14 16L6 24M14 16L22 8M14 16L22 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    API Reference
  </div>
  <div class="docs-nav-section">Getting started</div>
  <a href="#overview"       class="docs-nav-link active">Overview</a>
  <a href="#authentication" class="docs-nav-link">Authentication</a>
  <a href="#errors"         class="docs-nav-link">Errors & Rate Limits</a>

  <div class="docs-nav-section">Endpoints</div>
  <a href="#auth"      class="docs-nav-link"><span class="method-badge POST">POST</span> Auth</a>
  <a href="#feed"      class="docs-nav-link"><span class="method-badge GET">GET</span> Feed</a>
  <a href="#posts"     class="docs-nav-link"><span class="method-badge POST">POST</span> Posts</a>
  <a href="#users"     class="docs-nav-link"><span class="method-badge GET">GET</span> Users</a>
  <a href="#notifs"    class="docs-nav-link"><span class="method-badge GET">GET</span> Notifications</a>
  <a href="#messages"  class="docs-nav-link"><span class="method-badge POST">POST</span> Messages</a>
  <a href="#reports"   class="docs-nav-link"><span class="method-badge POST">POST</span> Reports</a>
  <a href="#admin"     class="docs-nav-link"><span class="method-badge POST">POST</span> Admin</a>

  <div class="docs-nav-section">Resources</div>
  <a href="/" class="docs-nav-link">← Back to Chirp</a>
</nav>

<!-- Main content -->
<main class="docs-content">

  <section id="overview">
    <div class="section-title">Chirp API</div>
    <p class="section-sub">REST API — Base URL: <code style="font-family:var(--mono);color:var(--accent2)">/api/v1</code></p>
    <p style="line-height:1.8;margin-bottom:16px">All endpoints return JSON. Authenticated endpoints require either a session cookie (web) or a <code style="font-family:var(--mono)">Bearer</code> token in the <code style="font-family:var(--mono)">Authorization</code> header.</p>
    <div class="auth-box">
      <strong>Base URL:</strong> <code>http://yourdomain.com/api/v1</code><br><br>
      <strong>API version:</strong> v1 &nbsp;·&nbsp; <strong>Format:</strong> JSON &nbsp;·&nbsp; <strong>Auth:</strong> JWT Bearer or Session
    </div>
  </section>

  <hr class="divider">

  <section id="authentication">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:12px">Authentication</h2>
    <p style="margin-bottom:16px;color:var(--text-muted)">Two methods are supported:</p>

    <h3 style="font-size:15px;margin-bottom:8px">1. Bearer Token (for API clients)</h3>
    <pre class="code-block">Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...</pre>
    <p style="font-size:13px;color:var(--text-muted);margin:8px 0 20px">Obtain a token via <code style="font-family:var(--mono)">POST /api/v1/auth/login</code>. Tokens expire after 7 days.</p>

    <h3 style="font-size:15px;margin-bottom:8px">2. Session Cookie (for browser)</h3>
    <p style="font-size:13px;color:var(--text-muted)">After logging in via the web interface, session cookies are set automatically. CSRF tokens are required for state-changing requests via the web: include <code style="font-family:var(--mono)">X-CSRF-Token: {token}</code> header.</p>
  </section>

  <hr class="divider">

  <section id="errors">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:12px">Errors & Rate Limits</h2>
    <table class="param-table" style="margin-bottom:20px">
      <thead><tr><th>Status</th><th>Meaning</th></tr></thead>
      <tbody>
        <tr><td><span class="param-name">200</span></td><td>Success</td></tr>
        <tr><td><span class="param-name">201</span></td><td>Created</td></tr>
        <tr><td><span class="param-name">400</span></td><td>Bad request — missing or invalid parameters</td></tr>
        <tr><td><span class="param-name">401</span></td><td>Unauthorized — missing or invalid token</td></tr>
        <tr><td><span class="param-name">403</span></td><td>Forbidden — insufficient permissions</td></tr>
        <tr><td><span class="param-name">404</span></td><td>Resource not found</td></tr>
        <tr><td><span class="param-name">409</span></td><td>Conflict — resource already exists</td></tr>
        <tr><td><span class="param-name">422</span></td><td>Validation error</td></tr>
        <tr><td><span class="param-name">429</span></td><td>Rate limit exceeded</td></tr>
        <tr><td><span class="param-name">500</span></td><td>Internal server error</td></tr>
      </tbody>
    </table>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:8px"><strong>Rate limits</strong> (per user per window):</p>
    <table class="param-table">
      <thead><tr><th>Action</th><th>Limit</th><th>Window</th></tr></thead>
      <tbody>
        <tr><td>Create post</td><td>30</td><td>1 hour</td></tr>
        <tr><td>Like</td><td>200</td><td>1 hour</td></tr>
        <tr><td>Follow</td><td>50</td><td>1 hour</td></tr>
        <tr><td>Send DM</td><td>100</td><td>24 hours</td></tr>
        <tr><td>All other API calls</td><td>1,000</td><td>15 minutes</td></tr>
      </tbody>
    </table>
  </section>

  <hr class="divider">

  <!-- ── Auth ── -->
  <section id="auth">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:16px">Auth</h2>
    <?php
    $endpoints = [
      ['POST', '/auth/login', 'Sign in', [
        ['email', 'string', true, 'User email address'],
        ['password', 'string', true, 'Account password'],
      ], '{"token":"eyJ...","user":{"id":1,"username":"alice"}}'],
      ['POST', '/auth/register', 'Create account', [
        ['username', 'string', true, '3–50 chars: letters, numbers, underscores'],
        ['email', 'string', true, 'Valid email address'],
        ['password', 'string', true, 'Minimum 8 characters'],
        ['display_name', 'string', false, 'Your display name'],
      ], '{"token":"eyJ...","user":{"id":2,"username":"bob"}}'],
    ];
    foreach ($endpoints as [$method, $path, $desc, $params, $example]):
    ?>
    <div class="endpoint-card">
      <div class="endpoint-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <span class="method-badge <?= $method ?>"><?= $method ?></span>
        <span class="endpoint-path">/api/v1<?= $path ?></span>
        <span class="endpoint-desc"><?= $desc ?></span>
      </div>
      <div class="endpoint-body">
        <table class="param-table">
          <thead><tr><th>Parameter</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
          <tbody>
            <?php foreach ($params as [$name, $type, $req, $pdesc]): ?>
            <tr>
              <td><span class="param-name"><?= $name ?></span></td>
              <td style="color:var(--text-muted)"><?= $type ?></td>
              <td><?= $req ? '<span class="param-required">required</span>' : '<span class="param-optional">optional</span>' ?></td>
              <td style="color:var(--text-muted)"><?= $pdesc ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p style="font-size:12px;color:var(--text-muted);margin:12px 0 4px">Response example:</p>
        <pre class="code-block"><?= $example ?></pre>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <hr class="divider">

  <!-- ── Feed ── -->
  <section id="feed">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:16px">Feed</h2>
    <?php
    $feedEndpoints = [
      ['GET', '/feed', 'Ranked home feed', [
        ['page', 'integer', false, 'Page number (default: 1, 20 posts per page)'],
      ], '{"posts":[{"id":1,"content":"Hello world","username":"alice","likes_count":5,...}],"page":1}'],
      ['GET', '/feed/explore', 'Trending posts (no auth required)', [], '{"posts":[...]}'],
      ['GET', '/feed/trending', 'Trending hashtags', [], '{"hashtags":[{"tag":"php","posts_count":142,"trend_score":8.4}]}'],
      ['GET', '/feed/bookmarks', 'Current user bookmarks', [
        ['page', 'integer', false, 'Page number'],
      ], '{"posts":[...],"page":1}'],
      ['GET', '/hashtags/:tag', 'Posts for a hashtag', [
        ['page', 'integer', false, 'Page number'],
      ], '{"posts":[...],"hashtag":"php","page":1}'],
    ];
    foreach ($feedEndpoints as [$method, $path, $desc, $params, $example]):
    ?>
    <div class="endpoint-card">
      <div class="endpoint-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <span class="method-badge <?= $method ?>"><?= $method ?></span>
        <span class="endpoint-path">/api/v1<?= $path ?></span>
        <span class="endpoint-desc"><?= $desc ?></span>
      </div>
      <div class="endpoint-body">
        <?php if ($params): ?>
        <table class="param-table">
          <thead><tr><th>Parameter</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
          <tbody>
            <?php foreach ($params as [$name, $type, $req, $pdesc]): ?>
            <tr><td><span class="param-name"><?= $name ?></span></td><td style="color:var(--text-muted)"><?= $type ?></td>
                <td><?= $req ? '<span class="param-required">required</span>' : '<span class="param-optional">optional</span>' ?></td>
                <td style="color:var(--text-muted)"><?= $pdesc ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
        <p style="font-size:12px;color:var(--text-muted);margin:12px 0 4px">Response:</p>
        <pre class="code-block"><?= $example ?></pre>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <hr class="divider">

  <!-- ── Posts ── -->
  <section id="posts">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:16px">Posts</h2>
    <div class="auth-box" style="margin-bottom:16px;font-size:13px">🔒 All post endpoints require authentication.</div>
    <?php
    $postEndpoints = [
      ['POST', '/posts', 'Create a post', [
        ['content', 'string', false, 'Post text (max 280 chars). Required if no media.'],
        ['media', 'file', false, 'Image file (multipart/form-data). JPEG, PNG, GIF, WEBP. Max 5MB.'],
        ['reply_to_id', 'integer', false, 'Post ID this is a reply to'],
        ['repost_of_id', 'integer', false, 'Post ID to repost'],
      ], '{"post":{"id":42,"content":"Hello #world","username":"alice",...}}'],
      ['DELETE', '/posts/:id', 'Delete a post', [], '{"message":"Post deleted"}'],
      ['POST', '/posts/:id/like', 'Like a post', [], '{"liked":true,"likes_count":6}'],
      ['DELETE', '/posts/:id/like', 'Remove like', [], '{"liked":false,"likes_count":5}'],
      ['POST', '/posts/:id/bookmark', 'Bookmark a post', [], '{"bookmarked":true}'],
      ['DELETE', '/posts/:id/bookmark', 'Remove bookmark', [], '{"bookmarked":false}'],
      ['POST', '/posts/:id/repost', 'Repost', [], '{"reposted":true,"post_id":99}'],
      ['DELETE', '/posts/:id/repost', 'Remove repost', [], '{"reposted":false}'],
      ['GET', '/posts/:id/replies', 'Get replies', [
        ['page', 'integer', false, 'Page number'],
      ], '{"replies":[...],"page":1}'],
    ];
    foreach ($postEndpoints as [$method, $path, $desc, $params, $example]):
    ?>
    <div class="endpoint-card">
      <div class="endpoint-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <span class="method-badge <?= $method ?>"><?= $method ?></span>
        <span class="endpoint-path">/api/v1<?= $path ?></span>
        <span class="endpoint-desc"><?= $desc ?></span>
      </div>
      <div class="endpoint-body">
        <?php if ($params): ?>
        <table class="param-table">
          <thead><tr><th>Parameter</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
          <tbody><?php foreach ($params as [$name,$type,$req,$pdesc]): ?>
            <tr><td><span class="param-name"><?=$name?></span></td><td style="color:var(--text-muted)"><?=$type?></td>
                <td><?=$req?'<span class="param-required">required</span>':'<span class="param-optional">optional</span>'?></td>
                <td style="color:var(--text-muted)"><?=$pdesc?></td></tr>
          <?php endforeach; ?></tbody>
        </table>
        <?php endif; ?>
        <pre class="code-block"><?= $example ?></pre>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <hr class="divider">

  <!-- ── Users ── -->
  <section id="users">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:16px">Users</h2>
    <?php
    $userEndpoints = [
      ['GET',  '/users/me',              'Get current user profile', [], '{"user":{"id":1,"username":"alice","bio":"...","followers_count":120}}'],
      ['PUT',  '/users/me',              'Update profile', [
        ['display_name','string',false,'Display name (max 100 chars)'],
        ['bio','string',false,'Bio text (max 160 chars)'],
        ['website','string',false,'Personal website URL'],
        ['location','string',false,'Location string (max 100 chars)'],
      ], '{"user":{...updated user...}}'],
      ['GET',  '/users/:username',       'Get user by username', [], '{"user":{"id":2,"username":"bob","is_following":true,...}}'],
      ['GET',  '/users/search',          'Search users', [
        ['q','string',true,'Search query'],
        ['type','string',false,'"users" or "posts" (default: users)'],
      ], '{"results":[{"id":3,"username":"carol",...}]}'],
      ['GET',  '/users/suggested',       'Suggested users to follow', [], '{"users":[...]}'],
      ['POST', '/users/:id/follow',      'Follow a user', [], '{"following":true}'],
      ['DELETE','/users/:id/follow',     'Unfollow', [], '{"following":false}'],
      ['GET',  '/users/:id/followers',   'User followers', [['page','integer',false,'Page']], '{"users":[...],"page":1}'],
      ['GET',  '/users/:id/following',   'Users they follow', [['page','integer',false,'Page']], '{"users":[...],"page":1}'],
      ['GET',  '/users/:id/posts',       'User posts', [['page','integer',false,'Page']], '{"posts":[...],"page":1}'],
      ['GET',  '/users/:id/likes',       'Posts liked by user', [['page','integer',false,'Page']], '{"posts":[...],"page":1}'],
    ];
    foreach ($userEndpoints as [$method,$path,$desc,$params,$example]):
    ?>
    <div class="endpoint-card">
      <div class="endpoint-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <span class="method-badge <?= $method ?>"><?= $method ?></span>
        <span class="endpoint-path">/api/v1<?= $path ?></span>
        <span class="endpoint-desc"><?= $desc ?></span>
      </div>
      <div class="endpoint-body">
        <?php if ($params): ?>
        <table class="param-table"><thead><tr><th>Parameter</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
          <tbody><?php foreach ($params as [$n,$t,$r,$d]): ?><tr>
            <td><span class="param-name"><?=$n?></span></td><td style="color:var(--text-muted)"><?=$t?></td>
            <td><?=$r?'<span class="param-required">required</span>':'<span class="param-optional">optional</span>'?></td>
            <td style="color:var(--text-muted)"><?=$d?></td></tr><?php endforeach; ?></tbody>
        </table><?php endif; ?>
        <pre class="code-block"><?= $example ?></pre>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <hr class="divider">

  <!-- ── Notifications ── -->
  <section id="notifs">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:16px">Notifications</h2>
    <?php
    $notifEndpoints = [
      ['GET',  '/notifications',          'List notifications',       [['page','integer',false,'Page number']], '{"notifications":[{"id":1,"type":"like","actor_name":"Bob","is_read":false,...}]}'],
      ['GET',  '/notifications/count',    'Unread count',             [], '{"count":3}'],
      ['POST', '/notifications/read-all', 'Mark all as read',         [], '{"message":"Marked all as read"}'],
      ['PUT',  '/notifications/:id/read', 'Mark one notification read',[], '{"message":"Marked as read"}'],
    ];
    foreach ($notifEndpoints as [$method,$path,$desc,$params,$example]):
    ?>
    <div class="endpoint-card">
      <div class="endpoint-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <span class="method-badge <?= $method ?>"><?= $method ?></span>
        <span class="endpoint-path">/api/v1<?= $path ?></span>
        <span class="endpoint-desc"><?= $desc ?></span>
      </div>
      <div class="endpoint-body"><pre class="code-block"><?= $example ?></pre></div>
    </div>
    <?php endforeach; ?>
  </section>

  <hr class="divider">

  <!-- ── Messages ── -->
  <section id="messages">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:16px">Messages</h2>
    <?php
    $msgEndpoints = [
      ['GET',  '/conversations',         'List all conversations', [], '{"conversations":[{"username":"bob","last_message":"Hey!","unread_count":2,...}]}'],
      ['GET',  '/messages/:user_id',     'Get conversation messages', [['page','integer',false,'Page number']], '{"messages":[{"id":1,"content":"Hi","sender_id":2,"is_read":true,...}]}'],
      ['POST', '/messages',              'Send a message', [
        ['receiver_id','integer',true,'Recipient user ID'],
        ['content','string',true,'Message text (max 1000 chars)'],
      ], '{"id":55,"content":"Hello!","time_ago":"just now"}'],
      ['GET',  '/messages/unread-count', 'Unread DM count', [], '{"count":1}'],
    ];
    foreach ($msgEndpoints as [$method,$path,$desc,$params,$example]):
    ?>
    <div class="endpoint-card">
      <div class="endpoint-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <span class="method-badge <?= $method ?>"><?= $method ?></span>
        <span class="endpoint-path">/api/v1<?= $path ?></span>
        <span class="endpoint-desc"><?= $desc ?></span>
      </div>
      <div class="endpoint-body">
        <?php if ($params): ?><table class="param-table"><thead><tr><th>Parameter</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
          <tbody><?php foreach ($params as [$n,$t,$r,$d]): ?><tr>
            <td><span class="param-name"><?=$n?></span></td><td style="color:var(--text-muted)"><?=$t?></td>
            <td><?=$r?'<span class="param-required">required</span>':'<span class="param-optional">optional</span>'?></td>
            <td style="color:var(--text-muted)"><?=$d?></td></tr><?php endforeach; ?></tbody>
        </table><?php endif; ?>
        <pre class="code-block"><?= $example ?></pre>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <hr class="divider">

  <!-- ── Reports ── -->
  <section id="reports">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:16px">Reports</h2>
    <div class="endpoint-card">
      <div class="endpoint-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <span class="method-badge POST">POST</span>
        <span class="endpoint-path">/api/v1/reports</span>
        <span class="endpoint-desc">Submit a content report</span>
      </div>
      <div class="endpoint-body">
        <table class="param-table"><thead><tr><th>Parameter</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
          <tbody>
            <tr><td><span class="param-name">target_id</span></td><td style="color:var(--text-muted)">integer</td><td><span class="param-required">required</span></td><td style="color:var(--text-muted)">ID of the post, user, or message</td></tr>
            <tr><td><span class="param-name">target_type</span></td><td style="color:var(--text-muted)">string</td><td><span class="param-required">required</span></td><td style="color:var(--text-muted)">"post", "user", or "message"</td></tr>
            <tr><td><span class="param-name">reason</span></td><td style="color:var(--text-muted)">string</td><td><span class="param-required">required</span></td><td style="color:var(--text-muted)">spam | harassment | hate_speech | misinformation | violent_content | other</td></tr>
            <tr><td><span class="param-name">detail</span></td><td style="color:var(--text-muted)">string</td><td><span class="param-optional">optional</span></td><td style="color:var(--text-muted)">Additional context</td></tr>
          </tbody>
        </table>
        <pre class="code-block">{"message":"Report submitted. Thank you."}</pre>
      </div>
    </div>
  </section>

  <hr class="divider">

  <!-- ── Admin ── -->
  <section id="admin">
    <h2 style="font-family:var(--font-head);font-size:20px;margin-bottom:16px">Admin</h2>
    <div class="auth-box" style="margin-bottom:16px;font-size:13px">🔐 Admin endpoints require <code>is_admin = true</code> on the authenticated user.</div>
    <?php
    $adminEndpoints = [
      ['POST',   '/admin/users/:id/suspend',   'Suspend a user',         [['reason','string',false,'Suspension reason']], '{"message":"User suspended"}'],
      ['POST',   '/admin/users/:id/reinstate', 'Reinstate a user',       [], '{"message":"User reinstated"}'],
      ['POST',   '/admin/users/:id/verify',    'Grant verified badge',   [], '{"message":"User verified"}'],
      ['DELETE', '/admin/posts/:id',           'Remove a post',          [], '{"message":"Post removed"}'],
      ['PUT',    '/admin/reports/:id',         'Update report status', [
        ['action','string',true,'"reviewed", "actioned", or "dismissed"'],
      ], '{"message":"Report updated"}'],
      ['GET',    '/admin/stats',               'Daily post stats',       [], '{"daily_posts":[{"day":"2025-01-15","count":342},...]}'],
    ];
    foreach ($adminEndpoints as [$method,$path,$desc,$params,$example]):
    ?>
    <div class="endpoint-card">
      <div class="endpoint-header" onclick="this.nextElementSibling.classList.toggle('open')">
        <span class="method-badge <?= $method ?>"><?= $method ?></span>
        <span class="endpoint-path">/api/v1<?= $path ?></span>
        <span class="endpoint-desc"><?= $desc ?></span>
      </div>
      <div class="endpoint-body">
        <?php if ($params): ?><table class="param-table"><thead><tr><th>Parameter</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
          <tbody><?php foreach ($params as [$n,$t,$r,$d]): ?><tr>
            <td><span class="param-name"><?=$n?></span></td><td style="color:var(--text-muted)"><?=$t?></td>
            <td><?=$r?'<span class="param-required">required</span>':'<span class="param-optional">optional</span>'?></td>
            <td style="color:var(--text-muted)"><?=$d?></td></tr><?php endforeach; ?></tbody>
        </table><?php endif; ?>
        <pre class="code-block"><?= $example ?></pre>
      </div>
    </div>
    <?php endforeach; ?>
  </section>

  <div style="height:60px"></div>
</main>
</div>

<script>
// Smooth scroll for nav links
document.querySelectorAll('.docs-nav-link[href^="#"]').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    const id = link.getAttribute('href').slice(1);
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    document.querySelectorAll('.docs-nav-link').forEach(l => l.classList.remove('active'));
    link.classList.add('active');
  });
});

// Highlight nav on scroll
const sections = document.querySelectorAll('section[id]');
const observer = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      const id = entry.target.id;
      document.querySelectorAll('.docs-nav-link').forEach(l => {
        l.classList.toggle('active', l.getAttribute('href') === '#' + id);
      });
    }
  });
}, { rootMargin: '-20% 0px -70% 0px' });
sections.forEach(s => observer.observe(s));
</script>
</body>
</html>
