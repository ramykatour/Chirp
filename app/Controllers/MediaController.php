<?php

namespace App\Controllers;

use App\Services\MediaUploader;

class MediaController
{
    public function upload(array $params): void
    {
        $viewer = auth_user();

        if (empty($_FILES['file']['name'])) {
            json_response(['error' => 'No file provided. Send file as multipart field "file".'], 422);
        }

        $subdirectory = in_array($_POST['type'] ?? '', ['avatar', 'cover']) ? 'avatars' : 'posts';

        try {
            $uploader = new MediaUploader($subdirectory);
            $filename = $uploader->upload($_FILES['file']);
            $url      = "/storage/uploads/{$subdirectory}/{$filename}";

            json_response([
                'url'      => $url,
                'filename' => $filename,
                'type'     => $subdirectory,
            ], 201);
        } catch (\RuntimeException $e) {
            json_response(['error' => $e->getMessage()], 422);
        }
    }

    public function delete(array $params): void
    {
        $viewer   = auth_user();
        $filename = basename($params['id'] ?? '');

        if (!$filename) json_response(['error' => 'Invalid filename'], 400);

        // Only delete files owned by this user (check DB reference)
        $db   = db();
        $safe = false;

        // Check avatar
        $row = $db->prepare("SELECT id FROM users WHERE id = ? AND avatar_url = ?");
        $row->execute([$viewer['id'], $filename]);
        if ($row->fetch()) $safe = true;

        // Check post media
        if (!$safe) {
            $row = $db->prepare("SELECT id FROM posts WHERE user_id = ? AND media_urls LIKE ?");
            $row->execute([$viewer['id'], '%' . $filename . '%']);
            if ($row->fetch()) $safe = true;
        }

        if (!$safe) json_response(['error' => 'File not found or not owned by you'], 403);

        foreach (['avatars', 'posts'] as $sub) {
            $path = BASE_PATH . "/storage/uploads/{$sub}/{$filename}";
            if (file_exists($path)) {
                unlink($path);
                json_response(['message' => 'File deleted']);
            }
        }

        json_response(['error' => 'File not found on disk'], 404);
    }
}
