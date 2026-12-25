<?php

namespace Tests\Feature;

use App\Livewire\Customers\CustomerForm;
use App\Livewire\Odps\OdpForm;
use App\Livewire\Pons\PonForm;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\User;
use App\Services\AppSettingsService;
use App\Services\OdpCapacityService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withoutVite();
        app(AppSettingsService::class)->clearCache();
    }

    public function test_only_users_with_manage_settings_permission_can_access_settings(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');

        $this->actingAs($admin)->get(route('settings.index'))->assertOk()->assertSee('Pengaturan Sistem');
        $this->actingAs($operator)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($technician)->get(route('settings.index'))->assertForbidden();
    }

    public function test_admin_can_save_settings_and_defaults_apply_across_services_and_forms(): void
    {
        $admin = $this->createUser('admin');

        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->set('appName', 'JME FTTH Console')
            ->set('appSubtitle', 'NOC Subang')
            ->set('companyName', 'PT Jaringan Media')
            ->set('timezone', 'Asia/Makassar')
            ->set('odpNearFullThresholdPercent', '80')
            ->set('rxOptimalMinDbm', '-23')
            ->set('rxCriticalThresholdDbm', '-28')
            ->set('defaultOdpPortCapacity', '16')
            ->set('defaultSplitterRatio', '1:4')
            ->set('defaultSfpType', 'SFP GPON C++')
            ->set('defaultCustomerStatus', 'active')
            ->set('dashboardAutoRefreshSeconds', '120')
            ->set('mapDefaultBasemap', 'dark')
            ->set('mapDefaultLayer', 'odps')
            ->set('mapDefaultCoordinates', '-6.301234, 107.781234')
            ->set('mapDefaultZoom', '13')
            ->set('maxSafetyBackups', '25')
            ->call('save')
            ->assertRedirect(route('settings.index'));

        $settings = app(AppSettingsService::class);
        $this->assertSame('JME FTTH Console', $settings->branding()['app_name']);
        $this->assertSame('NOC Subang', $settings->branding()['app_subtitle']);
        $this->assertSame(80.0, app(OdpCapacityService::class)->nearFullThreshold());
        $this->assertSame('critical', $settings->classifyOpticalPower(-28.5));
        $this->assertSame('warning', $settings->classifyOpticalPower(-25.0));
        $this->assertSame('optimal', $settings->classifyOpticalPower(-22.0));
        $this->assertSame(25, $settings->maxSafetyBackups());
        $this->assertSame('dark', $settings->mapDefaults()['basemap']);
        $this->assertSame('odps', $settings->mapDefaults()['layer']);
        $this->assertSame(13, $settings->mapDefaults()['zoom']);

        Livewire::actingAs($admin)
            ->test(OdpForm::class)
            ->assertSet('portCapacity', 16)
            ->assertSet('additionalSplitterRatio', '1:4');

        Livewire::actingAs($admin)
            ->test(PonForm::class)
            ->assertSet('sfpType', 'SFP GPON C++');

        Livewire::actingAs($admin)
            ->test(CustomerForm::class)
            ->assertSet('status', 'active');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'settings.updated',
        ]);
    }

    public function test_rx_critical_threshold_must_be_lower_than_optimal_min(): void
    {
        $admin = $this->createUser('admin');

        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->set('rxOptimalMinDbm', '-25')
            ->set('rxCriticalThresholdDbm', '-24')
            ->call('save')
            ->assertHasErrors(['rxCriticalThresholdDbm']);
    }

    public function test_admin_can_upload_preview_render_and_remove_custom_logo(): void
    {
        Storage::fake('local');
        $admin = $this->createUser('admin');

        // Without custom logo, branding endpoint returns 404
        $this->get(route('branding.logo'))->assertNotFound();

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('custom-logo.png', $tinyPng);

        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->set('appName', 'NOC Custom')
            ->set('logoUpload', $file)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('settings.index'));

        $settings = app(AppSettingsService::class);
        $logoPath = (string) $settings->get('logo_path');
        $this->assertNotSame('', $logoPath);
        Storage::disk('local')->assertExists($logoPath);

        // Logo renders via controller on both dashboard (auth) and login (guest)
        $this->get(route('branding.logo'))->assertOk();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('/branding/logo')->assertSee('NOC Custom');
        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('/branding/logo')->assertSee('Masuk ke NOC Custom');

        // Remove custom logo
        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->call('removeLogo')
            ->assertRedirect(route('settings.index'));

        Storage::disk('local')->assertMissing($logoPath);
        $this->get(route('branding.logo'))->assertNotFound();
    }

    public function test_admin_can_reset_settings_to_defaults_while_keeping_logo(): void
    {
        Storage::fake('local');
        $admin = $this->createUser('admin');
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('keep-logo.png', $tinyPng);

        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->set('appName', 'Temp Name')
            ->set('odpNearFullThresholdPercent', '85')
            ->set('logoUpload', $file)
            ->call('save');

        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->call('resetDefaultsConfirmed')
            ->assertRedirect(route('settings.index'));

        $settings = app(AppSettingsService::class);
        $this->assertSame('SIM FTTH', $settings->branding()['app_name']);
        $this->assertSame(70.0, $settings->nearFullThreshold());
        $this->assertNotNull($settings->logoUrl());
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }
}
