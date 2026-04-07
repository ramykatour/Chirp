<?php

namespace App\Services;

class MediaUploader
{
    private string $uploadDir;
    private array  $allowedTypes;
    private int    $maxSize;

    public function __construct(string $subdirectory = 'posts')
    {
        $this->uploadDir    = BASE_PATH . "/storage/uploads/{$subdirectory}/";
        $this->allowedTypes = config('app', 'allowed_img');
        $this->maxSize      = config('app', 'upload_max');
    }

    public function upload(array $file): string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload error: ' . $file['error']);
        }
        if ($file['size'] > $this->maxSize) {
            throw new \RuntimeException('File too large. Max 5MB.');
        }

        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, $this->allowedTypes)) {
            throw new \RuntimeException('Invalid file type. Allowed: JPEG, PNG, GIF, WEBP.');
        }

        // Generate safe filename
        $ext      = $this->mimeToExt($mime);
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest     = $this->uploadDir . $filename;

        // Resize/strip metadata using GD
        $this->processImage($file['tmp_name'], $dest, $mime);

        return $filename;
    }

    private function processImage(string $src, string $dest, string $mime): void
    {
        $img = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($src),
            'image/png'  => imagecreatefrompng($src),
            'image/gif'  => imagecreatefromgif($src),
            'image/webp' => imagecreatefromwebp($src),
            default      => throw new \RuntimeException('Unsupported image type'),
        };

        // Max dimensions 1920×1920
        [$w, $h] = [imagesx($img), imagesy($img)];
        $max = 1920;
        if ($w > $max || $h > $max) {
            $ratio  = min($max / $w, $max / $h);
            $nw     = (int)($w * $ratio);
            $nh     = (int)($h * $ratio);
            $resized = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }

        imagejpeg($img, $dest, 85);
        imagedestroy($img);
    }

    private function mimeToExt(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
    }
}
