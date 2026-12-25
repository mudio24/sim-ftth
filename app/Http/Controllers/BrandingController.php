<?php

namespace App\Http\Controllers;

use App\Services\AppSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BrandingController extends Controller
{
    public function logo(AppSettingsService $settings): StreamedResponse
    {
        $path = trim((string) $settings->get('logo_path', ''));
        abort_if($path === '', 404);

        $disk = Storage::disk(AppSettingsService::LOGO_DISK);
        abort_unless($disk->exists($path), 404);

        $mimeType = trim((string) $settings->get('logo_mime', '')) ?: ($disk->mimeType($path) ?: 'image/png');

        return $disk->response($path, basename($path), [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function manifest(AppSettingsService $settings): JsonResponse
    {
        $brand = $settings->branding();
        $version = trim((string) $settings->get('logo_updated_at', ''));
        $query = $version !== '' ? ['v' => $version] : [];

        $manifest = [
            'id' => '/dashboard',
            'name' => $brand['app_name'].' — '.$brand['app_subtitle'],
            'short_name' => mb_substr($brand['app_name'], 0, 14),
            'description' => 'Sistem Manajemen FTTH & Monitoring NOC — '.$brand['company_name'],
            'start_url' => '/dashboard',
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'orientation' => 'portrait-primary',
            'background_color' => '#061024',
            'theme_color' => '#061024',
            'lang' => 'id',
            'icons' => [
                [
                    'src' => route('pwa.icon', ['size' => '192'] + $query, false),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => route('pwa.icon', ['size' => '512'] + $query, false),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => route('pwa.icon', ['size' => 'maskable-512'] + $query, false),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'Dashboard NOC',
                    'short_name' => 'Dashboard',
                    'url' => '/dashboard',
                ],
                [
                    'name' => 'Data Pelanggan',
                    'short_name' => 'Pelanggan',
                    'url' => '/customers',
                ],
                [
                    'name' => 'Peta ODP',
                    'short_name' => 'Peta ODP',
                    'url' => '/odps/map?layerFilter=odps',
                ],
                [
                    'name' => 'Peta Pelanggan',
                    'short_name' => 'Peta Pelanggan',
                    'url' => '/odps/map?layerFilter=customers',
                ],
            ],
        ];

        return response()
            ->json($manifest, 200, [
                'Content-Type' => 'application/manifest+json; charset=utf-8',
                'Cache-Control' => 'public, max-age=300',
            ]);
    }

    public function pwaIcon(string $size, AppSettingsService $settings): Response|BinaryFileResponse
    {
        $isMaskable = $size === 'maskable-512';
        $targetSize = $size === '192' ? 192 : 512;

        $logoPath = trim((string) $settings->get('logo_path', ''));
        $version = trim((string) $settings->get('logo_updated_at', ''));
        if ($logoPath !== '') {
            $cachePath = $this->pwaIconCachePath($size, $logoPath, $version);
            $disk = Storage::disk(AppSettingsService::LOGO_DISK);

            if ($disk->exists($cachePath)) {
                $cached = $disk->get($cachePath);
                if (is_string($cached) && $cached !== '') {
                    return response($cached, 200, [
                        'Content-Type' => 'image/png',
                        'Cache-Control' => 'public, max-age=86400',
                        'X-Content-Type-Options' => 'nosniff',
                    ]);
                }
            }

            if (extension_loaded('gd')) {
                $rendered = $this->renderResizedLogoPng($logoPath, $targetSize, $isMaskable);
                if ($rendered !== null) {
                    try {
                        $disk->put($cachePath, $rendered);
                    } catch (Throwable) {
                        // Ignore cache write failure and still serve the rendered PNG.
                    }

                    return response($rendered, 200, [
                        'Content-Type' => 'image/png',
                        'Cache-Control' => 'public, max-age=86400',
                        'X-Content-Type-Options' => 'nosniff',
                    ]);
                }
            }
        }

        $fallbackFile = match ($size) {
            '192' => public_path('icons/icon-192.png'),
            'maskable-512' => public_path('icons/icon-maskable-512.png'),
            default => public_path('icons/icon-512.png'),
        };

        abort_unless(is_file($fallbackFile), 404);

        $fallbackBytes = @file_get_contents($fallbackFile);
        abort_unless(is_string($fallbackBytes) && $fallbackBytes !== '', 404);

        return response($fallbackBytes, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function pwaIconCachePath(string $size, string $logoPath, string $version): string
    {
        $hash = substr(sha1($logoPath.'|'.$version), 0, 16);

        return AppSettingsService::LOGO_DIR.'/pwa-cache/'.$size.'-'.$hash.'.png';
    }

    private function renderResizedLogoPng(string $logoPath, int $targetSize, bool $isMaskable): ?string
    {
        $previousLimit = ini_get('memory_limit');
        $raisedLimit = false;

        try {
            $disk = Storage::disk(AppSettingsService::LOGO_DISK);
            if (! $disk->exists($logoPath)) {
                return null;
            }

            $bytes = $disk->get($logoPath);
            if (! is_string($bytes) || $bytes === '') {
                return null;
            }

            // Read dimensions from image header without decoding full pixel buffer into RAM.
            $imageSize = @getimagesizefromstring($bytes);
            if (! is_array($imageSize) || ! isset($imageSize[0], $imageSize[1])) {
                return null;
            }

            $srcW = (int) $imageSize[0];
            $srcH = (int) $imageSize[1];
            if ($srcW <= 0 || $srcH <= 0 || $srcW > 8192 || $srcH > 8192 || ($srcW * $srcH) > 40_000_000) {
                return null;
            }

            // Estimate uncompressed RGBA buffer + target canvas + headroom before calling GD.
            $estimatedBytes = (int) (($srcW * $srcH * 4) + ($targetSize * $targetSize * 4) + (24 * 1024 * 1024));
            $currentLimitBytes = $this->parseMemoryLimitBytes(is_string($previousLimit) ? $previousLimit : '-1');
            if ($currentLimitBytes !== -1 && (memory_get_usage(true) + $estimatedBytes) >= $currentLimitBytes) {
                $neededMb = (int) ceil((memory_get_usage(true) + $estimatedBytes) / (1024 * 1024));
                if ($neededMb > 384) {
                    return null;
                }

                $targetMb = max(256, $neededMb);
                @ini_set('memory_limit', $targetMb.'M');
                $raisedLimit = true;

                $updatedLimit = ini_get('memory_limit');
                $updatedLimitBytes = $this->parseMemoryLimitBytes(is_string($updatedLimit) ? $updatedLimit : '-1');
                if ($updatedLimitBytes !== -1 && (memory_get_usage(true) + $estimatedBytes) >= $updatedLimitBytes) {
                    return null;
                }
            }

            $source = @imagecreatefromstring($bytes);
            if ($source === false) {
                return null;
            }

            $srcW = imagesx($source);
            $srcH = imagesy($source);
            if ($srcW <= 0 || $srcH <= 0) {
                imagedestroy($source);

                return null;
            }

            $canvas = imagecreatetruecolor($targetSize, $targetSize);
            imagealphablending($canvas, true);
            imagesavealpha($canvas, true);

            $bg = imagecolorallocate($canvas, 6, 16, 36);
            imagefilledrectangle($canvas, 0, 0, $targetSize, $targetSize, $bg);

            $padRatio = $isMaskable ? 0.16 : 0.08;
            $maxInner = (int) round($targetSize * (1 - ($padRatio * 2)));
            $scale = min($maxInner / $srcW, $maxInner / $srcH);
            $dstW = max(1, (int) round($srcW * $scale));
            $dstH = max(1, (int) round($srcH * $scale));
            $dstX = (int) floor(($targetSize - $dstW) / 2);
            $dstY = (int) floor(($targetSize - $dstH) / 2);

            imagecopyresampled($canvas, $source, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);

            ob_start();
            imagepng($canvas, null, 6);
            $png = ob_get_clean();

            imagedestroy($source);
            imagedestroy($canvas);

            return is_string($png) && $png !== '' ? $png : null;
        } catch (Throwable) {
            return null;
        } finally {
            if ($raisedLimit && is_string($previousLimit) && $previousLimit !== '') {
                @ini_set('memory_limit', $previousLimit);
            }
        }
    }

    private function parseMemoryLimitBytes(string $limit): int
    {
        $limit = trim($limit);
        if ($limit === '' || $limit === '-1') {
            return -1;
        }

        $unit = strtolower(substr($limit, -1));
        $value = (int) $limit;

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
    }
}
