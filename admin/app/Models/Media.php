<?php
namespace App\Models;

/**
 * Gallery photos, stored on disk in <site root>/uploads/<category>/.
 * No database table: the folder a photo sits in is its category, and optional
 * captions live in uploads/captions.json ("category/file" => caption).
 */
class Media
{
    /** Starting categories (folder => label); after that they are managed in the panel. */
    public const DEFAULTS = [
        'bridal'  => 'Bridal',
        'makeup'  => 'Makeup',
        'hair'    => 'Hair',
        'skin'    => 'Skin',
        'nails'   => 'Nails',
        'spa'     => 'Spa',
        'awards'  => 'Awards & Recognition',
    ];

    public const MAX_BYTES  = 20 * 1024 * 1024; // per photo accepted (PHP's own upload limit may be lower)
    public const COMPRESS_OVER = 2 * 1024 * 1024; // photos bigger than this are compressed to WebP
    public const MAX_SIDE   = 1800;            // stored photo is scaled down to this
    public const THUMB_SIDE = 700;             // gallery thumbnail
    private const TYPES     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const NAME_RE   = '/^\d{14}-[a-f0-9]{8}\.(jpg|png|webp)$/';

    /** The awards category feeds the "Awards & Recognition" slider and cannot be removed. */
    public const AWARDS = 'awards';

    /** @return array<string,string> folder => label, in display order */
    public static function categories(): array
    {
        $raw  = @file_get_contents(self::root() . '/categories.json');
        $data = $raw ? json_decode($raw, true) : null;
        if (!is_array($data) || !$data) {
            $data = self::DEFAULTS;
        }
        if (!isset($data[self::AWARDS])) {
            $data[self::AWARDS] = self::DEFAULTS[self::AWARDS];
        }
        return $data;
    }

    public static function isCategory(string $cat): bool
    {
        return isset(self::categories()[$cat]);
    }

