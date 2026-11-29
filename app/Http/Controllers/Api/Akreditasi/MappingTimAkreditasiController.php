<?php

namespace App\Http\Controllers\Api\Akreditasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akreditasi\StoreMappingTimRequest;
use App\Models\IndikatorAspek;
use App\Models\MappingTimAkreditasi;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Services\External\DosenApiService;
use App\Services\Narration\NarrationIndikatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * MappingTimAkreditasiController
 *
 * Mengelola penugasan anggota tim pada indikator akreditasi.
 * Setiap indikator bisa memiliki dua peran:
 *   - PJ  (Penanggung Jawab) : bertanggung jawab atas substansi/isi indikator
 *   - PIC (Pelaksana Teknis) : bertanggung jawab mengunggah berkas bukti dukung
 */
class MappingTimAkreditasiController extends Controller
{
    public function __construct(
        protected NarrationIndikatorService $narrationService,
        protected DosenApiService $dosenApiService,
    ) {}

    /**
     * Ambil semua penugasan tim, bisa difilter by project, role, atau user/dosen.
     * Menggunakan local scopes Model untuk Clean Code MVC.
     *
     * GET /api/v1/mapping-tim?id_project=1&role=PJ
     */
    public function index(Request $request): JsonResponse
    {
        $query = MappingTimAkreditasi::withDetails();

        // Filter by project (menggunakan scopeForProject)
        if ($request->filled('id_project')) {
            $query->forProject((int) $request->input('id_project'));
        } elseif ($request->filled('project_id')) {
            $query->forProject((int) $request->input('project_id'));
        }

        // Filter by role (menggunakan scopeForRole)
        if ($request->filled('role')) {
            $query->forRole((string) $request->input('role'));
        }

        // Filter by user / dosen (menggunakan scopeForDosen)
        if ($request->filled('id_user')) {
            $query->forDosen((int) $request->input('id_user'));
        }

        $data = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Data mapping tim akreditasi berhasil diambil.',
            'data' => $data,
        ], 200);
    }

    /**
     * Simpan penugasan — mendukung mode single maupun batch.
     *
     * Mode single  : { id_project, id_user, id_indikator, role }
     * Mode batch   : { id_project, assignments: [{ id_user, id_indikator, role }] }
     *
     * POST /api/v1/mapping-tim
     */
    public function store(StoreMappingTimRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // ── MODE BATCH ──────────────────────────────────────────────────────
        if ($request->has('assignments')) {
            $created = [];
            foreach ($validated['assignments'] as $item) {
                $role = strtoupper($item['role']); // sudah divalidasi in:PJ,PIC
                $created[] = MappingTimAkreditasi::updateOrCreate(
                    // Kunci unik: 1 indikator hanya punya 1 PJ dan 1 PIC per project
                    [
                        'id_project' => $validated['id_project'],
                        'id_indikator' => $item['id_indikator'],
                        'role' => $role,
                    ],
                    // Nilai yang di-upsert
                    ['id_user' => $item['id_user']]
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Batch assignments berhasil disimpan.',
                'data' => $created,
            ], 201);
        }

        // ── MODE SINGLE ─────────────────────────────────────────────────────
        $role = strtoupper($validated['role']); // sudah divalidasi in:PJ,PIC
        $data = MappingTimAkreditasi::updateOrCreate(
            [
                'id_project' => $validated['id_project'],
                'id_indikator' => $validated['id_indikator'],
                'role' => $role,
            ],
            ['id_user' => $validated['id_user']]
        );

        return response()->json([
            'success' => true,
            'message' => 'Penugasan berhasil disimpan.',
            'data' => $data,
        ], 201);
    }

    /**
     * Hapus satu penugasan berdasarkan ID baris mapping.
     *
     * DELETE /api/v1/mapping-tim/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $mapping = MappingTimAkreditasi::findOrFail($id);
        $mapping->delete();

        return response()->json([
            'success' => true,
            'message' => 'Penugasan berhasil dihapus.',
            'data' => null,
        ], 200);
    }

    /**
     * Ambil semua penugasan dosen (PJ/PIC) dengan kontrak narasi dan evidence per indikator.
     *
     * GET /api/v1/dosen/my-assignments
     */
    public function getMyAssignments(Request $request): JsonResponse
    {
        $user = $request->user();
        $userId = (int) ($user?->id ?? $user?->getAuthIdentifier());
        $userIds = $this->resolveAssignmentUserIds($request, $userId);

        $mappings = MappingTimAkreditasi::withDetails()
            ->whereIn('id_user', $userIds)
            ->assignedRoles()
            ->excludeNonHandleCriteria()
            ->get();

        $projectIds = $mappings->pluck('id_project')->unique()->filter()->values()->all();
        $indikatorIds = $mappings->pluck('id_indikator')->unique()->filter()->values()->all();
        $subkriteriaIds = $mappings->pluck('indikator.id_subkriteria')->unique()->filter()->values()->all();

        $statusMaps = MappingTimAkreditasi::getAssignmentStatusMaps($projectIds, $indikatorIds, $subkriteriaIds);
        $narasiRows = $statusMaps['narasi_rows'];
        $evidenceRows = $statusMaps['evidence_rows'];
        $aspeks = IndikatorAspek::query()
            ->whereIn('id_indikator', $indikatorIds)
            ->orderBy('nomor_aspek')
            ->get()
            ->groupBy('id_indikator');

        $assignments = $mappings->map(function ($mapping) use ($narasiRows, $evidenceRows, $aspeks) {
            $key = "{$mapping->id_project}_{$mapping->id_indikator}";
            $indikator = $mapping->indikator;
            $narasi = $narasiRows[$key] ?? new NarasiIndikator([
                'id_project' => $mapping->id_project,
                'id_indikator' => $mapping->id_indikator,
                'status_kalimat' => 'belum_dibuat',
            ]);

            $narasiPayload = $this->narrationService->assignmentPayload(
                $narasi,
                $indikator,
                $aspeks->get($mapping->id_indikator, collect()),
                $evidenceRows[$key] ?? [],
                true,
            );

            return [
                'id_mapping' => $mapping->id,
                'role' => $mapping->role,
                'id_project' => $mapping->id_project,
                'nama_project' => $mapping->project?->nama_project,
                'status_project' => $mapping->project?->status_project,
                'id_indikator' => $mapping->id_indikator,
                'kode_indikator' => $indikator?->kode_indikator,
                'deskripsi' => $indikator?->deskripsi_indikator,
                'bobot' => $indikator?->bobot,
                'kriteria' => $indikator?->subkriteria?->kriteria?->nama_kriteria,
                'subkriteria' => $indikator?->subkriteria?->kode_subkriteria,
                ...$narasiPayload,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Daftar penugasan dosen berhasil diambil.',
            'data' => $assignments,
            'meta' => [
                'total' => $assignments->count(),
                'id_user' => (string) $userId,
            ],
        ], 200);
    }

    /**
     * ID penugasan di database tidak selalu sama dengan ID akun SSO.
     * Token yang tervalidasi membawa email/nama; cocokkan ke daftar dosen eksternal lalu
     * sertakan ID dosen dan ID legacy (100 + id_dosen) yang dipakai seeder lama.
     *
     * @return array<int, int>
     */
    protected function resolveAssignmentUserIds(Request $request, int $userId): array
    {
        $ids = collect([$userId]);
        $jwtUser = $request->attributes->get('jwt_user', []);
        $email = strtolower(trim((string) ($jwtUser['email'] ?? '')));
        $nama = $this->normalizeNama((string) ($jwtUser['nama'] ?? ''));

        if ($email !== '' || $nama !== '') {
            try {
                foreach ($this->dosenApiService->getAllDosen() as $dosen) {
                    if (! is_array($dosen)) {
                        continue;
                    }

                    $dosenId = (int) ($dosen['id_dosen'] ?? $dosen['id'] ?? 0);
                    if ($dosenId < 1) {
                        continue;
                    }

                    $dosenEmail = strtolower(trim((string) ($dosen['email'] ?? '')));
                    $dosenNama = $this->normalizeNama((string) ($dosen['nama_lengkap'] ?? $dosen['nama'] ?? ''));
                    $emailMatch = $email !== '' && $dosenEmail !== '' && $email === $dosenEmail;
                    $namaMatch = $nama !== '' && $dosenNama !== ''
                        && ($nama === $dosenNama || str_contains($dosenNama, $nama) || str_contains($nama, $dosenNama));

                    if ($emailMatch || $namaMatch) {
                        $ids->push($dosenId, 100 + $dosenId);
                    }
                }
            } catch (\Throwable $e) {
                // Identitas dari klaim token tetap dipakai bila API dosen tidak tersedia.
            }
        }

        return $ids->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Normalisasi nama untuk pencocokan nama dengan/ tanpa gelar.
     */
    protected function normalizeNama(string $nama): string
    {
        $nama = strtolower($nama);
        $nama = preg_replace('/[^a-z0-9]+/', ' ', $nama) ?? '';
        $gelar = [
            'dr', 'prof', 'ir', 'st', 'mt', 'mkom', 'mcs', 'msc', 'mhum', 'phd',
            'scom', 'skom', 'spd', 'sag', 'sh', 'meng', 'mtd', 'mkt', 'mkom',
        ];

        return trim(implode(' ', array_filter(
            explode(' ', $nama),
            fn (string $token): bool => $token !== '' && ! in_array($token, $gelar, true)
        )));
    }

    /**
     * Mengembalikan metadata kriteria/modul read-only (placeholder) yang tidak ditangani mitra
     * (Tata Pamong, Keuangan & Sarpras) agar struktur 9 kriteria LAM-INFOKOM tetap lengkap di UI.
     *
     * GET /api/v1/projects/{id}/placeholder-modules
     */
    public function getPlaceholderModules(int $id): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);

        if (! $project) {
            return response()->json([
                'success' => false,
                'message' => 'Project akreditasi tidak ditemukan.',
                'data' => null,
            ], 404);
        }

        $placeholders = [
            [
                'kode_kriteria' => 'C.2',
                'nama_kriteria' => 'Tata Pamong, Tata Kelola, dan Kerjasama',
                'is_placeholder' => true,
                'mode' => 'read_only',
                'status' => 'Aktif (Placeholder LAM-INFOKOM)',
                'keterangan' => 'Modul Tata Pamong, Tata Kelola, dan Kerjasama disajikan sebagai komponen display data statis/read-only untuk kelengkapan 9 kriteria LAM-INFOKOM.',
            ],
            [
                'kode_kriteria' => 'C.5',
                'nama_kriteria' => 'Keuangan, Sarana, dan Prasarana',
                'total_bobot' => 40,
                'is_placeholder' => true,
                'mode' => 'read_only',
                'status' => 'Aktif (Placeholder LAM-INFOKOM)',
                'catatan_sistem' => 'Komponen Read-Only LAM-INFOKOM (Data dikelola oleh SPMI Pusat Polines)',
                'keterangan' => 'Modul Keuangan, Sarana, dan Prasarana disajikan sebagai komponen display data statis/read-only tanpa transaksi form input borang.',
                'subkriteria' => [
                    [
                        'kode_subkriteria' => '5.1',
                        'nama_subkriteria' => 'Standar Tata Kelola Otonom & Transparan',
                        'is_editable' => false,
                        'status' => 'Statis / Read-Only',
                    ],
                    [
                        'kode_subkriteria' => '5.2',
                        'nama_subkriteria' => 'Sarana, Prasarana, dan Keuangan',
                        'is_editable' => false,
                        'status' => 'Statis / Read-Only',
                    ],
                ],
            ],
        ];

        return response()->json([
            'success' => true,
            'message' => 'Data modul placeholder berhasil diambil.',
            'data' => $placeholders,
            'meta' => [
                'id_project' => $id,
                'nama_project' => $project->nama_project,
                'total' => count($placeholders),
            ],
        ], 200);
    }
}
