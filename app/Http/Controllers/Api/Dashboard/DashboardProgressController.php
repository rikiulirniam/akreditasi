<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\MappingTimAkreditasi;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use App\Models\SelfAssessment;
use App\Models\VersiInstrumen;
use App\Services\Akreditasi\AutoEvidenceAttachService;
use App\Services\Akreditasi\DashboardMetricsService;
use App\Services\External\DosenApiService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardProgressController extends Controller
{
    use ApiResponseTrait;

    /**
     * Menyuntikkan service agregasi yang dipakai dashboard dan readiness.
     */
    public function __construct(
        protected DashboardMetricsService $dashboardMetricsService,
        protected AutoEvidenceAttachService $autoEvidenceAttachService,
    ) {}

    /**
     * Mengembalikan progres pengisian bukti untuk seluruh kriteria project.
     */
    public function dashboardProgress(int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $progress = $this->dashboardMetricsService->getDashboardProgress($project);

        if (! $progress['instrument_found']) {
            return $this->errorResponse('Instrumen untuk project ini tidak ditemukan', null, 404);
        }
        unset($progress['instrument_found']);

        return $this->successResponse($progress, 'Metrik progres dashboard berhasil dihitung');
    }

    /**
     * Mengembalikan daftar indikator yang belum memenuhi syarat submit.
     */
    public function readiness(int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $readiness = $this->dashboardMetricsService->getReadiness($project);

        if (! $readiness['instrument_found']) {
            return $this->errorResponse('Instrumen untuk project ini tidak ditemukan', null, 404);
        }
        unset($readiness['instrument_found']);

        return $this->successResponse($readiness, 'Pengecekan kesiapan submit berhasil dilakukan');
    }

    /**
     * Ringkasan validasi narasi dan bukti per indikator untuk halaman Kaprodi.
     *
     * Seluruh field berasal dari database: penugasan PIC, narasi indikator, evidence,
     * dan status verifikasi self-assessment. Tidak ada data contoh/fallback.
     */
    public function validationOverview(Request $request, int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);

        if ($project === null) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $instrument = $this->dashboardMetricsService->findProjectInstrument($project);
        if ($instrument === null) {
            return $this->errorResponse('Instrumen untuk project ini tidak ditemukan', null, 404);
        }

        $indicators = Indikator::query()
            ->forInstrument($instrument->id)
            ->orderBy('kode_indikator')
            ->get(['id', 'id_subkriteria', 'kode_indikator', 'kode_butir', 'deskripsi_indikator']);

        $indicatorIds = $indicators->pluck('id')->map(fn ($value) => (int) $value)->all();
        if ($indicatorIds === []) {
            return $this->successResponse([
                'project_id' => $project->id,
                'nama_project' => $project->nama_project,
                'items' => [],
                'summary' => $this->emptyValidationSummary(),
                'total' => 0,
            ], 'Data validasi indikator berhasil diambil');
        }

        $picRows = MappingTimAkreditasi::query()
            ->where('id_project', $project->id)
            ->whereIn('id_indikator', $indicatorIds)
            ->assignedRoles()
            ->whereNotNull('id_user')
            ->get(['id', 'id_indikator', 'id_user', 'role']);

        $narasiRows = NarasiIndikator::query()
            ->where('id_project', $project->id)
            ->whereIn('id_indikator', $indicatorIds)
            ->get()
            ->keyBy(fn (NarasiIndikator $row) => (int) $row->id_indikator);

        $evidenceRows = ProjectIndicatorEvidence::query()
            ->where('id_project', $project->id)
            ->whereIn('id_indikator', $indicatorIds)
            ->get()
            ->groupBy(fn (ProjectIndicatorEvidence $row) => (int) $row->id_indikator);

        $assessmentRows = SelfAssessment::query()
            ->where('id_project', $project->id)
            ->whereIn('id_indikator', $indicatorIds)
            ->get()
            ->keyBy(fn (SelfAssessment $row) => (int) $row->id_indikator);

        $dosenNames = $this->dosenNamesById($request->bearerToken());

        $items = $indicators->map(function (Indikator $indicator) use (
            $picRows,
            $narasiRows,
            $evidenceRows,
            $assessmentRows,
            $dosenNames,
        ): array {
            $indicatorId = (int) $indicator->id;
            $pic = $picRows->first(fn (MappingTimAkreditasi $row) => (int) $row->id_indikator === $indicatorId
                && strtoupper((string) $row->role) === 'PIC');
            $narasi = $narasiRows->get($indicatorId);
            $assessment = $assessmentRows->get($indicatorId);
            $bukti = [];

            foreach ($evidenceRows->get($indicatorId, collect()) as $evidence) {
                if (! filled($evidence->link_evidence)) {
                    continue;
                }

                $bukti[] = [
                    'nama' => $evidence->sumber === ProjectIndicatorEvidence::SUMBER_API
                        ? 'Bukti API'
                        : 'Bukti PIC',
                    'url' => (string) $evidence->link_evidence,
                    'sumber' => (string) ($evidence->sumber ?? 'pic'),
                ];
            }

            $hasNarasi = $narasi !== null && filled($narasi->narasi_pic);
            $hasBukti = $bukti !== [];
            $catatanRevisi = trim((string) ($narasi?->catatan_revisi ?? ''));
            $verifikasi = strtolower(trim((string) ($assessment?->status_verifikasi_bukti ?? '')));

            $status = match (true) {
                $catatanRevisi !== '' => 'perlu_revisi',
                $verifikasi === 'disetujui' => 'siap_ditinjau',
                ! $hasNarasi && ! $hasBukti => 'belum_lengkap',
                default => 'menunggu_validasi',
            };

            $picUserId = $pic !== null ? (int) $pic->id_user : null;

            return [
                'id_indikator' => $indicatorId,
                'kode' => (string) ($indicator->kode_butir ?? $indicator->kode_indikator ?? ''),
                'nama' => (string) ($indicator->deskripsi_indikator ?? ''),
                'pic' => $picUserId !== null
                    ? ($dosenNames[$picUserId] ?? "Dosen #{$picUserId}")
                    : '-',
                'status' => $status,
                'narasi' => $narasi?->narasiLengkap() ?? '',
                'narasi_pic' => (string) ($narasi?->narasi_pic ?? ''),
                'kalimat_otomatis' => (string) ($narasi?->kalimat_otomatis ?? ''),
                'bukti' => $bukti,
                'catatan_revisi' => $catatanRevisi,
            ];
        })->values()->all();

        $summary = $this->emptyValidationSummary();
        foreach ($items as $item) {
            if (isset($summary[$item['status']])) {
                $summary[$item['status']]++;
            }
        }

        return $this->successResponse([
            'project_id' => $project->id,
            'nama_project' => $project->nama_project,
            'items' => $items,
            'summary' => $summary,
            'total' => count($items),
        ], 'Data validasi indikator berhasil diambil');
    }

    /**
     * Simpan keputusan validasi Kaprodi untuk satu indikator.
     */
    public function updateValidation(Request $request, int $id, int $indicatorId): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:siap_ditinjau,disetujui,perlu_revisi',
            'catatan_revisi' => 'required_if:status,perlu_revisi|nullable|string|max:2000',
        ]);

        $project = ProjectAkreditasi::find($id);
        if ($project === null) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }
        if (! $this->projectContainsIndicator($project, $indicatorId)) {
            return $this->errorResponse('Indikator tidak ditemukan pada project ini', null, 404);
        }

        $status = $validated['status'] === 'perlu_revisi' ? 'perlu_revisi' : 'disetujui';
        $catatan = trim((string) ($validated['catatan_revisi'] ?? ''));

        $assessment = SelfAssessment::firstOrNew([
            'id_project' => $project->id,
            'id_indikator' => $indicatorId,
        ]);
        $assessment->status_verifikasi_bukti = $status;
        $assessment->save();

        $narasi = NarasiIndikator::firstOrNew([
            'id_project' => $project->id,
            'id_indikator' => $indicatorId,
        ]);
        $narasi->catatan_revisi = $status === 'perlu_revisi' ? $catatan : null;
        $narasi->save();

        return $this->successResponse([
            'id_project' => $project->id,
            'id_indikator' => $indicatorId,
            'status_verifikasi_bukti' => $status,
            'catatan_revisi' => $narasi->catatan_revisi,
        ], $status === 'disetujui'
            ? 'Indikator berhasil disetujui.'
            : 'Permintaan revisi berhasil disimpan.');
    }

    /**
     * @return array<string, int>
     */
    private function emptyValidationSummary(): array
    {
        return [
            'siap_ditinjau' => 0,
            'menunggu_validasi' => 0,
            'perlu_revisi' => 0,
            'belum_lengkap' => 0,
        ];
    }

    /**
     * Nama dosen dari API eksternal, termasuk alias ID legacy (100 + id_dosen).
     *
     * @return array<int, string>
     */
    private function dosenNamesById(?string $token): array
    {
        try {
            $dosenList = (new DosenApiService($token))->getAllDosen();
        } catch (\Throwable) {
            return [];
        }

        $names = [];
        foreach ($dosenList as $dosen) {
            if (! is_array($dosen)) {
                continue;
            }

            $id = (int) ($dosen['id_dosen'] ?? $dosen['id'] ?? 0);
            $nama = trim((string) ($dosen['nama_lengkap'] ?? $dosen['nama'] ?? $dosen['nama_dosen'] ?? ''));
            if ($id < 1 || $nama === '') {
                continue;
            }

            $names[$id] = $nama;
            $names[100 + $id] = $nama;
        }

        return $names;
    }

    /**
     * Membuat project Sarjana 2.1 dan langsung membekukan kalimat/evidence API.
     *
     * Quick-create tidak menulis self_assessment ataupun skor rubrik.
     */
    public function quickCreate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_prodi' => ['required', 'integer'],
        ]);

        $jenjang = Jenjang::query()
            ->where('nama_jenjang', 'Sarjana')
            ->first();
        $jenisInstrumen = JenisInstrumen::query()
            ->where('nama_jenis', 'Instrumen APS untuk Status Terakreditasi Unggul')
            ->first();

        $version = null;
        if ($jenjang) {
            $version = VersiInstrumen::query()
                ->where('nomor_versi', '2.1')
                ->whereHas('jenjangs', function ($j) use ($jenjang) {
                    $j->where('jenjang.id', $jenjang->id)
                        ->where('versi_instrumen_jenjang.status_aktif', true);
                })
                ->orderByDesc('tanggal_berlaku')
                ->first();
        }

        if (! $version || ! $jenjang || ! $jenisInstrumen) {
            return $this->errorResponse(
                'Master data aktif untuk pembuatan project Sarjana belum lengkap',
                [
                    'master_data' => [
                        'Pastikan versi instrumen 2.1 aktif, jenjang Sarjana, dan jenis Akreditasi Unggul tersedia.',
                    ],
                ],
                422
            );
        }

        $instrumentExists = Instrumen::query()
            ->where('id_versi_instrumen', $version->id)
            ->where('id_jenjang', $jenjang->id)
            ->where('id_jenis_instrumen', $jenisInstrumen->id)
            ->exists();

        if (! $instrumentExists) {
            return $this->errorResponse(
                'Instrumen aktif untuk kombinasi project Sarjana tidak ditemukan',
                ['instrumen' => ['Instrumen 2.1 untuk Sarjana dan Akreditasi Unggul belum tersedia.']],
                422
            );
        }

        $year = now()->year;

        // Pemanggilan ulang untuk prodi dan instrumen yang sama harus memakai project Draft yang sudah ada.
        $project = ProjectAkreditasi::query()
            ->where('id_prodi', $validated['id_prodi'])
            ->where('id_versi_instrumen', $version->id)
            ->where('id_jenjang', $jenjang->id)
            ->where('id_jenis_instrumen', $jenisInstrumen->id)
            ->where('status_project', 'Draft')
            ->first();

        if ($project === null) {
            $project = DB::transaction(fn () => ProjectAkreditasi::create([
                'id_prodi' => $validated['id_prodi'],
                'id_versi_instrumen' => $version->id,
                'id_jenjang' => $jenjang->id,
                'id_jenis_instrumen' => $jenisInstrumen->id,
                'nama_project' => 'Akreditasi Program Studi Sarjana '.$year,
                'tahun_target_submit' => $year,
                'status_project' => 'Draft',
            ]));
        }

        try {
            $autoAttach = $this->autoEvidenceAttachService->attachForProject($project, $request->bearerToken());
        } catch (\Throwable $exception) {
            // Kegagalan tak terduga tidak boleh menggagalkan project yang sudah dibuat.
            $autoAttach = [
                'project_id' => $project->id,
                'snapshot_kalimat' => [],
                'auto_evidence' => [],
                'completion_percent' => 0.0,
                'auto_attach' => [
                    'total' => 0,
                    'total_otomatis' => 0,
                    'sukses' => 0,
                    'gagal' => 1,
                    'dilewati' => 0,
                    'errors' => [['error' => $exception->getMessage()]],
                ],
            ];
        }

        $payload = [
            'project' => $project,
            'project_id' => $project->id,
            'id' => $project->id,
            'id_prodi' => $project->id_prodi,
            'id_versi_instrumen' => $project->id_versi_instrumen,
            'id_jenjang' => $project->id_jenjang,
            'id_jenis_instrumen' => $project->id_jenis_instrumen,
            'nama_project' => $project->nama_project,
            'tahun_target_submit' => $project->tahun_target_submit,
            'status_project' => $project->status_project,
            'snapshot_kalimat' => $autoAttach['snapshot_kalimat'] ?? [],
            'auto_evidence' => $autoAttach['auto_evidence'] ?? [],
            'completion_percent' => $autoAttach['completion_percent'] ?? 0.0,
            'auto_attach' => $autoAttach['auto_attach'] ?? [],
        ];

        // Field kontrak tersedia baik di root maupun di `data` untuk kompatibilitas klien.
        return response()->json([
            'success' => true,
            'message' => 'Project Akreditasi Program Studi Sarjana berhasil dibuat',
            'data' => $payload,
            'errors' => null,
            ...collect($payload)->except('project')->all(),
        ], 201);
    }

    /**
     * Menampilkan evidence API dan PIC milik satu indikator pada project (read-only untuk PIC).
     */
    public function showEvidence(int $id, int $indicatorId): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        if (! $this->projectContainsIndicator($project, $indicatorId)) {
            return $this->errorResponse('Indikator tidak ditemukan pada project ini', null, 404);
        }

        return $this->successResponse($this->evidencePayload($project->id, $indicatorId), 'Bukti indikator berhasil diambil');
    }

    /**
     * Menyimpan atau memperbarui tautan evidence PIC. Evidence API tidak pernah ditimpa.
     */
    public function storeEvidence(Request $request, int $id, int $indicatorId): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);

        if (! $project) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        if (! $this->projectContainsIndicator($project, $indicatorId)) {
            return $this->errorResponse('Indikator tidak ditemukan pada project ini', null, 404);
        }
        if (! $this->canWritePicEvidence($request, $project, $indicatorId)) {
            return $this->errorResponse('Anda tidak memiliki hak menyimpan bukti PIC untuk indikator ini', null, 403);
        }

        $validated = $request->validate([
            'link_evidence' => ['required', 'string', 'max:2048'],
        ]);

        $evidence = ProjectIndicatorEvidence::updateOrCreate(
            [
                'id_project' => $project->id,
                'id_indikator' => $indicatorId,
                'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
            ],
            [
                'link_evidence' => $validated['link_evidence'],
                'idempotency_key' => sprintf('pic:%d:%d', $project->id, $indicatorId),
                'is_immutable' => false,
            ]
        );

        return $this->successResponse($evidence, 'Bukti PIC berhasil disimpan');
    }

    /**
     * Endpoint khusus evidence otomatis per indikator.
     */
    public function showIndicatorAutoEvidence(int $id, int $indicatorId): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);
        if ($project === null) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }
        if (! $this->projectContainsIndicator($project, $indicatorId)) {
            return $this->errorResponse('Indikator tidak ditemukan pada project ini', null, 404);
        }

        return $this->successResponse(
            [
                ...$this->evidencePayload($project->id, $indicatorId),
                'read_only_for_pic' => true,
            ],
            'Evidence otomatis berhasil diambil',
        );
    }

    /**
     * Retry attach evidence otomatis; idempotent dan tidak menimpa evidence PIC.
     */
    public function attachAutoEvidence(Request $request, int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);
        if ($project === null) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $result = $this->autoEvidenceAttachService->attachForProject(
            $project,
            $request->bearerToken(),
            false,
            $this->autoEvidenceOptions($request),
        );

        return $this->successResponse($result, 'Auto evidence berhasil diproses');
    }

    /**
     * Refresh snapshot API dengan audit. Narasi PIC tidak disentuh; kalimat otomatis
     * hanya diregenerasi bila sebelumnya tidak tersedia dan data API nyata tersedia.
     */
    public function refreshAutoEvidence(Request $request, int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);
        if ($project === null) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $options = $this->autoEvidenceOptions($request);
        $indicatorId = $options['id_indikator'] !== null ? (int) $options['id_indikator'] : null;
        $result = $this->autoEvidenceAttachService->refreshForProject(
            $project,
            $request->bearerToken(),
            $indicatorId,
            $options,
        );

        return $this->successResponse($result, 'Snapshot evidence otomatis berhasil di-refresh');
    }

    /**
     * Opsi opsional dari klien untuk attach/refresh evidence otomatis.
     *
     * @return array{id_indikator: int|string|null, indikator_ids: mixed, kode_butir: string|null, alasan: string|null}
     */
    private function autoEvidenceOptions(Request $request): array
    {
        $alasan = $request->filled('alasan') ? trim((string) $request->input('alasan')) : '';

        return [
            'id_indikator' => $request->input('id_indikator'),
            'indikator_ids' => $request->input('indikator_ids'),
            'kode_butir' => $request->filled('kode_butir') ? (string) $request->input('kode_butir') : null,
            'alasan' => $alasan !== '' ? mb_substr($alasan, 0, 1000) : null,
        ];
    }

    /**
     * Dosen hanya boleh menulis evidence PIC saat ia PJ/PIC pada butir tersebut.
     */
    private function canWritePicEvidence(Request $request, ProjectAkreditasi $project, int $indicatorId): bool
    {
        $user = $request->user();
        $role = strtoupper((string) ($user?->role ?? ''));

        if (in_array($role, ['ADMINISTRATOR', 'KAPRODI'], true)) {
            return true;
        }
        if ($role !== 'DOSEN' || $user === null) {
            return false;
        }

        return MappingTimAkreditasi::query()
            ->forProject($project->id)
            ->forIndikator($indicatorId)
            ->forUser((int) ($user->id ?? $user->getAuthIdentifier()))
            ->assignedRoles()
            ->exists();
    }

    /**
     * @return array{api: array<int, mixed>, pic: array<int, mixed>, auto: array<int, mixed>, evidence: array<int, mixed>, id: int|null, sumber: string|null, link_evidence: string|null, is_immutable: bool, updated_at: string|null}
     */
    private function evidencePayload(int $projectId, int $indicatorId): array
    {
        $evidence = ProjectIndicatorEvidence::query()
            ->where('id_project', $projectId)
            ->where('id_indikator', $indicatorId)
            ->get();

        $format = static function (ProjectIndicatorEvidence $item): array {
            return [
                'id' => $item->id,
                'sumber' => $item->sumber,
                'link_evidence' => $item->link_evidence,
                'endpoint' => $item->endpoint ?? [],
                'request_params' => $item->request_params ?? [],
                'api_snapshot' => $item->api_snapshot ?? [],
                'response_digest' => $item->response_digest,
                'idempotency_key' => $item->idempotency_key,
                'is_immutable' => (bool) $item->is_immutable,
                'generated_at' => $item->generatedAtIso(),
                'refreshed_at' => $item->refreshedAtIso(),
                'updated_at' => $item->updated_at?->toISOString(),
            ];
        };

        $api = $evidence->where('sumber', ProjectIndicatorEvidence::SUMBER_API)->map($format)->values()->all();
        $pic = $evidence->where('sumber', ProjectIndicatorEvidence::SUMBER_PIC)->map($format)->values()->all();

        // Baris PIC lama mungkin belum punya sumber; baca sebagai alias tanpa mengubah array pic/auto.
        $legacyPic = $evidence
            ->filter(static fn (ProjectIndicatorEvidence $item): bool => $item->sumber === null)
            ->sortByDesc('id')
            ->first();
        $picAlias = $evidence->where('sumber', ProjectIndicatorEvidence::SUMBER_PIC)->sortByDesc('id')->first() ?? $legacyPic;

        return [
            'api' => $api,
            'pic' => $pic,
            'auto' => $api,
            'evidence' => array_merge($api, $pic),
            'id' => $picAlias?->id,
            'sumber' => $picAlias !== null ? ProjectIndicatorEvidence::SUMBER_PIC : null,
            'link_evidence' => $picAlias?->link_evidence,
            'is_immutable' => (bool) $picAlias?->is_immutable,
            'updated_at' => $picAlias?->updated_at?->toISOString(),
        ];
    }

    /**
     * Mencari instrumen yang sesuai dengan versi, jenjang, dan jenis project.
     */
    private function findProjectInstrument(ProjectAkreditasi $project): ?Instrumen
    {
        return Instrumen::query()
            ->where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
            ->first();
    }

    /**
     * Memastikan indikator memang termasuk pada instrumen milik project.
     */
    private function projectContainsIndicator(ProjectAkreditasi $project, int $indicatorId): bool
    {
        $instrument = $this->findProjectInstrument($project);

        if (! $instrument) {
            return false;
        }

        return Indikator::query()
            ->whereKey($indicatorId)
            ->whereHas('subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->exists();
    }
}
