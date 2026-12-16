<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use HasRoles {
        HasRoles::hasPermissionTo as protected spatieHasPermissionTo;
        HasRoles::getAllPermissions as protected spatieGetAllPermissions;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'phone',
        'password',
        'is_active',
        'use_custom_permissions',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'use_custom_permissions' => 'boolean',
        ];
    }

    /**
     * Resolve permission checks using explicit per-user permissions when custom mode is enabled.
     */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        if ($this->use_custom_permissions) {
            $resolved = $this->filterPermission($permission, $guardName);

            return $this->hasDirectPermission($resolved);
        }

        return $this->spatieHasPermissionTo($permission, $guardName);
    }

    /**
     * Return effective permissions for the user (role template or custom override).
     */
    public function getAllPermissions(): Collection
    {
        if ($this->use_custom_permissions) {
            return $this->loadMissing('permissions')->permissions->sort()->values();
        }

        return $this->spatieGetAllPermissions();
    }

    public static function normalizeUsername(?string $value): ?string
    {
        $clean = mb_strtolower(trim((string) $value));

        return $clean === '' ? null : $clean;
    }

    public static function normalizePhone(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', trim((string) $value)) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62') && strlen($digits) >= 10) {
            return '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '8') && strlen($digits) >= 9) {
            return '0'.$digits;
        }

        return $digits;
    }

    public static function findForLogin(string $identifier): ?self
    {
        $raw = trim($identifier);
        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, '@')) {
            return self::query()->where('email', mb_strtolower($raw))->first();
        }

        $username = self::normalizeUsername($raw);
        $phone = self::normalizePhone($raw);

        return self::query()
            ->where(function ($query) use ($username, $phone): void {
                if ($username !== null) {
                    $query->where('username', $username);
                }

                if ($phone !== null && strlen($phone) >= 6) {
                    $query->orWhere('phone', $phone);
                }
            })
            ->first();
    }

    public static function roleLabel(?string $role): string
    {
        return match ($role) {
            'admin' => 'Admin',
            'operator' => 'NOC (Operator)',
            'teknisi' => 'Teknisi',
            null, '' => 'Pengguna',
            default => ucfirst($role),
        };
    }

    public function displayRole(): string
    {
        return self::roleLabel($this->getRoleNames()->first());
    }

    /**
     * Katalog hak akses per modul yang dapat dipilih melalui template role maupun custom per user.
     *
     * @return array<string, array<string, array{label: string, description: string}>>
     */
    public static function permissionGroups(): array
    {
        return [
            'Dashboard & Monitoring' => [
                'view-dashboard' => [
                    'label' => 'Lihat Dashboard',
                    'description' => 'Mengakses halaman ringkasan NOC, grafik, dan telemetri.',
                ],
                'view-capacity' => [
                    'label' => 'Monitoring Kapasitas',
                    'description' => 'Melihat status kapasitas dan utilisasi ODP.',
                ],
                'view-activity-logs' => [
                    'label' => 'Riwayat Aktivitas',
                    'description' => 'Melihat catatan audit aktivitas seluruh pengguna.',
                ],
            ],
            'Infrastruktur Jaringan' => [
                'view-network' => [
                    'label' => 'Lihat Jaringan & Peta',
                    'description' => 'Melihat wilayah, OLT, PON, ODP, port, dan peta GIS.',
                ],
                'manage-network' => [
                    'label' => 'Kelola Jaringan (CRUD)',
                    'description' => 'Membuat, mengubah, menghapus wilayah, OLT, PON, ODP, dan kapasitas port.',
                ],
            ],
            'Pelanggan & Koneksi' => [
                'manage-customers' => [
                    'label' => 'Kelola Pelanggan & Koneksi',
                    'description' => 'Tambah/edit pelanggan, sambungkan/pindah/putus koneksi port ODP.',
                ],
                'view-connection-history' => [
                    'label' => 'Riwayat Koneksi',
                    'description' => 'Melihat log perpindahan dan pemutusan koneksi pelanggan.',
                ],
            ],
            'Lapangan ODP' => [
                'manage-odp-notes' => [
                    'label' => 'Catatan ODP & Lapor Port Rusak',
                    'description' => 'Membuat catatan kondisi ODP dan melaporkan port rusak.',
                ],
                'manage-odp-photos' => [
                    'label' => 'Foto Dokumentasi ODP',
                    'description' => 'Mengunggah dan mengelola foto dokumentasi ODP lapangan.',
                ],
            ],
            'Sistem & Administrasi' => [
                'import-export' => [
                    'label' => 'Import / Export Excel',
                    'description' => 'Mengakses wizard import dan mengunduh export Excel.',
                ],
                'manage-users' => [
                    'label' => 'Manajemen Pengguna',
                    'description' => 'Mengelola akun pengguna, reset password, dan kredensial.',
                ],
                'manage-roles' => [
                    'label' => 'Atur Role & Hak Akses',
                    'description' => 'Mengubah role serta template/custom kredensial hak akses.',
                ],
                'manage-settings' => [
                    'label' => 'Pengaturan Sistem',
                    'description' => 'Mengakses modul pengaturan aplikasi.',
                ],
            ],
        ];
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function connectionHistories(): HasMany
    {
        return $this->hasMany(CustomerConnectionHistory::class, 'performed_by_user_id');
    }

    public function odpNotes(): HasMany
    {
        return $this->hasMany(OdpNote::class);
    }

    public function odpPhotos(): HasMany
    {
        return $this->hasMany(OdpPhoto::class, 'uploaded_by_user_id');
    }
}
