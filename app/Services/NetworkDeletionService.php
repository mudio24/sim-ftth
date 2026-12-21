<?php

namespace App\Services;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Customer;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\OdpCapacityHistory;
use App\Models\OdpNote;
use App\Models\OdpPhoto;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\OpticalPowerHistory;
use App\Models\Pon;
use App\Models\Pop;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class NetworkDeletionService
{
    /**
     * Kumpulkan ringkasan relasi yang akan terdampak saat menghapus entitas jaringan.
     *
     * @param  list<string>  $selectedOptions
     * @return array{
     *     entity_type: string,
     *     entity_label: string,
     *     name: string,
     *     code: string,
     *     can_cascade: bool,
     *     auto_selected: list<string>,
     *     items: list<array{
     *         key: string,
     *         label: string,
     *         count: int,
     *         description: string,
     *         tone: string,
     *         required: bool,
     *         exclusive_group: ?string,
     *         parent_key: ?string
     *     }>,
     *     has_blocking_items: bool
     * }
     */
    public function inspect(Model $target, User $actor, array $selectedOptions = []): array
    {
        $meta = $this->entityMeta($target);
        $isAdmin = $actor->hasRole('admin');
        $raw = $this->computeScope($target, $selectedOptions);
        $items = $this->buildItems($meta['type'], $raw['counts'], $selectedOptions);
        $blockingItems = array_values(array_filter($items, fn (array $item): bool => $item['required'] && $item['count'] > 0));

        // ODP kosong yang hanya memiliki riwayat kapasitas otomatis boleh langsung dicentang default
        $autoSelected = [];
        if ($meta['type'] === 'odp'
            && $raw['counts']['ports'] === 0
            && $raw['counts']['notes'] === 0
            && $raw['counts']['photos'] === 0
            && $raw['counts']['detach_customers'] === 0
            && $raw['counts']['connection_histories'] === 0
            && $raw['counts']['optical_histories'] === 0
            && $raw['counts']['capacity_histories'] > 0
        ) {
            $autoSelected = ['capacity_histories'];
        }

        return [
            'entity_type' => $meta['type'],
            'entity_label' => $meta['label'],
            'name' => $meta['name'],
            'code' => $meta['code'],
            'can_cascade' => $isAdmin,
            'auto_selected' => $autoSelected,
            'items' => $items,
            'has_blocking_items' => $blockingItems !== [],
        ];
    }

    /**
     * Hapus entitas jaringan beserta hanya data relasi yang secara eksplisit dicentang.
     *
     * @param  list<string>  $selectedOptions
     * @return array<string, int>
     */
    public function delete(Model $target, User $actor, array $selectedOptions = []): array
    {
        $selected = array_values(array_unique(array_filter($selectedOptions, fn ($item): bool => is_string($item) && $item !== '')));
        $photosToDelete = [];

        $deletedCounts = DB::transaction(function () use ($target, $actor, $selected, &$photosToDelete): array {
            $locked = $this->lockTarget($target);
            $meta = $this->entityMeta($locked);
            $type = $meta['type'];
            $isAdmin = $actor->hasRole('admin');

            $raw = $this->computeScope($locked, $selected);
            $counts = $raw['counts'];
            $ids = $raw['ids'];

            // Cek apakah ini kasus ODP kosong yang hanya memiliki snapshot kapasitas otomatis
            $isEmptyOdpWithOnlyCapacityHistory = $type === 'odp'
                && $counts['ports'] === 0
                && $counts['notes'] === 0
                && $counts['photos'] === 0
                && $counts['detach_customers'] === 0
                && $counts['connection_histories'] === 0
                && $counts['optical_histories'] === 0
                && $counts['capacity_histories'] > 0;

            $hasAnyRealBlocker = $this->hasRealBlockers($type, $counts);

            if (! $isAdmin && ($hasAnyRealBlocker || ($counts['capacity_histories'] > 0 && ! $isEmptyOdpWithOnlyCapacityHistory))) {
                throw new DomainException($this->nonAdminMessage($type));
            }

            if ($selected !== [] && ! $isAdmin && ! ($isEmptyOdpWithOnlyCapacityHistory && $selected === ['capacity_histories'])) {
                throw new DomainException('Penghapusan data beserta relasi terkait hanya dapat dilakukan oleh Admin.');
            }

            // Validasi bahwa tidak ada konflik pilihan eksklusif pada POP / ODC
            if ($type === 'pop' && in_array('detach_olts', $selected, true) && in_array('olts', $selected, true)) {
                throw new DomainException('Pilih salah satu tindakan untuk OLT: lepas tautan atau hapus permanen.');
            }

            if ($type === 'odc' && in_array('detach_odps', $selected, true) && in_array('odps', $selected, true)) {
                throw new DomainException('Pilih salah satu tindakan untuk ODP: lepas tautan atau hapus permanen.');
            }

            // Validasi seluruh relasi wajib yang masih ada dan belum dicentang
            $missing = $this->findMissingRequiredOptions($type, $counts, $selected);
            if ($missing !== []) {
                if ($selected === []) {
                    throw new DomainException($this->defaultBlockingMessage($type, $missing));
                }

                $labels = array_map(fn (array $item): string => "{$item['label']} ({$item['count']})", $missing);
                throw new DomainException('Centang opsi data berikut untuk melanjutkan penghapusan: '.implode(', ', $labels).'.');
            }

            $deleted = [];

            // 1. Riwayat koneksi pelanggan (hapus sebelum port / pelanggan)
            if (in_array('connection_histories', $selected, true) && ($ids['port_ids']->isNotEmpty() || $ids['area_customer_ids']->isNotEmpty())) {
                $query = DB::table('customer_connection_histories');
                $query->where(function ($sub) use ($ids, $type): void {
                    $applied = false;
                    if ($ids['port_ids']->isNotEmpty()) {
                        $sub->whereIn('old_odp_port_id', $ids['port_ids'])
                            ->orWhereIn('new_odp_port_id', $ids['port_ids']);
                        $applied = true;
                    }
                    if ($type === 'area' && $ids['area_customer_ids']->isNotEmpty()) {
                        if ($applied) {
                            $sub->orWhereIn('customer_id', $ids['area_customer_ids']);
                        } else {
                            $sub->whereIn('customer_id', $ids['area_customer_ids']);
                        }
                    }
                });
                $deleted['connection_histories'] = $query->delete();
            }

            // 2. Pelanggan (detach untuk perangkat; forceDelete hanya untuk Wilayah bila dicentang)
            if ($type === 'area' && in_array('customers', $selected, true) && $ids['area_customer_ids']->isNotEmpty()) {
                // Lepas port milik wilayah LAIN bila ada pelanggan wilayah ini yang menumpang port luar
                $externalPortIds = Customer::withTrashed()
                    ->whereIn('id', $ids['area_customer_ids'])
                    ->whereNotNull('odp_port_id')
                    ->whereNotIn('odp_port_id', $ids['port_ids'])
                    ->pluck('odp_port_id');

                if ($externalPortIds->isNotEmpty()) {
                    OdpPort::query()
                        ->whereIn('id', $externalPortIds)
                        ->update(['status' => OdpPortStatus::Available->value]);
                }

                $deleted['customers'] = Customer::withTrashed()
                    ->whereIn('id', $ids['area_customer_ids'])
                    ->forceDelete();
            } elseif (in_array('detach_customers', $selected, true) && $ids['attached_customer_ids']->isNotEmpty()) {
                Customer::withTrashed()
                    ->whereIn('id', $ids['attached_customer_ids'])
                    ->where('status', CustomerStatus::Active->value)
                    ->update(['odp_port_id' => null, 'status' => CustomerStatus::Inactive->value]);

                Customer::withTrashed()
                    ->whereIn('id', $ids['attached_customer_ids'])
                    ->whereNotNull('odp_port_id')
                    ->update(['odp_port_id' => null]);

                $deleted['detach_customers'] = $ids['attached_customer_ids']->count();
            }

            // 3. Riwayat redaman optik (opsional; jika tidak dicentang FK diset NULL)
            if (in_array('optical_histories', $selected, true) && $ids['optical_history_ids']->isNotEmpty()) {
                $deleted['optical_histories'] = OpticalPowerHistory::query()
                    ->whereIn('id', $ids['optical_history_ids'])
                    ->delete();
            }

            // 4. Foto ODP (termasuk soft-deleted) + antre hapus file di Storage setelah commit
            if (in_array('photos', $selected, true) && $ids['all_odp_ids']->isNotEmpty()) {
                $photos = OdpPhoto::withTrashed()
                    ->whereIn('odp_id', $ids['all_odp_ids'])
                    ->get(['id', 'storage_disk', 'path']);

                foreach ($photos as $photo) {
                    if ($photo->path) {
                        $photosToDelete[] = [
                            'disk' => $photo->storage_disk ?: 'local',
                            'path' => $photo->path,
                        ];
                    }
                }

                $deleted['photos'] = OdpPhoto::withTrashed()
                    ->whereIn('odp_id', $ids['all_odp_ids'])
                    ->forceDelete();
            }

            // 5. Catatan ODP
            if (in_array('notes', $selected, true) && $ids['all_odp_ids']->isNotEmpty()) {
                $deleted['notes'] = OdpNote::query()
                    ->whereIn('odp_id', $ids['all_odp_ids'])
                    ->delete();
            }

            // 6. Riwayat kapasitas ODP
            if (in_array('capacity_histories', $selected, true) && $ids['all_odp_ids']->isNotEmpty()) {
                $deleted['capacity_histories'] = OdpCapacityHistory::query()
                    ->whereIn('odp_id', $ids['all_odp_ids'])
                    ->delete();
            }

            // 7. Port ODP
            if (in_array('ports', $selected, true) && $ids['port_ids']->isNotEmpty()) {
                $deleted['ports'] = OdpPort::query()
                    ->whereIn('id', $ids['port_ids'])
                    ->delete();
            }

            // 8. ODP (detach dari ODC atau hapus permanen)
            if ($type === 'odc' && in_array('detach_odps', $selected, true) && $ids['direct_odp_ids']->isNotEmpty()) {
                $deleted['detach_odps'] = Odp::query()
                    ->whereIn('id', $ids['direct_odp_ids'])
                    ->update(['odc_id' => null]);
            } elseif (in_array('odps', $selected, true) && $ids['odp_ids']->isNotEmpty()) {
                $deleted['odps'] = Odp::query()
                    ->whereIn('id', $ids['odp_ids'])
                    ->delete();
            } elseif ($type === 'odp') {
                // Target adalah ODP itu sendiri; akan dihapus pada langkah akhir
            }

            // 9. ODC
            if (in_array('odcs', $selected, true) && $ids['odc_ids']->isNotEmpty()) {
                $deleted['odcs'] = Odc::query()
                    ->whereIn('id', $ids['odc_ids'])
                    ->delete();
            }

            // 10. PON
            if (in_array('pons', $selected, true) && $ids['pon_ids']->isNotEmpty()) {
                $deleted['pons'] = Pon::query()
                    ->whereIn('id', $ids['pon_ids'])
                    ->delete();
            }

            // 11. OLT (detach dari POP atau hapus permanen)
            if ($type === 'pop' && in_array('detach_olts', $selected, true) && $ids['direct_olt_ids']->isNotEmpty()) {
                $deleted['detach_olts'] = Olt::query()
                    ->whereIn('id', $ids['direct_olt_ids'])
                    ->update(['pop_id' => null]);
            } elseif (in_array('olts', $selected, true) && $ids['olt_ids']->isNotEmpty()) {
                $deleted['olts'] = Olt::query()
                    ->whereIn('id', $ids['olt_ids'])
                    ->delete();
            }

            // 12. POP (untuk Wilayah)
            if (in_array('pops', $selected, true) && $ids['pop_ids']->isNotEmpty()) {
                $deleted['pops'] = Pop::query()
                    ->whereIn('id', $ids['pop_ids'])
                    ->delete();
            }

            // 13. Desa (untuk Wilayah; FK sudah cascadeOnDelete tetapi kita catat jumlahnya)
            if ($type === 'area' && in_array('villages', $selected, true) && $ids['village_ids']->isNotEmpty()) {
                $deleted['villages'] = AreaVillage::query()
                    ->whereIn('id', $ids['village_ids'])
                    ->delete();
            } elseif ($type === 'area' && $ids['village_ids']->isNotEmpty()) {
                // Pastikan jika wilayah dihapus saat villages masih ada, jumlah tetap harus dicentang via findMissingRequiredOptions
            }

            // 14. Hapus entitas utama
            $targetId = $locked->getKey();
            $targetClass = $locked::class;
            $locked->delete();

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => "{$type}.deleted",
                'subject_type' => $targetClass,
                'subject_id' => $targetId,
                'properties' => [
                    'name' => $meta['name'],
                    'code' => $meta['code'],
                    'selected_options' => $selected,
                    'deleted_counts' => $deleted,
                ],
            ]);

            return $deleted;
        });

        // Bersihkan file fisik foto ODP hanya setelah transaksi DB sukses commit
        if ($photosToDelete !== []) {
            DB::afterCommit(function () use ($photosToDelete): void {
                foreach ($photosToDelete as $photo) {
                    Storage::disk($photo['disk'])->delete($photo['path']);
                }
            });
        }

        return $deletedCounts;
    }

    /**
     * @param  list<string>  $selectedOptions
     * @return array{ids: array<string, Collection<int, int>>, counts: array<string, int>}
     */
    private function computeScope(Model $target, array $selectedOptions): array
    {
        $villageIds = collect();
        $popIds = collect();
        $directOltIds = collect();
        $oltIds = collect();
        $ponIds = collect();
        $odcIds = collect();
        $directOdpIds = collect();
        $odpIds = collect();
        $areaCustomerIds = collect();

        if ($target instanceof Area) {
            $villageIds = AreaVillage::query()->where('area_id', $target->id)->pluck('id');
            $popIds = Pop::query()->where('area_id', $target->id)->pluck('id');
            $oltIds = Olt::query()->where('area_id', $target->id)->pluck('id');
            $ponIds = $oltIds->isNotEmpty() ? Pon::query()->whereIn('olt_id', $oltIds)->pluck('id') : collect();
            $odcIds = Odc::query()
                ->where('area_id', $target->id)
                ->when($ponIds->isNotEmpty(), fn ($q) => $q->orWhereIn('pon_id', $ponIds))
                ->pluck('id');
            $odpIds = Odp::query()
                ->where('area_id', $target->id)
                ->when($ponIds->isNotEmpty(), fn ($q) => $q->orWhereIn('pon_id', $ponIds))
                ->when($odcIds->isNotEmpty(), fn ($q) => $q->orWhereIn('odc_id', $odcIds))
                ->pluck('id');
            $areaCustomerIds = Customer::withTrashed()->where('area_id', $target->id)->pluck('id');
        } elseif ($target instanceof Pop) {
            $directOltIds = Olt::query()->where('pop_id', $target->id)->pluck('id');
            if (in_array('olts', $selectedOptions, true)) {
                $oltIds = $directOltIds;
                $ponIds = $oltIds->isNotEmpty() ? Pon::query()->whereIn('olt_id', $oltIds)->pluck('id') : collect();
                $odcIds = $ponIds->isNotEmpty() ? Odc::query()->whereIn('pon_id', $ponIds)->pluck('id') : collect();
                $odpIds = Odp::query()
                    ->whereRaw('1 = 0')
                    ->when($ponIds->isNotEmpty(), fn ($q) => $q->orWhereIn('pon_id', $ponIds))
                    ->when($odcIds->isNotEmpty(), fn ($q) => $q->orWhereIn('odc_id', $odcIds))
                    ->pluck('id');
            }
        } elseif ($target instanceof Olt) {
            $ponIds = Pon::query()->where('olt_id', $target->id)->pluck('id');
            $odcIds = $ponIds->isNotEmpty() ? Odc::query()->whereIn('pon_id', $ponIds)->pluck('id') : collect();
            $odpIds = Odp::query()
                ->whereRaw('1 = 0')
                ->when($ponIds->isNotEmpty(), fn ($q) => $q->orWhereIn('pon_id', $ponIds))
                ->when($odcIds->isNotEmpty(), fn ($q) => $q->orWhereIn('odc_id', $odcIds))
                ->pluck('id');
        } elseif ($target instanceof Pon) {
            $ponIds = collect([$target->id]);
            $odcIds = Odc::query()->where('pon_id', $target->id)->pluck('id');
            $odpIds = Odp::query()
                ->where('pon_id', $target->id)
                ->when($odcIds->isNotEmpty(), fn ($q) => $q->orWhereIn('odc_id', $odcIds))
                ->pluck('id');
        } elseif ($target instanceof Odc) {
            $directOdpIds = Odp::query()->where('odc_id', $target->id)->pluck('id');
            if (in_array('odps', $selectedOptions, true)) {
                $odpIds = $directOdpIds;
            }
        } elseif ($target instanceof Odp) {
            $odpIds = collect([$target->id]);
        }

        // Untuk PON/OLT/Area jangan masukkan ID entity induk ke daftar child yg akan dihitung sebagai sub-item
        $childPonIds = $target instanceof Pon ? collect() : $ponIds;
        $childOdpIds = $target instanceof Odp ? collect() : $odpIds;

        $portIds = $odpIds->isNotEmpty()
            ? OdpPort::query()->whereIn('odp_id', $odpIds)->pluck('id')
            : collect();

        $attachedCustomerIds = $portIds->isNotEmpty()
            ? Customer::withTrashed()->whereIn('odp_port_id', $portIds)->pluck('id')
            : collect();

        $connectionHistoryCount = 0;
        if ($portIds->isNotEmpty() || ($target instanceof Area && $areaCustomerIds->isNotEmpty())) {
            $historyQuery = DB::table('customer_connection_histories');
            $historyQuery->where(function ($sub) use ($portIds, $areaCustomerIds, $target): void {
                $applied = false;
                if ($portIds->isNotEmpty()) {
                    $sub->whereIn('old_odp_port_id', $portIds)
                        ->orWhereIn('new_odp_port_id', $portIds);
                    $applied = true;
                }
                if ($target instanceof Area && $areaCustomerIds->isNotEmpty()) {
                    if ($applied) {
                        $sub->orWhereIn('customer_id', $areaCustomerIds);
                    } else {
                        $sub->whereIn('customer_id', $areaCustomerIds);
                    }
                }
            });
            $connectionHistoryCount = $historyQuery->count();
        }

        $notesCount = $odpIds->isNotEmpty() ? OdpNote::query()->whereIn('odp_id', $odpIds)->count() : 0;
        $photosCount = $odpIds->isNotEmpty() ? OdpPhoto::withTrashed()->whereIn('odp_id', $odpIds)->count() : 0;
        $capacityHistoryCount = $odpIds->isNotEmpty() ? OdpCapacityHistory::query()->whereIn('odp_id', $odpIds)->count() : 0;

        $opticalHistoryIds = collect();
        if ($odpIds->isNotEmpty() || $ponIds->isNotEmpty() || $portIds->isNotEmpty()) {
            $opticalHistoryIds = OpticalPowerHistory::query()
                ->where(function ($sub) use ($odpIds, $ponIds, $portIds): void {
                    $applied = false;
                    if ($odpIds->isNotEmpty()) {
                        $sub->whereIn('odp_id', $odpIds);
                        $applied = true;
                    }
                    if ($ponIds->isNotEmpty()) {
                        $applied ? $sub->orWhereIn('pon_id', $ponIds) : $sub->whereIn('pon_id', $ponIds);
                        $applied = true;
                    }
                    if ($portIds->isNotEmpty()) {
                        $applied ? $sub->orWhereIn('odp_port_id', $portIds) : $sub->whereIn('odp_port_id', $portIds);
                    }
                })
                ->pluck('id');
        }

        return [
            'ids' => [
                'village_ids' => $villageIds,
                'pop_ids' => $popIds,
                'direct_olt_ids' => $directOltIds,
                'olt_ids' => $oltIds,
                'pon_ids' => $childPonIds,
                'odc_ids' => $odcIds,
                'direct_odp_ids' => $directOdpIds,
                'odp_ids' => $childOdpIds,
                'all_odp_ids' => $odpIds,
                'port_ids' => $portIds,
                'attached_customer_ids' => $attachedCustomerIds,
                'area_customer_ids' => $areaCustomerIds,
                'optical_history_ids' => $opticalHistoryIds,
            ],
            'counts' => [
                'villages' => $villageIds->count(),
                'pops' => $popIds->count(),
                'detach_olts' => $directOltIds->count(),
                'olts' => $target instanceof Pop ? $directOltIds->count() : $oltIds->count(),
                'pons' => $childPonIds->count(),
                'odcs' => $odcIds->count(),
                'detach_odps' => $directOdpIds->count(),
                'odps' => $target instanceof Odc ? $directOdpIds->count() : $childOdpIds->count(),
                'ports' => $portIds->count(),
                'detach_customers' => $target instanceof Area ? 0 : $attachedCustomerIds->count(),
                'customers' => $target instanceof Area ? $areaCustomerIds->count() : 0,
                'connection_histories' => $connectionHistoryCount,
                'notes' => $notesCount,
                'photos' => $photosCount,
                'capacity_histories' => $capacityHistoryCount,
                'optical_histories' => $opticalHistoryIds->count(),
            ],
        ];
    }

    /**
     * @param  array<string, int>  $counts
     * @param  list<string>  $selectedOptions
     * @return list<array{
     *     key: string,
     *     label: string,
     *     count: int,
     *     description: string,
     *     tone: string,
     *     required: bool,
     *     exclusive_group: ?string,
     *     parent_key: ?string
     * }>
     */
    private function buildItems(string $type, array $counts, array $selectedOptions): array
    {
        $items = [];
        $push = static function (
            array &$list,
            string $key,
            string $label,
            int $count,
            string $description,
            string $tone = 'warning',
            bool $required = true,
            ?string $exclusiveGroup = null,
            ?string $parentKey = null,
        ): void {
            if ($count <= 0) {
                return;
            }

            $list[] = [
                'key' => $key,
                'label' => $label,
                'count' => $count,
                'description' => $description,
                'tone' => $tone,
                'required' => $required,
                'exclusive_group' => $exclusiveGroup,
                'parent_key' => $parentKey,
            ];
        };

        if ($type === 'area') {
            $push($items, 'villages', 'Desa / Kelurahan wilayah', $counts['villages'], 'Menghapus daftar desa pada wilayah ini.', 'warning');
            $push($items, 'pops', 'POP terkait', $counts['pops'], 'Menghapus seluruh POP di bawah wilayah ini.', 'warning');
            $push($items, 'olts', 'OLT terkait', $counts['olts'], 'Menghapus seluruh OLT di bawah wilayah ini.', 'danger');
            $push($items, 'pons', 'PON terkait', $counts['pons'], 'Menghapus seluruh PON di bawah OLT wilayah ini.', 'danger');
            $push($items, 'odcs', 'ODC terkait', $counts['odcs'], 'Menghapus seluruh ODC pada wilayah ini.', 'danger');
            $push($items, 'odps', 'ODP terkait', $counts['odps'], 'Menghapus seluruh ODP pada wilayah ini.', 'danger');
            $push($items, 'ports', 'Port ODP', $counts['ports'], 'Menghapus seluruh record port dari ODP terkait.', 'warning');
            $push($items, 'notes', 'Catatan ODP', $counts['notes'], 'Menghapus seluruh catatan lapangan ODP.', 'neutral');
            $push($items, 'photos', 'Foto dokumentasi ODP', $counts['photos'], 'Menghapus data dan file foto ODP dari server.', 'warning');
            $push($items, 'capacity_histories', 'Riwayat kapasitas ODP', $counts['capacity_histories'], 'Menghapus snapshot otomatis kapasitas ODP.', 'neutral');
            $push($items, 'optical_histories', 'Riwayat redaman optik', $counts['optical_histories'], 'Opsional. Jika tidak dicentang, riwayat tetap disimpan tanpa tautan perangkat.', 'neutral', false);
            $push($items, 'connection_histories', 'Riwayat koneksi pelanggan', $counts['connection_histories'], 'Menghapus riwayat pemasangan/pemindahan pada port & pelanggan wilayah ini.', 'danger');
            $push($items, 'customers', 'Data pelanggan permanen', $counts['customers'], 'BAHAYA: menghapus permanen seluruh pelanggan (termasuk yang terhapus sementara) pada wilayah ini.', 'danger');

            return $items;
        }

        if ($type === 'pop') {
            $oltsSelected = in_array('olts', $selectedOptions, true);
            $detachSelected = in_array('detach_olts', $selectedOptions, true);
            $push($items, 'detach_olts', 'Lepas tautan OLT (data OLT tetap aman)', $counts['detach_olts'], 'Mengosongkan kolom POP pada OLT tanpa menghapus OLT, PON, ODP, atau pelanggan.', 'safe', ! $oltsSelected, 'pop_olts');
            $push($items, 'olts', 'Hapus permanen seluruh OLT terkait', $counts['olts'], 'Menghapus OLT beserta turunan yang Anda centang di bawah ini.', 'danger', ! $detachSelected, 'pop_olts');

            if ($oltsSelected) {
                $this->pushInfraChildren($items, $counts, $push, 'olts');
            }

            return $items;
        }

        if ($type === 'odc') {
            $odpsSelected = in_array('odps', $selectedOptions, true);
            $detachSelected = in_array('detach_odps', $selectedOptions, true);
            $push($items, 'detach_odps', 'Lepas tautan ODP (data ODP tetap aman)', $counts['detach_odps'], 'Mengosongkan kolom ODC pada ODP tanpa menghapus ODP, port, atau pelanggan.', 'safe', ! $odpsSelected, 'odc_odps');
            $push($items, 'odps', 'Hapus permanen seluruh ODP terkait', $counts['odps'], 'Menghapus ODP beserta turunan yang Anda centang di bawah ini.', 'danger', ! $detachSelected, 'odc_odps');

            if ($odpsSelected) {
                $this->pushOdpChildren($items, $counts, $push, 'odps');
            }

            return $items;
        }

        if ($type === 'olt') {
            $push($items, 'pons', 'PON terkait', $counts['pons'], 'Menghapus seluruh port PON di bawah OLT ini.', 'danger');
            $this->pushPonChildren($items, $counts, $push);

            return $items;
        }

        if ($type === 'pon') {
            $this->pushPonChildren($items, $counts, $push);

            return $items;
        }

        // ODP
        $this->pushOdpChildren($items, $counts, $push);

        return $items;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, int>  $counts
     */
    private function pushInfraChildren(array &$items, array $counts, callable $push, ?string $parentKey = null): void
    {
        $push($items, 'pons', 'PON terkait', $counts['pons'], 'Menghapus seluruh PON di bawah OLT terkait.', 'danger', true, null, $parentKey);
        $this->pushPonChildren($items, $counts, $push, $parentKey);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, int>  $counts
     */
    private function pushPonChildren(array &$items, array $counts, callable $push, ?string $parentKey = null): void
    {
        $push($items, 'odcs', 'ODC terkait', $counts['odcs'], 'Menghapus seluruh ODC pada PON terkait.', 'danger', true, null, $parentKey);
        $push($items, 'odps', 'ODP terkait', $counts['odps'], 'Menghapus seluruh ODP pada PON/ODC terkait.', 'danger', true, null, $parentKey);
        $this->pushOdpChildren($items, $counts, $push, $parentKey);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, int>  $counts
     */
    private function pushOdpChildren(array &$items, array $counts, callable $push, ?string $parentKey = null): void
    {
        $push($items, 'ports', 'Port ODP', $counts['ports'], 'Menghapus seluruh record port dari ODP terkait.', 'warning', true, null, $parentKey);
        $push($items, 'detach_customers', 'Lepas koneksi pelanggan dari port', $counts['detach_customers'], 'Data pelanggan tetap aman; koneksi port dilepas dan pelanggan aktif diubah menjadi Nonaktif.', 'warning', true, null, $parentKey);
        $push($items, 'connection_histories', 'Riwayat koneksi pelanggan pada port ini', $counts['connection_histories'], 'Menghapus riwayat pemasangan/perpindahan port yang terkait.', 'danger', true, null, $parentKey);
        $push($items, 'notes', 'Catatan kondisi ODP', $counts['notes'], 'Menghapus seluruh catatan lapangan ODP.', 'neutral', true, null, $parentKey);
        $push($items, 'photos', 'Foto dokumentasi ODP', $counts['photos'], 'Menghapus data dan file foto ODP dari server.', 'warning', true, null, $parentKey);
        $push($items, 'capacity_histories', 'Riwayat kapasitas ODP', $counts['capacity_histories'], 'Snapshot kapasitas yang dibuat otomatis saat ODP ditambah/diubah.', 'neutral', true, null, $parentKey);
        $push($items, 'optical_histories', 'Riwayat redaman optik', $counts['optical_histories'], 'Opsional. Jika tidak dicentang, riwayat tetap tersimpan tanpa tautan perangkat.', 'neutral', false, null, $parentKey);
    }

    /**
     * @param  array<string, int>  $counts
     * @param  list<string>  $selected
     * @return list<array<string, mixed>>
     */
    private function findMissingRequiredOptions(string $type, array $counts, array $selected): array
    {
        $items = $this->buildItems($type, $counts, $selected);
        $missing = [];
        $satisfiedExclusive = [];

        foreach ($items as $item) {
            if ($item['exclusive_group'] !== null && in_array($item['key'], $selected, true)) {
                $satisfiedExclusive[$item['exclusive_group']] = true;
            }
        }

        foreach ($items as $item) {
            if (! $item['required']) {
                continue;
            }

            if ($item['exclusive_group'] !== null) {
                if (! isset($satisfiedExclusive[$item['exclusive_group']])) {
                    $missing[] = $item;
                }

                continue;
            }

            if (! in_array($item['key'], $selected, true)) {
                $missing[] = $item;
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function hasRealBlockers(string $type, array $counts): bool
    {
        return match ($type) {
            'area' => ($counts['pops'] + $counts['olts'] + $counts['odcs'] + $counts['odps'] + $counts['customers'] + $counts['villages']) > 0,
            'pop' => $counts['detach_olts'] > 0,
            'olt' => $counts['pons'] > 0,
            'pon' => ($counts['odcs'] + $counts['odps']) > 0,
            'odc' => $counts['detach_odps'] > 0,
            'odp' => ($counts['ports'] + $counts['notes'] + $counts['photos'] + $counts['detach_customers'] + $counts['connection_histories']) > 0,
            default => false,
        };
    }

    private function nonAdminMessage(string $type): string
    {
        return match ($type) {
            'area' => 'Wilayah tidak dapat dihapus karena masih memiliki data terkait. Penghapusan beserta relasi hanya dapat dilakukan oleh Admin.',
            'pop' => 'POP tidak dapat dihapus karena masih memiliki OLT terkait. Penghapusan beserta relasi hanya dapat dilakukan oleh Admin.',
            'olt' => 'OLT tidak dapat dihapus karena masih memiliki PON terkait. Penghapusan beserta relasi hanya dapat dilakukan oleh Admin.',
            'pon' => 'PON tidak dapat dihapus karena masih memiliki ODC atau ODP terkait. Penghapusan beserta relasi hanya dapat dilakukan oleh Admin.',
            'odc' => 'ODC tidak dapat dihapus karena masih memiliki ODP terkait. Penghapusan beserta relasi hanya dapat dilakukan oleh Admin.',
            default => 'ODP tidak dapat dihapus karena masih memiliki port, catatan, foto, atau riwayat koneksi. Penghapusan beserta relasi hanya dapat dilakukan oleh Admin.',
        };
    }

    /**
     * @param  list<array<string, mixed>>  $missing
     */
    private function defaultBlockingMessage(string $type, array $missing): string
    {
        $summary = implode(', ', array_map(fn (array $item): string => "{$item['label']} ({$item['count']})", $missing));

        return match ($type) {
            'area' => "Wilayah tidak dapat dihapus karena masih memiliki data terkait: {$summary}.",
            'pop' => "POP tidak dapat dihapus karena masih memiliki data OLT terkait: {$summary}.",
            'olt' => "OLT tidak dapat dihapus karena masih memiliki data PON terkait: {$summary}.",
            'pon' => "PON tidak dapat dihapus karena masih memiliki data ODC atau ODP terkait: {$summary}.",
            'odc' => "ODC tidak dapat dihapus karena masih memiliki data ODP terkait: {$summary}.",
            default => "ODP tidak dapat dihapus karena masih memiliki data terkait: {$summary}.",
        };
    }

    private function lockTarget(Model $target): Model
    {
        return match (true) {
            $target instanceof Area => Area::query()->lockForUpdate()->findOrFail($target->id),
            $target instanceof Pop => Pop::query()->lockForUpdate()->findOrFail($target->id),
            $target instanceof Olt => Olt::query()->lockForUpdate()->findOrFail($target->id),
            $target instanceof Pon => Pon::query()->lockForUpdate()->findOrFail($target->id),
            $target instanceof Odc => Odc::query()->lockForUpdate()->findOrFail($target->id),
            $target instanceof Odp => Odp::query()->lockForUpdate()->findOrFail($target->id),
            default => throw new DomainException('Jenis data tidak didukung untuk penghapusan berjenjang.'),
        };
    }

    /**
     * @return array{type: string, label: string, name: string, code: string}
     */
    private function entityMeta(Model $target): array
    {
        return match (true) {
            $target instanceof Area => ['type' => 'area', 'label' => 'Wilayah', 'name' => $target->name, 'code' => $target->code],
            $target instanceof Pop => ['type' => 'pop', 'label' => 'POP', 'name' => $target->name, 'code' => $target->code],
            $target instanceof Olt => ['type' => 'olt', 'label' => 'OLT', 'name' => $target->name, 'code' => $target->code],
            $target instanceof Pon => ['type' => 'pon', 'label' => 'PON', 'name' => 'PON '.$target->pon_number.($target->label ? " — {$target->label}" : ''), 'code' => 'PON-'.$target->pon_number],
            $target instanceof Odc => ['type' => 'odc', 'label' => 'ODC', 'name' => $target->name, 'code' => $target->code],
            $target instanceof Odp => ['type' => 'odp', 'label' => 'ODP', 'name' => $target->name, 'code' => $target->code],
            default => throw new DomainException('Jenis data tidak didukung.'),
        };
    }
}
