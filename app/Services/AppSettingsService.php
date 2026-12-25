<?php

namespace App\Services;

use App\Enums\CustomerStatus;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AppSettingsService
{
    public const CACHE_KEY = 'app_settings.all';

    public const LOGO_DISK = 'local';

    public const LOGO_DIR = 'branding';

    /** @var array<string, mixed>|null */
    private ?array $memoryCache = null;

    /** @var array<string, bool> */
    private array $explicitKeys = [];

    /**
     * Daftar konfigurasi bawaan aplikasi beserta nilai default.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'app_name' => (string) config('app.name', 'SIM FTTH'),
            'app_subtitle' => 'NOC Command Center',
            'company_name' => 'ISP FTTH Operations',
            'timezone' => (string) config('app.timezone', 'Asia/Jakarta'),
            'logo_path' => '',
            'logo_mime' => '',
            'logo_updated_at' => '',

            'odp_near_full_threshold_percent' => (float) config('ftth.capacity.near_full_threshold_percent', 70),
            'rx_optimal_min_dbm' => -24.0,
            'rx_critical_threshold_dbm' => -27.0,
            'alert_include_full_odp' => true,
            'alert_include_near_full_odp' => true,
            'alert_include_damaged_port' => true,
            'alert_include_critical_rx' => true,

            'default_odp_port_capacity' => 8,
            'default_splitter_ratio' => '1:8',
            'default_sfp_type' => '',
            'default_customer_status' => CustomerStatus::Pending->value,
            'dashboard_auto_refresh_seconds' => 60,

            'map_default_basemap' => 'satellite',
            'map_default_center_lat' => -6.5,
            'map_default_center_lng' => 107.6,
            'map_default_zoom' => 8,
            'map_default_layer' => 'all',

            'max_safety_backups' => 15,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->memoryCache !== null) {
            return $this->memoryCache;
        }

        $defaults = $this->defaults();

        try {
            $raw = Cache::rememberForever(self::CACHE_KEY, function (): array {
                if (! Schema::hasTable('app_settings')) {
                    return [];
                }

                return AppSetting::query()
                    ->pluck('value', 'key')
                    ->all();
            });
        } catch (Throwable) {
            $raw = [];
        }

        $merged = $defaults;
        $this->explicitKeys = [];
        foreach ($defaults as $key => $defaultValue) {
            if (! array_key_exists($key, $raw) || $raw[$key] === null) {
                continue;
            }

            $this->explicitKeys[$key] = true;
            $merged[$key] = $this->castValue($raw[$key], $defaultValue);
        }

        $this->memoryCache = $merged;

        return $merged;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function updateMany(array $values, ?User $actor = null): array
    {
        $defaults = $this->defaults();
        $allowedKeys = array_keys($defaults);
        $changes = [];

        DB::transaction(function () use ($values, $allowedKeys, $defaults, &$changes): void {
            foreach ($values as $key => $value) {
                if (! in_array($key, $allowedKeys, true)) {
                    continue;
                }

                $serialized = $this->serializeValue($value, $defaults[$key]);
                AppSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $serialized],
                );
                $changes[$key] = $serialized;
            }
        });

        $this->clearCache();

        if ($actor && $changes !== []) {
            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'settings.updated',
                'description' => 'Memperbarui konfigurasi pengaturan sistem.',
                'properties' => [
                    'updated_keys' => array_keys($changes),
                ],
            ]);
        }

        return $this->all();
    }

    public function updateLogo(UploadedFile $file, ?User $actor = null): string
    {
        $previousPath = (string) $this->get('logo_path', '');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        if (! in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            $extension = 'png';
        }

        $filename = 'logo-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$extension;
        $storedPath = $file->storeAs(self::LOGO_DIR, $filename, self::LOGO_DISK);
        $mimeType = $file->getMimeType() ?: match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        $this->updateMany([
            'logo_path' => $storedPath,
            'logo_mime' => $mimeType,
            'logo_updated_at' => (string) time(),
        ]);

        if ($previousPath !== '' && $previousPath !== $storedPath) {
            $disk = Storage::disk(self::LOGO_DISK);
            if ($disk->exists($previousPath)) {
                $disk->delete($previousPath);
            }
        }
        $this->clearPwaIconCache();

        if ($actor) {
            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'settings.logo_updated',
                'description' => 'Mengunggah logo kustom aplikasi.',
                'properties' => [
                    'path' => $storedPath,
                    'mime' => $mimeType,
                ],
            ]);
        }

        return $storedPath;
    }

    public function removeLogo(?User $actor = null): void
    {
        $previousPath = (string) $this->get('logo_path', '');
        if ($previousPath !== '') {
            $disk = Storage::disk(self::LOGO_DISK);
            if ($disk->exists($previousPath)) {
                $disk->delete($previousPath);
            }
        }
        $this->clearPwaIconCache();

        $this->updateMany([
            'logo_path' => '',
            'logo_mime' => '',
            'logo_updated_at' => '',
        ]);

        if ($actor) {
            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'settings.logo_removed',
                'description' => 'Menghapus logo kustom dan mengembalikan ikon bawaan.',
            ]);
        }
    }

    private function clearPwaIconCache(): void
    {
        try {
            Storage::disk(self::LOGO_DISK)->deleteDirectory(self::LOGO_DIR.'/pwa-cache');
        } catch (Throwable) {
            // Safe ignore if cache directory is unavailable.
        }
    }

    public function resetDefaults(?User $actor = null, bool $keepLogo = true): void
    {
        $logoKeys = ['logo_path', 'logo_mime', 'logo_updated_at'];

        DB::transaction(function () use ($keepLogo, $logoKeys): void {
            $query = AppSetting::query();
            if ($keepLogo) {
                $query->whereNotIn('key', $logoKeys);
            }
            $query->delete();
        });

        if (! $keepLogo) {
            $this->removeLogo($actor);
        } else {
            $this->clearCache();
        }

        if ($actor) {
            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'settings.reset',
                'description' => 'Mengembalikan pengaturan aplikasi ke nilai bawaan.',
            ]);
        }
    }

    public function logoUrl(): ?string
    {
        $path = trim((string) $this->get('logo_path', ''));
        if ($path === '') {
            return null;
        }

        try {
            if (! Storage::disk(self::LOGO_DISK)->exists($path)) {
                return null;
            }
        } catch (Throwable) {
            return null;
        }

        $version = trim((string) $this->get('logo_updated_at', ''));

        return route('branding.logo', $version !== '' ? ['v' => $version] : []);
    }

    /**
     * @return array{app_name: string, app_subtitle: string, company_name: string, logo_url: ?string, logo_mime: string}
     */
    public function branding(): array
    {
        $all = $this->all();

        return [
            'app_name' => trim((string) $all['app_name']) ?: 'SIM FTTH',
            'app_subtitle' => trim((string) $all['app_subtitle']) ?: 'NOC Command Center',
            'company_name' => trim((string) $all['company_name']) ?: 'ISP FTTH Operations',
            'logo_url' => $this->logoUrl(),
            'logo_mime' => trim((string) ($all['logo_mime'] ?? '')) ?: 'image/png',
        ];
    }

    public function nearFullThreshold(): float
    {
        $all = $this->all();
        if (! isset($this->explicitKeys['odp_near_full_threshold_percent'])) {
            $value = (float) config('ftth.capacity.near_full_threshold_percent', 70.0);

            return max(10.0, min(99.0, $value));
        }

        return max(10.0, min(99.0, (float) ($all['odp_near_full_threshold_percent'] ?? 70.0)));
    }

    public function rxOptimalMin(): float
    {
        return (float) $this->get('rx_optimal_min_dbm', -24.0);
    }

    public function rxCriticalThreshold(): float
    {
        $optimal = $this->rxOptimalMin();
        $critical = (float) $this->get('rx_critical_threshold_dbm', -27.0);

        return min($critical, $optimal - 0.5);
    }

    public function classifyOpticalPower(?float $dbm): string
    {
        if ($dbm === null) {
            return 'unknown';
        }

        if ($dbm >= $this->rxOptimalMin()) {
            return 'optimal';
        }

        if ($dbm >= $this->rxCriticalThreshold()) {
            return 'warning';
        }

        return 'critical';
    }

    /**
     * @return array{full_odp: bool, near_full_odp: bool, damaged_port: bool, critical_rx: bool}
     */
    public function alertFlags(): array
    {
        $all = $this->all();

        return [
            'full_odp' => (bool) $all['alert_include_full_odp'],
            'near_full_odp' => (bool) $all['alert_include_near_full_odp'],
            'damaged_port' => (bool) $all['alert_include_damaged_port'],
            'critical_rx' => (bool) $all['alert_include_critical_rx'],
        ];
    }

    public function defaultOdpPortCapacity(): int
    {
        return max(1, min(128, (int) $this->get('default_odp_port_capacity', 8)));
    }

    public function defaultSplitterRatio(): string
    {
        return trim((string) $this->get('default_splitter_ratio', '1:8')) ?: '1:8';
    }

    public function defaultSfpType(): string
    {
        return trim((string) $this->get('default_sfp_type', ''));
    }

    public function defaultCustomerStatus(): string
    {
        $status = (string) $this->get('default_customer_status', CustomerStatus::Pending->value);

        return in_array($status, [CustomerStatus::Pending->value, CustomerStatus::Active->value], true)
            ? $status
            : CustomerStatus::Pending->value;
    }

    public function dashboardAutoRefreshSeconds(): int
    {
        $seconds = (int) $this->get('dashboard_auto_refresh_seconds', 60);

        return in_array($seconds, [0, 30, 60, 120], true) ? $seconds : 60;
    }

    /**
     * @return array{basemap: string, lat: float, lng: float, zoom: int, layer: string}
     */
    public function mapDefaults(): array
    {
        $all = $this->all();
        $basemap = in_array($all['map_default_basemap'], ['satellite', 'roadmap', 'esri', 'street', 'dark'], true)
            ? (string) $all['map_default_basemap']
            : 'satellite';
        $layer = in_array($all['map_default_layer'], ['all', 'odps', 'customers'], true)
            ? (string) $all['map_default_layer']
            : 'all';

        return [
            'basemap' => $basemap,
            'lat' => max(-90.0, min(90.0, (float) $all['map_default_center_lat'])),
            'lng' => max(-180.0, min(180.0, (float) $all['map_default_center_lng'])),
            'zoom' => max(4, min(18, (int) $all['map_default_zoom'])),
            'layer' => $layer,
        ];
    }

    public function maxSafetyBackups(): int
    {
        return max(3, min(50, (int) $this->get('max_safety_backups', 15)));
    }

    public function clearCache(): void
    {
        $this->memoryCache = null;
        $this->explicitKeys = [];

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Ignore cache driver exceptions during bootstrap.
        }
    }

    private function castValue(string $raw, mixed $default): mixed
    {
        if (is_bool($default)) {
            return in_array(strtolower($raw), ['1', 'true', 'yes', 'on'], true);
        }

        if (is_int($default)) {
            return (int) $raw;
        }

        if (is_float($default)) {
            return (float) $raw;
        }

        return $raw;
    }

    private function serializeValue(mixed $value, mixed $default): string
    {
        if (is_bool($default)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if ($value === null) {
            return '';
        }

        return (string) $value;
    }
}
