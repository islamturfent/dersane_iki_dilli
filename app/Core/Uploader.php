<?php
declare(strict_types=1);

namespace App\Core;

final class Uploader
{
    public static function uploadAvatar(array $file, string $prefix = 'user'): ?string
    {
        if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Fotoğraf yüklenirken hata oluştu.');
        }

        $cfg = require dirname(__DIR__) . '/Config/config.php';
        $maxBytes = (int)$cfg['app']['max_upload_bytes'];
        if (($file['size'] ?? 0) > $maxBytes) {
            throw new \RuntimeException('Fotoğraf boyutu en fazla 3 MB olabilir.');
        }

        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            throw new \RuntimeException('Geçerli bir görsel dosyası (JPG, PNG, WEBP) seçin.');
        }

        $mime = $imgInfo['mime'] ?? '';
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];
        if (!isset($extMap[$mime])) {
            throw new \RuntimeException('Sadece JPG, PNG, WEBP veya GIF formatları desteklenir.');
        }

        $dir = $cfg['app']['upload_dir'];
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = sprintf('%s_%s_%s.%s', $prefix, date('Ymd_His'), bin2hex(random_bytes(4)), $extMap[$mime]);
        $target = $dir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Fotoğraf sunucuya kaydedilemedi.');
        }

        return $cfg['app']['upload_url'] . '/' . $filename;
    }

    /**
     * Upload system branding assets (logo or favicon) by Super Admin.
     * Supports PNG, JPG, WEBP, GIF, ICO (for favicon), and sanitized SVG.
     */
    public static function uploadBranding(array $file, string $type = 'logo'): ?string
    {
        if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Görsel yüklenirken hata oluştu.');
        }

        $maxBytes = $type === 'favicon' ? (2 * 1024 * 1024) : (3 * 1024 * 1024);
        if (($file['size'] ?? 0) > $maxBytes) {
            throw new \RuntimeException($type === 'favicon' ? 'Favicon en fazla 2 MB olabilir.' : 'Logo en fazla 3 MB olabilir.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string)$finfo->file($file['tmp_name']);
        $origExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));

        $ext = null;
        $rasterMap = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];

        if (isset($rasterMap[$detectedMime])) {
            if (@getimagesize($file['tmp_name']) === false) {
                throw new \RuntimeException('Geçersiz görsel dosyası.');
            }
            $ext = $rasterMap[$detectedMime];
        } elseif ($type === 'favicon' && (
            in_array($detectedMime, ['image/x-icon', 'image/vnd.microsoft.icon'], true) || $origExt === 'ico'
        )) {
            $header = (string)file_get_contents($file['tmp_name'], false, null, 0, 4);
            if ($header !== "\x00\x00\x01\x00" && $header !== "\x00\x00\x02\x00") {
                throw new \RuntimeException('Geçerli bir ICO dosyası seçin.');
            }
            $ext = 'ico';
        } elseif ($detectedMime === 'image/svg+xml' || ($origExt === 'svg' && str_contains($detectedMime, 'text'))) {
            $rawSvg = (string)file_get_contents($file['tmp_name']);
            if (!str_contains(strtolower($rawSvg), '<svg') || preg_match('/<script|on[a-z]+\s*=|javascript:/i', $rawSvg)) {
                throw new \RuntimeException('Güvenli ve geçerli bir SVG dosyası seçin.');
            }
            $ext = 'svg';
        }

        if ($ext === null) {
            throw new \RuntimeException(
                $type === 'favicon'
                    ? 'Favicon için PNG, ICO, SVG, WEBP veya JPG formatı kullanın.'
                    : 'Logo için PNG, SVG, WEBP, JPG veya GIF formatı kullanın.'
            );
        }

        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'branding';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $prefix = $type === 'favicon' ? 'favicon' : 'logo';
        $filename = sprintf('%s_%s_%s.%s', $prefix, date('Ymd_His'), bin2hex(random_bytes(4)), $ext);
        $target = $dir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Dosya sunucuya kaydedilemedi.');
        }

        return 'assets/uploads/branding/' . $filename;
    }

    /**
     * Upload an exam booklet (PDF or Image) into assets/uploads/exams/
     * @return array{path:string, type:string}|null
     */
    public static function uploadExamBooklet(array $file): ?array
    {
        if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Kitapçık dosyası yüklenirken hata oluştu.');
        }

        $maxBytes = 25 * 1024 * 1024; // 25 MB for PDF exam booklets
        if (($file['size'] ?? 0) > $maxBytes) {
            throw new \RuntimeException('Kitapçık dosyası en fazla 25 MB olabilir.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($file['tmp_name']);
        $origExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));

        $ext = null;
        $kind = 'pdf';

        if ($mime === 'application/pdf' || $origExt === 'pdf') {
            $sig = (string)file_get_contents($file['tmp_name'], false, null, 0, 5);
            if ($sig !== '%PDF-') {
                throw new \RuntimeException('Geçerli bir PDF dosyası seçin.');
            }
            $ext = 'pdf';
            $kind = 'pdf';
        } else {
            $imgMap = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
            if (isset($imgMap[$mime]) && @getimagesize($file['tmp_name']) !== false) {
                $ext = $imgMap[$mime];
                $kind = 'image';
            }
        }

        if ($ext === null) {
            throw new \RuntimeException('Sadece PDF, PNG, JPG veya WEBP kitapçık dosyaları desteklenir.');
        }

        $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'exams';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = sprintf('booklet_%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(4)), $ext);
        $target = $dir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Kitapçık sunucuya kaydedilemedi.');
        }

        return ['path' => 'assets/uploads/exams/' . $filename, 'type' => $kind];
    }

    public static function deleteOld(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $allowed = str_starts_with($relativePath, 'assets/uploads/avatars/')
            || str_starts_with($relativePath, 'assets/uploads/branding/')
            || str_starts_with($relativePath, 'assets/uploads/exams/');
        if (!$allowed) {
            return;
        }
        $full = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
