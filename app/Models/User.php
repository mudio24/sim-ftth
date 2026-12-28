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
     * Definisi matriks hak akses granular per menu/modul (Lihat, Tambah, Edit, Hapus, Khusus).
     *
     * @return array<string, list<array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     permissions: array<string, array{key: string, label: string, level: string, requires?: list<string>}>
     * }>>
     */
    public static function permissionMatrix(): array
    {
        return [
            'Infrastruktur Jaringan' => [
                [
                    'key' => 'areas',
                    'label' => 'Wilayah',
                    'description' => 'Data wilayah & daftar desa cakupan layanan.',
                    'permissions' => [
                        'view' => ['key' => 'areas.view', 'label' => 'Lihat Wilayah', 'level' => 'read'],
                        'create' => ['key' => 'areas.create', 'label' => 'Tambah Wilayah', 'level' => 'write', 'requires' => ['areas.view']],
                        'edit' => ['key' => 'areas.edit', 'label' => 'Edit Wilayah & Desa', 'level' => 'write', 'requires' => ['areas.view']],
                        'delete' => ['key' => 'areas.delete', 'label' => 'Hapus Wilayah', 'level' => 'danger', 'requires' => ['areas.view']],
                    ],
                ],
                [
                    'key' => 'pops',
                    'label' => 'POP',
                    'description' => 'Point of Presence / titik distribusi utama.',
                    'permissions' => [
                        'view' => ['key' => 'pops.view', 'label' => 'Lihat POP', 'level' => 'read'],
                        'create' => ['key' => 'pops.create', 'label' => 'Tambah POP', 'level' => 'write', 'requires' => ['pops.view']],
                        'edit' => ['key' => 'pops.edit', 'label' => 'Edit POP', 'level' => 'write', 'requires' => ['pops.view']],
                        'delete' => ['key' => 'pops.delete', 'label' => 'Hapus POP', 'level' => 'danger', 'requires' => ['pops.view']],
                    ],
                ],
                [
                    'key' => 'olts',
                    'label' => 'OLT',
                    'description' => 'Perangkat Optical Line Terminal.',
                    'permissions' => [
                        'view' => ['key' => 'olts.view', 'label' => 'Lihat OLT', 'level' => 'read'],
                        'create' => ['key' => 'olts.create', 'label' => 'Tambah OLT', 'level' => 'write', 'requires' => ['olts.view']],
                        'edit' => ['key' => 'olts.edit', 'label' => 'Edit OLT', 'level' => 'write', 'requires' => ['olts.view']],
                        'delete' => ['key' => 'olts.delete', 'label' => 'Hapus OLT', 'level' => 'danger', 'requires' => ['olts.view']],
                    ],
                ],
                [
                    'key' => 'pons',
                    'label' => 'PON',
                    'description' => 'Port PON & redaman SFP pada OLT.',
                    'permissions' => [
                        'view' => ['key' => 'pons.view', 'label' => 'Lihat PON', 'level' => 'read'],
                        'create' => ['key' => 'pons.create', 'label' => 'Tambah PON', 'level' => 'write', 'requires' => ['pons.view']],
                        'edit' => ['key' => 'pons.edit', 'label' => 'Edit PON & Redaman SFP', 'level' => 'write', 'requires' => ['pons.view']],
                        'delete' => ['key' => 'pons.delete', 'label' => 'Hapus PON', 'level' => 'danger', 'requires' => ['pons.view']],
                    ],
                ],
                [
                    'key' => 'odcs',
                    'label' => 'ODC',
                    'description' => 'Optical Distribution Cabinet.',
                    'permissions' => [
                        'view' => ['key' => 'odcs.view', 'label' => 'Lihat ODC', 'level' => 'read'],
                        'create' => ['key' => 'odcs.create', 'label' => 'Tambah ODC', 'level' => 'write', 'requires' => ['odcs.view']],
                        'edit' => ['key' => 'odcs.edit', 'label' => 'Edit ODC', 'level' => 'write', 'requires' => ['odcs.view']],
                        'delete' => ['key' => 'odcs.delete', 'label' => 'Hapus ODC', 'level' => 'danger', 'requires' => ['odcs.view']],
                    ],
                ],
                [
                    'key' => 'odps',
                    'label' => 'ODP',
                    'description' => 'Optical Distribution Point, kapasitas port & redaman.',
                    'permissions' => [
                        'view' => ['key' => 'odps.view', 'label' => 'Lihat ODP', 'level' => 'read'],
                        'create' => ['key' => 'odps.create', 'label' => 'Tambah ODP', 'level' => 'write', 'requires' => ['odps.view']],
                        'edit' => ['key' => 'odps.edit', 'label' => 'Edit ODP & Redaman', 'level' => 'write', 'requires' => ['odps.view']],
                        'delete' => ['key' => 'odps.delete', 'label' => 'Hapus ODP', 'level' => 'danger', 'requires' => ['odps.view']],
                        'extra' => ['key' => 'odps.ports', 'label' => 'Kelola Port ODP', 'level' => 'write', 'requires' => ['odps.view']],
                    ],
                ],
                [
                    'key' => 'map',
                    'label' => 'Peta Jaringan',
                    'description' => 'Peta GIS lokasi ODP & titik pelanggan.',
                    'permissions' => [
                        'view' => ['key' => 'map.view', 'label' => 'Lihat Peta GIS', 'level' => 'read'],
                    ],
                ],
            ],
            'Pelanggan & Lapangan' => [
                [
                    'key' => 'customers',
                    'label' => 'Data Pelanggan',
                    'description' => 'Master pelanggan, status layanan, RX ONU & port.',
                    'permissions' => [
                        'view' => ['key' => 'customers.view', 'label' => 'Lihat Pelanggan', 'level' => 'read'],
                        'create' => ['key' => 'customers.create', 'label' => 'Tambah Pelanggan', 'level' => 'write', 'requires' => ['customers.view']],
                        'edit' => ['key' => 'customers.edit', 'label' => 'Edit Pelanggan & RX', 'level' => 'write', 'requires' => ['customers.view']],
                        'delete' => ['key' => 'customers.delete', 'label' => 'Nonaktifkan Pelanggan', 'level' => 'danger', 'requires' => ['customers.view']],
                        'extra' => ['key' => 'customers.connection', 'label' => 'Kelola Koneksi Port', 'level' => 'write', 'requires' => ['customers.view', 'odps.view']],
                    ],
                ],
                [
                    'key' => 'odp_field',
                    'label' => 'Lapangan ODP',
                    'description' => 'Catatan kondisi, lapor port rusak & foto dokumentasi.',
                    'permissions' => [
                        'edit' => ['key' => 'manage-odp-notes', 'label' => 'Catatan & Lapor Port Rusak', 'level' => 'write', 'requires' => ['odps.view']],
                        'extra' => ['key' => 'manage-odp-photos', 'label' => 'Foto Dokumentasi ODP', 'level' => 'write', 'requires' => ['odps.view']],
                    ],
                ],
            ],
        ];
    }

    /**
     * Katalog izin non-tabel (Monitoring, Import/Export, dan Administrasi).
     *
     * @return array<string, array<string, array{label: string, description: string, level: string, requires?: list<string>}>>
     */
    public static function permissionExtras(): array
    {
        return [
            'Dashboard & Monitoring' => [
                'view-dashboard' => [
                    'label' => 'Lihat Dashboard',
                    'description' => 'Mengakses halaman ringkasan NOC, grafik, dan telemetri.',
                    'level' => 'read',
                ],
                'view-capacity' => [
                    'label' => 'Monitoring Kapasitas',
                    'description' => 'Melihat status kapasitas dan utilisasi ODP.',
                    'level' => 'read',
                    'requires' => ['odps.view'],
                ],
                'view-connection-history' => [
                    'label' => 'Riwayat Koneksi',
                    'description' => 'Melihat log perpindahan dan pemutusan koneksi pelanggan.',
                    'level' => 'read',
                ],
                'view-activity-logs' => [
                    'label' => 'Riwayat Aktivitas',
                    'description' => 'Melihat catatan audit aktivitas seluruh pengguna.',
                    'level' => 'read',
                ],
            ],
            'Sistem & Administrasi' => [
                'export-data' => [
                    'label' => 'Export Data (Excel & CSV)',
                    'description' => 'Mengunduh laporan data jaringan dan pelanggan dalam format .xlsx.',
                    'level' => 'read',
                ],
                'import-data' => [
                    'label' => 'Import Data (Excel & CSV)',
                    'description' => 'Mengunduh template dan mengimpor data massal via wizard.',
                    'level' => 'write',
                ],
                'manage-sql-backup' => [
                    'label' => 'Backup & Restore SQL',
                    'description' => 'Mengekspor dan mengimpor backup database .sql (berisiko tinggi).',
                    'level' => 'danger',
                ],
                'manage-users' => [
                    'label' => 'Manajemen Pengguna',
                    'description' => 'Mengelola identitas akun pengguna, status aktif, dan reset password.',
                    'level' => 'write',
                ],
                'manage-roles' => [
                    'label' => 'Atur Role & Hak Akses',
                    'description' => 'Mengubah role serta template/custom kredensial hak akses.',
                    'level' => 'danger',
                    'requires' => ['manage-users'],
                ],
                'manage-settings' => [
                    'label' => 'Pengaturan Sistem',
                    'description' => 'Mengakses modul pengaturan aplikasi dan branding.',
                    'level' => 'danger',
                ],
            ],
        ];
    }

    /**
     * Katalog datar seluruh permission key yang terdaftar.
     *
     * @return list<string>
     */
    public static function allPermissionKeys(): array
    {
        $keys = [];
        foreach (self::permissionMatrix() as $rows) {
            foreach ($rows as $row) {
                foreach ($row['permissions'] as $perm) {
                    $keys[] = $perm['key'];
                }
            }
        }
        foreach (self::permissionExtras() as $items) {
            foreach (array_keys($items) as $permKey) {
                $keys[] = $permKey;
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Katalog hak akses per grup (gabungan matriks & sistem) untuk tampilan ringkasan/audit.
     *
     * @return array<string, array<string, array{label: string, description: string, level: string, requires?: list<string>}>>
     */
    public static function permissionGroups(): array
    {
        $groups = self::permissionExtras();
        foreach (self::permissionMatrix() as $groupName => $rows) {
            $items = [];
            foreach ($rows as $row) {
                foreach ($row['permissions'] as $perm) {
                    $items[$perm['key']] = [
                        'label' => $perm['label'],
                        'description' => $row['description'],
                        'level' => $perm['level'],
                        'requires' => $perm['requires'] ?? [],
                    ];
                }
            }
            $groups[$groupName] = $items;
        }

        return $groups;
    }

    /**
     * Peta izin dasar yang disarankan untuk tiap izin turunan.
     *
     * @return array<string, list<string>>
     */
    public static function permissionDependencies(): array
    {
        $deps = [];
        foreach (self::permissionGroups() as $items) {
            foreach ($items as $key => $meta) {
                if (! empty($meta['requires'])) {
                    $deps[$key] = $meta['requires'];
                }
            }
        }

        return $deps;
    }

    /**
     * Label singkat untuk sebuah permission key.
     */
    public static function permissionLabel(string $permission): string
    {
        foreach (self::permissionGroups() as $items) {
            if (isset($items[$permission])) {
                return $items[$permission]['label'];
            }
        }

        return $permission;
    }

    /**
     * Daftar permission key dalam satu baris modul matriks (untuk tombol Full Akses).
     *
     * @return list<string>
     */
    public static function modulePermissionKeys(string $moduleKey): array
    {
        foreach (self::permissionMatrix() as $rows) {
            foreach ($rows as $row) {
                if ($row['key'] === $moduleKey) {
                    return array_values(array_map(
                        static fn (array $perm): string => $perm['key'],
                        $row['permissions']
                    ));
                }
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    public static function networkViewPermissions(): array
    {
        return ['areas.view', 'pops.view', 'olts.view', 'pons.view', 'odcs.view', 'odps.view', 'map.view'];
    }

    /**
     * Hitung perbedaan antara daftar izin terpilih dengan template role tertentu.
     *
     * @param  list<string>  $selected
     * @param  list<string>  $template
     * @return array{added: list<string>, removed: list<string>}
     */
    public static function diffPermissions(array $selected, array $template): array
    {
        $selectedUnique = array_values(array_unique($selected));
        $templateUnique = array_values(array_unique($template));

        return [
            'added' => array_values(array_diff($selectedUnique, $templateUnique)),
            'removed' => array_values(array_diff($templateUnique, $selectedUnique)),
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
