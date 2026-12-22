<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/**
 * Turns one uploaded photograph into web versions.
 *
 *   ImageTool::inspect($file)          real type and size, read from the content (never from the name)
 *   ImageTool::derive($file, $target)  $target-large / -medium / -thumb, long edge 2400 / 1200 / 480 px
 *
 * Whole picture (no cropping), true proportions, never enlarged, turned upright (EXIF), embedded RGB colour profile kept,
 * all other metadata (GPS position, camera, …) gone because every version is drawn from scratch.
 * Works with GD, or with Imagick when GD is missing. WebP when the server can write it, else JPEG (PNG with transparency).
 */
final class ImageTool
{
    /** Long edge in pixels. */
    public const VERSIONS = ['large' => 2400, 'medium' => 1200, 'thumb' => 480];
    private const QUALITY = ['large' => 86, 'medium' => 84, 'thumb' => 82];
    private const MAX_SIDE = 30000;
    private const MAX_PIXELS = 200000000;

    /** What this server can do; shown in Website Settings. @return array<string,mixed> */
    public static function abilities(): array
    {
        $gd = extension_loaded('gd') ? gd_info() : [];
        $im = extension_loaded('imagick') ? array_map('strtoupper', Imagick::queryFormats()) : [];
        $has = static fn (string $gdKey, string $imKey): bool => !empty($gd[$gdKey]) || ($gd === [] && in_array($imKey, $im, true));
        return [
            'engine' => $gd !== [] ? 'GD' : ($im !== [] ? 'Imagick' : ''),
            'jpeg'   => $has('JPEG Support', 'JPEG'),
            'png'    => $has('PNG Support', 'PNG'),
            'webp'   => $has('WebP Support', 'WEBP'),
            'avif'   => $has('AVIF Support', 'AVIF'),
        ];
    }

