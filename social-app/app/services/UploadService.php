<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/constants.php';

class UploadService
{
    public static function upload(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed.');
        }

        if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
            throw new RuntimeException('File too large.');
        }

        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, ALLOWED_UPLOAD_MIME, true)) {
            throw new RuntimeException('Invalid file type.');
        }

        $extensionMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'video/mp4' => 'mp4'];
        $filename = bin2hex(random_bytes(16)) . '.' . $extensionMap[$mime];

        if (!is_dir(UPLOAD_PATH) && !mkdir(UPLOAD_PATH, 0755, true) && !is_dir(UPLOAD_PATH)) {
            throw new RuntimeException('Upload directory is not writable.');
        }

        $destination = UPLOAD_PATH . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Unable to persist uploaded file.');
        }

        return $filename;
    }
}
