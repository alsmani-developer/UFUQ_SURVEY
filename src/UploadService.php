<?php

final class UploadService
{
    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'];
    private const ALLOWED_MIME = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/heic',
        'image/heif',
        'image/heic-sequence',
    ];

    public static function dir(): string
    {
        return PUBLIC_PATH . '/uploads/surveys';
    }

    public static function brandDir(): string
    {
        return PUBLIC_PATH . '/uploads/brands';
    }

    /**
     * @return array{ok: bool, files: list<array{filename:string,original_name:string}>, errors: list<string>}
     */
    public static function store(array $files, int $maxBytes, int $maxFiles): array
    {
        $normalized = self::normalize($files);
        $errors = [];
        $saved = [];

        if (count($normalized) > $maxFiles) {
            return ['ok' => false, 'files' => [], 'errors' => [t('too_many_files')]];
        }

        if (!is_dir(self::dir())) {
            mkdir(self::dir(), 0755, true);
        }

        foreach ($normalized as $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $errors[] = t('submit_error');
                continue;
            }
            if (($file['size'] ?? 0) > $maxBytes) {
                $errors[] = t('file_too_large');
                continue;
            }
            $orig = (string) ($file['name'] ?? 'image');
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']) ?: '';
            $okExt = in_array($ext, self::ALLOWED_EXT, true);
            $okMime = in_array($mime, self::ALLOWED_MIME, true);
            $isHeic = in_array($ext, ['heic', 'heif'], true);
            if (!$okExt || (!$okMime && !$isHeic && !self::isRasterImage($file['tmp_name']))) {
                $errors[] = t('file_type_invalid');
                continue;
            }
            $filename = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            $dest = self::dir() . '/' . $filename;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $errors[] = t('submit_error');
                continue;
            }
            $saved[] = [
                'filename' => $filename,
                'original_name' => mb_substr($orig, 0, 240),
            ];
        }

        if ($errors) {
            foreach ($saved as $item) {
                @unlink(self::dir() . '/' . $item['filename']);
            }
            return ['ok' => false, 'files' => [], 'errors' => array_values(array_unique($errors))];
        }

        return ['ok' => true, 'files' => $saved, 'errors' => []];
    }

    public static function url(string $filename): string
    {
        return url('uploads/surveys/' . rawurlencode($filename));
    }

    public static function brandUrl(string $filename): string
    {
        return url('uploads/brands/' . rawurlencode($filename));
    }

    public static function storeBrandLogo(array $file, int $maxBytes): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(t('submit_error'));
        }
        if (($file['size'] ?? 0) > $maxBytes) {
            throw new RuntimeException(t('file_too_large'));
        }
        $orig = (string) ($file['name'] ?? 'logo');
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';
        $okExt = in_array($ext, self::ALLOWED_EXT, true);
        $okMime = in_array($mime, self::ALLOWED_MIME, true);
        $isHeic = in_array($ext, ['heic', 'heif'], true);
        if (!$okExt || (!$okMime && !$isHeic && !self::isRasterImage($file['tmp_name']))) {
            throw new RuntimeException(t('file_type_invalid'));
        }
        if (!is_dir(self::brandDir())) {
            mkdir(self::brandDir(), 0755, true);
        }
        $filename = 'b-' . bin2hex(random_bytes(12)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $dest = self::brandDir() . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new RuntimeException(t('submit_error'));
        }
        return $filename;
    }

    public static function deleteBrandLogo(?string $filename): void
    {
        self::deleteStoredFile(self::brandDir(), $filename);
    }

    public static function deleteSurveyImage(?string $filename): void
    {
        self::deleteStoredFile(self::dir(), $filename);
    }

    private static function deleteStoredFile(string $dir, ?string $filename): void
    {
        if (!$filename) {
            return;
        }
        if (!preg_match('/^[a-zA-Z0-9._-]+$/', $filename)) {
            return;
        }
        $path = $dir . '/' . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private static function isRasterImage(string $path): bool
    {
        $info = @getimagesize($path);
        return is_array($info) && !empty($info[0]);
    }

    /**
     * @return list<array{name:string,type:string,tmp_name:string,error:int,size:int}>
     */
    private static function normalize(array $files): array
    {
        if (!isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return [[
                'name' => $files['name'],
                'type' => $files['type'] ?? '',
                'tmp_name' => $files['tmp_name'] ?? '',
                'error' => (int) ($files['error'] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($files['size'] ?? 0),
            ]];
        }
        $out = [];
        foreach ($files['name'] as $i => $name) {
            $out[] = [
                'name' => $name,
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($files['size'][$i] ?? 0),
            ];
        }
        return $out;
    }
}
