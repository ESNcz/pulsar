<?php

namespace App\Support;

use App\Models\Media;
use Awcodes\Curator\Facades\Glide;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

/**
 * Turns every uploaded raster image into a web-ready WebP: upright (EXIF
 * orientation), at most MAX_EDGE px on the long edge, metadata stripped
 * (no GPS), and – starting at quality 100, lowering it step by step – at most MAX_BYTES.
 *
 * SVG, GIF (animations), PDFs and other files are left untouched.
 */
final class ImageOptimizer
{
    public const int MAX_EDGE = 1920;

    public const int MAX_BYTES = 1024 * 1024;

    private const int MEMORY_LIMIT_BYTES = 512 * 1024 * 1024;

    /** @var list<int> */
    private const array QUALITY_STEPS = [100, 90, 80, 70, 60, 50, 40];

    /** @var list<string> */
    private const array CONVERTIBLE = ['jpg', 'jpeg', 'png', 'webp', 'bmp', 'avif', 'heic', 'heif'];

    /** @var list<string> */
    public const array HEIC_MIME_TYPES = ['image/heic', 'image/heif'];

    /**
     * HEIC/HEIF (iPhone photos copied from a Mac; iOS itself uploads JPEG) can
     * only be read by Imagick built with libheif – GD cannot.
     */
    public static function canReadHeic(): bool
    {
        return extension_loaded('imagick') && \Imagick::queryFormats('HEIC') !== [];
    }

    /**
     * Shown under every upload field, so editors know what happens to their files.
     */
    public static function uploadHelp(): string
    {
        return 'Up to 10 MB per file. Photos (JPEG, PNG, WebP, BMP, AVIF'.(self::canReadHeic() ? ', HEIC' : '').') are converted to WebP after upload: '
            .'at most '.self::MAX_EDGE.' px on the long edge, under 1 MB, in the best quality that fits, '
            .'with camera and location data removed. SVG and GIF are kept as uploaded.';
    }

    public function optimize(Media $media): void
    {
        if (! in_array(strtolower((string) $media->ext), self::CONVERTIBLE, true)) {
            return;
        }

        $disk = Storage::disk($media->disk);

        if (! $disk->exists($media->path)) {
            return;
        }

        if ($this->isAlreadyOptimized($media, (int) $disk->size($media->path))) {
            return;
        }

        $this->raiseMemoryLimit();

        try {
            $image = $this->manager()->read($disk->get($media->path));
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        $image->scaleDown(self::MAX_EDGE, self::MAX_EDGE);

        $encoded = $this->encodeWithinLimit($image);

        $originalPath = $media->path;
        $name = $this->webpName($media);
        $path = $this->pathFor($media, $name);

        $disk->put($path, $encoded->toString(), ['visibility' => $media->visibility ?: 'public']);

        if ($path !== $originalPath) {
            $disk->delete($originalPath);
        }

        Glide::getServer($media->disk)->deleteCache($originalPath);

        $media->forceFill([
            'name' => $name,
            'path' => $path,
            'ext' => 'webp',
            'type' => 'image/webp',
            'width' => $image->width(),
            'height' => $image->height(),
            'size' => $encoded->size(),
            'exif' => null,
        ])->saveQuietly();
    }

    /**
     * Keeps the current name unless another file or record already uses it as
     * .webp. (Media::uniqueName() would also count this request's own upload as
     * taken and add a timestamp.)
     */
    private function webpName(Media $media): string
    {
        $target = $this->pathFor($media, $media->name);

        $isTaken = ($target !== $media->path && Storage::disk($media->disk)->exists($target))
            || Media::query()
                ->whereKeyNot($media->getKey())
                ->where('disk', $media->disk)
                ->where('path', $target)
                ->exists();

        if (! $isTaken) {
            return $media->name;
        }

        for ($attempt = 2; ; $attempt++) {
            $candidate = $media->name.'-'.$attempt;

            if (! Storage::disk($media->disk)->exists($this->pathFor($media, $candidate))) {
                return $candidate;
            }
        }
    }

    private function pathFor(Media $media, string $name): string
    {
        return ltrim(($media->directory ? $media->directory.'/' : '').$name.'.webp', '/');
    }

    private function isAlreadyOptimized(Media $media, int $bytes): bool
    {
        return strtolower((string) $media->ext) === 'webp'
            && $bytes <= self::MAX_BYTES
            && max((int) $media->width, (int) $media->height) <= self::MAX_EDGE
            && (int) $media->width > 0;
    }

    private function encodeWithinLimit(ImageInterface $image): EncodedImageInterface
    {
        foreach (self::QUALITY_STEPS as $quality) {
            $encoded = $image->toWebp(quality: $quality);

            if ($encoded->size() <= self::MAX_BYTES) {
                return $encoded;
            }
        }

        return $encoded;
    }

    /**
     * Decoding a 24 MP phone photo needs well over the usual 128 MB (GD keeps
     * every pixel uncompressed), so allow more for this request only.
     */
    private function raiseMemoryLimit(): void
    {
        $current = ini_get('memory_limit');

        if ($current !== '-1' && ini_parse_quantity($current) < self::MEMORY_LIMIT_BYTES) {
            ini_set('memory_limit', (string) self::MEMORY_LIMIT_BYTES);
        }
    }

    private function manager(): ImageManager
    {
        $options = ['autoOrientation' => true, 'decodeAnimation' => false, 'strip' => true];

        return extension_loaded('imagick')
            ? ImageManager::imagick(...$options)
            : ImageManager::gd(...$options);
    }
}
