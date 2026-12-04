<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;

/**
 * Biblioteca media: validarea fisierelor incarcate, re-encodare (elimina
 * metadate si continut ascuns), variante WebP responsive, tag <picture>.
 */
final class Media
{
    public const WIDTHS = [480, 960, 1600];
    public const MAX_BYTES = 12 * 1024 * 1024;
    public const MAX_SIDE = 1600;
    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private static ?array $dims = null;

    public static function uploadsDir(string $path = ''): string
    {
        return App::root('uploads' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }

    /**
     * Salveaza un fisier incarcat ($_FILES['x']). Returneaza calea relativa in uploads/.
     * @throws \RuntimeException cu mesaj pentru utilizator
     */
    public static function storeUpload(array $file, string $folder = 'media', ?string $baseName = null, ?string $alt = null): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(match ((int)($file['error'] ?? 4)) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Fișierul este prea mare pentru limita serverului.',
                UPLOAD_ERR_NO_FILE => 'Nu a fost ales niciun fișier.',
                default => 'Încărcarea fișierului a eșuat. Încearcă din nou.',
            });
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('Fișier invalid.');
        }
        if ((int)$file['size'] > self::MAX_BYTES) {
            throw new \RuntimeException('Imaginea depășește 12 MB.');
        }
        return self::import($file['tmp_name'], $folder, $baseName ?: pathinfo((string)$file['name'], PATHINFO_FILENAME), $alt);
    }

    /** Importa o imagine de pe disc (folosit si de scripturile de instalare). */
    public static function import(string $source, string $folder, string $baseName, ?string $alt = null, bool $register = true): string
    {
        $folder = preg_replace('/[^a-z0-9_-]/', '', strtolower($folder)) ?: 'media';
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($source) ?: '';
        if (!isset(self::MIMES[$mime])) {
            throw new \RuntimeException('Sunt acceptate doar imagini JPG, PNG sau WebP.');
        }
        $info = @getimagesize($source);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 60_000_000) {
            throw new \RuntimeException('Imaginea nu poate fi citită sau are dimensiuni prea mari.');
        }
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($source),
            'image/png' => @imagecreatefrompng($source),
            'image/webp' => @imagecreatefromwebp($source),
        };
        if (!$img) {
            throw new \RuntimeException('Imaginea este coruptă.');
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);
            $img = match ((int)($exif['Orientation'] ?? 1)) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => $img,
            };
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        if ($scale < 1) {
            $img = self::resize($img, (int)round($w * $scale), (int)round($h * $scale));
            [$w, $h] = [imagesx($img), imagesy($img)];
        }
        $hasAlpha = $mime !== 'image/jpeg' && self::hasAlpha($img);
        $ext = $hasAlpha ? 'png' : 'jpg';
        $dir = self::uploadsDir($folder);
        is_dir($dir) || mkdir($dir, 0755, true);
        $slug = slugify($baseName) ?: 'imagine';
        $name = $slug;
        $i = 1;
        while (is_file("$dir/$name.$ext")) {
            $name = $slug . '-' . (++$i);
        }
        $rel = "$folder/$name.$ext";
        $abs = "$dir/$name.$ext";
        if ($ext === 'png') {
            imagesavealpha($img, true);
            imagepng($img, $abs, 7);
        } else {
            imageinterlace($img, true);
            imagejpeg($img, $abs, 82);
        }
        self::makeVariants($img, $abs);
        if ($register) {
            try {
                App::db()->run(
                    'INSERT INTO media (path, mime, width, height, size_bytes, alt, folder, created_at) VALUES (?,?,?,?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE width = VALUES(width), height = VALUES(height), size_bytes = VALUES(size_bytes)',
                    [$rel, $ext === 'png' ? 'image/png' : 'image/jpeg', $w, $h, (int)filesize($abs), $alt, $folder, now()]
                );
            } catch (\Throwable) {
            }
            self::$dims = null;
        }
        return $rel;
    }

    private static function resize(\GdImage $img, int $w, int $h): \GdImage
    {
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));
        return $dst;
    }

    private static function hasAlpha(\GdImage $img): bool
    {
        if (!imageistruecolor($img)) {
            return imagecolortransparent($img) >= 0;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        for ($x = 0; $x < $w; $x += max(1, intdiv($w, 24))) {
            for ($y = 0; $y < $h; $y += max(1, intdiv($h, 24))) {
                if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }
        return false;
    }

    /** Genereaza variantele WebP: nume.w480.webp, nume.w960.webp, nume.w1600.webp */
    public static function makeVariants(\GdImage $img, string $absPath): void
    {
        if (!function_exists('imagewebp')) {
            return;
        }
        $base = preg_replace('/\.[a-z0-9]+$/i', '', $absPath);
        $w = imagesx($img);
        $h = imagesy($img);
        foreach (self::WIDTHS as $tw) {
            if ($tw > $w && $tw !== self::WIDTHS[0]) {
                // Nu marim imaginea; pastram o varianta la latimea originala.
                $tw = $w;
            }
            $tw = min($tw, $w);
            $out = $base . '.w' . $tw . '.webp';
            if (is_file($out)) {
                continue;
            }
            $th = (int)round($h * $tw / $w);
            $v = $tw === $w ? $img : self::resize($img, $tw, $th);
            if (!imageistruecolor($v)) {
                imagepalettetotruecolor($v);
            }
            imagewebp($v, $out, 78);
        }
    }

    /** @return array{0:int,1:int}|null */
    public static function dims(string $path): ?array
    {
        if (self::$dims === null) {
            self::$dims = [];
            try {
                foreach (App::db()->all('SELECT id, path, width, height, alt FROM media') as $r) {
                    // Textul alternativ este tradus in limba curenta, daca exista o traducere.
                    self::$dims[$r['path']] = [(int)$r['width'], (int)$r['height'], \Fumuri\Core\I18n::content('media', (int)$r['id'], 'alt', (string)$r['alt'])];
                }
            } catch (\Throwable) {
            }
        }
        return self::$dims[$path] ?? null;
    }

    /** Fotografie patrata sau pe inalt (se afiseaza intr-un cadru patrat, nu in cel lat de 4:3). */
    public static function isSquare(string $path): bool
    {
        $d = self::dims($path);
        return $d !== null && $d[0] > 0 && $d[1] > 0 && $d[0] / $d[1] < 1.15;
    }

    /** @return array<int,string> latime => cale relativa a variantei WebP existente */
    public static function variants(string $path): array
    {
        static $cache = [];
        if (isset($cache[$path])) {
            return $cache[$path];
        }
        $out = [];
        $base = preg_replace('/\.[a-z0-9]+$/i', '', $path);
        foreach (glob(self::uploadsDir($base) . '.w*.webp') ?: [] as $f) {
            if (preg_match('/\.w(\d+)\.webp$/', $f, $m)) {
                $out[(int)$m[1]] = $base . '.w' . $m[1] . '.webp';
            }
        }
        ksort($out);
        return $cache[$path] = $out;
    }

    public static function pictureTag(string $path, string $alt = '', string $sizes = '100vw', array $attrs = [], bool $lazy = true): string
    {
        $d = self::dims($path);
        $variants = self::variants($path);
        $a = '';
        foreach ($attrs as $k => $v) {
            $a .= ' ' . e($k) . '="' . e($v) . '"';
        }
        $wh = $d ? ' width="' . $d[0] . '" height="' . $d[1] . '"' : '';
        if ($alt === '' && $d && $d[2] !== '') {
            $alt = $d[2];
        }
        $load = $lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high" decoding="async"';
        $src = '';
        if ($variants) {
            $set = [];
            foreach ($variants as $w => $rel) {
                $set[] = upload_url($rel) . ' ' . $w . 'w';
            }
            $src = '<source type="image/webp" srcset="' . e(implode(', ', $set)) . '" sizes="' . e($sizes) . '">';
        }
        return '<picture>' . $src . '<img src="' . e(upload_url($path)) . '" alt="' . e($alt) . '"' . $wh . $load . $a . '></picture>';
    }

    /** Cea mai mare varianta WebP (pentru Open Graph folosim JPG-ul original). */
    public static function bestUrl(string $path, int $minWidth = 960): string
    {
        foreach (self::variants($path) as $w => $rel) {
            if ($w >= $minWidth) {
                return upload_url($rel);
            }
        }
        return upload_url($path);
    }

    /** Sterge o imagine si variantele ei. */
    public static function delete(string $path): void
    {
        $path = ltrim(str_replace(['..', '\\'], ['', '/'], $path), '/');
        if ($path === '') {
            return;
        }
        foreach (self::variants($path) as $rel) {
            @unlink(self::uploadsDir($rel));
        }
        @unlink(self::uploadsDir($path));
        App::db()->delete('media', 'path = ?', [$path]);
        self::$dims = null;
    }
}
