<?php

namespace App\Http\Controllers;

use App\Models\Odp;
use App\Models\OdpPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OdpPhotoController extends Controller
{
    public function show(Odp $odp, OdpPhoto $photo): StreamedResponse
    {
        Gate::authorize('view', $odp);
        abort_unless($photo->odp_id === $odp->id, 404);

        $disk = Storage::disk($photo->storage_disk);
        abort_unless($disk->exists($photo->path), 404);

        return $disk->response($photo->path, $photo->original_name ?? basename($photo->path), [
            'Content-Type' => $photo->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
