<?php

namespace App\Livewire;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpNote;
use App\Models\OdpPhoto;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Throwable;

class Dashboard extends Component
{
    private const NEAR_FULL_THRESHOLD_PERCENT = 70;

    private const RECENT_ACTIVITY_LIMIT = 8;

    public ?string $loadError = null;

    public string $lastRefreshedAt = '';

    public function mount(): void
    {
        Gate::authorize('view-dashboard');
        $this->lastRefreshedAt = now()->format('d M Y, H:i');
    }

    public function refreshDashboard(): void
    {
        Gate::authorize('view-dashboard');
        $this->loadError = null;
        $this->lastRefreshedAt = now()->format('d M Y, H:i');
    }

    public function render()
    {
        Gate::authorize('view-dashboard');

        $user = Auth::user();
        $primaryRole = $user instanceof User
            ? ($user->getRoleNames()->first() ?? 'pengguna')
            : 'pengguna';

        $capabilities = [
            'viewNetwork' => Gate::allows('view-network'),
            'manageNetwork' => Gate::allows('manage-network'),
            'manageCustomers' => Gate::allows('manage-customers'),
            'viewCapacity' => Gate::allows('view-capacity'),
            'viewActivityLogs' => Gate::allows('view-activity-logs'),
            'manageUsers' => Gate::allows('manage-users'),
            'fieldReports' => Gate::allows('manage-odp-notes') || Gate::allows('manage-odp-photos'),
        ];

        $data = $this->emptyDashboardData($primaryRole, $capabilities);

        try {
            $data = $this->loadDashboardData($primaryRole, $capabilities);
        } catch (Throwable $exception) {
            report($exception);
            $this->loadError = 'Sebagian data dashboard gagal dimuat. Silakan muat ulang halaman.';
        }

        return view('livewire.dashboard', $data)
            ->layout('components.layouts.app', [
                'title' => 'Dashboard',
                'pageTitle' => 'Dashboard',
                'breadcrumbs' => [
                    ['label' => 'Dashboard'],
                ],
            ]);
    }

