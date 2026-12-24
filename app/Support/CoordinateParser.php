<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class CoordinateParser
{
    public static function format(string|float|null $latitude, string|float|null $longitude): string
    {
        if ($latitude === null || $longitude === null || $latitude === '' || $longitude === '') {
            return '';
        }

        return trim((string) $latitude).', '.trim((string) $longitude);
    }

    /**
     * Ekstrak koordinat pin dari URL Google Maps dengan urutan prioritas yang paling akurat.
     *
     * @return array{latitude: string, longitude: string}|null
     */
    public static function extractFromGoogleMapsUrl(string $url): ?array
    {
        $decoded = rawurldecode(trim($url));
        if ($decoded === '') {
            return null;
        }

        $lat = null;
        $lng = null;

        // 1. Pin tempat spesifik (!3d<lat>!4d<lng>)
        if (preg_match('/!3d([+-]?\d+(?:\.\d+)?)!4d([+-]?\d+(?:\.\d+)?)/', $decoded, $matches) === 1) {
            $lat = $matches[1];
            $lng = $matches[2];
            // 2. Pin pencarian (/maps/search/<lat>,+<lng>)
        } elseif (preg_match('#/maps/search/([+-]?\d+(?:\.\d+)?)\s*,\s*\+?([+-]?\d+(?:\.\d+)?)#i', $decoded, $matches) === 1) {
            $lat = $matches[1];
            $lng = $matches[2];
            // 3. Parameter query langsung (?q=lat,lng / ?query=lat,lng / ?ll=lat,lng)
        } elseif (preg_match('/(?:[?&](?:q|query|ll)=)([+-]?\d+(?:\.\d+)?)\s*,\s*\+?([+-]?\d+(?:\.\d+)?)/', $decoded, $matches) === 1) {
            $lat = $matches[1];
            $lng = $matches[2];
            // 4. Fallback pusat kamera peta (@lat,lng)
        } elseif (preg_match('/@([+-]?\d+(?:\.\d+)?),([+-]?\d+(?:\.\d+)?)/', $decoded, $matches) === 1) {
            $lat = $matches[1];
            $lng = $matches[2];
        }

        if ($lat === null || $lng === null) {
            return null;
        }

        $latFloat = (float) $lat;
        $lngFloat = (float) $lng;

        if ($latFloat < -90 || $latFloat > 90 || $lngFloat < -180 || $lngFloat > 180) {
            return null;
        }

        return [
            'latitude' => number_format($latFloat, 7, '.', ''),
            'longitude' => number_format($lngFloat, 7, '.', ''),
        ];
    }

    /**
     * @return array{latitude: ?string, longitude: ?string}
     */
    public static function parse(string $input, bool $required = false, string $requiredMessage = 'Koordinat GPS wajib diisi.'): array
    {
        $trimmed = trim($input);

        if ($trimmed === '') {
            if ($required) {
                throw ValidationException::withMessages([
                    'coordinates' => $requiredMessage,
                ]);
            }

            return ['latitude' => null, 'longitude' => null];
        }

        $lat = null;
        $lng = null;

        if (preg_match('/^\s*([+-]?\d+(?:\.\d+)?)\s*[,;\s]\s*([+-]?\d+(?:\.\d+)?)\s*$/', $trimmed, $matches) === 1) {
            $lat = $matches[1];
            $lng = $matches[2];
        } elseif (($extracted = self::extractFromGoogleMapsUrl($trimmed)) !== null) {
            return $extracted;
        } else {
            throw ValidationException::withMessages([
                'coordinates' => 'Format koordinat tidak valid. Gunakan format latitude, longitude (contoh: -6.3012345, 107.7812345).',
            ]);
        }

        $latFloat = (float) $lat;
        $lngFloat = (float) $lng;

        if ($latFloat < -90 || $latFloat > 90) {
            throw ValidationException::withMessages([
                'coordinates' => 'Latitude harus berada di antara -90 sampai 90.',
            ]);
        }

        if ($lngFloat < -180 || $lngFloat > 180) {
            throw ValidationException::withMessages([
                'coordinates' => 'Longitude harus berada di antara -180 sampai 180.',
            ]);
        }

        return [
            'latitude' => $lat,
            'longitude' => $lng,
        ];
    }
}
