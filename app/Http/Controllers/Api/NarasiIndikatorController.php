<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akreditasi\StoreNarasiIndikatorRequest;
use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\MappingTimAkreditasi;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use App\Models\TemplateNarasiIndikator;
use App\Services\Narration\NarrationIndikatorService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Narasi per indikator/butir untuk instrumen Sarjana 2.1.
 */
class NarasiIndikatorController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected NarrationIndikatorService $narrationService,
    ) {}

    /**
     * Template, aspek, dan kalimat otomatis yang sudah dibekukan untuk satu butir.
     */
    public function showTemplate(int $id, int $indicatorId): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);
        if ($project === null) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $indikator = Indikator::query()->with('aspeks')->find($indicatorId);
        if ($indikator === null || ! $this->projectContainsIndicator($project, $indicatorId)) {
            return $this->errorResponse('Indikator tidak ditemukan pada project ini', null, 404);
        }

        $narasi = NarasiIndikator::query()
            ->where('id_project', $project->id)
            ->where('id_indikator', $indikator->id)
            ->first();
        $kategori = strtolower((string) ($indikator->kategori_automasi ?? ''));
        $kategoriData = $this->narrationService->kategoriDataFor($indikator, $kategori);
        $template = TemplateNarasiIndikator::resolveFor($indikator, $kategoriData);
        $snapshot = $narasi !== null ? (array) $narasi->data_snapshot : [];
        $evaluasi = $this->narrationService->evaluate($indikator, $snapshot, $indikator->aspeks);

        $kalimatOtomatis = $narasi?->kalimat_otomatis;
        $statusKalimat = $narasi?->status_kalimat ?: 'belum_dibuat';
        if ($narasi === null) {
            $rendered = $this->narrationService->renderKalimat($indikator, $template, [], $evaluasi, $kategoriData);
            $kalimatOtomatis = $rendered['kalimat_otomatis'];
            $statusKalimat = $rendered['status_kalimat'];
        }

        $alasanFallback = null;
        if ($template === null) {
            $alasanFallback = 'Data untuk indikator ini belum tersedia dari API; narasi PIC dapat diisi manual.';
        } elseif ($statusKalimat === 'tidak_tersedia') {
            $catatan = array_values(array_filter(
                (array) data_get($snapshot, 'catatan', []),
                static fn ($item): bool => is_string($item) && trim($item) !== '',
            ));
            $alasanFallback = $catatan !== []
                ? implode(' ', $catatan)
                : (string) ($template->template_tidak_tersedia ?? '');
            if ($alasanFallback === '') {
                $alasanFallback = 'Data butir '.(string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? '').' belum tersedia dari API.';
            }
        }

        $evidencePayload = $this->evidencePayload($project->id, $indikator->id);
        $linkEvidencePic = $evidencePayload['pic'][0]['link_evidence'] ?? null;
        $hasBukti = $evidencePayload['api'] !== [] || $evidencePayload['pic'] !== [] || filled($linkEvidencePic);

        return $this->successResponse([
            'id_project' => $project->id,
            'id_indikator' => $indikator->id,
            'kode_butir' => (string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''),
            'template' => $template === null ? null : [
                'id' => $template->id,
                'id_indikator' => $template->id_indikator,
                'kategori_data' => $template->kategori_data,
                'nama_template' => $template->nama_template,
                'template_tersedia' => $template->template_tersedia,
                'template_tidak_tersedia' => $template->template_tidak_tersedia,
                'template_kalimat_otomatis' => $template->template_kalimat_otomatis,
                'field_mapping' => $template->field_mapping ?? [],
                'aspek_mapping' => $template->aspek_mapping ?? [],
                'sumber_data' => $template->sumber_data ?? [],
                'endpoint' => $template->endpoint ?? [],
                'prioritas' => $template->prioritas,
                'is_active' => $template->is_active,
            ],
            'template_fallback' => $template === null,
            'alasan_fallback' => $alasanFallback,
            'kalimat_otomatis' => $kalimatOtomatis,
            'aspek' => $evaluasi['detail'],
            'syarat_unggul' => $evaluasi['syarat_unggul_teks'],
            'status_kalimat' => $statusKalimat,
            'is_locked' => true,
            'generated_at' => $narasi?->generatedAtIso(),
            'sumber' => data_get($snapshot, 'sources', []),
            'narasi_pic' => $narasi?->narasi_pic,
            'narasi_lengkap' => $this->narrationService->narasiLengkap($narasi),
            'kelengkapan_aspek' => [
                'total' => $evaluasi['total'],
                'terpenuhi' => $evaluasi['terpenuhi'],
                'persentase_kelengkapan_data' => $evaluasi['persentase_kelengkapan_data'],
                'persentase_kelengkapan_indikator' => $evaluasi['persentase_kelengkapan_indikator'],
                'syarat_unggul_terpenuhi' => $evaluasi['syarat_unggul_terpenuhi'],
            ],
            'evidence' => $evidencePayload,
            'link_evidence_pic' => $linkEvidencePic,
            'status_evidence' => $hasBukti ? 'Terunggah' : 'Belum Terunggah',
            'has_bukti' => $hasBukti,
            'can_edit' => [
                'kalimat_otomatis' => false,
                'narasi_pic' => true,
                'link_evidence_pic' => true,
                'link_evidence_api' => false,
            ],
        ], 'Template narasi indikator berhasil diambil');
    }

    /**
     * Simpan narasi PIC dan tautan bukti PIC. Tidak pernah menulis kalimat otomatis.
     */
    public function store(StoreNarasiIndikatorRequest $request, int $id, int $indicatorId): JsonResponse
    {
        $project = ProjectAkreditasi::find($id);
        if ($project === null) {
            return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
        }

        $indikator = Indikator::query()->with('aspeks')->find($indicatorId);
        if ($indikator === null || ! $this->projectContainsIndicator($project, $indicatorId)) {
            return $this->errorResponse('Indikator tidak ditemukan pada project ini', null, 404);
        }
        if (! $this->canEdit($request, $project, $indicatorId)) {
            return $this->errorResponse('Anda tidak memiliki hak menyimpan narasi untuk indikator ini', null, 403);
        }

        $narasi = NarasiIndikator::firstOrNew([
            'id_project' => $project->id,
            'id_indikator' => $indikator->id,
        ]);
        if ($request->has('narasi_pic')) {
            $narasi->narasi_pic = $this->trimmedInput($request, 'narasi_pic');
        }
        if ($request->has('catatan_revisi')) {
            $narasi->catatan_revisi = $this->trimmedInput($request, 'catatan_revisi');
        }
        $narasi->disunting_oleh = $this->actorName($request);
        $narasi->save();

        if ($request->has('link_evidence')) {
            ProjectIndicatorEvidence::updateOrCreate(
                [
                    'id_project' => $project->id,
                    'id_indikator' => $indikator->id,
                    'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
                ],
                [
                    'link_evidence' => $this->trimmedInput($request, 'link_evidence'),
                    'idempotency_key' => sprintf('pic:%d:%d', $project->id, $indikator->id),
                    'is_immutable' => false,
                ],
            );
        }

        return $this->successResponse([
            'id_narasi' => $narasi->id,
            'id_project' => $project->id,
            'id_indikator' => $indikator->id,
            'kalimat_otomatis' => $narasi->kalimat_otomatis,
            'narasi_pic' => $narasi->narasi_pic,
            'narasi_lengkap' => $narasi->narasiLengkap(),
            'status_kalimat' => $narasi->status_kalimat ?: 'belum_dibuat',
            'is_locked' => true,
            'generated_at' => $narasi->generatedAtIso(),
            'catatan_revisi' => $narasi->catatan_revisi,
            'disunting_oleh' => $narasi->disunting_oleh,
        ], 'Narasi PIC berhasil disimpan');
    }

    /**
     * Ringkasan bukti API/PIC untuk kebutuhan frontend narasi.
     *
     * @return array{api: array<int, array<string, mixed>>, pic: array<int, array<string, mixed>>, auto: array<int, array<string, mixed>>, evidence: array<int, array<string, mixed>>}
     */
    private function evidencePayload(int $projectId, int $indicatorId): array
    {
        $rows = ProjectIndicatorEvidence::query()
            ->where('id_project', $projectId)
            ->where('id_indikator', $indicatorId)
            ->get();

        $format = static function (ProjectIndicatorEvidence $item): array {
            return [
                'id' => $item->id,
                'sumber' => (string) ($item->sumber ?? ProjectIndicatorEvidence::SUMBER_PIC),
                'link_evidence' => $item->link_evidence,
                'endpoint' => $item->endpoint ?? [],
                'api_snapshot' => $item->api_snapshot ?? [],
                'idempotency_key' => $item->idempotency_key,
                'is_immutable' => (bool) $item->is_immutable,
                'generated_at' => $item->generatedAtIso(),
                'refreshed_at' => $item->refreshedAtIso(),
                'updated_at' => $item->updated_at?->toISOString(),
            ];
        };

        $api = $rows->where('sumber', ProjectIndicatorEvidence::SUMBER_API)->map($format)->values()->all();
        $pic = $rows->where('sumber', ProjectIndicatorEvidence::SUMBER_PIC)->map($format)->values()->all();

        return [
            'api' => $api,
            'pic' => $pic,
            'auto' => $api,
            'evidence' => array_merge($api, $pic),
        ];
    }

    /**
     * Memastikan indikator berada pada instrumen milik project.
     */
    private function projectContainsIndicator(ProjectAkreditasi $project, int $indicatorId): bool
    {
        $instrument = Instrumen::query()
            ->where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
            ->first();

        if ($instrument === null) {
            return false;
        }

        return Indikator::query()
            ->whereKey($indicatorId)
            ->whereHas('subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->exists();
    }

    /**
     * Kaprodi/Administrator boleh menyunting narasi PIC; dosen hanya jika PJ/PIC butir ini.
     */
    private function canEdit($request, ProjectAkreditasi $project, int $indicatorId): bool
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

    private function actorName($request): string
    {
        $user = $request->user();

        return (string) ($user?->nama ?? $user?->name ?? '');
    }

    /**
     * Buang spasi tepi pada teks yang dikirim PIC sebelum disimpan.
     */
    private function trimmedInput(Request $request, string $field): ?string
    {
        $value = $request->input($field);

        return is_string($value) ? trim($value) : $value;
    }
}
