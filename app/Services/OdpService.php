<?php

namespace App\Services;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Models\ActivityLog;
use App\Models\Odp;
use App\Models\OdpNote;
use App\Models\OdpPhoto;
use App\Models\OdpPort;
use App\Models\Pon;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OdpService
{
    public function __construct(
        private readonly OdpCapacityService $capacityService,
    ) {}

    /**
     * @param  array{
     *     pon_id: int,
     *     name: string,
     *     code: string,
     *     address: ?string,
     *     location_hint: ?string,
     *     latitude: ?string,
     *     longitude: ?string,
     *     status: string,
     *     description: ?string
     * }  $data
     */
    public function saveOdp(?Odp $odp, array $data, int $portCapacity, User $actor): Odp
    {
        return DB::transaction(function () use ($odp, $data, $portCapacity, $actor): Odp {
            $pon = Pon::query()->with('olt:id,area_id')->findOrFail($data['pon_id']);

            $isNew = $odp === null || ! $odp->exists;
            $target = $isNew
                ? new Odp
                : Odp::query()->lockForUpdate()->findOrFail($odp->id);

            $target->fill([
                'area_id' => $pon->olt->area_id,
                'pon_id' => $pon->id,
                'name' => $data['name'],
                'code' => $data['code'],
                'address' => $data['address'],
                'location_hint' => $data['location_hint'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'status' => $data['status'],
                'in_power_dbm' => $data['in_power_dbm'] ?? ($isNew ? null : $target->in_power_dbm),
                'out_power_dbm' => $data['out_power_dbm'] ?? ($isNew ? null : $target->out_power_dbm),
                'has_additional_splitter' => (bool) ($data['has_additional_splitter'] ?? false),
                'additional_splitter_ratio' => $data['additional_splitter_ratio'] ?? null,
                'additional_splitter_notes' => $data['additional_splitter_notes'] ?? null,
                'description' => $data['description'],
            ]);
            $target->save();

            $capacityChanged = $this->syncPortCapacityInternal($target, $portCapacity);

            if ($isNew || $capacityChanged) {
                $this->capacityService->recordSnapshot($target, $actor);
            }

            $this->recordActivity(
                $actor,
                $isNew ? 'odp.created' : 'odp.updated',
                $target,
                [
                    'code' => $target->code,
                    'pon_id' => $target->pon_id,
                    'status' => $target->status->value,
                    'port_capacity' => $portCapacity,
                ]
            );

            return $target;
        });
    }

    public function updateOdpStatus(Odp $odp, OdpStatus $status, User $actor): Odp
    {
        return DB::transaction(function () use ($odp, $status, $actor): Odp {
            $target = Odp::query()->lockForUpdate()->findOrFail($odp->id);
            $target->status = $status;
            $target->save();

            $this->capacityService->recordSnapshot($target, $actor);

            $this->recordActivity(
                $actor,
                'odp.status_changed',
                $target,
                ['code' => $target->code, 'status' => $target->status->value]
            );

            return $target;
        });
    }

    public function deleteOdp(Odp $odp, User $actor): void
    {
        DB::transaction(function () use ($odp, $actor): void {
            $target = Odp::query()->lockForUpdate()->findOrFail($odp->id);

            $portIds = $target->ports()->pluck('id');
            $hasConnectionHistory = $portIds->isNotEmpty() && DB::table('customer_connection_histories')
                ->whereIn('old_odp_port_id', $portIds)
                ->orWhereIn('new_odp_port_id', $portIds)
                ->exists();

            if ($portIds->isNotEmpty() || $hasConnectionHistory) {
                throw new DomainException('ODP tidak dapat dihapus karena masih memiliki port atau riwayat koneksi. Nonaktifkan ODP jika tidak lagi digunakan.');
            }

            if ($target->notes()->exists() || $target->photos()->withTrashed()->exists() || $target->capacityHistories()->exists()) {
                throw new DomainException('ODP tidak dapat dihapus karena masih memiliki catatan, foto, atau riwayat kapasitas.');
            }

            $properties = ['name' => $target->name, 'code' => $target->code];
            $targetId = $target->id;
            $target->delete();

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'odp.deleted',
                'subject_type' => Odp::class,
                'subject_id' => $targetId,
                'properties' => $properties,
            ]);
        });
    }

    public function syncPortCapacity(Odp $odp, int $targetCapacity, User $actor): void
    {
        DB::transaction(function () use ($odp, $targetCapacity, $actor): void {
            $lockedOdp = Odp::query()->lockForUpdate()->findOrFail($odp->id);
            $changed = $this->syncPortCapacityInternal($lockedOdp, $targetCapacity);

            if ($changed) {
                $this->capacityService->recordSnapshot($lockedOdp, $actor);
                $this->recordActivity(
                    $actor,
                    'odp.capacity_changed',
                    $lockedOdp,
                    ['code' => $lockedOdp->code, 'port_capacity' => $targetCapacity]
                );
            }
        });
    }

    public function updatePortStatus(OdpPort $port, OdpPortStatus $targetStatus, ?string $notes, User $actor): OdpPort
    {
        return DB::transaction(function () use ($port, $targetStatus, $notes, $actor): OdpPort {
            $lockedPort = OdpPort::query()->with('odp')->lockForUpdate()->findOrFail($port->id);
            $currentStatus = $lockedPort->status;

            if ($currentStatus === OdpPortStatus::Occupied) {
                $hasActiveCustomer = $lockedPort->customer()
                    ->where('status', CustomerStatus::Active)
                    ->exists();

                if ($hasActiveCustomer || $targetStatus === OdpPortStatus::Available) {
                    throw new DomainException('Port berstatus terpakai tidak dapat diubah menjadi tersedia secara manual.');
                }
            }

            if ($targetStatus === OdpPortStatus::Occupied) {
                throw new DomainException('Status terpakai hanya dapat ditetapkan melalui koneksi pelanggan aktif.');
            }

            $allowed = match ($currentStatus) {
                OdpPortStatus::Available => in_array($targetStatus, [OdpPortStatus::Available, OdpPortStatus::Reserved, OdpPortStatus::Damaged], true),
                OdpPortStatus::Reserved => in_array($targetStatus, [OdpPortStatus::Reserved, OdpPortStatus::Available, OdpPortStatus::Damaged], true),
                OdpPortStatus::Damaged => in_array($targetStatus, [OdpPortStatus::Damaged, OdpPortStatus::Available], true),
                OdpPortStatus::Occupied => false,
            };

            if (! $allowed) {
                throw new DomainException("Perubahan status port dari {$currentStatus->label()} ke {$targetStatus->label()} tidak diizinkan.");
            }

            $lockedPort->status = $targetStatus;
            $lockedPort->notes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;
            $lockedPort->save();

            $this->capacityService->recordSnapshot($lockedPort->odp, $actor);

            $this->recordActivity(
                $actor,
                'odp_port.status_changed',
                $lockedPort,
                [
                    'odp_id' => $lockedPort->odp_id,
                    'port_number' => $lockedPort->port_number,
                    'from' => $currentStatus->value,
                    'to' => $targetStatus->value,
                ]
            );

            return $lockedPort;
        });
    }

    public function createNote(Odp $odp, string $body, User $actor): OdpNote
    {
        return DB::transaction(function () use ($odp, $body, $actor): OdpNote {
            $note = OdpNote::create([
                'odp_id' => $odp->id,
                'user_id' => $actor->id,
                'body' => trim($body),
            ]);

            $this->recordActivity($actor, 'odp_note.created', $note, ['odp_id' => $odp->id]);

            return $note;
        });
    }

    public function updateNote(OdpNote $note, string $body, User $actor): OdpNote
    {
        return DB::transaction(function () use ($note, $body, $actor): OdpNote {
            $locked = OdpNote::query()->lockForUpdate()->findOrFail($note->id);
            $locked->body = trim($body);
            $locked->save();

            $this->recordActivity($actor, 'odp_note.updated', $locked, ['odp_id' => $locked->odp_id]);

            return $locked;
        });
    }

    public function storePhoto(Odp $odp, UploadedFile $file, ?string $caption, User $actor): OdpPhoto
    {
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg';
        $filename = Str::uuid()->toString().'.'.$extension;
        $directory = 'odp-photos/'.$odp->id;
        $path = $file->storeAs($directory, $filename, 'local');

        return DB::transaction(function () use ($odp, $file, $path, $caption, $actor): OdpPhoto {
            $photo = OdpPhoto::create([
                'odp_id' => $odp->id,
                'uploaded_by_user_id' => $actor->id,
                'storage_disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'caption' => $caption !== null && trim($caption) !== '' ? trim($caption) : null,
            ]);

            $this->recordActivity($actor, 'odp_photo.uploaded', $photo, ['odp_id' => $odp->id]);

            return $photo;
        });
    }

    public function deletePhoto(OdpPhoto $photo, User $actor): void
    {
        DB::transaction(function () use ($photo, $actor): void {
            $locked = OdpPhoto::query()->lockForUpdate()->findOrFail($photo->id);
            $odpId = $locked->odp_id;
            $locked->delete();

            $this->recordActivity($actor, 'odp_photo.deleted', $locked, ['odp_id' => $odpId]);
        });
    }

    private function syncPortCapacityInternal(Odp $odp, int $targetCapacity): bool
    {
        $existingPorts = OdpPort::query()
            ->where('odp_id', $odp->id)
            ->orderBy('port_number')
            ->lockForUpdate()
            ->get();

        $currentCount = $existingPorts->count();

        if ($targetCapacity === $currentCount) {
            return false;
        }

        if ($targetCapacity > $currentCount) {
            $needed = $targetCapacity - $currentCount;
            $usedNumbers = $existingPorts->pluck('port_number')->all();
            $created = 0;
            $candidate = 1;

            while ($created < $needed) {
                if (! in_array($candidate, $usedNumbers, true)) {
                    OdpPort::create([
                        'odp_id' => $odp->id,
                        'port_number' => $candidate,
                        'status' => OdpPortStatus::Available,
                    ]);
                    $usedNumbers[] = $candidate;
                    $created++;
                }
                $candidate++;
            }

            return true;
        }

        $removeCount = $currentCount - $targetCapacity;
        $candidates = $existingPorts->sortByDesc('port_number')->take($removeCount);

        foreach ($candidates as $port) {
            if ($port->status !== OdpPortStatus::Available) {
                throw new DomainException("Kapasitas tidak dapat dikurangi karena Port {$port->port_number} berstatus {$port->status->label()}.");
            }

            $hasCustomer = $port->customer()->withTrashed()->exists();
            $hasHistory = DB::table('customer_connection_histories')
                ->where('old_odp_port_id', $port->id)
                ->orWhere('new_odp_port_id', $port->id)
                ->exists();

            if ($hasCustomer || $hasHistory) {
                throw new DomainException("Kapasitas tidak dapat dikurangi karena Port {$port->port_number} memiliki relasi pelanggan atau riwayat koneksi.");
            }
        }

        OdpPort::query()
            ->whereIn('id', $candidates->pluck('id'))
            ->delete();

        return true;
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
