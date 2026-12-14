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
        } elseif (preg_match('/(?:@|[?&](?:q|query|ll)=)([+-]?\d+(?:\.\d+)?),([+-]?\d+(?:\.\d+)?)/', $trimmed, $matches) === 1) {
            $lat = $matches[1];
            $lng = $matches[2];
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
