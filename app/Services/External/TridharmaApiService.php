<?php

namespace App\Services\External;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TridharmaApiService
{
    protected string $baseUrl;

    protected ?string $token;

    public function __construct(?string $token = null)
    {
        $this->baseUrl = rtrim((string) config('services.external.tridharma_url', 'https://tridharma.fayra.my.id/api'), '/');
        $this->token = $token ?? request()?->bearerToken();
    }

    /**
     * Mengambil ringkasan Tridharma dari API Kelompok 2 (atau fallback terkurasi).
     *
     * @return array<string, mixed>
     */
    public function getSummary(?string $token = null): array
    {
        $collections = $this->getCollections($token);

        if (($collections['_meta']['available'] ?? false) && ! ($collections['_meta']['is_simulation'] ?? true)) {
            return $this->buildSummaryFromApi(
                $collections['kegiatan'] ?? null,
                $collections['luaran'] ?? null,
                $collections['kerja_sama'] ?? null,
            );
        }

        return $this->getCuratedSummary(false);
    }

    /**
     * Koleksi mentah dari endpoint Tridharma yang dipakai narasi per butir.
     *
     * Null pada salah satu koleksi berarti endpoint tersebut tidak tersedia;
     * nilai fallback tidak pernah dipakai sebagai angka/detail resmi.
     *
     * @return array{kegiatan: array<int, array<string, mixed>>|null, luaran: array<int, array<string, mixed>>|null, kerja_sama: array<int, array<string, mixed>>|null, _meta: array<string, mixed>}
     */
    public function getCollections(?string $token = null): array
    {
        $authToken = $token ?? $this->token;
        $cacheKey = 'external_tridharma_collections_v1_'.md5((string) $authToken);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($authToken): array {
            $meta = [
                'source' => 'fallback',
                'available' => false,
                'is_simulation' => true,
                'endpoints' => ['/kegiatan', '/luaran', '/kerja-sama'],
                'sources' => [
                    'penelitian' => ['available' => false, 'is_simulation' => true],
                    'pkm' => ['available' => false, 'is_simulation' => true],
                    'publikasi' => ['available' => false, 'is_simulation' => true],
                    'hki' => ['available' => false, 'is_simulation' => true],
                    'kerjasama' => ['available' => false, 'is_simulation' => true],
                ],
            ];

            try {
                $activities = $this->fetchCollection('/kegiatan', $authToken);
                $outputs = $this->fetchCollection('/luaran', $authToken);
                $partnerships = $this->fetchCollection('/kerja-sama', $authToken);

                if ($activities !== null || $outputs !== null || $partnerships !== null) {
                    return [
                        'kegiatan' => $activities,
                        'luaran' => $outputs,
                        'kerja_sama' => $partnerships,
                        '_meta' => array_merge($meta, [
                            'source' => 'api',
                            'available' => true,
                            'is_simulation' => false,
                            'sources' => [
                                'penelitian' => ['available' => $activities !== null, 'is_simulation' => false],
                                'pkm' => ['available' => $activities !== null, 'is_simulation' => false],
                                'publikasi' => ['available' => $outputs !== null, 'is_simulation' => false],
                                'hki' => ['available' => $outputs !== null, 'is_simulation' => false],
                                'kerjasama' => ['available' => $partnerships !== null, 'is_simulation' => false],
                            ],
                        ]),
                    ];
                }
            } catch (Exception) {
                // API Kelompok 2 unreachable / token tidak tersedia -> fallback ditandai sebagai simulasi.
            }

            return [
                'kegiatan' => null,
                'luaran' => null,
                'kerja_sama' => null,
                '_meta' => $meta,
            ];
        });
    }

    /**
     * Ringkasan agregat standar Tridharma Kelompok 2 (175 publikasi, riset, PkM, HKI, kemitraan DUDIKA).
     *
     * @return array<string, mixed>
     */
    public function getCuratedSummary(bool $fromApi = false): array
    {
        return [
            'penelitian' => [
                'total_kegiatan' => 42,
                'melibatkan_mahasiswa' => 35,
                'hibah_nasional_bima' => 8,
                'hibah_internal_polines' => 26,
                'hibah_internasional' => 0,
                'mandiri' => 8,
            ],
            'pkm' => [
                'total_kegiatan' => 28,
                'melibatkan_mahasiswa' => 24,
                'hibah_pkm_nasional' => 4,
                'hibah_internal' => 24,
                'hibah_internasional' => 0,
            ],
            'publikasi' => [
                'jurnal_internasional_scopus' => 18,
                'jurnal_nasional_sinta' => 64,
                'prosiding_seminar_ieee' => 32,
                'buku_isbn' => 12,
            ],
            'hki' => [
                'paten_terdaftar' => 3,
                'hak_cipta_program_komputer' => 22,
            ],
            'kerjasama_dudika_aktif' => 15,
            '_meta' => [
                'source' => $fromApi ? 'api' : 'fallback',
                'available' => $fromApi,
                'is_simulation' => ! $fromApi,
                'endpoints' => ['/kegiatan', '/luaran', '/kerja-sama'],
                'sources' => [
                    'penelitian' => ['source' => 'fallback:/kegiatan?id_jenis_kegiatan=1', 'available' => $fromApi, 'is_simulation' => ! $fromApi],
                    'pkm' => ['source' => 'fallback:/kegiatan?id_jenis_kegiatan=2', 'available' => $fromApi, 'is_simulation' => ! $fromApi],
                    'publikasi' => ['source' => 'fallback:/luaran', 'available' => $fromApi, 'is_simulation' => ! $fromApi],
                    'hki' => ['source' => 'fallback:/luaran', 'available' => $fromApi, 'is_simulation' => ! $fromApi],
                    'hibah' => ['source' => 'fallback:pendanaan kegiatan sintetis', 'available' => $fromApi, 'is_simulation' => ! $fromApi],
                    'kerjasama' => ['source' => 'fallback:/kerja-sama', 'available' => $fromApi, 'is_simulation' => ! $fromApi],
                ],
            ],
        ];
    }

    /**
     * Mengambil koleksi API dengan dukungan response pagination Laravel.
     *
     * @return array<int, array<string, mixed>>|null Null jika endpoint gagal atau tidak tersedia.
     */
    protected function fetchCollection(string $path, ?string $token): ?array
    {
        $response = Http::timeout(8)
            ->acceptJson()
            ->when($token, fn ($http) => $http->withToken($token))
            ->get($this->baseUrl.$path);

        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json('data') ?? $response->json();
        $items = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : null;
    }

    /**
     * Membentuk ringkasan narasi dari endpoint Tridharma yang benar-benar tersedia.
     *
     * @param  array<int, array<string, mixed>>|null  $activities
     * @param  array<int, array<string, mixed>>|null  $outputs
     * @param  array<int, array<string, mixed>>|null  $partnerships
     * @return array<string, mixed>
     */
    protected function buildSummaryFromApi(?array $activities, ?array $outputs, ?array $partnerships): array
    {
        $research = $activities === null
            ? null
            : array_values(array_filter($activities, fn (array $item): bool => (int) ($item['id_jenis_kegiatan'] ?? 0) === 1));
        $pkm = $activities === null
            ? null
            : array_values(array_filter($activities, fn (array $item): bool => (int) ($item['id_jenis_kegiatan'] ?? 0) === 2));
        $countStudents = static function (array $items): int {
            return count(array_filter($items, function (array $item): bool {
                return collect($item['anggota'] ?? [])->contains(fn (array $member): bool => ! empty($member['id_mahasiswa']));
            }));
        };
        $outputName = static fn (array $item): string => strtolower((string) data_get($item, 'jenis_luaran.nama_jenis_luaran', ''));

        $international = $outputs === null
            ? null
            : count(array_filter($outputs, fn (array $item): bool => str_contains($outputName($item), 'internasional')));
        $national = $outputs === null
            ? null
            : count(array_filter(
                $outputs,
                fn (array $item): bool => preg_match('/(?<![a-z])nasional(?![a-z])/i', $outputName($item)) === 1,
            ));
        $prosiding = $outputs === null
            ? null
            : count(array_filter($outputs, fn (array $item): bool => str_contains($outputName($item), 'prosiding')));
        $hki = $outputs === null
            ? null
            : count(array_filter($outputs, fn (array $item): bool => str_contains($outputName($item), 'hki') || ! empty($item['nomor_sertifikat_hki'])));
        $activePartnerships = $partnerships === null
            ? null
            : count(array_filter($partnerships, fn (array $item): bool => strtolower((string) ($item['status'] ?? '')) === 'aktif'));

        return [
            'penelitian' => [
                'total_kegiatan' => $research === null ? null : count($research),
                'melibatkan_mahasiswa' => $research === null ? null : $countStudents($research),
                'hibah_nasional_bima' => null,
                'hibah_internal_polines' => null,
                'hibah_internasional' => null,
                'mandiri' => null,
            ],
            'pkm' => [
                'total_kegiatan' => $pkm === null ? null : count($pkm),
                'melibatkan_mahasiswa' => $pkm === null ? null : $countStudents($pkm),
                'hibah_pkm_nasional' => null,
                'hibah_internal' => null,
                'hibah_internasional' => null,
            ],
            'publikasi' => [
                'jurnal_internasional_scopus' => $international,
                'jurnal_nasional_sinta' => $national,
                'prosiding_seminar_ieee' => $prosiding,
                'buku_isbn' => $outputs === null
                    ? null
                    : count(array_filter($outputs, fn (array $item): bool => str_contains($outputName($item), 'buku'))),
            ],
            'hki' => [
                'paten_terdaftar' => $hki,
                'hak_cipta_program_komputer' => $hki,
            ],
            'kerjasama_dudika_aktif' => $activePartnerships,
            '_meta' => [
                'source' => 'api',
                'available' => true,
                'is_simulation' => false,
                'endpoints' => ['/kegiatan', '/luaran', '/kerja-sama'],
                'sources' => [
                    'penelitian' => ['source' => 'api:/kegiatan?id_jenis_kegiatan=1', 'available' => $research !== null, 'is_simulation' => false],
                    'pkm' => ['source' => 'api:/kegiatan?id_jenis_kegiatan=2', 'available' => $pkm !== null, 'is_simulation' => false],
                    'publikasi' => ['source' => 'api:/luaran', 'available' => $outputs !== null, 'is_simulation' => false],
                    'hki' => ['source' => 'api:/luaran', 'available' => $outputs !== null, 'is_simulation' => false],
                    'hibah' => ['source' => 'api:/kegiatan dan /luaran', 'available' => false, 'is_simulation' => false],
                    'kerjasama' => ['source' => 'api:/kerja-sama', 'available' => $partnerships !== null, 'is_simulation' => false],
                ],
                'pending' => array_values(array_filter([
                    $activities === null ? 'api:/kegiatan' : null,
                    $outputs === null ? 'api:/luaran' : null,
                    $partnerships === null ? 'api:/kerja-sama' : null,
                    'api:pendanaan kegiatan',
                ])),
            ],
        ];
    }
}