    private function saveCategories(array $cats): void
    {
        @file_put_contents(self::root() . '/categories.json',
            json_encode($cats, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    /** Add a category; returns its folder name. */
    public function addCategory(string $label): string
    {
        $label = trim(mb_substr($label, 0, 40));
        if ($label === '') {
            throw new \RuntimeException('Enter a category name.');
        }
        $key = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label) ?: $label)), '-');
        if ($key === '' || in_array($key, ['thumbs', 'categories', 'captions'], true)) {
            $key = 'cat-' . bin2hex(random_bytes(3));
        }
        $cats = self::categories();
        if (isset($cats[$key]) || in_array(mb_strtolower($label), array_map('mb_strtolower', $cats), true)) {
            throw new \RuntimeException('A category with that name already exists.');
        }
        if (!is_dir(self::root() . '/' . $key) && !@mkdir(self::root() . '/' . $key, 0755, true)) {
            throw new \RuntimeException('Could not create the folder.');
        }
        $cats[$key] = $label;
        $this->saveCategories($cats);
        return $key;
    }

    public function renameCategory(string $key, string $label): void
    {
        $label = trim(mb_substr($label, 0, 40));
        $cats  = self::categories();
        if (!isset($cats[$key]) || $label === '') {
            throw new \RuntimeException('Enter a category name.');
        }
        foreach ($cats as $k => $l) {
            if ($k !== $key && mb_strtolower($l) === mb_strtolower($label)) {
                throw new \RuntimeException('A category with that name already exists.');
            }
        }
        $cats[$key] = $label;
        $this->saveCategories($cats);
    }

    /** Only an empty category can be removed (so photos are never lost by accident). */
    public function deleteCategory(string $key): void
    {
        $cats = self::categories();
        if (!isset($cats[$key]) || $key === self::AWARDS) {
            throw new \RuntimeException('This category cannot be removed.');
        }
        if ($this->all($key)) {
            throw new \RuntimeException('Delete the photos in "' . $cats[$key] . '" first, then remove the category.');
        }
        @unlink(self::root() . '/' . $key . '/.gitkeep');
        @rmdir(self::root() . '/' . $key . '/thumbs');
        @rmdir(self::root() . '/' . $key);
        unset($cats[$key]);
        $this->saveCategories($cats);
    }

    public static function root(): string
    {
        return dirname(__DIR__, 3) . '/uploads';
    }

    /** URL prefix of the uploads folder, e.g. "/uploads" (site root = admin's parent). */
    public static function urlRoot(): string
    {
        $site = preg_replace('#/admin$#', '', BASE_PATH);
        return rtrim((string) $site, '/') . '/uploads';
    }

    public static function gdAvailable(): bool
    {
        return function_exists('imagecreatetruecolor') && function_exists('imagecreatefromjpeg');
    }

    // ---- Reading ----

    /** @return list<array{cat:string,file:string,url:string,thumb:string,caption:string,size:int,time:int}> newest first */
    public function all(?string $cat = null): array
    {
        $captions = $this->captions();
        $items    = [];
        foreach (self::categories() as $key => $label) {
            if ($cat !== null && $cat !== $key) {
                continue;
            }
            foreach (glob(self::root() . '/' . $key . '/*') ?: [] as $path) {
                $file = basename($path);
                if (!is_file($path) || !preg_match(self::NAME_RE, $file)) {
                    continue;
                }
                $base  = self::urlRoot() . '/' . $key;
                $thumb = is_file(self::root() . '/' . $key . '/thumbs/' . $file) ? $base . '/thumbs/' . $file : $base . '/' . $file;
                $items[] = [
                    'cat'     => $key,
                    'file'    => $file,
                    'url'     => $base . '/' . $file,
                    'thumb'   => $thumb,
                    'caption' => (string) ($captions[$key . '/' . $file] ?? ''),
                    'size'    => (int) filesize($path),
                    'time'    => (int) filemtime($path),
                ];
            }
        }
        usort($items, static fn(array $a, array $b): int => strcmp($b['file'], $a['file']));
        return $items;
    }

    /** @return array<string,int> photo count per category */
    public function counts(): array
    {
        $out = array_fill_keys(array_keys(self::categories()), 0);
        foreach ($this->all() as $it) {
            $out[$it['cat']]++;
        }
        return $out;
    }

    /** What the website's gallery page needs. */
    public function publicData(): array
    {
        $items = [];
        foreach ($this->all() as $it) {
            $items[] = [
                'cat'     => $it['cat'],
                'caption' => $it['caption'],
                'thumb'   => $it['thumb'],
                'full'    => $it['url'],
            ];
        }
        return ['categories' => self::categories(), 'items' => $items];
    }

    // ---- Writing ----

    /**
     * Validate and store one uploaded image. Returns the stored file name,
     * or throws \RuntimeException with a message fit to show the admin.
     */
    public function store(string $cat, string $tmpPath, string $caption = ''): string
    {
        if (!self::isCategory($cat)) {
            throw new \RuntimeException('Unknown category.');
        }
        if (!is_uploaded_file($tmpPath) && !(PHP_SAPI === 'cli')) {
            throw new \RuntimeException('Upload was not valid.');
        }
        $size = (int) filesize($tmpPath);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new \RuntimeException('larger than ' . (self::MAX_BYTES / 1048576) . ' MB');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
        $info = @getimagesize($tmpPath);
        if (!isset(self::TYPES[$mime]) || $info === false || ($info['mime'] ?? '') !== $mime) {
            throw new \RuntimeException('not a JPG, PNG or WebP image');
        }
        if ($info[0] > 12000 || $info[1] > 12000) {
            throw new \RuntimeException('image is too large in pixels');
        }

        $dir = self::root() . '/' . $cat;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            throw new \RuntimeException('could not create the folder');
        }
        // Big photos (> 2 MB) are compressed and saved as WebP automatically.
        $toWebp = $size > self::COMPRESS_OVER && self::gdAvailable() && function_exists('imagewebp');
        $outMime = $toWebp ? 'image/webp' : $mime;
        $file = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . self::TYPES[$outMime];
        $dest = $dir . '/' . $file;

        $done = false;
        if (self::gdAvailable()) {
            $done = $this->reencode($tmpPath, $mime, $dest, self::MAX_SIDE, true, $outMime, $toWebp ? self::COMPRESS_OVER : 0);
            if ($done) {
                @mkdir($dir . '/thumbs', 0755, true);
                $this->reencode($tmpPath, $mime, $dir . '/thumbs/' . $file, self::THUMB_SIDE, $toWebp, $outMime, 0);
            }
        }
        if (!$done && $toWebp) {
            throw new \RuntimeException('could not compress the image');
        }
        if (!$done && !@move_uploaded_file($tmpPath, $dest) && !@copy($tmpPath, $dest)) {
            throw new \RuntimeException('could not save the file');
        }
        @chmod($dest, 0644);

        $caption = trim(mb_substr($caption, 0, 120));
        if ($caption !== '') {
            $this->setCaption($cat, $file, $caption);
        }
        return $file;
    }

    public function delete(string $cat, string $file): bool
    {
        if (!self::isCategory($cat) || !preg_match(self::NAME_RE, $file)) {
            return false;
        }
        $path = self::root() . '/' . $cat . '/' . $file;
        if (!is_file($path)) {
            return false;
        }
        @unlink(self::root() . '/' . $cat . '/thumbs/' . $file);
        $ok = @unlink($path);
        $this->setCaption($cat, $file, '');
        return $ok;
    }

    public function exists(string $cat, string $file): bool
    {
        return self::isCategory($cat) && preg_match(self::NAME_RE, $file) === 1
            && is_file(self::root() . '/' . $cat . '/' . $file);
    }

    public function setCaption(string $cat, string $file, string $caption): void
    {
        $path = self::root() . '/captions.json';
        $fh   = @fopen($path, 'c+');
        if (!$fh) {
            return;
        }
        flock($fh, LOCK_EX);
        $data = json_decode((string) stream_get_contents($fh), true);
        $data = is_array($data) ? $data : [];
        $key  = $cat . '/' . $file;
        $caption = trim(mb_substr($caption, 0, 120));
        if ($caption === '') {
            unset($data[$key]);
        } else {
            $data[$key] = $caption;
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        flock($fh, LOCK_UN);
        fclose($fh);
    }

    private function captions(): array
    {
        $raw  = @file_get_contents(self::root() . '/captions.json');
        $data = $raw ? json_decode($raw, true) : [];
        return is_array($data) ? $data : [];
    }

    /** Scale to fit $max px, fix phone-camera rotation, re-save (also strips metadata). */
    private function reencode(string $src, string $mime, string $dest, int $max, bool $keepSmall, ?string $outMime = null, int $targetBytes = 0): bool
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($src),
            'image/png'  => @imagecreatefrompng($src),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
            default      => false,
        };
        if (!$img) {
            return false;
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($src);
            $rot  = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
            if ($rot !== 0 && ($r = imagerotate($img, $rot, 0))) {
                $img = $r;
            }
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $max / max($w, $h));
        if ($scale < 1) {
            $nw  = max(1, (int) round($w * $scale));
            $nh  = max(1, (int) round($h * $scale));
            $out = imagecreatetruecolor($nw, $nh);
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $img = $out;
        } elseif (!$keepSmall) {
            // thumbnail of an already small photo: just reuse it
            if (!@copy($src, $dest)) {
                return false;
            }
            return true;
        }

        $outMime ??= $mime;
        if ($outMime === 'image/webp' && $mime === 'image/png') {
            imagepalettetotruecolor($img);
        }
        $write = static fn($im, int $q): bool => match ($outMime) {
            'image/jpeg' => imagejpeg($im, $dest, $q),
            'image/png'  => imagepng($im, $dest, 7),
            'image/webp' => imagewebp($im, $dest, $q),
            default      => false,
        };

        if ($targetBytes <= 0 || $outMime !== 'image/webp') {
            return $write($img, 82);
        }
        // Compress until it fits the target: lower quality first, then shrink a little.
        foreach ([82, 72, 62, 52] as $q) {
            if (!$write($img, $q)) { return false; }
            clearstatcache(true, $dest);
            if (filesize($dest) <= $targetBytes) { return true; }
        }
        for ($i = 0; $i < 4; $i++) {
            $nw  = max(1, (int) round(imagesx($img) * 0.85));
            $nh  = max(1, (int) round(imagesy($img) * 0.85));
            $out = imagecreatetruecolor($nw, $nh);
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, imagesx($img), imagesy($img));
            $img = $out;
            if (!$write($img, 60)) { return false; }
            clearstatcache(true, $dest);
            if (filesize($dest) <= $targetBytes) { break; }
        }
        return true;
    }
}
