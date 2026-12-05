<?php

/**
 * S3 Islem - Checks and saves an uploaded image (product photos, shop cover). Same rules as Mili's shop logo:
 * JPG / PNG / WEBP of 2 MB or less, the type read from the file CONTENT (finfo + getimagesize), never from its name or
 * from the type sent by the browser; saved under a random name, never the name sent by the browser.
 */
final class ImageUpload
{
    public const MAX_BYTES = 2097152;
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const SIZE_MESSAGE = 'Each image must be 2 MB or less.';
    public const TYPE_MESSAGE = 'Choose a JPG, PNG or WEBP image.';

    /** True when the field of $_FILES holds a file (the owner chose one). */
    public static function sent(mixed $file): bool
    {
        return is_array($file) && is_int($file['error'] ?? null) && $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * The files of a "multiple" field (name="photos[]") as a list of single-file arrays, empty entries left out.
     * @return array<int, array{name: string, type: string, tmp_name: string, error: int, size: int}>
     */
    public static function many(mixed $field): array
    {
        if (!is_array($field) || !is_array($field['error'] ?? null)) {
            return [];
        }
        $files = [];
        foreach ($field['error'] as $i => $error) {
            $file = [
                'name' => (string) ($field['name'][$i] ?? ''),
                'type' => (string) ($field['type'][$i] ?? ''),
                'tmp_name' => (string) ($field['tmp_name'][$i] ?? ''),
                'error' => (int) $error,
                'size' => (int) ($field['size'][$i] ?? 0),
            ];
            if (self::sent($file)) {
                $files[] = $file;
            }
        }
        return $files;
    }

    /** The message of a wrong upload, or null when the file is a correct image. */
    public static function error(array $file): ?string
    {
        $error = (int) $file['error'];
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || ($error === UPLOAD_ERR_OK && (int) ($file['size'] ?? 0) > self::MAX_BYTES)) {
            return self::SIZE_MESSAGE;
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            return 'The image could not be uploaded. Try again.';
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$type]) || @getimagesize($file['tmp_name']) === false) {
            return self::TYPE_MESSAGE;
        }
        return null;
    }

    /** Saves a CHECKED image in $dir (relative to the project, e.g. uploads/products) and returns its new file name. */
    public static function store(array $file, string $dir): string
    {
        $path = ROOT_PATH . '/' . $dir;
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$type];
        if (!move_uploaded_file($file['tmp_name'], $path . '/' . $name)) {
            throw new RuntimeException('The image could not be saved in ' . $dir . '.');
        }
        return $name;
    }

    /** Removes a file saved by store(). basename(): the path never leaves $dir. */
    public static function delete(?string $name, string $dir): void
    {
        $file = ROOT_PATH . '/' . $dir . '/' . basename((string) $name);
        if ($name !== null && $name !== '' && is_file($file)) {
            unlink($file);
        }
    }
}