    /**
     * @param  array<string, bool>  $capabilities
     * @return array<string, mixed>
     */
    private function loadDashboardData(string $primaryRole, array $capabilities): array
    {
        $totalAreas = Area::query()->count();
        $totalOlts = Olt::query()->count();
        $totalPons = Pon::query()->count();
        $totalOdps = Odp::query()->count();

        $customerCounts = Customer::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $activeCustomers = (int) ($customerCounts[CustomerStatus::Active->value] ?? 0);
        $isolatedCustomers = (int) ($customerCounts[CustomerStatus::Isolated->value] ?? 0);
        $inactiveCustomers = (int) ($customerCounts[CustomerStatus::Inactive->value] ?? 0);
        $pendingCustomers = (int) ($customerCounts[CustomerStatus::Pending->value] ?? 0);
        $totalCustomers = $activeCustomers + $isolatedCustomers + $inactiveCustomers + $pendingCustomers;

        $portCounts = OdpPort::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $availablePorts = (int) ($portCounts[OdpPortStatus::Available->value] ?? 0);
        $occupiedPorts = (int) ($portCounts[OdpPortStatus::Occupied->value] ?? 0);
        $reservedPorts = (int) ($portCounts[OdpPortStatus::Reserved->value] ?? 0);
        $damagedPorts = (int) ($portCounts[OdpPortStatus::Damaged->value] ?? 0);
        $totalPorts = $availablePorts + $occupiedPorts + $reservedPorts + $damagedPorts;

        $capacitySummary = $this->loadCapacitySummary();
        $installationTrend = $this->loadInstallationTrend($totalCustomers);

        $userSummary = null;
        if ($capabilities['manageUsers']) {
            $userAgg = User::query()
                ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
                ->first();

            $userSummary = [
                'total' => (int) ($userAgg?->total ?? 0),
                'active' => (int) ($userAgg?->active ?? 0),
            ];
        }

        $recentActivities = collect();
        if ($capabilities['viewActivityLogs']) {
            $recentActivities = ActivityLog::query()
                ->select(['id', 'user_id', 'action', 'subject_type', 'subject_id', 'created_at'])
                ->with('user:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(self::RECENT_ACTIVITY_LIMIT)
                ->get()
                ->map(fn (ActivityLog $log): array => $this->formatActivity($log));
        }

        $fieldSummary = null;
        if ($capabilities['fieldReports'] || $primaryRole === 'teknisi') {
            $fieldSummary = [
                'odpNotesCount' => OdpNote::query()->count(),
                'odpPhotosCount' => OdpPhoto::query()->count(),
                'odpsWithoutCoordinates' => Odp::query()
                    ->where(function ($query): void {
                        $query->whereNull('latitude')->orWhereNull('longitude');
                    })
                    ->count(),
            ];
        }

        return [
            'primaryRole' => $primaryRole,
            'capabilities' => $capabilities,
            'stats' => [
                'totalAreas' => $totalAreas,
                'totalOlts' => $totalOlts,
                'totalPons' => $totalPons,
                'totalOdps' => $totalOdps,
                'totalCustomers' => $totalCustomers,
                'activeCustomers' => $activeCustomers,
                'fullOdps' => $capacitySummary['full'],
                'nearFullOdps' => $capacitySummary['near_full'],
            ],
            'customerBreakdown' => [
                'active' => $activeCustomers,
                'isolated' => $isolatedCustomers,
                'inactive' => $inactiveCustomers,
                'pending' => $pendingCustomers,
            ],
            'portSummary' => [
                'total' => $totalPorts,
                'available' => $availablePorts,
                'occupied' => $occupiedPorts,
                'reserved' => $reservedPorts,
                'damaged' => $damagedPorts,
            ],
            'capacitySummary' => $capacitySummary,
            'installationTrend' => $installationTrend,
            'userSummary' => $userSummary,
            'recentActivities' => $recentActivities,
            'fieldSummary' => $fieldSummary,
            'hasInfrastructureData' => ($totalAreas + $totalOlts + $totalPons + $totalOdps + $totalCustomers) > 0,
        ];
    }

    /**
     * Ringkasan kapasitas ODP sementara berbasis status port fisik.
     *
     * Integrasi penuh (ambang konfigurasi, deteksi anomali data, dan snapshot historis)
     * menunggu implementasi Service Kapasitas pada tahap berikutnya.
     *
     * @return array<string, int>
     */
    private function loadCapacitySummary(): array
    {
        $perOdpQuery = DB::table('odps')
            ->leftJoin('odp_ports', 'odps.id', '=', 'odp_ports.odp_id')
            ->groupBy('odps.id', 'odps.status')
            ->selectRaw(
                'odps.id, odps.status as odp_status, COUNT(odp_ports.id) as total_ports, '.
                'SUM(CASE WHEN odp_ports.status = ? THEN 1 ELSE 0 END) as occupied_ports, '.
                'SUM(CASE WHEN odp_ports.status = ? THEN 1 ELSE 0 END) as available_ports',
                [
                    OdpPortStatus::Occupied->value,
                    OdpPortStatus::Available->value,
                ]
            );

        $summary = DB::query()
            ->fromSub($perOdpQuery, 'odp_stats')
            ->selectRaw(
                'SUM(CASE WHEN odp_status = ? THEN 1 ELSE 0 END) as maintenance_count, '.
                'SUM(CASE WHEN odp_status = ? THEN 1 ELSE 0 END) as inactive_count, '.
                'SUM(CASE WHEN odp_status = ? AND total_ports = 0 THEN 1 ELSE 0 END) as unconfigured_count, '.
                'SUM(CASE WHEN odp_status = ? AND total_ports > 0 AND available_ports = 0 THEN 1 ELSE 0 END) as full_count, '.
                'SUM(CASE WHEN odp_status = ? AND total_ports > 0 AND available_ports > 0 AND (occupied_ports * 100.0 / total_ports) >= ? THEN 1 ELSE 0 END) as near_full_count, '.
                'SUM(CASE WHEN odp_status = ? AND total_ports > 0 AND available_ports > 0 AND (occupied_ports * 100.0 / total_ports) < ? THEN 1 ELSE 0 END) as available_count',
                [
                    OdpStatus::Maintenance->value,
                    OdpStatus::Inactive->value,
                    OdpStatus::Active->value,
                    OdpStatus::Active->value,
                    OdpStatus::Active->value,
                    self::NEAR_FULL_THRESHOLD_PERCENT,
                    OdpStatus::Active->value,
                    self::NEAR_FULL_THRESHOLD_PERCENT,
                ]
            )
            ->first();

        return [
            'available' => (int) ($summary?->available_count ?? 0),
            'near_full' => (int) ($summary?->near_full_count ?? 0),
            'full' => (int) ($summary?->full_count ?? 0),
            'maintenance' => (int) ($summary?->maintenance_count ?? 0),
            'inactive' => (int) ($summary?->inactive_count ?? 0),
            'unconfigured' => (int) ($summary?->unconfigured_count ?? 0),
        ];
    }

    /**
     * @return array{hasData: bool, labels: list<string>, counts: list<int>}
     */
    private function loadInstallationTrend(int $totalCustomers): array
    {
        if ($totalCustomers === 0) {
            return ['hasData' => false, 'labels' => [], 'counts' => []];
        }

        $currentMonth = CarbonImmutable::now()->startOfMonth();
        $startMonth = $currentMonth->subMonths(5);

        $monthExpression = DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', installed_at)"
            : "DATE_FORMAT(installed_at, '%Y-%m')";

        $monthlyCounts = Customer::query()
            ->whereNotNull('installed_at')
            ->whereDate('installed_at', '>=', $startMonth->toDateString())
            ->selectRaw("{$monthExpression} as month_key, COUNT(*) as aggregate")
            ->groupBy('month_key')
            ->pluck('aggregate', 'month_key');

        if ($monthlyCounts->isEmpty()) {
            return ['hasData' => false, 'labels' => [], 'counts' => []];
        }

        $labels = [];
        $counts = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $month = $currentMonth->subMonths($offset);
            $key = $month->format('Y-m');
            $labels[] = $month->translatedFormat('M Y');
            $counts[] = (int) ($monthlyCounts[$key] ?? 0);
        }

        return [
            'hasData' => array_sum($counts) > 0,
            'labels' => $labels,
            'counts' => $counts,
        ];
    }

