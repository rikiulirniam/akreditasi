<?php

namespace App\Http\Controllers\Api\Akreditasi;

use App\Http\Controllers\Controller;
use App\Models\TemplateNarasiIndikator;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CRUD template narasi pada level indikator (master data Sarjana 2.1).
 */
class TemplateNarasiIndikatorController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $templates = TemplateNarasiIndikator::query()
            ->with('indikator:id,kode_indikator,kode_butir,deskripsi_indikator,bobot')
            ->when($request->filled('id_indikator'), fn ($query) => $query->where('id_indikator', (int) $request->input('id_indikator')))
            ->when($request->filled('kategori_data'), fn ($query) => $query->where('kategori_data', $request->string('kategori_data')->toString()))
            ->when($request->has('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy('id_indikator')
            ->orderBy('prioritas')
            ->get();

        return $this->successResponse($templates, 'Daftar template narasi indikator berhasil diambil');
    }

    public function show(int $id): JsonResponse
    {
        $template = TemplateNarasiIndikator::with('indikator:id,kode_indikator,kode_butir,deskripsi_indikator,bobot')->find($id);
        if ($template === null) {
            return $this->errorResponse('Template narasi indikator tidak ditemukan', null, 404);
        }

        return $this->successResponse($template, 'Detail template narasi indikator berhasil diambil');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $template = TemplateNarasiIndikator::create($validated);

        return $this->successResponse($template, 'Template narasi indikator berhasil dibuat', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $template = TemplateNarasiIndikator::find($id);
        if ($template === null) {
            return $this->errorResponse('Template narasi indikator tidak ditemukan', null, 404);
        }

        $template->update($this->validatePayload($request, true));

        return $this->successResponse($template->fresh(), 'Template narasi indikator berhasil diperbarui');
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
