<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Support\CoordinateParser;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class ResolveCustomerGmapsCommand extends Command
{
    protected $signature = 'ftth:resolve-customer-gmaps
        {--dry-run : Simulasi tanpa menyimpan ke database}
        {--limit=0 : Batasi jumlah pelanggan yang diproses (0 = semua)}
        {--concurrency=12 : Jumlah request paralel per batch}';

    protected $description = 'Isi koordinat latitude dan longitude pelanggan yang masih kosong dari link Google Maps pada catatan pelanggan.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(0, (int) $this->option('limit'));
        $concurrency = max(1, min(30, (int) $this->option('concurrency')));

        $query = Customer::query()
            ->where(function ($q): void {
                $q->whereNull('latitude')->orWhereNull('longitude');
            })
            ->where('notes', 'like', '%http%')
            ->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $customers = $query->get(['id', 'name', 'latitude', 'longitude', 'notes']);

        if ($customers->isEmpty()) {
            $this->info('Tidak ada pelanggan tanpa koordinat yang memiliki link HTTP pada catatan.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            '%sDitemukan %d pelanggan tanpa koordinat yang memiliki link HTTP...',
            $dryRun ? '[DRY-RUN] ' : '',
            $customers->count(),
        ));

        /** @var array<int, string> $customerUrls */
        $customerUrls = [];
        /** @var array<string, array{latitude: string, longitude: string}|null> $resolvedCache */
        $resolvedCache = [];
        /** @var list<string> $urlsToFetch */
        $urlsToFetch = [];

        foreach ($customers as $customer) {
            $url = $this->extractMapsUrl((string) $customer->notes);
            if ($url === null) {
                continue;
            }

            $customerUrls[$customer->id] = $url;

            if (! array_key_exists($url, $resolvedCache)) {
                $direct = CoordinateParser::extractFromGoogleMapsUrl($url);
                if ($direct !== null) {
                    $resolvedCache[$url] = $direct;
                } else {
                    $resolvedCache[$url] = null;
                    $urlsToFetch[] = $url;
                }
            }
        }

        $uniqueFetchCount = count($urlsToFetch);
        $this->info('Link Google Maps valid: '.count($customerUrls)." pelanggan ({$uniqueFetchCount} shortlink unik perlu di-resolve)...");

        if ($uniqueFetchCount > 0) {
            $bar = $this->output->createProgressBar($uniqueFetchCount);
            $bar->start();

            foreach (array_chunk($urlsToFetch, $concurrency) as $chunk) {
                $responses = Http::pool(function (Pool $pool) use ($chunk): array {
                    $requests = [];
                    foreach ($chunk as $idx => $url) {
                        $requests[$idx] = $pool
                            ->withOptions([
                                'allow_redirects' => ['max' => 8, 'track_redirects' => true],
                                'http_errors' => false,
                            ])
                            ->timeout(12)
                            ->withUserAgent('Mozilla/5.0 (compatible; SIM-FTTH-Geocoder/1.0)')
                            ->get($url);
                    }

                    return $requests;
                });

                foreach ($chunk as $idx => $url) {
                    $resp = $responses[$idx] ?? null;
                    if ($resp instanceof Response) {
                        $resolvedCache[$url] = $this->extractCoordsFromResponse($resp, $url);
                    }
                    $bar->advance();
                }
            }

            $bar->finish();
            $this->newLine(2);
        }

        $updated = 0;
        $skippedNoUrl = $customers->count() - count($customerUrls);
        $failedResolve = 0;
        $failedSamples = [];

        $applyUpdates = function () use ($customers, $customerUrls, $resolvedCache, $dryRun, &$updated, &$failedResolve, &$failedSamples): void {
            foreach ($customers as $customer) {
                if (! isset($customerUrls[$customer->id])) {
                    continue;
                }

                $url = $customerUrls[$customer->id];
                $coords = $resolvedCache[$url] ?? null;

                if ($coords === null) {
                    $failedResolve++;
                    if (count($failedSamples) < 15) {
                        $failedSamples[] = "#{$customer->id} {$customer->name} ({$url})";
                    }

                    continue;
                }

                if (! $dryRun) {
                    Customer::query()
                        ->where('id', $customer->id)
                        ->where(function ($q): void {
                            $q->whereNull('latitude')->orWhereNull('longitude');
                        })
                        ->update([
                            'latitude' => $coords['latitude'],
                            'longitude' => $coords['longitude'],
                            'updated_at' => now(),
                        ]);
                }

                $updated++;
            }
        };

        if ($dryRun) {
            $applyUpdates();
        } else {
            DB::transaction($applyUpdates);
        }

        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Pelanggan diperiksa', $customers->count()],
                ['Berhasil diisi koordinat', $updated],
                ['Link gagal / tanpa titik koordinat', $failedResolve],
                ['Bukan link Maps yang valid', $skippedNoUrl],
            ],
        );

        if ($failedSamples !== []) {
            $this->warn('Contoh link yang tidak menghasilkan koordinat (maks 15):');
            foreach ($failedSamples as $sample) {
                $this->line(" - {$sample}");
            }
        }

        return self::SUCCESS;
    }

    private function extractMapsUrl(string $notes): ?string
    {
        if (preg_match_all('#https?://[^\s|]+#i', $notes, $matches) < 1) {
            return null;
        }

        foreach ($matches[0] as $candidate) {
            $clean = rtrim($candidate, '.,;)');
            $host = strtolower((string) parse_url($clean, PHP_URL_HOST));
            if (
                str_contains($host, 'goo.gl')
                || str_contains($host, 'google.')
            ) {
                return $clean;
            }
        }

        return null;
    }

    /**
     * @return array{latitude: string, longitude: string}|null
     */
    private function extractCoordsFromResponse(Response $response, string $originalUrl): ?array
    {
        try {
            $candidates = [];

            $effective = (string) ($response->effectiveUri() ?? '');
            if ($effective !== '' && $effective !== $originalUrl) {
                $candidates[] = $effective;
            }

            $historyHeader = $response->header('X-Guzzle-Redirect-History');
            if ($historyHeader !== '') {
                foreach (array_reverse(array_map('trim', explode(',', $historyHeader))) as $hop) {
                    if ($hop !== '') {
                        $candidates[] = $hop;
                    }
                }
            }

            $location = $response->header('Location');
            if ($location !== '') {
                $candidates[] = $location;
            }

            foreach ($candidates as $candidateUrl) {
                $parsed = CoordinateParser::extractFromGoogleMapsUrl($candidateUrl);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}
