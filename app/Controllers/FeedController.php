<?php

namespace App\Controllers;

use App\Services\FeedRanker;
use App\Models\Post;

class FeedController
{
    private FeedRanker $ranker;
    private Post       $posts;

    public function __construct()
    {
        $this->ranker = new FeedRanker();
        $this->posts  = new Post();
    }

    // ── Web Pages ──────────────────────────────────────────────────

    public function home(array $params): void
    {
        require_auth();
        $viewer   = auth_user();
        $trending = $this->getTrending(5);
        $suggested = (new \App\Models\User())->suggestedUsers($viewer['id'], 3);
        view('feed.home', [
            'title'     => 'Home — Chirp',
            'viewer'    => $viewer,
            'trending'  => $trending,
            'suggested' => $suggested,
        ]);
    }

    public function explore(array $params): void
    {
        require_auth();
        $viewer   = auth_user();
        $trending = $this->getTrending(10);
        $posts    = $this->ranker->getExploreFeed(30);
        $posts    = $this->posts->withUserMeta($posts, $viewer['id']);
        view('feed.explore', [
            'title'    => 'Explore — Chirp',
            'viewer'   => $viewer,
            'trending' => $trending,
            'posts'    => $posts,
        ]);
    }

    public function bookmarks(array $params): void
    {
        require_auth();
        $viewer = auth_user();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $posts  = $this->posts->bookmarkedBy($viewer['id'], 20, ($page-1)*20);
        $posts  = $this->posts->withUserMeta($posts, $viewer['id']);
        view('feed.bookmarks', [
            'title'  => 'Bookmarks — Chirp',
            'viewer' => $viewer,
            'posts'  => $posts,
            'page'   => $page,
        ]);
    }

    // ── API ────────────────────────────────────────────────────────

    public function apiFeed(array $params): void
    {
        $viewer = auth_user();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $filter = $_GET['filter'] ?? 'ranked';

        if ($filter === 'following') {
            // Chronological following-only feed
            $posts = $this->getFollowingFeed($viewer['id'], $page, 20);
        } else {
            $posts = $this->ranker->getFeed($viewer['id'], $page, 20);
        }

        $posts = $this->posts->withUserMeta($posts, $viewer['id']);
        json_response(['posts' => $posts, 'page' => $page]);
    }

    private function getFollowingFeed(int $userId, int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt   = db()->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified
            FROM posts p
            JOIN follows f ON f.following_id = p.user_id AND f.follower_id = ?
            JOIN users u ON u.id = p.user_id
            WHERE p.is_deleted = 0
              AND p.reply_to_id IS NULL
              AND p.spam_score < 0.7
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    public function apiExplore(array $params): void
    {
        $viewer = auth_user();
        $posts  = $this->ranker->getExploreFeed(30);
        $posts  = $this->posts->withUserMeta($posts, $viewer['id']);
        json_response(['posts' => $posts]);
    }

    public function apiTrending(array $params): void
    {
        json_response(['hashtags' => $this->getTrending(20)]);
    }

    public function apiBookmarks(array $params): void
    {
        $viewer = auth_user();
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $posts  = $this->posts->bookmarkedBy($viewer['id'], 20, ($page-1)*20);
        $posts  = $this->posts->withUserMeta($posts, $viewer['id']);
        json_response(['posts' => $posts, 'page' => $page]);
    }

    public function hashtagFeed(array $params): void
    {
        $viewer = auth_user();
        $tag    = strtolower(ltrim($params['tag'], '#'));
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $db     = db();

        // Get hashtag info
        $hashtagInfo = $db->prepare("SELECT tag, posts_count, trend_score FROM hashtags WHERE tag = ?");
        $hashtagInfo->execute([$tag]);
        $hashtag = $hashtagInfo->fetch();

        $stmt = $db->prepare("
            SELECT p.*, u.username, u.display_name, u.avatar_url, u.is_verified
            FROM post_hashtags ph
            JOIN hashtags h ON h.id = ph.hashtag_id
            JOIN posts p ON p.id = ph.post_id
            JOIN users u ON u.id = p.user_id
            WHERE h.tag = ? AND p.is_deleted = 0 AND p.spam_score < 0.7
            ORDER BY p.created_at DESC
            LIMIT 20 OFFSET ?
        ");
        $stmt->execute([$tag, ($page - 1) * 20]);
        $posts = $this->posts->withUserMeta($stmt->fetchAll(), $viewer['id']);
        json_response([
            'posts'   => $posts,
            'hashtag' => $hashtag ?: ['tag' => $tag, 'posts_count' => count($posts)],
            'page'    => $page,
        ]);
    }

    public function hashtagRelated(array $params): void
    {
        $tag     = strtolower($params['tag']);
        $related = (new \App\Models\Hashtag())->related($tag, 5);
        json_response(['hashtags' => $related, 'tag' => $tag]);
    }

    private function getTrending(int $limit = 10): array
    {
        $stmt = db()->prepare("
            SELECT tag, posts_count, trend_score
            FROM hashtags
            WHERE last_active > NOW() - INTERVAL 48 HOUR
            ORDER BY trend_score DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
