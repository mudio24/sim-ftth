<?php

namespace App\Livewire\Settings;

use App\Enums\CustomerStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPhoto;
use App\Services\AppSettingsService;
use App\Services\SqlBackupService;
use App\Support\CoordinateParser;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

class Index extends Component
{
    use WithFileUploads;

    public string $activeSection = 'branding';

    // 1. Identitas & Custom Logo
    public string $appName = 'SIM FTTH';

    public string $appSubtitle = 'NOC Command Center';

    public string $companyName = 'ISP FTTH Operations';

    public string $timezone = 'Asia/Jakarta';

    /** @var TemporaryUploadedFile|null */
    public $logoUpload = null;

    // 2. Ambang Batas Jaringan & Alarm NOC
    public string $odpNearFullThresholdPercent = '70';

    public string $rxOptimalMinDbm = '-24';

    public string $rxCriticalThresholdDbm = '-27';

    public bool $alertIncludeFullOdp = true;

    public bool $alertIncludeNearFullOdp = true;

    public bool $alertIncludeDamagedPort = true;

    public bool $alertIncludeCriticalRx = true;

    // 3. Default Input & Dashboard
    public string $defaultOdpPortCapacity = '8';

    public string $defaultSplitterRatio = '1:8';

    public string $defaultSfpType = '';

    public string $defaultCustomerStatus = 'pending';

    public string $dashboardAutoRefreshSeconds = '60';

    // 4. Default Peta Jaringan (GIS)
    public string $mapDefaultBasemap = 'satellite';

    public string $mapDefaultLayer = 'all';

    public string $mapDefaultCoordinates = '-6.5, 107.6';

    public string $mapDefaultZoom = '8';

    // 5. Pemeliharaan & Backup
    public string $maxSafetyBackups = '15';

    public bool $confirmResetModal = false;

    public function mount(AppSettingsService $settings): void
    {
        Gate::authorize('manage-settings');
        $this->fillFromService($settings);
    }

    public function updatedLogoUpload(): void
    {
        Gate::authorize('manage-settings');

        $this->validateOnly('logoUpload', [
            'logoUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'logoUpload.image' => 'File logo harus berupa gambar valid.',
            'logoUpload.mimes' => 'Format logo harus PNG, JPG, JPEG, atau WebP.',
            'logoUpload.max' => 'Ukuran file logo maksimal 2 MB.',
        ]);
    }

