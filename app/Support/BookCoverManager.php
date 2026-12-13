<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class BookCoverManager
{
    public const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    /**
     * @return array{contents: string, extension: string, width: int, height: int, mime: string}|null
     */
    public function prepare(
        string $contents,
        bool $requirePortrait = false,
        bool $requireMinimumSize = false,
        int $maxBytes = self::MAX_IMAGE_BYTES,
    ): ?array {
        $size = strlen($contents);
        if ($size > $maxBytes || ($requireMinimumSize && $size < 5 * 1024)) {
            return null;
        }

        $image = @getimagesizefromstring($contents);
        if ($image === false) {
            return null;
        }

        [$width, $height, $type] = $image;
        $extension = match ($type) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => null,
        };

        if ($extension === null || ($requirePortrait && $width > $height) || $width <= 0 || $height <= 0) {
            return null;
        }

        if (
            in_array($extension, ['png', 'webp'], true)
            && extension_loaded('gd')
            && function_exists('imagecreatefromstring')
            && function_exists('imagejpeg')
        ) {
            $gdImage = @imagecreatefromstring($contents);
            if ($gdImage === false) {
                return null;
            }

            ob_start();
            $converted = imagejpeg($gdImage, null, 90);
            $jpeg = ob_get_clean();
            imagedestroy($gdImage);

            if (! $converted || ! is_string($jpeg)) {
                return null;
            }

            $contents = $jpeg;
            $extension = 'jpg';
            $type = IMAGETYPE_JPEG;
        }

        return [
            'contents' => $contents,
            'extension' => $extension,
            'width' => $width,
            'height' => $height,
            'mime' => image_type_to_mime_type($type),
        ];
    }

    public function store(string $contents, string $filename, int $maxBytes = self::MAX_IMAGE_BYTES): array
    {
        $prepared = $this->prepare($contents, maxBytes: $maxBytes);
        if ($prepared === null) {
            throw new InvalidArgumentException('The image must be a valid JPEG, PNG, or WebP file.');
        }

        $path = 'covers/'.$filename.'.'.$prepared['extension'];
        if (! Storage::disk('public')->put($path, $prepared['contents'])) {
            throw new RuntimeException('The cover image could not be saved.');
        }

        return ['path' => $path, ...$prepared];
    }

    public function download(string $url, int $maxBytes = self::MAX_IMAGE_BYTES): string
    {
        $this->assertPublicHttpUrl($url);

        try {
            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->withHeaders([
                    'Accept' => 'image/*',
                    'User-Agent' => 'LibrarySystem/1.0 student project',
                ])
                ->withOptions(['allow_redirects' => false])
                ->get($url);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('The image URL could not be reached.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('The image URL returned an unsuccessful response.');
        }

        $contentLength = $response->header('Content-Length');
        if (is_numeric($contentLength) && (int) $contentLength > $maxBytes) {
            throw new InvalidArgumentException('The downloaded image exceeds the '.(int) ceil($maxBytes / 1024 / 1024).' MB limit.');
        }

        $contents = $response->body();
        if (strlen($contents) > $maxBytes) {
            throw new InvalidArgumentException('The downloaded image exceeds the '.(int) ceil($maxBytes / 1024 / 1024).' MB limit.');
        }

        return $contents;
    }

    private function assertPublicHttpUrl(string $url): void
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new InvalidArgumentException('Enter a public HTTP or HTTPS image URL.');
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('Enter a public HTTP or HTTPS image URL.');
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('The image URL must use a public host.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException('The image URL must use a public host.');
            }

            return;
        }

        if (app()->runningUnitTests()) {
            return;
        }

        $records = dns_get_record($host, DNS_A | DNS_AAAA);
        if ($records === false || $records === []) {
            throw new InvalidArgumentException('The image URL host could not be resolved.');
        }

        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if ($address !== null && filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException('The image URL must resolve to a public host.');
            }
        }
    }
}
