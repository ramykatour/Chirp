<?php

use App\Helpers\Router;

$router = new Router();

// ── Auth ───────────────────────────────────────────────────────────────────
$router->get('/login',    'AuthController@showLogin');
$router->get('/register', 'AuthController@showRegister');
$router->post('/login',   'AuthController@login');
$router->post('/register','AuthController@register');
$router->post('/logout',  'AuthController@logout');
$router->get('/api/docs', 'AuthController@apiDocs');

// ── Web pages (require session auth) ──────────────────────────────────────
$router->get('/',                      'FeedController@home',         ['Auth']);
$router->get('/explore',               'FeedController@explore',      ['Auth']);
$router->get('/bookmarks',             'FeedController@bookmarks',    ['Auth']);
$router->get('/notifications',         'NotificationController@index',['Auth']);
$router->get('/messages',              'MessageController@index',     ['Auth']);
$router->get('/messages/:username',    'MessageController@conversation',['Auth']);
$router->get('/settings/profile',      'UserController@editProfile',     ['Auth']);
$router->post('/settings/profile',     'UserController@updateProfile',   ['Auth']);
$router->get('/settings/account',      'SettingsController@showAccount', ['Auth']);
$router->post('/settings/password',    'SettingsController@changePassword', ['Auth']);
$router->post('/api/v1/settings/password', 'SettingsController@apiChangePassword', ['Auth']);
$router->post('/api/v1/settings/delete',   'SettingsController@deleteAccount',     ['Auth']);
$router->get('/post/:id',              'PostController@show',         ['Auth']);
$router->get('/:username',             'UserController@profile',      ['Auth']);

// ── Admin web ──────────────────────────────────────────────────────────────
$router->get('/admin',              'AdminController@dashboard',['Auth']);
$router->get('/admin/users',        'AdminController@users',   ['Auth']);
$router->get('/admin/reports',      'AdminController@reports', ['Auth']);

// ── API v1 : Auth ──────────────────────────────────────────────────────────
$router->post('/api/v1/auth/login',    'AuthController@apiLogin',   ['RateLimit']);
$router->post('/api/v1/auth/register', 'AuthController@apiRegister',['RateLimit']);

// ── API v1 : Feed ──────────────────────────────────────────────────────────
$router->get('/api/v1/feed',              'FeedController@apiFeed',     ['Auth']);
$router->get('/api/v1/feed/explore',      'FeedController@apiExplore',  ['Auth']);
$router->get('/api/v1/feed/bookmarks',    'FeedController@apiBookmarks', ['Auth']);
$router->get('/api/v1/feed/trending',     'FeedController@apiTrending',  ['Auth']);
$router->get('/api/v1/hashtags/:tag',     'FeedController@hashtagFeed',  ['Auth']);
$router->get('/api/v1/hashtags/:tag/related', 'FeedController@hashtagRelated', ['Auth']);

// ── API v1 : Posts ─────────────────────────────────────────────────────────
$router->post('/api/v1/posts',              'PostController@store',     ['Auth','RateLimit']);
$router->delete('/api/v1/posts/:id',        'PostController@destroy',   ['Auth']);
$router->post('/api/v1/posts/:id/like',     'PostController@like',      ['Auth','RateLimit']);
$router->delete('/api/v1/posts/:id/like',   'PostController@unlike',    ['Auth']);
$router->post('/api/v1/posts/:id/bookmark', 'PostController@bookmark',  ['Auth']);
$router->delete('/api/v1/posts/:id/bookmark','PostController@unbookmark',['Auth']);
$router->post('/api/v1/posts/:id/repost',   'PostController@repost',    ['Auth','RateLimit']);
$router->delete('/api/v1/posts/:id/repost', 'PostController@unrepost',  ['Auth']);
$router->get('/api/v1/posts/:id/replies',   'PostController@replies',   ['Auth']);

// ── API v1 : Users ─────────────────────────────────────────────────────────
$router->get('/api/v1/users/me',               'UserController@apiMe',      ['Auth']);
$router->put('/api/v1/users/me',               'UserController@apiUpdateMe',['Auth']);
$router->get('/api/v1/users/search',           'UserController@search',     ['Auth']);
$router->get('/api/v1/users/suggested',        'UserController@suggested',  ['Auth']);
$router->get('/api/v1/users/:username',        'UserController@apiProfile', ['Auth']);
$router->post('/api/v1/users/:id/follow',      'UserController@follow',     ['Auth','RateLimit']);
$router->delete('/api/v1/users/:id/follow',    'UserController@unfollow',   ['Auth']);
$router->get('/api/v1/users/:id/followers',    'UserController@followers',  ['Auth']);
$router->get('/api/v1/users/:id/following',    'UserController@following',  ['Auth']);
$router->get('/api/v1/users/:id/posts',        'UserController@userPosts',  ['Auth']);
$router->get('/api/v1/users/:id/likes',        'UserController@userLikes',  ['Auth']);

// ── API v1 : Notifications ─────────────────────────────────────────────────
$router->get('/api/v1/notifications',           'NotificationController@apiIndex',       ['Auth']);
$router->get('/api/v1/notifications/count',     'NotificationController@apiCount',       ['Auth']);
$router->post('/api/v1/notifications/read-all', 'NotificationController@apiMarkAllRead', ['Auth']);
$router->put('/api/v1/notifications/:id/read',  'NotificationController@apiMarkRead',    ['Auth']);

// ── API v1 : Messages ──────────────────────────────────────────────────────
$router->get('/api/v1/conversations',             'MessageController@apiConversations',['Auth']);
$router->get('/api/v1/messages/:user_id',         'MessageController@apiMessages',     ['Auth']);
$router->post('/api/v1/messages',                 'MessageController@apiSend',         ['Auth','RateLimit']);
$router->get('/api/v1/messages/unread-count',     'MessageController@apiUnreadCount',  ['Auth']);

// ── API v1 : Reports ───────────────────────────────────────────────────────
$router->post('/api/v1/reports', 'ReportController@store', ['Auth']);

// ── API v1 : Media ─────────────────────────────────────────────────────────
$router->post('/api/v1/media/upload',  'MediaController@upload', ['Auth']);
$router->delete('/api/v1/media/:id',   'MediaController@delete', ['Auth']);

// ── Admin API ──────────────────────────────────────────────────────────────
$router->post('/api/v1/admin/users/:id/suspend',  'AdminController@suspendUser',  ['Auth']);
$router->post('/api/v1/admin/users/:id/reinstate','AdminController@unsuspendUser',['Auth']);
$router->post('/api/v1/admin/users/:id/verify',   'AdminController@verifyUser',   ['Auth']);
$router->delete('/api/v1/admin/posts/:id',         'AdminController@deletePost',   ['Auth']);
$router->put('/api/v1/admin/reports/:id',          'AdminController@reviewReport', ['Auth']);
$router->get('/api/v1/admin/stats',               'AdminController@apiStats',     ['Auth']);

return $router;