    public function save(AppSettingsService $settings): mixed
    {
        Gate::authorize('manage-settings');

        try {
            $parsedCoords = CoordinateParser::parse(
                $this->mapDefaultCoordinates,
                true,
                'Koordinat pusat peta default wajib diisi.'
            );
        } catch (ValidationException $exception) {
            $messages = $exception->errors();
            throw ValidationException::withMessages([
                'mapDefaultCoordinates' => $messages['coordinates'][0] ?? 'Format koordinat pusat peta tidak valid.',
            ]);
        }

        $validated = Validator::make([
            'appName' => trim($this->appName),
            'appSubtitle' => trim($this->appSubtitle),
            'companyName' => trim($this->companyName),
            'timezone' => $this->timezone,
            'logoUpload' => $this->logoUpload,
            'odpNearFullThresholdPercent' => str_replace(',', '.', trim($this->odpNearFullThresholdPercent)),
            'rxOptimalMinDbm' => str_replace(',', '.', trim($this->rxOptimalMinDbm)),
            'rxCriticalThresholdDbm' => str_replace(',', '.', trim($this->rxCriticalThresholdDbm)),
            'defaultOdpPortCapacity' => trim($this->defaultOdpPortCapacity),
            'defaultSplitterRatio' => trim($this->defaultSplitterRatio),
            'defaultSfpType' => trim($this->defaultSfpType),
            'defaultCustomerStatus' => $this->defaultCustomerStatus,
            'dashboardAutoRefreshSeconds' => $this->dashboardAutoRefreshSeconds,
            'mapDefaultBasemap' => $this->mapDefaultBasemap,
            'mapDefaultLayer' => $this->mapDefaultLayer,
            'mapDefaultZoom' => trim($this->mapDefaultZoom),
            'maxSafetyBackups' => trim($this->maxSafetyBackups),
        ], [
            'appName' => ['required', 'string', 'max:60'],
            'appSubtitle' => ['required', 'string', 'max:80'],
            'companyName' => ['required', 'string', 'max:100'],
            'timezone' => ['required', Rule::in(array_keys($this->timezoneOptions()))],
            'logoUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'odpNearFullThresholdPercent' => ['required', 'numeric', 'min:50', 'max:95'],
            'rxOptimalMinDbm' => ['required', 'numeric', 'between:-35,-5'],
            'rxCriticalThresholdDbm' => ['required', 'numeric', 'between:-45,-10'],
            'defaultOdpPortCapacity' => ['required', 'integer', 'min:1', 'max:128'],
            'defaultSplitterRatio' => ['required', 'string', 'max:20'],
            'defaultSfpType' => ['nullable', 'string', 'max:64'],
            'defaultCustomerStatus' => ['required', Rule::in([CustomerStatus::Pending->value, CustomerStatus::Active->value])],
            'dashboardAutoRefreshSeconds' => ['required', Rule::in(['0', '30', '60', '120'])],
            'mapDefaultBasemap' => ['required', Rule::in(['satellite', 'roadmap', 'esri', 'street', 'dark'])],
            'mapDefaultLayer' => ['required', Rule::in(['all', 'odps', 'customers'])],
            'mapDefaultZoom' => ['required', 'integer', 'min:4', 'max:18'],
            'maxSafetyBackups' => ['required', 'integer', 'min:3', 'max:50'],
        ], [
            'appName.required' => 'Nama aplikasi wajib diisi.',
            'appSubtitle.required' => 'Subjudul NOC wajib diisi.',
            'companyName.required' => 'Nama perusahaan/ISP wajib diisi.',
            'logoUpload.image' => 'Logo harus berupa file gambar.',
            'logoUpload.mimes' => 'Format logo hanya mendukung PNG, JPG, JPEG, atau WebP.',
            'logoUpload.max' => 'Ukuran logo maksimal 2 MB.',
            'odpNearFullThresholdPercent.min' => 'Ambang ODP hampir penuh minimal 50%.',
            'odpNearFullThresholdPercent.max' => 'Ambang ODP hampir penuh maksimal 95%.',
        ])->validate();

        if ((float) $validated['rxCriticalThresholdDbm'] >= (float) $validated['rxOptimalMinDbm']) {
            throw ValidationException::withMessages([
                'rxCriticalThresholdDbm' => 'Batas RX kritis harus lebih kecil (lebih negatif) daripada batas RX optimal (contoh: kritis -27, optimal -24).',
            ]);
        }

        $actor = Auth::user();

        if ($this->logoUpload instanceof TemporaryUploadedFile) {
            $settings->updateLogo($this->logoUpload, $actor);
            $this->logoUpload = null;
        }

        $settings->updateMany([
            'app_name' => $validated['appName'],
            'app_subtitle' => $validated['appSubtitle'],
            'company_name' => $validated['companyName'],
            'timezone' => $validated['timezone'],
            'odp_near_full_threshold_percent' => (float) $validated['odpNearFullThresholdPercent'],
            'rx_optimal_min_dbm' => (float) $validated['rxOptimalMinDbm'],
            'rx_critical_threshold_dbm' => (float) $validated['rxCriticalThresholdDbm'],
            'alert_include_full_odp' => $this->alertIncludeFullOdp,
            'alert_include_near_full_odp' => $this->alertIncludeNearFullOdp,
            'alert_include_damaged_port' => $this->alertIncludeDamagedPort,
            'alert_include_critical_rx' => $this->alertIncludeCriticalRx,
            'default_odp_port_capacity' => (int) $validated['defaultOdpPortCapacity'],
            'default_splitter_ratio' => $validated['defaultSplitterRatio'],
            'default_sfp_type' => $validated['defaultSfpType'],
            'default_customer_status' => $validated['defaultCustomerStatus'],
            'dashboard_auto_refresh_seconds' => (int) $validated['dashboardAutoRefreshSeconds'],
            'map_default_basemap' => $validated['mapDefaultBasemap'],
            'map_default_layer' => $validated['mapDefaultLayer'],
            'map_default_center_lat' => (float) $parsedCoords['latitude'],
            'map_default_center_lng' => (float) $parsedCoords['longitude'],
            'map_default_zoom' => (int) $validated['mapDefaultZoom'],
            'max_safety_backups' => (int) $validated['maxSafetyBackups'],
        ], $actor);

        session()->flash('status', 'Pengaturan sistem berhasil disimpan.');

        return redirect()->route('settings.index');
    }

    public function removeLogo(AppSettingsService $settings): mixed
    {
        Gate::authorize('manage-settings');

        $settings->removeLogo(Auth::user());
        $this->logoUpload = null;

        session()->flash('status', 'Logo kustom berhasil dihapus dan dikembalikan ke ikon bawaan.');

        return redirect()->route('settings.index');
    }

    public function detectMapCenterFromData(): void
    {
        Gate::authorize('manage-settings');

        $avgOdp = Odp::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->selectRaw('AVG(latitude) as avg_lat, AVG(longitude) as avg_lng, COUNT(*) as total')
            ->first();

        $lat = $avgOdp?->total > 0 ? (float) $avgOdp->avg_lat : null;
        $lng = $avgOdp?->total > 0 ? (float) $avgOdp->avg_lng : null;

        if ($lat === null || $lng === null) {
            $avgCust = Customer::query()
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->selectRaw('AVG(latitude) as avg_lat, AVG(longitude) as avg_lng, COUNT(*) as total')
                ->first();

            if ($avgCust?->total > 0) {
                $lat = (float) $avgCust->avg_lat;
                $lng = (float) $avgCust->avg_lng;
            }
        }

        if ($lat === null || $lng === null) {
            $this->dispatch('toast', type: 'error', message: 'Belum ada data ODP atau pelanggan berkoordinat GPS untuk dihitung titik tengahnya.');

            return;
        }

        $this->mapDefaultCoordinates = number_format($lat, 6, '.', '').', '.number_format($lng, 6, '.', '');
        $this->mapDefaultZoom = '12';
        $this->dispatch('toast', type: 'status', message: 'Titik tengah koordinat diisi otomatis dari data GPS jaringan. Klik Simpan untuk menerapkan.');
    }

