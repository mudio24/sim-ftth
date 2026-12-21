<?php

namespace App\Console\Commands;

use App\Enums\OdpStatus;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Customer;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\Olt;
use App\Models\Pop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedTopologyEnrichmentCommand extends Command
{
    protected $signature = 'ftth:seed-topology-enrichment';

    protected $description = 'Isi data awal desa per wilayah, POP per wilayah (tertaut ke OLT existing), dan ODC awal dari nama ODP secara idempoten.';

    /**
     * @var array<string, list<array{name: string, district: string, regency: string}>>
     */
    private const VILLAGE_SEEDS = [
        'PSK' => [
            ['name' => 'Gempol', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Kalentambo', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Kotasari', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Mundusari', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Patimban', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Pusakaratu', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Rancadaka', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Bojongjaya', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
            ['name' => 'Bojongtengah', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
            ['name' => 'Cigugur', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
            ['name' => 'Cigugur Kaler', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
            ['name' => 'Karanganyar', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
            ['name' => 'Kebondanas', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
            ['name' => 'Pusakajaya', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
            ['name' => 'Rangdu', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
        ],
        'PNB' => [
            ['name' => 'Bobos', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Karangmulya', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Legonkulon', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Legonwetan', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Mayangan', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Pangarengan', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Tegalurung', 'district' => 'Legonkulon', 'regency' => 'Subang'],
        ],
        'PTR' => [
            ['name' => 'Arjasari', 'district' => 'Patrol', 'regency' => 'Indramayu'],
            ['name' => 'Bugel', 'district' => 'Patrol', 'regency' => 'Indramayu'],
            ['name' => 'Limpas', 'district' => 'Patrol', 'regency' => 'Indramayu'],
            ['name' => 'Mekarsari', 'district' => 'Patrol', 'regency' => 'Indramayu'],
            ['name' => 'Patrol', 'district' => 'Patrol', 'regency' => 'Indramayu'],
            ['name' => 'Patrol Baru', 'district' => 'Patrol', 'regency' => 'Indramayu'],
            ['name' => 'Patrol Lor', 'district' => 'Patrol', 'regency' => 'Indramayu'],
            ['name' => 'Sukahaji', 'district' => 'Patrol', 'regency' => 'Indramayu'],
        ],
        'PMK' => [
            ['name' => 'Bongas', 'district' => 'Pamanukan', 'regency' => 'Subang'],
            ['name' => 'Lengkongjaya', 'district' => 'Pamanukan', 'regency' => 'Subang'],
            ['name' => 'Mulyasari', 'district' => 'Pamanukan', 'regency' => 'Subang'],
            ['name' => 'Pamanukan', 'district' => 'Pamanukan', 'regency' => 'Subang'],
            ['name' => 'Pamanukan Hilir', 'district' => 'Pamanukan', 'regency' => 'Subang'],
            ['name' => 'Pamanukan Sebrang', 'district' => 'Pamanukan', 'regency' => 'Subang'],
            ['name' => 'Rancahilir', 'district' => 'Pamanukan', 'regency' => 'Subang'],
            ['name' => 'Rancasari', 'district' => 'Pamanukan', 'regency' => 'Subang'],
            ['name' => 'Karangmulya', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Pangarengan', 'district' => 'Legonkulon', 'regency' => 'Subang'],
        ],
        'RCD' => [
            ['name' => 'Rancadaka', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Patimban', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Pusakaratu', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
        ],
        'SRM' => [
            ['name' => 'Rancadaka', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Pusakaratu', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Patimban', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Kotasari', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
            ['name' => 'Gempol', 'district' => 'Pusakanagara', 'regency' => 'Subang'],
        ],
        'KLM' => [
            ['name' => 'Pangarengan', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Karangmulya', 'district' => 'Legonkulon', 'regency' => 'Subang'],
            ['name' => 'Mulyasari', 'district' => 'Pamanukan', 'regency' => 'Subang'],
        ],
        'BND' => [
            ['name' => 'Pusakajaya', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
            ['name' => 'Kebondanas', 'district' => 'Pusakajaya', 'regency' => 'Subang'],
        ],
    ];

    public function handle(): int
    {
        $stats = [
            'villages_created' => 0,
            'customers_linked_village' => 0,
            'pops_created' => 0,
            'olts_linked_pop' => 0,
            'odcs_created' => 0,
            'odps_linked_odc' => 0,
        ];

        DB::transaction(function () use (&$stats): void {
            $areas = Area::query()->get()->keyBy('code');

            // 1. Seed villages per area
            foreach (self::VILLAGE_SEEDS as $areaCode => $villages) {
                $area = $areas->get($areaCode);
                if (! $area) {
                    continue;
                }

                foreach ($villages as $row) {
                    $village = AreaVillage::query()->firstOrCreate(
                        [
                            'area_id' => $area->id,
                            'name' => $row['name'],
                            'district' => $row['district'],
                        ],
                        [
                            'regency' => $row['regency'],
                            'is_covered' => true,
                        ],
                    );

                    if ($village->wasRecentlyCreated) {
                        $stats['villages_created']++;
                    }
                }
            }

            // 2. Match existing customers to area_village_id when address contains exact desa name
            $villagesByArea = AreaVillage::query()->get()->groupBy('area_id');
            Customer::query()
                ->whereNull('area_village_id')
                ->whereNotNull('address')
                ->chunkById(200, function ($customers) use ($villagesByArea, &$stats): void {
                    foreach ($customers as $customer) {
                        $areaVillages = $villagesByArea->get($customer->area_id);
                        if (! $areaVillages || $areaVillages->isEmpty()) {
                            continue;
                        }

                        // Sort longest village name first so "Pamanukan Sebrang" matches before "Pamanukan"
                        $sorted = $areaVillages->sortByDesc(fn (AreaVillage $v): int => strlen($v->name));
                        $address = ' '.mb_strtolower((string) $customer->address).' ';
                        foreach ($sorted as $village) {
                            $pattern = '/\b'.preg_quote(mb_strtolower($village->name), '/').'\b/u';
                            if (preg_match($pattern, $address) === 1) {
                                $customer->forceFill(['area_village_id' => $village->id])->saveQuietly();
                                $stats['customers_linked_village']++;
                                break;
                            }
                        }
                    }
                });

            // 3. Seed one initial POP per existing area and attach unlinked OLTs
            foreach ($areas as $areaCode => $area) {
                $popCode = 'POP-'.$areaCode.'-01';
                $pop = Pop::query()->firstOrCreate(
                    ['code' => $popCode],
                    [
                        'area_id' => $area->id,
                        'name' => 'POP '.ucwords(strtolower($area->name)),
                        'description' => 'POP utama wilayah '.$area->name.' (diinisialisasi otomatis).',
                        'is_active' => true,
                    ],
                );

                if ($pop->wasRecentlyCreated) {
                    $stats['pops_created']++;
                }

                $updated = Olt::query()
                    ->where('area_id', $area->id)
                    ->whereNull('pop_id')
                    ->update(['pop_id' => $pop->id]);

                $stats['olts_linked_pop'] += $updated;
            }

            // 4. Detect initial ODCs from existing ODP names mentioning "ODC"
            $odpsMentioningOdc = Odp::query()
                ->with(['pon.olt.area'])
                ->where('name', 'like', '%ODC%')
                ->orderBy('id')
                ->get();

            $seqPerPon = [];
            foreach ($odpsMentioningOdc as $odp) {
                if (! $odp->pon || ! $odp->pon->olt || $odp->odc_id !== null) {
                    continue;
                }

                $label = trim((string) preg_replace('/^ODP\s+\d+\s+PON\s+\d+\s*[—–\-]\s*/iu', '', $odp->name));
                $odcKeyName = $this->extractOdcLabel($label);
                $ponId = $odp->pon_id;

                $existingOdc = Odc::query()
                    ->where('pon_id', $ponId)
                    ->where('name', $odcKeyName)
                    ->first();

                if (! $existingOdc) {
                    $seqPerPon[$ponId] = ($seqPerPon[$ponId] ?? Odc::query()->where('pon_id', $ponId)->count()) + 1;
                    $ponToken = strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '', (string) $odp->pon->pon_number)) ?: '0';
                    $code = sprintf('ODC-%s-P%s-%02d', $odp->pon->olt->code, $ponToken, $seqPerPon[$ponId]);

                    $existingOdc = Odc::query()->firstOrCreate(
                        ['code' => $code],
                        [
                            'area_id' => $odp->area_id ?: $odp->pon->olt->area_id,
                            'pon_id' => $ponId,
                            'name' => $odcKeyName,
                            'port_capacity' => 8,
                            'status' => OdpStatus::Active,
                            'description' => 'Terdeteksi otomatis dari nama ODP: '.$odp->name,
                        ],
                    );

                    if ($existingOdc->wasRecentlyCreated) {
                        $stats['odcs_created']++;
                    }
                }

                $odp->forceFill(['odc_id' => $existingOdc->id])->saveQuietly();
                $stats['odps_linked_odc']++;
            }
        });

        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Desa ditambahkan', $stats['villages_created']],
                ['Pelanggan ditautkan ke desa (auto-match alamat)', $stats['customers_linked_village']],
                ['POP dibuat', $stats['pops_created']],
                ['OLT ditautkan ke POP', $stats['olts_linked_pop']],
                ['ODC dibuat dari nama ODP', $stats['odcs_created']],
                ['ODP ditautkan ke ODC', $stats['odps_linked_odc']],
            ],
        );

        return self::SUCCESS;
    }

    private function extractOdcLabel(string $cleanOdpName): string
    {
        if (preg_match('/\b(ODC\s*\d+|ODC\s+G\d+P\d+|ODC\s+[A-Za-z][A-Za-z0-9\s]{1,20}?)(?=\s*\+|\s*$)/iu', $cleanOdpName, $m)) {
            return trim($m[1]);
        }

        if (str_contains(strtoupper($cleanOdpName), 'ODC')) {
            return trim($cleanOdpName);
        }

        return 'ODC '.$cleanOdpName;
    }
}
