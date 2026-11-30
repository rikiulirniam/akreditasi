<?php

namespace App\Http\Controllers\Api\Akreditasi;

use App\Http\Controllers\Controller;
use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\ProjectAkreditasi;
use App\Models\TemplateNarasiIndikator;
use App\Services\Akreditasi\ScoringCalculationService;
use App\Services\Narration\NarrationIndikatorService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CRUD dan resolver template narasi pada level indikator/butir.
 */
class TemplateNarasiIndikatorController extends Controller
{
    use ApiResponseTrait;

    private const FALLBACK_MESSAGE = 'Template narasi untuk indikator ini belum tersedia. Narasi PIC dapat diisi manual.';

    public function __construct(
        protected NarrationIndikatorService $narrationService,
        protected ScoringCalculationService $scoringService,
    ) {}

    /**
     * Daftar template per indikator. Frontend cukup mengirim id_indikator atau id_project.
     */
    public function index(Request $request): JsonResponse
    {
        $query = TemplateNarasiIndikator::query()
            ->with([
                'indikator:id,id_subkriteria,kode_indikator,kode_butir,deskripsi_indikator,elemen_penilaian,kategori_automasi,mode_skoring,sumber_data,endpoint,transformasi,bobot',
                'indikator.subkriteria:id,kode_subkriteria,nama_subkriteria,id_kriteria',
                'indikator.subkriteria.kriteria:id,kode_kriteria,nama_kriteria',
            ])
            ->when($request->filled('id_indikator'), fn ($query) => $query->where('id_indikator', (int) $request->input('id_indikator')))
            ->when($request->filled('kategori_data'), fn ($query) => $query->where('kategori_data', $request->string('kategori_data')->toString()))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('kode_butir'), fn ($query) => $query->whereHas(
                'indikator',
                fn ($query) => $query->where('kode_butir', $request->string('kode_butir')->toString()),
            ));

        if ($request->filled('id_project')) {
            $project = ProjectAkreditasi::find((int) $request->input('id_project'));
            if ($project === null) {
                return $this->errorResponse('Project akreditasi tidak ditemukan', null, 404);
            }

            $instrument = $this->instrumentFor($project);
            if ($instrument === null) {
                return $this->successResponse([], 'Daftar template narasi per indikator berhasil diambil');
            }

            $query->whereHas('indikator.subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id));
        }

        $templates = $query
            ->orderBy('id_indikator')
            ->orderBy('prioritas')
            ->get()
            ->map(fn (TemplateNarasiIndikator $template): array => $this->formatTemplate($template));

        return $this->successResponse($templates, 'Daftar template narasi per indikator berhasil diambil');
    }

