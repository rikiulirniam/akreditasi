<?php

namespace App\Http\Controllers\Api\Akreditasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akreditasi\StoreMappingTimRequest;
use App\Http\Requests\Akreditasi\StoreProjectAkreditasiRequest;
use App\Http\Requests\Akreditasi\UpdateProjectAkreditasiRequest;
use App\Http\Requests\Akreditasi\UpdateProjectStatusRequest;
use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\MappingTimAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Services\Akreditasi\ScoringCalculationService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectAkreditasiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected ScoringCalculationService $scoringService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $projects = ProjectAkreditasi::query()
            ->withRelations()
            ->filterByProdi($request->query('id_prodi'))
            ->filterByJenjang($request->query('id_jenjang'))
            ->filterByStatus($request->query('status_project'))
            ->search($request->query('search'))
            ->latest()
            ->get();

        return $this->successResponse($projects, 'Daftar project akreditasi berhasil diambil');
    }

    public function store(StoreProjectAkreditasiRequest $request): JsonResponse
    {
        $project = ProjectAkreditasi::create($request->validated());

        return $this->successResponse($project, 'Project akreditasi berhasil dibuat', 201);
    }

    public function show(int $id): JsonResponse
    {
        $project = ProjectAkreditasi::query()
            ->withFullDetails()
            ->find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        return $this->successResponse($project, 'Detail project akreditasi berhasil diambil');
    }

    /**
     * Daftar indikator/butir milik instrumen project untuk halaman penilaian reviewer.
     */
    public function indicators(int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);
        if ($project === null) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $instrument = Instrumen::query()
            ->where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
            ->first();

        if ($instrument === null) {
            return $this->successResponse([
                'id_project' => $project->id,
                'id_instrumen' => null,
                'total' => 0,
                'indikator' => [],
            ], 'Daftar indikator project berhasil diambil');
        }

        $indikator = Indikator::query()
            ->with([
                'subkriteria:id,id_kriteria,kode_subkriteria,nama_subkriteria',
                'subkriteria.kriteria:id,kode_kriteria,nama_kriteria',
            ])
            ->withCount('aspeks')
            ->withCount('rubriks')
            ->whereHas('subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->orderBy('urutan_butir')
            ->orderBy('kode_butir')
            ->orderBy('kode_indikator')
            ->get()
            ->map(function (Indikator $item): array {
                $subkriteria = $item->subkriteria;
                $kriteria = $subkriteria?->kriteria;
                $kode = (string) ($item->kode_butir ?? $item->kode_indikator ?? '');
                $deskripsi = (string) ($item->elemen_penilaian ?? $item->deskripsi_indikator ?? '');
                $perhitungan = $this->scoringService->calculationFor($item);

                return [
                    'id' => $item->id,
                    'id_indikator' => $item->id,
                    'kode_indikator' => $item->kode_indikator,
                    'kode_butir' => $item->kode_butir,
                    'deskripsi_indikator' => $item->deskripsi_indikator,
                    'elemen_penilaian' => $item->elemen_penilaian,
                    'label' => trim($kode.($deskripsi !== '' ? ' - '.$deskripsi : '')),
                    'bobot' => (float) ($item->bobot ?? 0),
                    'urutan_butir' => $item->urutan_butir,
                    'kategori_automasi' => $item->kategori_automasi,
                    'mode_skoring' => $item->mode_skoring,
                    'syarat_unggul' => $item->syarat_unggul,
                    'sumber_data' => $item->sumber_data ?? [],
                    'endpoint' => $item->endpoint ?? [],
                    'id_subkriteria' => $item->id_subkriteria,
                    'kode_subkriteria' => $subkriteria?->kode_subkriteria,
                    'nama_subkriteria' => $subkriteria?->nama_subkriteria,
                    'id_kriteria' => $kriteria?->id,
                    'kode_kriteria' => $kriteria?->kode_kriteria,
                    'nama_kriteria' => $kriteria?->nama_kriteria,
                    'jumlah_aspek' => (int) ($item->aspeks_count ?? 0),
                    'jumlah_rubrik' => (int) ($item->rubriks_count ?? 0),
                    'perhitungan' => $perhitungan,
                ];
            })
            ->all();

        return $this->successResponse([
            'id_project' => $project->id,
            'id_instrumen' => $instrument->id,
            'total' => count($indikator),
            'indikator' => $indikator,
        ], 'Daftar indikator project berhasil diambil');
    }

    public function update(UpdateProjectAkreditasiRequest $request, int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $project->update($request->validated());

        return $this->successResponse($project, 'Project akreditasi berhasil diperbarui');
    }

    public function destroy(int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $project->delete();

        return $this->successResponse(null, 'Project akreditasi berhasil dihapus');
    }

    /**
     * Menyimpan pembagian tugas tim/user per indikator pada project akreditasi.
     */
    public function storeMappingTim(StoreMappingTimRequest $request, int $projectId): JsonResponse
    {
        $project = ProjectAkreditasi::find($projectId);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $validated = $request->validated();
        $createdRecords = [];

        DB::transaction(function () use ($projectId, $validated, &$createdRecords) {
            if (isset($validated['assignments']) && is_array($validated['assignments'])) {
                foreach ($validated['assignments'] as $item) {
                    $role = strtoupper($item['role'] ?? 'PIC');
                    $createdRecords[] = MappingTimAkreditasi::updateOrCreate(
                        [
                            'id_project' => $projectId,
                            'id_indikator' => $item['id_indikator'],
                            'role' => $role,
                        ],
                        [
                            'id_user' => $item['id_user'],
                        ]
                    );
                }
            } else {
                $role = strtoupper($validated['role'] ?? 'PIC');
                $createdRecords[] = MappingTimAkreditasi::updateOrCreate(
                    [
                        'id_project' => $projectId,
                        'id_indikator' => $validated['id_indikator'],
                        'role' => $role,
                    ],
                    [
                        'id_user' => $validated['id_user'],
                    ]
                );
            }
        });

        return $this->successResponse(
            $createdRecords,
            'Pembagian tugas tim akreditasi berhasil disimpan',
            201
        );
    }

    /**
     * Mengambil pembagian tugas tim/user per indikator untuk project tertentu.
     */
    public function getMappingTim(Request $request, int $id): JsonResponse
    {
        $request->merge(['id_project' => $id]);

        return app(MappingTimAkreditasiController::class)->index($request);
    }

    /**
     * Mengambil metadata modul kriteria placeholder (Tata Pamong, Keuangan & Sarpras).
     */
    public function getPlaceholderModules(int $id): JsonResponse
    {
        return app(MappingTimAkreditasiController::class)->getPlaceholderModules($id);
    }

    /**
     * Memperbarui siklus status project akreditasi.
     */
    public function updateStatus(UpdateProjectStatusRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();

        $project = ProjectAkreditasi::find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $project->update([
            'status_project' => $validated['status_project'],
        ]);

        return $this->successResponse($project->fresh(), 'Status project akreditasi berhasil diperbarui');
    }

    /**
     * Simulasi skor kuantitatif LAM-INFOKOM (SDM Dosen) terintegrasi data live Kelompok 2.
     */
    public function scoringSimulation(Request $request, int $id, ScoringCalculationService $scoringService): JsonResponse
    {
        $project = ProjectAkreditasi::query()
            ->withRelations()
            ->find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $mahasiswaInput = (int) $request->query('jumlah_mahasiswa', 0);
        $result = $scoringService->simulateDosenScoring($project, $mahasiswaInput);

        return $this->successResponse($result, 'Simulasi skor LAM-INFOKOM berhasil dihitung');
    }
}
