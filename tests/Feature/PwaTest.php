<?php

namespace Tests\Feature;

use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\User;
use App\Services\AppSettingsService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withoutVite();
        app(AppSettingsService::class)->clearCache();
    }

    public function test_pwa_manifest_icons_service_worker_and_offline_route_work(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/icon-maskable-512.png'));

        $manifestResponse = $this->get(route('pwa.manifest'));
        $manifestResponse->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('start_url', '/dashboard');

        $this->get(route('pwa.icon', ['size' => '192']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('pwa.icon', ['size' => '512']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('pwa.icon', ['size' => 'maskable-512']))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->get(route('pwa.offline'))->assertOk()->assertSee('Tidak Ada Koneksi Internet');
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('/pwa/manifest')
            ->assertSee('icons/icon-192.png');
    }

    public function test_manifest_and_pwa_icons_reflect_custom_branding_and_logo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('admin');

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('pwa-logo.png', $tinyPng);

        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->set('appName', 'NOC JME Mobile')
            ->set('appSubtitle', 'Subang NOC')
            ->set('logoUpload', $file)
            ->call('save');

        $manifest = $this->get(route('pwa.manifest'))->assertOk()->json();
        $this->assertSame('NOC JME Mobile — Subang NOC', $manifest['name']);
        $this->assertSame('NOC JME Mobile', $manifest['short_name']);
        $this->assertStringContainsString('/branding/pwa-icon/192?v=', $manifest['icons'][0]['src']);

        $this->get(route('pwa.icon', ['size' => '192']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('pwa.icon', ['size' => '512']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('pwa.icon', ['size' => 'maskable-512']))->assertOk()->assertHeader('Content-Type', 'image/png');

        $cachedFiles = Storage::disk('local')->files(AppSettingsService::LOGO_DIR.'/pwa-cache');
        $this->assertCount(3, $cachedFiles);

        app(AppSettingsService::class)->removeLogo($admin);
        $this->assertSame([], Storage::disk('local')->files(AppSettingsService::LOGO_DIR.'/pwa-cache'));
    }

    public function test_pwa_icon_falls_back_cleanly_for_oversized_logo_dimensions(): void
    {
        Storage::fake('local');
        // Craft a minimal valid PNG header declaring 9000x9000 dimensions (exceeds safe GD decode cap).
        $pngHeader = "\x89PNG\r\n\x1a\n"
            .pack('N', 13).'IHDR'
            .pack('NNCCCCC', 9000, 9000, 8, 2, 0, 0, 0)
            .pack('N', 0)
            .pack('N', 0).'IEND'.pack('N', 0);

        Storage::disk('local')->put(AppSettingsService::LOGO_DIR.'/huge.png', $pngHeader);
        app(AppSettingsService::class)->updateMany([
            'logo_path' => AppSettingsService::LOGO_DIR.'/huge.png',
            'logo_mime' => 'image/png',
            'logo_updated_at' => '123456',
        ]);

        $response = $this->get(route('pwa.icon', ['size' => '192']));
        $response->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(file_get_contents(public_path('icons/icon-192.png')), $response->getContent());
    }
}