    /**
     * Resolve satu template untuk satu indikator tanpa perlu memilih template manual.
     */
    public function resolve(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_indikator' => ['required', 'integer', 'exists:indikator,id'],
            'id_project' => ['sometimes', 'nullable', 'integer', 'exists:project_akreditasi,id'],
        ]);

        $indikator = Indikator::query()->with('subkriteria.kriteria')->findOrFail((int) $validated['id_indikator']);
        $project = isset($validated['id_project'])
            ? ProjectAkreditasi::find((int) $validated['id_project'])
            : null;

        if ($project !== null && ! $this->projectContainsIndicator($project, $indikator->id)) {
            return $this->errorResponse('Indikator tidak ditemukan pada project ini', null, 404);
        }

        $kategoriData = $this->narrationService->kategoriDataFor(
            $indikator,
            strtolower((string) ($indikator->kategori_automasi ?? '')),
        );
        $template = TemplateNarasiIndikator::resolveFor($indikator, $kategoriData);

        return $this->successResponse([
            'id_project' => $project?->id,
            'id_indikator' => $indikator->id,
            'kode_butir' => (string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''),
            'nama_indikator' => (string) ($indikator->deskripsi_indikator ?? ''),
            'kategori_data' => $kategoriData,
            'perhitungan' => $this->scoringService->calculationFor($indikator),
            'template' => $template === null ? null : $this->formatTemplate($this->loadTemplateRelations($template)),
            'fallback' => $template === null,
            'alasan_fallback' => $template === null ? self::FALLBACK_MESSAGE : null,
            'status_kalimat' => $template === null ? 'tidak_tersedia' : 'tersedia',
        ], 'Template narasi indikator berhasil diresolusi');
    }

    public function show(int $id): JsonResponse
    {
        $template = TemplateNarasiIndikator::with([
            'indikator:id,id_subkriteria,kode_indikator,kode_butir,deskripsi_indikator,elemen_penilaian,kategori_automasi,mode_skoring,sumber_data,endpoint,transformasi,bobot',
            'indikator.subkriteria:id,kode_subkriteria,nama_subkriteria,id_kriteria',
            'indikator.subkriteria.kriteria:id,kode_kriteria,nama_kriteria',
        ])->find($id);
        if ($template === null) {
            return $this->errorResponse('Template narasi indikator tidak ditemukan', null, 404);
        }

        return $this->successResponse($this->formatTemplate($template), 'Detail template narasi indikator berhasil diambil');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $template = TemplateNarasiIndikator::create($validated);

        return $this->successResponse($this->formatTemplate($this->loadTemplateRelations($template)), 'Template narasi indikator berhasil dibuat', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $template = TemplateNarasiIndikator::find($id);
        if ($template === null) {
            return $this->errorResponse('Template narasi indikator tidak ditemukan', null, 404);
        }

        $template->update($this->validatePayload($request, true));

        return $this->successResponse($this->formatTemplate($this->loadTemplateRelations($template->fresh())), 'Template narasi indikator berhasil diperbarui');
    }

    public function destroy(int $id): JsonResponse
    {
        $template = TemplateNarasiIndikator::find($id);
        if ($template === null) {
            return $this->errorResponse('Template narasi indikator tidak ditemukan', null, 404);
        }
        $template->delete();

        return $this->successResponse(null, 'Template narasi indikator berhasil dihapus');
    }

    private function loadTemplateRelations(TemplateNarasiIndikator $template): TemplateNarasiIndikator
    {
        return $template->load([
            'indikator:id,id_subkriteria,kode_indikator,kode_butir,deskripsi_indikator,elemen_penilaian,kategori_automasi,mode_skoring,sumber_data,endpoint,transformasi,bobot',
            'indikator.subkriteria:id,kode_subkriteria,nama_subkriteria,id_kriteria',
            'indikator.subkriteria.kriteria:id,kode_kriteria,nama_kriteria',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTemplate(TemplateNarasiIndikator $template): array
    {
        $indikator = $template->relationLoaded('indikator') ? $template->indikator : null;
        $subkriteria = $indikator?->relationLoaded('subkriteria') ? $indikator->subkriteria : null;
        $kriteria = $subkriteria?->relationLoaded('kriteria') ? $subkriteria->kriteria : null;

        return [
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
            'indikator' => $indikator === null ? null : [
                'id' => $indikator->id,
                'kode_indikator' => $indikator->kode_indikator,
                'kode_butir' => $indikator->kode_butir,
                'deskripsi_indikator' => $indikator->deskripsi_indikator,
                'nama_subkriteria' => $subkriteria?->nama_subkriteria,
                'kode_subkriteria' => $subkriteria?->kode_subkriteria,
                'nama_kriteria' => $kriteria?->nama_kriteria,
                'kode_kriteria' => $kriteria?->kode_kriteria,
                'bobot' => $indikator->bobot,
                'perhitungan' => $this->scoringService->calculationFor($indikator),
            ],
        ];
    }

    private function instrumentFor(ProjectAkreditasi $project): ?Instrumen
    {
        return Instrumen::query()
            ->where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
            ->first();
    }

    private function projectContainsIndicator(ProjectAkreditasi $project, int $indicatorId): bool
    {
        $instrument = $this->instrumentFor($project);
        if ($instrument === null) {
            return false;
        }

        return Indikator::query()
            ->whereKey($indicatorId)
            ->whereHas('subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'id_indikator' => [$required, 'integer', 'exists:indikator,id'],
            'kategori_data' => ['sometimes', 'nullable', 'string', 'max:100'],
            'nama_template' => [$required, 'string', 'max:255'],
            'template_tersedia' => ['sometimes', 'nullable', 'string'],
            'template_tidak_tersedia' => ['sometimes', 'nullable', 'string'],
            'template_kalimat_otomatis' => ['sometimes', 'nullable', 'string'],
            'field_mapping' => ['sometimes', 'nullable', 'array'],
            'aspek_mapping' => ['sometimes', 'nullable', 'array'],
            'sumber_data' => ['sometimes', 'nullable', 'array'],
            'endpoint' => ['sometimes', 'nullable', 'array'],
            'prioritas' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
