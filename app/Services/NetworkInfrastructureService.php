<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class NetworkInfrastructureService
{
    /**
     * @param  array{name: string, code: string, description: ?string, is_active: bool}  $data
     */
    public function saveArea(?Area $area, array $data, User $actor): Area
    {
        return DB::transaction(function () use ($area, $data, $actor): Area {
            $isNew = $area === null || ! $area->exists;
            $target = $isNew
                ? new Area
                : Area::query()->lockForUpdate()->findOrFail($area->id);

            $target->fill($data);
            $target->save();

            $this->recordActivity(
                $actor,
                $isNew ? 'area.created' : 'area.updated',
                $target,
                ['code' => $target->code, 'is_active' => $target->is_active]
            );

            return $target;
        });
    }

    public function toggleAreaStatus(Area $area, User $actor): Area
    {
        return DB::transaction(function () use ($area, $actor): Area {
            $target = Area::query()->lockForUpdate()->findOrFail($area->id);
            $target->is_active = ! $target->is_active;
            $target->save();

            $this->recordActivity(
                $actor,
                'area.status_toggled',
                $target,
                ['code' => $target->code, 'is_active' => $target->is_active]
            );

            return $target;
        });
    }

    public function deleteArea(Area $area, User $actor): void
    {
        DB::transaction(function () use ($area, $actor): void {
            $target = Area::query()->lockForUpdate()->findOrFail($area->id);

            $hasRelations = $target->olts()->exists()
                || $target->odps()->exists()
                || $target->customers()->withTrashed()->exists();

            if ($hasRelations) {
                throw new DomainException('Wilayah tidak dapat dihapus karena masih memiliki OLT, ODP, atau pelanggan terkait.');
            }

            $properties = ['name' => $target->name, 'code' => $target->code];
            $targetId = $target->id;
            $target->delete();

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'area.deleted',
                'subject_type' => Area::class,
                'subject_id' => $targetId,
                'properties' => $properties,
            ]);
        });
    }

    /**
     * @param  array{area_id: int, name: string, code: string, brand: ?string, model: ?string, ip_address: ?string, address: ?string, latitude: ?string, longitude: ?string, description: ?string, is_active: bool}  $data
     */
    public function saveOlt(?Olt $olt, array $data, User $actor): Olt
    {
        return DB::transaction(function () use ($olt, $data, $actor): Olt {
            $isNew = $olt === null || ! $olt->exists;
            $target = $isNew
                ? new Olt
                : Olt::query()->lockForUpdate()->findOrFail($olt->id);

            $target->fill($data);
            $target->save();

            $this->recordActivity(
                $actor,
                $isNew ? 'olt.created' : 'olt.updated',
                $target,
                ['code' => $target->code, 'area_id' => $target->area_id, 'is_active' => $target->is_active]
            );

            return $target;
        });
    }

    public function toggleOltStatus(Olt $olt, User $actor): Olt
    {
        return DB::transaction(function () use ($olt, $actor): Olt {
            $target = Olt::query()->lockForUpdate()->findOrFail($olt->id);
            $target->is_active = ! $target->is_active;
            $target->save();

            $this->recordActivity(
                $actor,
                'olt.status_toggled',
                $target,
                ['code' => $target->code, 'is_active' => $target->is_active]
            );

            return $target;
        });
    }

    public function deleteOlt(Olt $olt, User $actor): void
    {
        DB::transaction(function () use ($olt, $actor): void {
            $target = Olt::query()->lockForUpdate()->findOrFail($olt->id);

            if ($target->pons()->exists()) {
                throw new DomainException('OLT tidak dapat dihapus karena masih memiliki data PON terkait.');
            }

            $properties = ['name' => $target->name, 'code' => $target->code];
            $targetId = $target->id;
            $target->delete();

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'olt.deleted',
                'subject_type' => Olt::class,
                'subject_id' => $targetId,
                'properties' => $properties,
            ]);
        });
    }

    /**
     * @param  array{olt_id: int, pon_number: int, label: ?string, description: ?string, is_active: bool}  $data
     */
    public function savePon(?Pon $pon, array $data, User $actor): Pon
    {
        return DB::transaction(function () use ($pon, $data, $actor): Pon {
            $isNew = $pon === null || ! $pon->exists;
            $target = $isNew
                ? new Pon
                : Pon::query()->lockForUpdate()->findOrFail($pon->id);

            $target->fill($data);
            $target->save();

            $this->recordActivity(
                $actor,
                $isNew ? 'pon.created' : 'pon.updated',
                $target,
                ['olt_id' => $target->olt_id, 'pon_number' => $target->pon_number, 'is_active' => $target->is_active]
            );

            return $target;
        });
    }

    public function togglePonStatus(Pon $pon, User $actor): Pon
    {
        return DB::transaction(function () use ($pon, $actor): Pon {
            $target = Pon::query()->lockForUpdate()->findOrFail($pon->id);
            $target->is_active = ! $target->is_active;
            $target->save();

            $this->recordActivity(
                $actor,
                'pon.status_toggled',
                $target,
                ['olt_id' => $target->olt_id, 'pon_number' => $target->pon_number, 'is_active' => $target->is_active]
            );

            return $target;
        });
    }

    public function deletePon(Pon $pon, User $actor): void
    {
        DB::transaction(function () use ($pon, $actor): void {
            $target = Pon::query()->lockForUpdate()->findOrFail($pon->id);

            if ($target->odps()->exists()) {
                throw new DomainException('PON tidak dapat dihapus karena masih memiliki data ODP terkait.');
            }

            $properties = ['olt_id' => $target->olt_id, 'pon_number' => $target->pon_number];
            $targetId = $target->id;
            $target->delete();

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'pon.deleted',
                'subject_type' => Pon::class,
                'subject_id' => $targetId,
                'properties' => $properties,
            ]);
        });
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