    /**
     * @return array{user_name: string, activity: string, module: string, time: string, relative_time: string}
     */
    private function formatActivity(ActivityLog $log): array
    {
        $actionLabels = [
            'auth.login' => 'Masuk ke aplikasi',
            'auth.logout' => 'Keluar dari aplikasi',
            'profile.updated' => 'Memperbarui profil',
            'profile.password_changed' => 'Mengubah kata sandi',
            'user.created' => 'Menambahkan pengguna',
            'user.updated' => 'Memperbarui data pengguna',
            'user.password_reset' => 'Mereset kata sandi pengguna',
            'area.created' => 'Menambahkan wilayah',
            'area.updated' => 'Memperbarui wilayah',
            'area.status_toggled' => 'Mengubah status wilayah',
            'area.deleted' => 'Menghapus wilayah',
            'olt.created' => 'Menambahkan OLT',
            'olt.updated' => 'Memperbarui OLT',
            'olt.status_toggled' => 'Mengubah status OLT',
            'olt.deleted' => 'Menghapus OLT',
            'pon.created' => 'Menambahkan PON',
            'pon.updated' => 'Memperbarui PON',
            'pon.status_toggled' => 'Mengubah status PON',
            'pon.deleted' => 'Menghapus PON',
        ];

        $moduleLabels = [
            'auth' => 'Autentikasi',
            'profile' => 'Profil',
            'user' => 'Manajemen Pengguna',
            'area' => 'Wilayah',
            'olt' => 'OLT',
            'pon' => 'PON',
            'odp' => 'ODP',
            'customer' => 'Pelanggan',
            'import' => 'Import/Export',
        ];

        $prefix = strstr($log->action, '.', true) ?: $log->action;
        $subjectBase = $log->subject_type ? class_basename($log->subject_type) : null;

        return [
            'user_name' => $log->user?->name ?? 'Sistem',
            'activity' => $actionLabels[$log->action] ?? $log->action,
            'module' => $moduleLabels[$prefix] ?? ($subjectBase ?? 'Sistem'),
            'time' => $log->created_at?->format('d M Y, H:i') ?? '—',
            'relative_time' => $log->created_at?->diffForHumans() ?? '—',
        ];
    }

    /**
     * @param  array<string, bool>  $capabilities
     * @return array<string, mixed>
     */
    private function emptyDashboardData(string $primaryRole, array $capabilities): array
    {
        return [
            'primaryRole' => $primaryRole,
            'capabilities' => $capabilities,
            'stats' => [
                'totalAreas' => 0,
                'totalOlts' => 0,
                'totalPons' => 0,
                'totalOdps' => 0,
                'totalCustomers' => 0,
                'activeCustomers' => 0,
                'fullOdps' => 0,
                'nearFullOdps' => 0,
            ],
            'customerBreakdown' => [
                'active' => 0,
                'isolated' => 0,
                'inactive' => 0,
                'pending' => 0,
            ],
            'portSummary' => [
                'total' => 0,
                'available' => 0,
                'occupied' => 0,
                'reserved' => 0,
                'damaged' => 0,
            ],
            'capacitySummary' => [
                'available' => 0,
                'near_full' => 0,
                'full' => 0,
                'maintenance' => 0,
                'inactive' => 0,
                'unconfigured' => 0,
            ],
            'installationTrend' => [
                'hasData' => false,
                'labels' => [],
                'counts' => [],
            ],
            'userSummary' => null,
            'recentActivities' => new Collection,
            'fieldSummary' => null,
            'hasInfrastructureData' => false,
        ];
    }
}
