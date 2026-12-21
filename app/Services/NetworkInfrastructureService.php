<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Odc;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\Pop;
use App\Models\User;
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

    /**
     * @param  list<string>  $options
     */
    public function deleteArea(Area $area, User $actor, array $options = []): void
    {
        app(NetworkDeletionService::class)->delete($area, $actor, $options);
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

    /**
     * @param  list<string>  $options
     */
    public function deleteOlt(Olt $olt, User $actor, array $options = []): void
    {
        app(NetworkDeletionService::class)->delete($olt, $actor, $options);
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

    /**
     * @param  array{area_id: int, name: string, district: ?string, regency: ?string, postal_code: ?string, is_covered: bool, notes: ?string}  $data
     */
    public function saveVillage(?AreaVillage $village, array $data, User $actor): AreaVillage
    {
        return DB::transaction(function () use ($village, $data, $actor): AreaVillage {
            $isNew = $village === null || ! $village->exists;
            $target = $isNew
                ? new AreaVillage
                : AreaVillage::query()->lockForUpdate()->findOrFail($village->id);

            $target->fill($data);
            $target->save();

            $this->recordActivity(
                $actor,
                $isNew ? 'area_village.created' : 'area_village.updated',
                $target,
                ['area_id' => $target->area_id, 'name' => $target->name, 'district' => $target->district]
            );

            return $target;
        });
    }

    public function deleteVillage(AreaVillage $village, User $actor): void
    {
        DB::transaction(function () use ($village, $actor): void {
            $target = AreaVillage::query()->lockForUpdate()->findOrFail($village->id);
            $properties = ['area_id' => $target->area_id, 'name' => $target->name, 'district' => $target->district];
            $targetId = $target->id;
            $target->delete();

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'area_village.deleted',
                'subject_type' => AreaVillage::class,
                'subject_id' => $targetId,
                'properties' => $properties,
            ]);
        });
    }

    /**
     * @param  array{area_id: int, name: string, code: string, address: ?string, latitude: ?string, longitude: ?string, description: ?string, is_active: bool}  $data
     */
    public function savePop(?Pop $pop, array $data, User $actor): Pop
    {
        return DB::transaction(function () use ($pop, $data, $actor): Pop {
            $isNew = $pop === null || ! $pop->exists;
            $target = $isNew
                ? new Pop
                : Pop::query()->lockForUpdate()->findOrFail($pop->id);

            $target->fill($data);
            $target->save();

            $this->recordActivity(
                $actor,
                $isNew ? 'pop.created' : 'pop.updated',
                $target,
                ['code' => $target->code, 'area_id' => $target->area_id, 'is_active' => $target->is_active]
            );

            return $target;
        });
    }

    public function togglePopStatus(Pop $pop, User $actor): Pop
    {
        return DB::transaction(function () use ($pop, $actor): Pop {
            $target = Pop::query()->lockForUpdate()->findOrFail($pop->id);
            $target->is_active = ! $target->is_active;
            $target->save();

            $this->recordActivity(
                $actor,
                'pop.status_toggled',
                $target,
                ['code' => $target->code, 'is_active' => $target->is_active]
            );

            return $target;
        });
    }

    /**
     * @param  list<string>  $options
     */
    public function deletePop(Pop $pop, User $actor, array $options = []): void
    {
        app(NetworkDeletionService::class)->delete($pop, $actor, $options);
    }

    /**
     * @param  array{pon_id: int, area_village_id?: ?int, name: string, code: string, splitter_ratio: ?string, port_capacity: int, in_power_dbm: ?string, out_power_dbm: ?string, address: ?string, latitude: ?string, longitude: ?string, status: string, description: ?string}  $data
     */
    public function saveOdc(?Odc $odc, array $data, User $actor): Odc
    {
        return DB::transaction(function () use ($odc, $data, $actor): Odc {
            $pon = Pon::query()->with('olt:id,area_id')->findOrFail($data['pon_id']);

            $isNew = $odc === null || ! $odc->exists;
            $target = $isNew
                ? new Odc
                : Odc::query()->lockForUpdate()->findOrFail($odc->id);

            $target->fill([
                ...$data,
                'area_id' => $pon->olt->area_id,
                'pon_id' => $pon->id,
                'area_village_id' => $data['area_village_id'] ?? null,
            ]);
            $target->save();

            $this->recordActivity(
                $actor,
                $isNew ? 'odc.created' : 'odc.updated',
                $target,
                ['code' => $target->code, 'pon_id' => $target->pon_id, 'status' => $target->status->value]
            );

            return $target;
        });
    }

    /**
     * @param  list<string>  $options
     */
    public function deleteOdc(Odc $odc, User $actor, array $options = []): void
    {
        app(NetworkDeletionService::class)->delete($odc, $actor, $options);
    }

    /**
     * @param  list<string>  $options
     */
    public function deletePon(Pon $pon, User $actor, array $options = []): void
    {
        app(NetworkDeletionService::class)->delete($pon, $actor, $options);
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
