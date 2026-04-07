<?php

namespace App\Controllers;

use App\Models\Post;
use App\Models\Notification;
use App\Models\User;
use App\Services\MediaUploader;

class PostController
{
    private Post         $posts;
    private Notification $notifications;
    private User         $users;

    public function __construct()
    {
        $this->posts         = new Post();
        $this->notifications = new Notification();
        $this->users         = new User();
    }

    public function show(array $params): void
    {
        require_auth();
        $post = $this->posts->find((int)$params['id']);
        if (!$post) { http_response_code(404); view('errors.404'); return; }

        $this->posts->incrementViews((int)$params['id']);
        $replies = $this->posts->replies((int)$params['id']);
        $viewer  = auth_user();
        $post    = $this->posts->withUserMeta([$post], $viewer['id'])[0];
        $replies = $this->posts->withUserMeta($replies, $viewer['id']);

        view('feed.post', compact('post', 'replies', 'viewer') + ['title' => substr($post['content'], 0, 60) . '…']);
    }

    // ── API: Create ────────────────────────────────────────────────

    public function store(array $params): void
    {
        $viewer  = auth_user();
        $content = trim($_POST['content'] ?? (json_decode(file_get_contents('php://input'), true)['content'] ?? ''));

        if (!$content && empty($_FILES['media'])) {
            json_response(['error' => 'Post content or media required'], 422);
        }
        if (mb_strlen($content) > 280) {
            json_response(['error' => 'Post must be 280 characters or fewer'], 422);
        }

        $mediaUrls = [];
        if (!empty($_FILES['media']['name'])) {
            try {
                $uploader    = new MediaUploader('posts');
                $mediaUrls[] = '/storage/uploads/posts/' . $uploader->upload($_FILES['media']);
            } catch (\RuntimeException $e) {
                json_response(['error' => $e->getMessage()], 422);
            }
        }

        $data = [
            'user_id'      => $viewer['id'],
            'content'      => $content,
            'media_urls'   => $mediaUrls,
            'reply_to_id'  => !empty($_POST['reply_to_id'])  ? (int)$_POST['reply_to_id']  : null,
            'repost_of_id' => !empty($_POST['repost_of_id']) ? (int)$_POST['repost_of_id'] : null,
        ];

        $postId = $this->posts->create($data);
        $post   = $this->posts->find($postId);

        // Notifications
        if (!empty($data['reply_to_id'])) {
            $parent = $this->posts->find($data['reply_to_id']);
            if ($parent) $this->notifications->create($parent['user_id'], $viewer['id'], 'reply', $postId);
        }

        // Mention notifications
        $mentions = extract_mentions($content);
        foreach ($mentions as $username) {
            $mentioned = $this->users->findByUsername($username);
            if ($mentioned) $this->notifications->create($mentioned['id'], $viewer['id'], 'mention', $postId);
        }

        json_response(['post' => $post], 201);
    }

    public function destroy(array $params): void
    {
        $viewer = auth_user();
        $post   = $this->posts->find((int)$params['id']);

        if (!$post) { json_response(['error' => 'Not found'], 404); }
        if ($post['user_id'] != $viewer['id'] && !$viewer['is_admin']) {
            json_response(['error' => 'Forbidden'], 403);
        }

        $this->posts->delete((int)$params['id'], $post['user_id']);
        json_response(['message' => 'Post deleted']);
    }

    public function like(array $params): void
    {
        $viewer = auth_user();
        $postId = (int)$params['id'];
        $post   = $this->posts->find($postId);
        if (!$post) json_response(['error' => 'Not found'], 404);

        $liked = $this->posts->like($postId, $viewer['id']);
        if ($liked) $this->notifications->create($post['user_id'], $viewer['id'], 'like', $postId);

        json_response(['liked' => true, 'likes_count' => $post['likes_count'] + ($liked ? 1 : 0)]);
    }

    public function unlike(array $params): void
    {
        $viewer = auth_user();
        $postId = (int)$params['id'];
        $post   = $this->posts->find($postId);
        if (!$post) json_response(['error' => 'Not found'], 404);

        $this->posts->unlike($postId, $viewer['id']);
        json_response(['liked' => false, 'likes_count' => max(0, $post['likes_count'] - 1)]);
    }

    public function bookmark(array $params): void
    {
        $viewer = auth_user();
        $this->posts->bookmark((int)$params['id'], $viewer['id']);
        json_response(['bookmarked' => true]);
    }

    public function unbookmark(array $params): void
    {
        $viewer = auth_user();
        $this->posts->unbookmark((int)$params['id'], $viewer['id']);
        json_response(['bookmarked' => false]);
    }

    public function repost(array $params): void
    {
        $viewer = auth_user();
        $postId = (int)$params['id'];
        $post   = $this->posts->find($postId);
        if (!$post) json_response(['error' => 'Not found'], 404);

        $newId = $this->posts->repost($postId, $viewer['id']);
        if (!$newId) json_response(['error' => 'Already reposted'], 409);

        $this->notifications->create($post['user_id'], $viewer['id'], 'repost', $postId);
        json_response(['reposted' => true, 'post_id' => $newId], 201);
    }

    public function unrepost(array $params): void
    {
        $viewer = auth_user();
        $db     = db();
        $db->prepare("
            UPDATE posts SET is_deleted = 1
            WHERE repost_of_id = ? AND user_id = ?
        ")->execute([(int)$params['id'], $viewer['id']]);

        $db->prepare("UPDATE posts SET reposts_count = GREATEST(0, reposts_count-1) WHERE id = ?")
           ->execute([(int)$params['id']]);

        json_response(['reposted' => false]);
    }

    public function replies(array $params): void
    {
        $viewer  = auth_user();
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $replies = $this->posts->replies((int)$params['id'], 20, ($page-1)*20);
        $replies = $this->posts->withUserMeta($replies, $viewer['id']);
        json_response(['replies' => $replies, 'page' => $page]);
    }
}
