<?php

namespace App\Http\Controllers;

use App\Services\AppSettingsService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
}
