<?php

namespace App\Http\Controllers\Api\Akreditasi;

use App\Http\Controllers\Controller;
use App\Models\ProjectAkreditasi;
use App\Services\External\DosenApiService;
use App\Services\External\ProdiApiService;
use App\Services\External\TridharmaApiService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

class DataSummaryController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected ProdiApiService $prodiApiService,
        protected DosenApiService $dosenApiService,
        protected TridharmaApiService $tridharmaApiService,
    ) {}

    public function show(int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);
        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $prodi = $this->prodiApiService->getProdiById($project->id_prodi);
        $mahasiswa = $this->prodiApiService->getMahasiswaAktifSummary();
        $lulusan = $this->prodiApiService->getLulusanRingkasan(
            (int) $project->id_prodi,
            $project->tahun_target_submit === null ? null : (int) $project->tahun_target_submit
        );
        $lulusanMeta = $lulusan['_meta'] ?? [];
        $dosen = $this->dosenApiService->getDtpsProfile();
        $tridharma = $this->tridharmaApiService->getSummary();
        $tridharmaMeta = $tridharma['_meta'] ?? [];
        $tridharmaSources = $tridharmaMeta['sources'] ?? [];
        $sourceStatus = static function (string $source, array $metadata): array {
            $isSimulation = (bool) ($metadata['is_simulation'] ?? false);
            $available = (bool) ($metadata['available'] ?? false);

            return [
                'source' => $source,
                'status' => $isSimulation ? 'simulasi' : ($available ? 'api' : 'belum_tersedia'),
                'available' => $available,
                'is_simulation' => $isSimulation,
            ];
        };
        $tridharmaStatus = static fn (string $category): array => $sourceStatus(
            (string) ($tridharmaSources[$category]['source'] ?? 'tridharma:/api'),
            $tridharmaSources[$category] ?? $tridharmaMeta
        );

        $lulusanAvailable = (bool) ($lulusanMeta['available'] ?? false);
        $pending = [
            'akademik:/api/tracer-study',
            'akademik:/api/prestasi',
            'tridharma:pendanaan kegiatan belum tersedia',
        ];
        if (! $lulusanAvailable) {
            array_unshift($pending, 'akademik:/api/lulusan');
        }
        $pending = array_merge($pending, $tridharmaMeta['pending'] ?? []);

        return $this->successResponse([
            'project' => [
                'id' => $project->id,
                'id_prodi' => $project->id_prodi,
                'tahun' => $project->tahun_target_submit,
            ],
            'prodi' => $prodi,
            'mahasiswa' => [
                'total_aktif' => $mahasiswa['total_aktif'],
                'source' => 'akademik:/api/mahasiswa',
                'status' => $sourceStatus('akademik:/api/mahasiswa', $mahasiswa['_meta']),
            ],
            'lulusan' => [
                'total' => $lulusan['total'] ?? null,
                'waktu_tunggu_bulan' => $lulusan['waktu_tunggu_bulan'] ?? null,
                'kesesuaian_bidang' => $lulusan['kesesuaian_bidang'] ?? null,
                'bekerja' => $lulusan['bekerja'] ?? null,
                'tepat_waktu' => $lulusan['tepat_waktu'] ?? null,
            ],
            'prestasi' => [
                'total' => null,
            ],
            'hibah' => [
                'penelitian_nasional' => data_get($tridharma, 'penelitian.hibah_nasional_bima'),
                'penelitian_internal' => data_get($tridharma, 'penelitian.hibah_internal_polines'),
                'pengabdian_nasional' => data_get($tridharma, 'pkm.hibah_pkm_nasional'),
            ],
            'dosen' => $dosen,
            'tridharma' => $tridharma,
            'sumber_data' => [
                'mahasiswa' => $sourceStatus('akademik:/api/mahasiswa', $mahasiswa['_meta']),
                'lulusan' => $sourceStatus(
                    (string) ($lulusanMeta['source'] ?? 'akademik:/api/lulusan/ringkasan'),
                    $lulusanMeta
                ),
                'dosen' => $sourceStatus('tridharma:/api/dosen', $dosen['_meta'] ?? []),
                'penelitian' => $tridharmaStatus('penelitian'),
                'pengabdian' => $tridharmaStatus('pkm'),
                'publikasi' => $tridharmaStatus('publikasi'),
                'hki' => $tridharmaStatus('hki'),
                'hibah' => $tridharmaStatus('hibah'),
                'prestasi' => $sourceStatus('akademik:/api/prestasi', [
                    'available' => false,
                    'is_simulation' => false,
                ]),
                'kerja_sama' => $tridharmaStatus('kerjasama'),
            ],
            'meta' => [
                'is_simulation' => (bool) data_get($tridharma, '_meta.is_simulation', false),
                'pending' => array_values(array_unique($pending)),
            ],
        ], 'Ringkasan data akreditasi berhasil diambil');
    }
}
