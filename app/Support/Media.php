<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores uploads on the "public" disk (storage/app/public → /storage/...).
 * Raster images are resized with GD and re-encoded as WebP (when available)
 * so phone photos of several MB become ~200–400 KB.
 */
class Media
{
    public const DISK = 'public';

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://', 'data:'])) {
            return $path;
        }

        return Storage::disk(self::DISK)->url($path);
    }

    public static function delete(?string ...$paths): void
    {
        foreach (array_filter($paths) as $path) {
            if (! Str::startsWith($path, ['http://', 'https://'])) {
                Storage::disk(self::DISK)->delete($path);
            }
        }
    }

    /** Store any file (PDF etc.) as-is with a safe random name. */
    public static function storeFile(UploadedFile $file, string $folder): string
    {
        // Extension comes from the detected content type, never from the uploader's file name
        $ext = strtolower($file->guessExtension() ?: 'bin');
        $ext = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'], true) ? $ext : 'bin';
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
        $name = Str::limit($name, 50, '').'-'.Str::lower(Str::random(6)).'.'.$ext;

        return $file->storeAs($folder.'/'.date('Y/m'), $name, self::DISK);
    }

    /**
     * Store an image, resized to fit $maxWidth. Optionally also writes a thumbnail.
     *
     * @return array{path:string, thumb_path:?string, width:?int, height:?int}
     */
    public static function storeImage(UploadedFile $file, string $folder, int $maxWidth = 1920, ?int $thumbWidth = null): array
    {
        $info = @getimagesize($file->getRealPath());
        $canProcess = $info && function_exists('imagecreatetruecolor')
            && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true);

        if (! $canProcess) {
            // GIF / SVG / unsupported: keep original
            return ['path' => self::storeFile($file, $folder), 'thumb_path' => null,
                'width' => $info[0] ?? null, 'height' => $info[1] ?? null];
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
        };
        if (! $src) {
            return ['path' => self::storeFile($file, $folder), 'thumb_path' => null, 'width' => null, 'height' => null];
        }

        if (! imageistruecolor($src)) {
            imagepalettetotruecolor($src); // palette PNGs cannot be encoded as WebP
        }
        imagealphablending($src, false);
        imagesavealpha($src, true);

        if ($info[2] === IMAGETYPE_JPEG) {
            $src = self::applyExifOrientation($src, $file->getRealPath());
        }

        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $base = Str::limit($base, 50, '').'-'.Str::lower(Str::random(6));
        $dir = $folder.'/'.date('Y/m');

        [$path, $w, $h] = self::writeResized($src, $dir.'/'.$base, $maxWidth);
        $thumb = null;
        if ($thumbWidth) {
            [$thumb] = self::writeResized($src, $dir.'/'.$base.'-thumb', $thumbWidth);
        }
        imagedestroy($src);

        return ['path' => $path, 'thumb_path' => $thumb, 'width' => $w, 'height' => $h];
    }

    /** @return array{0:string,1:int,2:int} */
    private static function writeResized(\GdImage $src, string $pathNoExt, int $maxWidth): array
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w > $maxWidth) {
            $nh = (int) round($h * $maxWidth / $w);
            $dst = imagecreatetruecolor($maxWidth, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxWidth, $nh, $w, $h);
            [$w, $h] = [$maxWidth, $nh];
        } else {
            $dst = $src;
        }

        $useWebp = function_exists('imagewebp');
        ob_start();
        if ($useWebp) {
            imagewebp($dst, null, 82);
        } else {
            imagejpeg($dst, null, 85);
        }
        $bytes = ob_get_clean();
        if ($dst !== $src) {
            imagedestroy($dst);
        }

        $path = $pathNoExt.($useWebp ? '.webp' : '.jpg');
        Storage::disk(self::DISK)->put($path, $bytes);

        return [$path, $w, $h];
    }

    private static function applyExifOrientation(\GdImage $img, string $file): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($file);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };

        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