    public function clearApplicationCache(AppSettingsService $settings): void
    {
        Gate::authorize('manage-settings');

        $settings->clearCache();

        try {
            Artisan::call('view:clear');
        } catch (Throwable) {
            // Safe ignore in restricted host setups.
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'settings.cache_cleared',
            'description' => 'Membersihkan cache konfigurasi dan view Blade aplikasi.',
        ]);

        $this->dispatch('toast', type: 'status', message: 'Cache pengaturan & template tampilan berhasil dibersihkan.');
    }

    public function requestResetDefaults(): void
    {
        Gate::authorize('manage-settings');
        $this->confirmResetModal = true;
    }

    public function cancelResetDefaults(): void
    {
        $this->confirmResetModal = false;
    }

    public function resetDefaultsConfirmed(AppSettingsService $settings): mixed
    {
        Gate::authorize('manage-settings');

        $settings->resetDefaults(Auth::user(), keepLogo: true);
        $this->confirmResetModal = false;

        session()->flash('status', 'Pengaturan sistem berhasil dikembalikan ke nilai bawaan (logo kustom dipertahankan).');

        return redirect()->route('settings.index');
    }

    /**
     * @return array<string, string>
     */
    public function timezoneOptions(): array
    {
        return [
            'Asia/Jakarta' => 'Asia/Jakarta (WIB · UTC+7)',
            'Asia/Makassar' => 'Asia/Makassar (WITA · UTC+8)',
            'Asia/Jayapura' => 'Asia/Jayapura (WIT · UTC+9)',
            'UTC' => 'UTC (Coordinated Universal Time)',
        ];
    }

    public function render(AppSettingsService $settings, SqlBackupService $sqlBackup)
    {
        Gate::authorize('manage-settings');

        $currentBranding = $settings->branding();

        $logoPreviewUrl = $currentBranding['logo_url'];
        if ($this->logoUpload instanceof TemporaryUploadedFile) {
            try {
                $logoPreviewUrl = $this->logoUpload->temporaryUrl();
            } catch (Throwable) {
                $logoPreviewUrl = $currentBranding['logo_url'];
            }
        }

        $systemInfo = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'db_connection' => DB::connection()->getDriverName(),
            'activity_logs_count' => ActivityLog::query()->count(),
            'odp_photos_count' => OdpPhoto::query()->count(),
            'safety_backups_count' => count($sqlBackup->listSafetyBackups()),
            'storage_writable' => is_writable(storage_path('app')),
        ];

        return view('livewire.settings.index', [
            'currentBranding' => $currentBranding,
            'logoPreviewUrl' => $logoPreviewUrl,
            'hasCustomLogo' => $currentBranding['logo_url'] !== null,
            'timezoneOptions' => $this->timezoneOptions(),
            'systemInfo' => $systemInfo,
        ])->layout('components.layouts.app', [
            'title' => 'Pengaturan Sistem',
            'pageTitle' => 'Pengaturan Sistem',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pengaturan Sistem'],
            ],
        ]);
    }

    private function fillFromService(AppSettingsService $settings): void
    {
        $all = $settings->all();

        $this->appName = (string) $all['app_name'];
        $this->appSubtitle = (string) $all['app_subtitle'];
        $this->companyName = (string) $all['company_name'];
        $this->timezone = (string) $all['timezone'];

        $this->odpNearFullThresholdPercent = (string) $all['odp_near_full_threshold_percent'];
        $this->rxOptimalMinDbm = (string) $all['rx_optimal_min_dbm'];
        $this->rxCriticalThresholdDbm = (string) $all['rx_critical_threshold_dbm'];
        $this->alertIncludeFullOdp = (bool) $all['alert_include_full_odp'];
        $this->alertIncludeNearFullOdp = (bool) $all['alert_include_near_full_odp'];
        $this->alertIncludeDamagedPort = (bool) $all['alert_include_damaged_port'];
        $this->alertIncludeCriticalRx = (bool) $all['alert_include_critical_rx'];

        $this->defaultOdpPortCapacity = (string) $all['default_odp_port_capacity'];
        $this->defaultSplitterRatio = (string) $all['default_splitter_ratio'];
        $this->defaultSfpType = (string) $all['default_sfp_type'];
        $this->defaultCustomerStatus = (string) $all['default_customer_status'];
        $this->dashboardAutoRefreshSeconds = (string) $all['dashboard_auto_refresh_seconds'];

        $map = $settings->mapDefaults();
        $this->mapDefaultBasemap = $map['basemap'];
        $this->mapDefaultLayer = $map['layer'];
        $this->mapDefaultCoordinates = CoordinateParser::format($map['lat'], $map['lng']);
        $this->mapDefaultZoom = (string) $map['zoom'];

        $this->maxSafetyBackups = (string) $all['max_safety_backups'];
    }
}
