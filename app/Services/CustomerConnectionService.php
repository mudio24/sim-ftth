<?php

namespace App\Services;

use App\Enums\ConnectionHistoryAction;
use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerConnectionHistory;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\User;
use DateTimeInterface;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CustomerConnectionService
{
    public function __construct(
        private readonly OdpCapacityService $capacityService,
    ) {}

    /**
     * Simpan atau perbarui data pelanggan. Jika status berubah menjadi non-aktif/terisolir/pending
     * saat pelanggan masih menempati port, port akan dilepas secara otomatis dan tercatat pada riwayat.
     *
     * @param  array{
     *     area_id: int,
     *     name: string,
     *     phone: ?string,
     *     email: ?string,
     *     address: ?string,
     *     latitude: ?string,
     *     longitude: ?string,
     *     service_package: ?string,
     *     status: string,
     *     installed_at: ?string,
     *     onu_serial_number: ?string,
     *     mac_address: ?string,
     *     notes: ?string
     * }  $data
     */
    public function saveCustomer(?Customer $customer, array $data, User $actor): Customer
    {
        return DB::transaction(function () use ($customer, $data, $actor): Customer {
            $isNew = $customer === null || ! $customer->exists;
            $target = $isNew
                ? new Customer
                : Customer::query()->lockForUpdate()->findOrFail($customer->id);

            $previousStatus = $isNew ? null : $target->status;
            $nextStatus = CustomerStatus::from($data['status']);

            $target->fill([
                'area_id' => $data['area_id'],
                'area_village_id' => array_key_exists('area_village_id', $data)
                    ? $data['area_village_id']
                    : ($isNew ? null : $target->area_village_id),
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'address' => $data['address'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'service_package' => $data['service_package'],
                'installed_at' => $data['installed_at'],
                'onu_serial_number' => $data['onu_serial_number'],
                'onu_type' => $data['onu_type'] ?? ($isNew ? null : $target->onu_type),
                'rx_power_dbm' => $data['rx_power_dbm'] ?? ($isNew ? null : $target->rx_power_dbm),
                'mac_address' => $data['mac_address'],
                'notes' => $data['notes'],
            ]);

            if (! $isNew && $target->odp_port_id !== null && $nextStatus !== CustomerStatus::Active) {
                $this->releasePortInternal(
                    $target,
                    $nextStatus,
                    'Perubahan status pelanggan',
                    $data['notes'],
                    $actor,
                    ConnectionHistoryAction::Disconnected
                );
            } else {
                $target->status = $nextStatus;
                $target->save();

                if (! $isNew && $previousStatus !== $nextStatus) {
                    CustomerConnectionHistory::create([
                        'customer_id' => $target->id,
                        'performed_by_user_id' => $actor->id,
                        'old_odp_port_id' => $target->odp_port_id,
                        'new_odp_port_id' => $target->odp_port_id,
                        'action' => ConnectionHistoryAction::StatusChanged,
                        'old_status' => $previousStatus,
                        'new_status' => $nextStatus,
                        'reason' => 'Perubahan status pelanggan',
                        'notes' => $data['notes'],
                        'started_at' => now(),
                        'ended_at' => $nextStatus === CustomerStatus::Active ? null : now(),
                        'created_at' => now(),
                    ]);
                }
            }

            $this->recordActivity(
                $actor,
                $isNew ? 'customer.created' : 'customer.updated',
                $target,
                ['name' => $target->name, 'status' => $target->status->value]
            );

            return $target->fresh();
        });
    }

    /**
     * Simpan, ganti, atau hapus 3 entri foto dokumen pelanggan (KTP, rumah, regis).
     *
     * @param  array<string, UploadedFile|null>  $uploadedFiles
     * @param  list<string>  $removeTypes
     */
    public function syncPhotos(Customer $customer, array $uploadedFiles, array $removeTypes, User $actor): Customer
    {
        $uploads = [];
        foreach (Customer::photoTypes() as $type) {
            if (($uploadedFiles[$type] ?? null) instanceof UploadedFile) {
                $uploads[$type] = $uploadedFiles[$type];
            }
        }

        $removals = array_values(array_intersect(Customer::photoTypes(), $removeTypes));
        if ($uploads === [] && $removals === []) {
            return $customer;
        }

        $disk = Storage::disk('local');
        $writtenPaths = [];

        foreach ($uploads as $type => $file) {
            $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg';
            $filename = $type.'-'.Str::uuid()->toString().'.'.strtolower($extension);
            $writtenPaths[$type] = $file->storeAs('customer-photos/'.$customer->id, $filename, 'local');
        }

        $oldPathsToDelete = [];

        try {
            $updated = DB::transaction(function () use ($customer, $writtenPaths, $removals, $actor, &$oldPathsToDelete): Customer {
                $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
                $updatedTypes = [];
                $removedTypes = [];

                foreach (Customer::PHOTO_FIELDS as $type => $meta) {
                    $column = $meta['column'];
                    $currentPath = $locked->{$column};

                    if (isset($writtenPaths[$type])) {
                        if (is_string($currentPath) && $currentPath !== '' && $currentPath !== $writtenPaths[$type]) {
                            $oldPathsToDelete[] = $currentPath;
                        }
                        $locked->{$column} = $writtenPaths[$type];
                        $updatedTypes[] = $type;
                    } elseif (in_array($type, $removals, true) && is_string($currentPath) && $currentPath !== '') {
                        $oldPathsToDelete[] = $currentPath;
                        $locked->{$column} = null;
                        $removedTypes[] = $type;
                    }
                }

                if ($updatedTypes !== [] || $removedTypes !== []) {
                    $locked->save();

                    $this->recordActivity($actor, 'customer.photos_updated', $locked, [
                        'name' => $locked->name,
                        'updated_types' => $updatedTypes,
                        'removed_types' => $removedTypes,
                    ]);
                }

                return $locked->fresh();
            });
        } catch (Throwable $exception) {
            foreach ($writtenPaths as $path) {
                if (is_string($path) && $path !== '') {
                    $disk->delete($path);
                }
            }

            throw $exception;
        }

        foreach (array_unique($oldPathsToDelete) as $oldPath) {
            if (! in_array($oldPath, $writtenPaths, true)) {
                $disk->delete($oldPath);
            }
        }

        return $updated;
    }

    /**
     * Hubungkan pelanggan yang belum memiliki koneksi aktif ke sebuah port ODP yang tersedia.
     */
    public function connect(
        Customer $customer,
        OdpPort $port,
        ?string $reason,
        ?string $notes,
        User $actor,
    ): Customer {
        try {
            return DB::transaction(function () use ($customer, $port, $reason, $notes, $actor): Customer {
                $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->id);

                if ($lockedCustomer->odp_port_id !== null && $lockedCustomer->status === CustomerStatus::Active) {
                    throw new DomainException('Pelanggan sudah memiliki koneksi aktif. Gunakan fitur pindah port atau putus koneksi terlebih dahulu.');
                }

                $lockedPort = OdpPort::query()->with('odp')->lockForUpdate()->findOrFail($port->id);
                $this->assertPortAvailableForConnection($lockedPort);

                $previousStatus = $lockedCustomer->status;
                $hadPreviousHistory = $lockedCustomer->connectionHistories()->exists();
                $now = now();

                $lockedPort->status = OdpPortStatus::Occupied;
                $lockedPort->save();

                $lockedCustomer->odp_port_id = $lockedPort->id;
                $lockedCustomer->area_id = $lockedPort->odp->area_id;
                $lockedCustomer->status = CustomerStatus::Active;
                if ($lockedCustomer->installed_at === null) {
                    $lockedCustomer->installed_at = $now->toDateString();
                }
                $lockedCustomer->save();

                CustomerConnectionHistory::create([
                    'customer_id' => $lockedCustomer->id,
                    'performed_by_user_id' => $actor->id,
                    'old_odp_port_id' => null,
                    'new_odp_port_id' => $lockedPort->id,
                    'action' => $hadPreviousHistory ? ConnectionHistoryAction::Reactivated : ConnectionHistoryAction::Installed,
                    'old_status' => $previousStatus,
                    'new_status' => CustomerStatus::Active,
                    'reason' => $this->normalizeText($reason) ?? ($hadPreviousHistory ? 'Aktivasi kembali koneksi' : 'Pemasangan awal'),
                    'notes' => $this->normalizeText($notes),
                    'started_at' => $now,
                    'ended_at' => null,
                    'created_at' => $now,
                ]);

                $this->capacityService->recordSnapshot($lockedPort->odp, $actor);

                $this->recordActivity($actor, 'customer.connected', $lockedCustomer, [
                    'name' => $lockedCustomer->name,
                    'odp_id' => $lockedPort->odp_id,
                    'port_number' => $lockedPort->port_number,
                ]);

                return $lockedCustomer->fresh();
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Port ODP tersebut sudah ditempati oleh pelanggan aktif lain.');
        }
    }

    /**
     * Pindahkan pelanggan yang memiliki koneksi aktif ke port ODP baru (dalam ODP yang sama atau berbeda).
     */
    public function move(
        Customer $customer,
        OdpPort $newPort,
        ?string $reason,
        ?string $notes,
        User $actor,
    ): Customer {
        try {
            return DB::transaction(function () use ($customer, $newPort, $reason, $notes, $actor): Customer {
                $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->id);

                if ($lockedCustomer->odp_port_id === null) {
                    throw new DomainException('Pelanggan belum memiliki koneksi aktif untuk dipindahkan.');
                }

                if ($lockedCustomer->odp_port_id === $newPort->id) {
                    throw new DomainException('Port tujuan sama dengan port yang sedang digunakan pelanggan.');
                }

                // Kunci kedua port dalam urutan ID deterministik untuk mencegah deadlock
                $portIds = [$lockedCustomer->odp_port_id, $newPort->id];
                sort($portIds);
                $lockedPorts = OdpPort::query()
                    ->with('odp')
                    ->whereIn('id', $portIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                /** @var OdpPort $oldLockedPort */
                $oldLockedPort = $lockedPorts->get($lockedCustomer->odp_port_id);
                /** @var OdpPort|null $newLockedPort */
                $newLockedPort = $lockedPorts->get($newPort->id);

                if (! $newLockedPort) {
                    throw new DomainException('Port ODP tujuan tidak ditemukan.');
                }

                $this->assertPortAvailableForConnection($newLockedPort);

                $now = now();
                $previousStatus = $lockedCustomer->status;

                // Tutup periode koneksi aktif sebelumnya
                $this->closeOpenHistories($lockedCustomer->id, $now);

                // Bebaskan port lama & tempati port baru
                $oldLockedPort->status = OdpPortStatus::Available;
                $oldLockedPort->save();

                $newLockedPort->status = OdpPortStatus::Occupied;
                $newLockedPort->save();

                $lockedCustomer->odp_port_id = $newLockedPort->id;
                $lockedCustomer->area_id = $newLockedPort->odp->area_id;
                $lockedCustomer->status = CustomerStatus::Active;
                $lockedCustomer->save();

                CustomerConnectionHistory::create([
                    'customer_id' => $lockedCustomer->id,
                    'performed_by_user_id' => $actor->id,
                    'old_odp_port_id' => $oldLockedPort->id,
                    'new_odp_port_id' => $newLockedPort->id,
                    'action' => ConnectionHistoryAction::Moved,
                    'old_status' => $previousStatus,
                    'new_status' => CustomerStatus::Active,
                    'reason' => $this->normalizeText($reason) ?? 'Perpindahan port/ODP',
                    'notes' => $this->normalizeText($notes),
                    'started_at' => $now,
                    'ended_at' => null,
                    'created_at' => $now,
                ]);

                $this->capacityService->recordSnapshot($oldLockedPort->odp, $actor);
                if ($newLockedPort->odp_id !== $oldLockedPort->odp_id) {
                    $this->capacityService->recordSnapshot($newLockedPort->odp, $actor);
                }

                $this->recordActivity($actor, 'customer.moved', $lockedCustomer, [
                    'name' => $lockedCustomer->name,
                    'old_odp_id' => $oldLockedPort->odp_id,
                    'old_port_number' => $oldLockedPort->port_number,
                    'new_odp_id' => $newLockedPort->odp_id,
                    'new_port_number' => $newLockedPort->port_number,
                ]);

                return $lockedCustomer->fresh();
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Port ODP tujuan baru saja ditempati oleh pelanggan lain.');
        }
    }

    /**
     * Putus koneksi aktif pelanggan atau ubah status menjadi inactive/isolated/pending.
     */
    public function disconnect(
        Customer $customer,
        CustomerStatus $targetStatus,
        ?string $reason,
        ?string $notes,
        User $actor,
    ): Customer {
        if ($targetStatus === CustomerStatus::Active) {
            throw new DomainException('Status tujuan pemutusan koneksi tidak boleh aktif.');
        }

        return DB::transaction(function () use ($customer, $targetStatus, $reason, $notes, $actor): Customer {
            $lockedCustomer = Customer::query()->lockForUpdate()->findOrFail($customer->id);

            $this->releasePortInternal(
                $lockedCustomer,
                $targetStatus,
                $this->normalizeText($reason) ?? 'Pemutusan koneksi',
                $this->normalizeText($notes),
                $actor,
                ConnectionHistoryAction::Disconnected
            );

            $this->recordActivity($actor, 'customer.disconnected', $lockedCustomer, [
                'name' => $lockedCustomer->name,
                'status' => $targetStatus->value,
            ]);

            return $lockedCustomer->fresh();
        });
    }

    private function releasePortInternal(
        Customer $lockedCustomer,
        CustomerStatus $targetStatus,
        ?string $reason,
        ?string $notes,
        User $actor,
        ConnectionHistoryAction $action,
    ): void {
        $now = now();
        $previousStatus = $lockedCustomer->status;
        $oldPortId = $lockedCustomer->odp_port_id;
        $oldOdp = null;

        if ($oldPortId !== null) {
            $lockedPort = OdpPort::query()->with('odp')->lockForUpdate()->find($oldPortId);
            if ($lockedPort) {
                $lockedPort->status = OdpPortStatus::Available;
                $lockedPort->save();
                $oldOdp = $lockedPort->odp;
            }
        }

        $this->closeOpenHistories($lockedCustomer->id, $now);

        $lockedCustomer->odp_port_id = null;
        $lockedCustomer->status = $targetStatus;
        $lockedCustomer->save();

        CustomerConnectionHistory::create([
            'customer_id' => $lockedCustomer->id,
            'performed_by_user_id' => $actor->id,
            'old_odp_port_id' => $oldPortId,
            'new_odp_port_id' => null,
            'action' => $action,
            'old_status' => $previousStatus,
            'new_status' => $targetStatus,
            'reason' => $reason,
            'notes' => $notes,
            'started_at' => $now,
            'ended_at' => $now,
            'created_at' => $now,
        ]);

        if ($oldOdp instanceof Odp) {
            $this->capacityService->recordSnapshot($oldOdp, $actor);
        }
    }

    private function assertPortAvailableForConnection(OdpPort $port): void
    {
        if (! $port->odp || $port->odp->status !== OdpStatus::Active) {
            throw new DomainException('ODP tidak berstatus aktif sehingga port tidak dapat digunakan.');
        }

        if ($port->status === OdpPortStatus::Occupied) {
            throw new DomainException("Port {$port->port_number} sudah terpakai oleh pelanggan lain.");
        }

        if ($port->status === OdpPortStatus::Reserved) {
            throw new DomainException("Port {$port->port_number} berstatus cadangan dan tidak dapat digunakan untuk pemasangan pelanggan.");
        }

        if ($port->status === OdpPortStatus::Damaged) {
            throw new DomainException("Port {$port->port_number} berstatus rusak dan tidak dapat digunakan.");
        }

        if (! $port->isUsableForCustomer()) {
            throw new DomainException("Port {$port->port_number} tidak tersedia untuk koneksi baru.");
        }

        $alreadyAssigned = Customer::query()
            ->withTrashed()
            ->where('odp_port_id', $port->id)
            ->exists();

        if ($alreadyAssigned) {
            throw new DomainException("Port {$port->port_number} sudah terhubung ke pelanggan lain.");
        }
    }

    private function closeOpenHistories(int $customerId, DateTimeInterface $endedAt): void
    {
        CustomerConnectionHistory::query()
            ->where('customer_id', $customerId)
            ->whereNull('ended_at')
            ->update(['ended_at' => $endedAt]);
    }

    private function normalizeText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function recordActivity(User $actor, string $action, Model $subject, array $properties): void
    {
        ActivityLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'properties' => $properties,
        ]);
    }
}