    /**
     * @return array{type:string,ext:string,mime:string,w:int,h:int,turn:int} w/h as displayed (after EXIF rotation)
     */
    public static function inspect(string $file): array
    {
        $can = self::abilities();
        if ($can['engine'] === '') {
            throw new UserError('This server cannot process images. Ask the hosting support to enable the PHP extension "gd" (or "imagick").', 500);
        }
        $size = @getimagesize($file);
        $type = match ($size[2] ?? 0) {
            IMAGETYPE_JPEG => 'jpeg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp',
            defined('IMAGETYPE_AVIF') ? IMAGETYPE_AVIF : -1 => 'avif',
            default => '',
        };
        if ($type === '') {
            $head = (string) @file_get_contents($file, false, null, 0, 32);
            if (preg_match('/ftyp(heic|heix|hevc|mif1|msf1)/', $head)) {
                throw new UserError('HEIC photos from iPhones are not supported. Export the photo as JPG and upload it again.');
            }
            throw new UserError('This file is not a JPG, PNG, WebP or AVIF image, or it is damaged.');
        }
        if (!$can[$type]) {
            throw new UserError(strtoupper($type) . ' images are not supported by this server. Save the picture as JPG or PNG and upload it again.');
        }
        if (class_exists('finfo')) {
            $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file);
            if (!in_array($mime, ['image/' . $type, 'application/octet-stream'], true)) {
                throw new UserError('The content of this file does not match an image.');
            }
        }
        [$w, $h] = $size;
        if ($w < 1 || $h < 1) {
            throw new UserError('The size of this image could not be read.');
        }
        if ($w > self::MAX_SIDE || $h > self::MAX_SIDE || $w * $h > self::MAX_PIXELS) {
            throw new UserError("This image is too large ({$w} × {$h} pixels). The limit is 200 megapixels.");
        }
        $turn = self::orientation($file, $type);
        return ['type' => $type, 'ext' => $type === 'jpeg' ? 'jpg' : $type, 'mime' => 'image/' . $type, 'w' => $turn >= 5 ? $h : $w, 'h' => $turn >= 5 ? $w : $h, 'turn' => $turn];
    }

    /**
     * Create the versions next to each other. A version that would not be smaller than the next larger one is left out.
     *
     * @return array<string,string> version => file name
     */
    public static function derive(string $file, string $target): array
    {
        $info = self::inspect($file);
        @set_time_limit(180);
        $made = [];
        try {
            $made = extension_loaded('gd') ? self::withGd($file, $target, $info) : self::withImagick($file, $target, $info);
        } catch (Throwable $e) {
            foreach (glob($target . '-*.*') ?: [] as $f) {
                @unlink($f);
            }
            throw $e instanceof UserError ? $e : new UserError('This image could not be processed. The file may be damaged.');
        }
        return $made;
    }

    /** One extra picture, exactly $w × $h: favicon (whole logo on a transparent square) or social card (photo fills the card). */
    public static function box(string $file, string $target, int $w, int $h, bool $cover): string
    {
        if (!extension_loaded('gd')) {
            throw new UserError('This needs the PHP extension "gd".', 500);
        }
        $info = self::inspect($file);
        self::reserveMemory($info['w'], $info['h'], $w * $h);
        $src  = self::open($file, $info['type']);
        $scale = $cover ? max($w / $info['w'], $h / $info['h']) : min($w / $info['w'], $h / $info['h']);
        $tw   = max(1, (int) round($info['w'] * $scale));
        $th   = max(1, (int) round($info['h'] * $scale));
        $img  = self::upright(self::resize($src, $info['turn'] >= 5 ? $th : $tw, $info['turn'] >= 5 ? $tw : $th), $info['turn']);
        $out  = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, $cover ? imagecolorallocate($out, 11, 10, 9) : imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagealphablending($out, true);
        imagecopy($out, $img, intdiv($w - $tw, 2), intdiv($h - $th, 2), 0, 0, $tw, $th);
        $path = $target . ($cover ? '.jpg' : '.png');
        if (!($cover ? imagejpeg($out, $path, 88) : imagepng($out, $path, 9))) {
            throw new UserError('The picture could not be saved.', 500);
        }
        return basename($path);
    }

    /* ------------------------------------------------------------------ GD */

    /** @param array{type:string,w:int,h:int,turn:int} $info @return array<string,string> */
    private static function withGd(string $file, string $target, array $info): array
    {
        $long = max($info['w'], $info['h']);
        self::reserveMemory($info['w'], $info['h'], (int) min($info['w'] * $info['h'], 2400 * 2400));
        $icc = self::colourProfile($file, $info['type']);
        $img = self::open($file, $info['type']);
        if (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        $webp = self::abilities()['webp'];
        $made = [];
        $last = null;
        foreach (self::VERSIONS as $name => $edge) {
            $e = min($edge, $long);
            if ($last !== null && $e >= $last) {
                continue;
            }
            $w = max(1, (int) round($info['w'] * $e / $long));
            $h = max(1, (int) round($info['h'] * $e / $long));
            if ($last === null) {                                    // shrink first, turn afterwards: needs far less memory
                $img = $e === $long ? $img : self::resize($img, $info['turn'] >= 5 ? $h : $w, $info['turn'] >= 5 ? $w : $h);
                $img = self::upright($img, $info['turn']);
                $alpha = $info['type'] !== 'jpeg' && self::transparent($img);
            } else {
                $img = self::resize($img, $w, $h);
            }
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $path = $target . '-' . $name . '.' . ($webp ? 'webp' : ($alpha ? 'png' : 'jpg'));
            $ok = $webp ? imagewebp($img, $path, self::QUALITY[$name]) : ($alpha ? imagepng($img, $path, 9) : (imageinterlace($img, true) !== null && imagejpeg($img, $path, self::QUALITY[$name])));
            if (!$ok || !is_file($path) || filesize($path) < 20) {
                throw new UserError('The optimised version could not be saved. The disk may be full.', 500);
            }
            if ($icc !== null && $webp) {
                self::embedProfile($path, $icc, $w, $h);
            }
            $made[$name] = basename($path);
            $last = $e;
        }
        return $made;
    }

    private static function open(string $file, string $type): GdImage
    {
        $img = match ($type) {
            'jpeg' => @imagecreatefromjpeg($file),
            'png'  => @imagecreatefrompng($file),
            'webp' => @imagecreatefromwebp($file),
            'avif' => @imagecreatefromavif($file),
        };
        if (!$img instanceof GdImage) {
            throw new UserError($type === 'webp' ? 'This WebP file cannot be read. Animated or damaged files are not supported.' : 'This image is damaged and cannot be read.');
        }
        return $img;
    }

    private static function resize(GdImage $src, int $w, int $h): GdImage
    {
        $out = imagecreatetruecolor($w, $h);
        if ($out === false) {
            throw new UserError('Not enough memory for this image.', 500);
        }
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
        return $out;
    }

    private static function upright(GdImage $img, int $turn): GdImage
    {
        $angle = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$turn] ?? 0;
        if ($angle !== 0) {
            $img = imagerotate($img, $angle, 0) ?: $img;
        }
        if (in_array($turn, [2, 4, 5, 7], true)) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        }
        return $img;
    }

    private static function transparent(GdImage $img): bool
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $sx = max(1, intdiv($w, 60));
        $sy = max(1, intdiv($h, 60));
        for ($y = 0; $y < $h; $y += $sy) {
            for ($x = 0; $x < $w; $x += $sx) {
                if ((imagecolorat($img, $x, $y) >> 24 & 0x7F) > 0) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function reserveMemory(int $w, int $h, int $output): void
    {
        $need  = (int) ($w * $h * 5 + $output * 10 + 24 * 1048576) + memory_get_usage();
        $limit = self::iniBytes((string) ini_get('memory_limit'));
        if ($limit > 0 && $limit < $need) {
            @ini_set('memory_limit', (string) $need);
            $limit = self::iniBytes((string) ini_get('memory_limit'));
        }
        if ($limit > 0 && $limit < $need) {
            throw new UserError(sprintf('This image (%d megapixels) needs about %s of memory, but the server allows %s. Upload a smaller version, for example 5000 pixels wide, or raise memory_limit in the hosting panel.',
                (int) ceil($w * $h / 1e6), Text::bytes($need), Text::bytes($limit)));
        }
    }

    public static function iniBytes(string $v): int
    {
        $v = trim($v);
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1073741824,
            'm' => $n * 1048576,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /* ------------------------------------------------------------- Imagick */

    /** @param array{type:string,w:int,h:int,turn:int} $info @return array<string,string> */
    private static function withImagick(string $file, string $target, array $info): array
    {
        $im = new Imagick();
        $im->readImage($file . '[0]');
        $im->autoOrient();
        if ($im->getImageColorspace() === Imagick::COLORSPACE_CMYK) {
            $im->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        }
        $icc = $im->getImageProfiles('icc', true)['icc'] ?? null;
        $im->stripImage();
        if ($icc !== null && substr($icc, 16, 4) === 'RGB ') {
            $im->profileImage('icc', $icc);
        }
        $webp = self::abilities()['webp'];
        $long = max($info['w'], $info['h']);
        $made = [];
        $last = null;
        foreach (self::VERSIONS as $name => $edge) {
            $e = min($edge, $long);
            if ($last !== null && $e >= $last) {
                continue;
            }
            $im->resizeImage(max(1, (int) round($info['w'] * $e / $long)), max(1, (int) round($info['h'] * $e / $long)), Imagick::FILTER_LANCZOS, 1);
            $ext = $webp ? 'webp' : ($im->getImageAlphaChannel() ? 'png' : 'jpg');
            $im->setImageFormat($ext === 'jpg' ? 'jpeg' : $ext);
            $im->setImageCompressionQuality(self::QUALITY[$name]);
            $im->writeImage($target . '-' . $name . '.' . $ext);
            $made[$name] = basename($target) . '-' . $name . '.' . $ext;
            $last = $e;
        }
        return $made;
    }

    /* ------------------------------------------------------------ metadata */

    /** EXIF orientation 1–8. Reads the bytes itself, so the "exif" extension is not needed. */
    public static function orientation(string $file, string $type): int
    {
        if ($type === 'jpeg') {
            foreach (self::jpegSegments($file, 0xE1) as $s) {
                if (str_starts_with($s, "Exif\0\0")) {
                    return self::tiffOrientation(substr($s, 6));
                }
            }
        } elseif ($type === 'webp') {
            $s = self::webpChunks($file)['EXIF'] ?? '';
            return $s === '' ? 1 : self::tiffOrientation(str_starts_with($s, "Exif\0\0") ? substr($s, 6) : $s);
        }
        return 1;
    }

    private static function tiffOrientation(string $t): int
    {
        $le = str_starts_with($t, 'II');
        if (strlen($t) < 14 || (!$le && !str_starts_with($t, 'MM'))) {
            return 1;
        }
        $u16 = static fn (int $o): int => $o + 2 <= strlen($t) ? unpack($le ? 'v' : 'n', $t, $o)[1] : 0;
        $u32 = static fn (int $o): int => $o + 4 <= strlen($t) ? unpack($le ? 'V' : 'N', $t, $o)[1] : 0;
        $ifd = $u32(4);
        for ($i = 0, $n = min($u16($ifd), 200); $i < $n; $i++) {
            $at = $ifd + 2 + $i * 12;
            if ($u16($at) === 0x0112) {
                $v = $u16($at + 8);
                return $v >= 1 && $v <= 8 ? $v : 1;
            }
        }
        return 1;
    }

    /** @return list<string> payloads of one marker type, up to the picture data */
    private static function jpegSegments(string $file, int $marker): array
    {
        $fh = @fopen($file, 'rb');
        if ($fh === false || fread($fh, 2) !== "\xFF\xD8") {
            return [];
        }
        $out = [];
        while (($b = fread($fh, 4)) !== false && strlen($b) === 4 && $b[0] === "\xFF") {
            $m   = ord($b[1]);
            $len = unpack('n', $b, 2)[1];
            if ($m === 0xDA || $m === 0xD9 || $len < 2) {
                break;
            }
            if ($m === $marker && $len > 2) {
                $out[] = (string) fread($fh, $len - 2);
            } else {
                fseek($fh, $len - 2, SEEK_CUR);
            }
        }
        fclose($fh);
        return $out;
    }

    /** @return array<string,string> small chunks only (never the picture itself) */
    private static function webpChunks(string $file): array
    {
        $fh = @fopen($file, 'rb');
        $h  = $fh !== false ? (string) fread($fh, 12) : '';
        if ($fh === false || strlen($h) < 12 || !str_starts_with($h, 'RIFF') || substr($h, 8) !== 'WEBP') {
            return [];
        }
        $out = [];
        while (strlen($c = (string) fread($fh, 8)) === 8) {
            $len = unpack('V', $c, 4)[1];
            if (in_array(substr($c, 0, 4), ['EXIF', 'ICCP'], true) && $len > 0 && $len < 4194304) {
                $out[substr($c, 0, 4)] = (string) fread($fh, $len);
                fseek($fh, $len & 1, SEEK_CUR);
            } else {
                fseek($fh, $len + ($len & 1), SEEK_CUR);
            }
        }
        fclose($fh);
        return $out;
    }

    /** The embedded RGB profile (Display P3, Adobe RGB …), or null when there is none or it is plain sRGB. */
    private static function colourProfile(string $file, string $type): ?string
    {
        $icc = '';
        if ($type === 'jpeg') {
            $parts = [];
            foreach (self::jpegSegments($file, 0xE2) as $s) {
                if (str_starts_with($s, "ICC_PROFILE\0")) {
                    $parts[ord($s[12])] = substr($s, 14);
                }
            }
            ksort($parts);
            $icc = implode('', $parts);
        } elseif ($type === 'png') {
            $head = (string) @file_get_contents($file, false, null, 0, 1048576);
            $at   = strpos($head, 'iCCP');
            if ($at !== false && $at > 4 && $at < (strpos($head, 'IDAT') ?: PHP_INT_MAX)) {
                $data = substr($head, $at + 4, unpack('N', $head, $at - 4)[1]);
                $icc  = (string) @gzuncompress(substr($data, (int) strpos($data, "\0") + 2), 4194304);
            }
        } elseif ($type === 'webp') {
            $icc = self::webpChunks($file)['ICCP'] ?? '';
        } elseif ($type === 'avif') {
            $head = (string) @file_get_contents($file, false, null, 0, 1048576);
            $at   = strpos($head, 'colrprof');
            if ($at !== false && $at >= 4) {
                $icc = substr($head, $at + 8, max(0, unpack('N', $head, $at - 4)[1] - 12));
            }
        }
        if (strlen($icc) < 128 || substr($icc, 16, 4) !== 'RGB ' || substr($icc, 36, 4) !== 'acsp') {
            return null;
        }
        return preg_match('/s\0?R\0?G\0?B/', substr($icc, 128)) ? null : $icc;
    }

    /** Put a colour profile into a WebP file written by GD (which drops it). */
    private static function embedProfile(string $path, string $icc, int $w, int $h): void
    {
        $b = (string) file_get_contents($path);
        if (!str_starts_with($b, 'RIFF') || substr($b, 8, 4) !== 'WEBP') {
            return;
        }
        $body  = substr($b, 12);
        $flags = 0x20;
        if (str_starts_with($body, 'VP8X')) {
            $flags |= ord($body[8]);
            $body = substr($body, 18);
        } elseif (str_starts_with($body, 'VP8L') && (ord($body[12] ?? "\0") & 0x10)) {
            $flags |= 0x10;
        }
        $u24   = static fn (int $n): string => substr(pack('V', $n), 0, 3);
        $chunk = 'ICCP' . pack('V', strlen($icc)) . $icc . (strlen($icc) & 1 ? "\0" : '');
        $new   = 'WEBPVP8X' . pack('V', 10) . chr($flags) . "\0\0\0" . $u24($w - 1) . $u24($h - 1) . $chunk . $body;
        file_put_contents($path, 'RIFF' . pack('V', strlen($new)) . $new);
    }
}
