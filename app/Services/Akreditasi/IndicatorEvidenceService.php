<?php

namespace App\Services\Akreditasi;

use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan, menghapus, dan membaca bukti PIC per indikator.
 * Satu indikator boleh punya banyak bukti PIC; bukti API tidak pernah diubah.
 */
class IndicatorEvidenceService
{
    /**
     * Ganti kumpulan bukti PIC dengan daftar tautan yang dikirim client.
     * Baris yang tautannya tetap ada dipertahankan id-nya.
     *
     * @param  array<int, mixed>  $links
     */
    public function syncPicEvidences(
        ProjectAkreditasi $project,
        int $indicatorId,
        array $links,
        ?int $userId = null,
    ): void {
        $normalized = [];
        foreach ($links as $link) {
            if (! is_string($link)) {
                continue;
            }
            $link = trim($link);
            if ($link === '' || isset($normalized[$link])) {
                continue;
            }
            $normalized[$link] = $link;
            if (count($normalized) >= 20) {
                break;
            }
        }
        $links = array_values($normalized);
        $positions = array_flip($links);

        DB::transaction(function () use ($project, $indicatorId, $links, $positions, $userId): void {
            $existing = ProjectIndicatorEvidence::query()
                ->where('id_project', $project->id)
                ->where('id_indikator', $indicatorId)
                ->where('sumber', ProjectIndicatorEvidence::SUMBER_PIC)
                ->get();

            $used = [];
            foreach ($existing as $evidence) {
                $link = (string) $evidence->link_evidence;
                if (! array_key_exists($link, $positions) || isset($used[$link])) {
                    $evidence->delete();

                    continue;
                }

                $used[$link] = true;
                $evidence->update([
                    'urutan' => (int) $positions[$link] + 1,
                    'id_user' => $userId !== null && $userId > 0 ? $userId : null,
                ]);
            }

            foreach ($links as $index => $link) {
                if (isset($used[$link])) {
                    continue;
                }

                ProjectIndicatorEvidence::create([
                    'id_project' => $project->id,
                    'id_indikator' => $indicatorId,
                    'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
                    'link_evidence' => $link,
                    'judul' => null,
                    'urutan' => $index + 1,
                    'id_user' => $userId !== null && $userId > 0 ? $userId : null,
                    'idempotency_key' => sprintf('pic:%d:%d:%d', $project->id, $indicatorId, $index + 1),
                    'is_immutable' => false,
                ]);
            }
        });
    }

    /**
     * Hapus satu bukti PIC. Bukti API/immutable tidak pernah dihapus lewat jalur ini.
     */
    public function deletePicEvidence(
        ProjectAkreditasi $project,
        int $indicatorId,
        int $evidenceId,
    ): bool {
        $evidence = ProjectIndicatorEvidence::query()
            ->whereKey($evidenceId)
            ->where('id_project', $project->id)
            ->where('id_indikator', $indicatorId)
            ->where('sumber', ProjectIndicatorEvidence::SUMBER_PIC)
            ->where('is_immutable', false)
            ->first();

        if ($evidence === null) {
            return false;
        }

        $evidence->delete();

        return true;
    }

    /**
     * Kontrak bukti untuk narasi, auto-evidence, dan dashboard.
     *
     * @return array<string, mixed>
     */
    public function payload(int $projectId, int $indicatorId): array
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
                'judul' => $item->judul,
                'urutan' => (int) ($item->urutan ?? 0),
                'id_user' => $item->id_user !== null ? (int) $item->id_user : null,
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

        $api = $rows->where('sumber', ProjectIndicatorEvidence::SUMBER_API)
            ->sortBy('id')
            ->map($format)->values()->all();
        $pic = $rows->where('sumber', ProjectIndicatorEvidence::SUMBER_PIC)
            ->sortBy(fn (ProjectIndicatorEvidence $item): string => sprintf(
                '%05d-%05d',
                (int) ($item->urutan ?? 0),
                (int) $item->id,
            ))
            ->map($format)->values()->all();
        $all = array_merge($api, $pic);

        $legacyPic = $rows
            ->filter(static fn (ProjectIndicatorEvidence $item): bool => $item->sumber === null)
            ->sortByDesc('id')
            ->first();
        $alias = $rows->where('sumber', ProjectIndicatorEvidence::SUMBER_PIC)
            ->sortByDesc('id')->first() ?? $legacyPic;

        return [
            'api' => $api,
            'pic' => $pic,
            'auto' => $api,
            'evidence' => $all,
            'evidences' => $all,
            'pic_evidences' => $pic,
            'id' => $alias?->id,
            'sumber' => $alias !== null ? ProjectIndicatorEvidence::SUMBER_PIC : null,
            'link_evidence' => $alias?->link_evidence,
            'is_immutable' => (bool) $alias?->is_immutable,
            'updated_at' => $alias?->updated_at?->toISOString(),
        ];
    }
}
