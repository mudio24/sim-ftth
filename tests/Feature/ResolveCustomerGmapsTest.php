<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Models\Area;
use App\Models\Customer;
use App\Support\CoordinateParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResolveCustomerGmapsTest extends TestCase
{
    use RefreshDatabase;

    public function test_coordinate_parser_extracts_pin_coordinates_accurately_from_google_maps_urls(): void
    {
        // Prioritizes exact !3d...!4d... pin over camera @lat,lng
        $placeUrl = "https://www.google.com/maps/place/6%C2%B012'54.1%22S+107%C2%B047'16.1%22E/@-6.2156863,107.7873151,336m/data=!3m1!1e3!4m4!3m3!8m2!3d-6.2150164!4d107.7878036";
        $parsedPlace = CoordinateParser::parse($placeUrl);
        $this->assertSame('-6.2150164', $parsedPlace['latitude']);
        $this->assertSame('107.7878036', $parsedPlace['longitude']);

        // Supports /maps/search/<lat>,+<lng>
        $searchUrl = 'https://www.google.com/maps/search/-6.221768,+107.792338?entry=tts';
        $parsedSearch = CoordinateParser::parse($searchUrl);
        $this->assertSame('-6.2217680', $parsedSearch['latitude']);
        $this->assertSame('107.7923380', $parsedSearch['longitude']);
    }

    public function test_command_resolves_shortlinks_and_preserves_existing_coordinates(): void
    {
        $area = Area::query()->create(['code' => 'GM1', 'name' => 'Area GM', 'is_active' => true]);

        $needsShortResolve = Customer::query()->create([
            'area_id' => $area->id,
            'name' => 'Budi Shortlink',
            'status' => CustomerStatus::Active,
            'notes' => 'Link Google Maps: https://maps.app.goo.gl/TestShort123',
        ]);

        $needsDirectUrl = Customer::query()->create([
            'area_id' => $area->id,
            'name' => 'Siti DirectUrl',
            'status' => CustomerStatus::Active,
            'notes' => 'Link Google Maps: https://www.google.com/maps/search/-6.2500000,+107.8000000',
        ]);

        $alreadyHasCoords = Customer::query()->create([
            'area_id' => $area->id,
            'name' => 'Tono Existing',
            'status' => CustomerStatus::Active,
            'latitude' => '-6.1111111',
            'longitude' => '107.2222222',
            'notes' => 'Link Google Maps: https://maps.app.goo.gl/TestShort123',
        ]);

        Http::fake([
            'https://maps.app.goo.gl/TestShort123' => Http::response('', 302, [
                'Location' => 'https://www.google.com/maps/place/Test/@-6.2159999,107.7879999,17z/data=!3m1!4b1!4m4!3m3!8m2!3d-6.2150164!4d107.7878036',
            ]),
            'https://www.google.com/maps/*' => Http::response('OK', 200),
        ]);

        $this->artisan('ftth:resolve-customer-gmaps')
            ->assertExitCode(0);

        $this->assertSame('-6.2150164', (string) $needsShortResolve->fresh()->latitude);
        $this->assertSame('107.7878036', (string) $needsShortResolve->fresh()->longitude);

        $this->assertSame('-6.2500000', (string) $needsDirectUrl->fresh()->latitude);
        $this->assertSame('107.8000000', (string) $needsDirectUrl->fresh()->longitude);

        // Existing coordinates untouched
        $this->assertSame('-6.1111111', (string) $alreadyHasCoords->fresh()->latitude);
        $this->assertSame('107.2222222', (string) $alreadyHasCoords->fresh()->longitude);
    }
}
