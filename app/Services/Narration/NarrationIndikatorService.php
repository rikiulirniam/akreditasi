<?php

namespace App\Services\Narration;

use App\Models\Indikator;
use App\Models\IndikatorAspek;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use App\Models\TemplateNarasiIndikator;
use Illuminate\Support\Collection;

/**
 * Evaluasi aspek, render kalimat otomatis, dan kontrak narasi untuk instrumen Sarjana 2.1.
 */
class NarrationIndikatorService
{
    public const STATUS_TERPENUHI = 'terpenuhi';

    public const STATUS_SEBAGIAN = 'sebagian';

    public const STATUS_TIDAK_TERPENUHI = 'tidak_terpenuhi';

    public const STATUS_BELUM_DINILAI = 'belum_dinilai';

    public const PREFIX_TERPENUHI = 'Terpenuhi.';

    public const PREFIX_SEBAGIAN = 'Sebagian terpenuhi.';

    public const PREFIX_BELUM = 'Belum terpenuhi.';

    /**
     * Evaluasi aspek berdasarkan snapshot data API yang sudah dibekukan.
     *
     * @param  array<string, mixed>  $snapshot
     * @param  Collection<int, IndikatorAspek>|null  $aspeks
     * @return array<string, mixed>
     */
    public function evaluate(Indikator $indikator, array $snapshot, ?Collection $aspeks = null): array
    {
        $aspeks = ($aspeks ?? $indikator->aspeks)->sortBy('nomor_aspek')->values();
        $data = (array) data_get($snapshot, 'data', []);
        $available = (bool) data_get($snapshot, 'available', false);
        $isSimulation = (bool) data_get($snapshot, 'is_simulation', false);

        $detail = [];
        $bobotData = 0.0;
        $skorData = 0.0;
        $bobotTarget = 0.0;
        $skorTarget = 0.0;

        foreach ($aspeks as $aspek) {
            $field = filled($aspek->field_api) ? (string) $aspek->field_api : null;
            $status = $field === null
                ? self::STATUS_BELUM_DINILAI
                : $this->resolveStatus($field, $data, $snapshot);
            $skor = $this->scoreFor($status);
            $bobot = (float) ($aspek->bobot_aspek ?? 1.0);
            $hasData = $field !== null
                && (array_key_exists($field, $data) ? $data[$field] : data_get($data, $field)) !== null;

            if ($hasData) {
                $bobotData += $bobot;
                $skorData += $bobot * ($skor ?? 0.0);
            }
            if (in_array((string) $aspek->mode_pemenuhan, [IndikatorAspek::MODE_WAJIB, IndikatorAspek::MODE_SEBAGIAN], true)) {
                $bobotTarget += $bobot;
                $skorTarget += $bobot * ($skor ?? 0.0);
            }

            $detail[] = [
                'nomor' => (int) $aspek->nomor_aspek,
                'teks' => (string) $aspek->teks_aspek,
                'mode' => (string) $aspek->mode_pemenuhan,
                'field_api' => $field,
                'status' => $status,
                'skor' => $skor,
                'terpenuhi' => $skor !== null && $skor >= 0.5,
                'bobot' => $bobot,
            ];
        }

        $wajib = collect($detail)->where('mode', IndikatorAspek::MODE_WAJIB);
        $sebagian = collect($detail)->where('mode', IndikatorAspek::MODE_SEBAGIAN);
        $wajibTerpenuhi = $wajib->isNotEmpty()
            && $wajib->every(fn (array $item): bool => $item['status'] === self::STATUS_TERPENUHI);
        $sebagianTerpenuhi = $sebagian->isEmpty()
            || $sebagian->every(fn (array $item): bool => ($item['skor'] ?? 0.0) >= 0.5);

        $syaratUnggulTerpenuhi = $available
            && ! $isSimulation
            && $aspeks->isNotEmpty()
            && $wajibTerpenuhi
            && $sebagianTerpenuhi;

        return [
            'total' => $detail !== [] ? count($detail) : 0,
            'terpenuhi' => collect($detail)->filter(fn (array $item): bool => $item['status'] === self::STATUS_TERPENUHI)->count(),
            'persentase' => $this->percent($skorTarget, $bobotTarget),
            'persentase_kelengkapan_data' => $this->percent($skorData, $bobotData),
            'persentase_kelengkapan_indikator' => $this->percent($skorTarget, $bobotTarget),
            'syarat_unggul_terpenuhi' => $syaratUnggulTerpenuhi,
            'syarat_unggul_teks' => filled($indikator->syarat_unggul)
                ? (string) $indikator->syarat_unggul
                : $this->syaratUnggulFromAspeks($detail),
            'detail' => $detail,
            'is_simulation' => $isSimulation,
            'available' => $available,
        ];
    }

    /**
     * Kategori template narasi yang dipakai untuk memilih template aktif.
     */
    public function kategoriDataFor(Indikator $indikator, ?string $kategoriAutomasi = null): string
    {
        $kategori = strtolower($kategoriAutomasi ?? (string) ($indikator->kategori_automasi ?? ''));
        $butir = strtolower((string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''));
        $deskripsi = strtolower((string) ($indikator->deskripsi_indikator ?? ''));

        return match (true) {
            str_contains($butir, 'suplemen') => 'suplemen',
            str_contains($butir, '2.2.a') || str_contains($deskripsi, 'rasio dosen') => 'dosen',
            str_contains($butir, '3.2.a') || str_contains($butir, '4.2.a') => 'penelitian',
            str_contains($butir, '3.2.b') || str_contains($butir, '4.2.b') => 'pkm',
            str_contains($butir, '3.2.c') || str_contains($butir, '4.2.c') => 'publikasi',
            str_contains($butir, '6.2') => 'kerjasama',
            default => $kategori !== '' ? $kategori : 'umum',
        };
    }

    /**
     * Snapshot dianggap nyata bila ada sumber API aktif yang bukan simulasi.
     * Snapshot lama tanpa metadata sumber memakai flag available/is_simulation.
     */
    public function hasRealApiData(array $snapshot): bool
    {
        $sources = (array) data_get($snapshot, 'sources', []);
        if ($sources !== []) {
            return collect($sources)->contains(
                static fn ($source): bool => is_array($source)
                    && (bool) ($source['available'] ?? false)
                    && ! (bool) ($source['is_simulation'] ?? false),
            );
        }

        return (bool) data_get($snapshot, 'available', false)
            && ! (bool) data_get($snapshot, 'is_simulation', false);
    }

    /**
     * Render kalimat otomatis dari template yang sudah diisi snapshot.
     *
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $evaluasi
     * @return array{kalimat_otomatis: string, status_kalimat: string}
     */
    public function renderKalimat(
        Indikator $indikator,
        ?TemplateNarasiIndikator $template,
        array $snapshot,
        array $evaluasi,
        ?string $kategoriData = null,
    ): array {
        $kategori = strtolower($kategoriData ?? (string) ($indikator->kategori_automasi ?? ''));
        $isManual = str_contains($kategori, 'manual') && ! str_contains($kategori, 'otomatis');
        $tersediaText = (string) ($template?->template_tersedia ?? '');
        $tidakTersediaText = (string) ($template?->template_tidak_tersedia ?? '');
        $context = $this->templateContext($indikator, $snapshot, $evaluasi, $template);

        if ($template === null) {
            $fallback = $tidakTersediaText !== ''
                ? $tidakTersediaText
                : 'Data butir '.(string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? '').' belum tersedia dari API; narasi PIC dapat diisi manual.';

            return [
                'kalimat_otomatis' => $this->fillTemplate($fallback, $context),
                'status_kalimat' => $isManual ? 'belum_dibuat' : 'tidak_tersedia',
            ];
        }

        if ($isManual) {
            return [
                'kalimat_otomatis' => $this->fillTemplate($tersediaText !== '' ? $tersediaText : $tidakTersediaText, $context),
                'status_kalimat' => 'belum_dibuat',
            ];
        }

        // Snapshot parsial boleh tetap dirender selama ada sumber API nyata.
        // Field dari sumber yang gagal/simulasi sengaja dibiarkan null, sehingga
        // deskriptornya dibuang oleh renderAvailableSentences(), bukan diarang.
        if (! $this->hasRealApiData($snapshot)) {
            return [
                'kalimat_otomatis' => $this->fillTemplate($tidakTersediaText, $context),
                'status_kalimat' => 'tidak_tersedia',
            ];
        }

        $text = (string) ($template->template_kalimat_otomatis ?: $tersediaText);
        if ($text === '') {
            return [
                'kalimat_otomatis' => $this->fillTemplate($tidakTersediaText, $context),
                'status_kalimat' => 'tidak_tersedia',
            ];
        }

        $filled = $this->renderAvailableSentences($text, $context);
        if ($filled === '') {
            return [
                'kalimat_otomatis' => $this->fillTemplate($tidakTersediaText, $context),
                'status_kalimat' => 'tidak_tersedia',
            ];
        }

        return [
            'kalimat_otomatis' => $this->prefixFor($evaluasi).' '.$filled,
            'status_kalimat' => 'otomatis',
        ];
    }

    /**
     * Atribut narasi yang siap ditulis saat quick-create/attach.
     *
     * @param  array<string, mixed>  $snapshot
     * @param  array{kalimat_otomatis: string, status_kalimat: string}  $kalimat
     * @return array<string, mixed>
     */
    public function buildNarasiAttributes(
        ProjectAkreditasi $project,
        Indikator $indikator,
        array $snapshot,
        array $kalimat,
    ): array {
        $fingerprintSource = [
            'project' => $project->id,
            'indikator' => $indikator->id,
            'digest' => data_get($snapshot, 'response_digest'),
            'sources' => data_get($snapshot, 'sources', []),
            'data' => data_get($snapshot, 'data', []),
        ];

        return [
            'id_project' => $project->id,
            'id_indikator' => $indikator->id,
            'kalimat_otomatis' => $kalimat['kalimat_otomatis'],
            'narasi_pic' => null,
            'data_snapshot' => $snapshot,
            'source_fingerprint' => 'sha256:'.hash('sha256', (string) json_encode($fingerprintSource, JSON_UNESCAPED_SLASHES)),
            'generated_at' => now(),
            'status_kalimat' => $kalimat['status_kalimat'],
            'disunting_oleh' => null,
            'catatan_revisi' => null,
        ];
    }

    /**
     * Tulis narasi baru. Kalimat otomatis yang sudah ada tidak pernah ditimpa.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function writeNarasi(array $attributes): NarasiIndikator
    {
        $narasi = NarasiIndikator::firstOrNew([
            'id_project' => $attributes['id_project'],
            'id_indikator' => $attributes['id_indikator'],
        ]);

        if (! filled($narasi->kalimat_otomatis)) {
            $narasi->kalimat_otomatis = $attributes['kalimat_otomatis'];
            $narasi->status_kalimat = $attributes['status_kalimat'];
            $narasi->data_snapshot = $attributes['data_snapshot'];
            $narasi->source_fingerprint = $attributes['source_fingerprint'];
            $narasi->generated_at = $attributes['generated_at'];
        }
        $narasi->save();

        return $narasi;
    }

    public function narasiLengkap(?NarasiIndikator $narasi): string
    {
        return $narasi?->narasiLengkap() ?? '';
    }

    /**
     * Kontrak data my-assignments yang dikonsumsi Kelompok 2.
     *
     * @param  Collection<int, IndikatorAspek>  $aspeks
     * @param  array<string, array<string, array<int, ProjectIndicatorEvidence>>>  $evidenceRows
     * @return array<string, mixed>
     */
    public function assignmentPayload(
        NarasiIndikator $narasi,
        Indikator $indikator,
        Collection $aspeks,
        array $evidenceRows,
        bool $canEditPic,
    ): array {
        $evaluasi = $this->evaluate($indikator, (array) $narasi->data_snapshot, $aspeks);
        $autoEvidence = collect($evidenceRows[ProjectIndicatorEvidence::SUMBER_API] ?? [])
            ->map(fn (ProjectIndicatorEvidence $evidence): array => $this->formatEvidence($evidence))
            ->values()
            ->all();
        $picEvidence = collect($evidenceRows[ProjectIndicatorEvidence::SUMBER_PIC] ?? [])
            ->map(fn (ProjectIndicatorEvidence $evidence): array => $this->formatEvidence($evidence))
            ->values()
            ->all();

        $kalimat = (string) ($narasi->kalimat_otomatis ?? '');
        $narasiPic = (string) ($narasi->narasi_pic ?? '');
        $statusKalimat = (string) ($narasi->status_kalimat ?: 'belum_dibuat');
        $hasBukti = $autoEvidence !== [] || $picEvidence !== [];

        $statusNarasi = match (true) {
            filled($kalimat) && filled($narasiPic) => 'Otomatis + PIC',
            filled($kalimat) => 'Otomatis',
            filled($narasiPic) => 'PIC',
            default => 'Belum Terisi',
        };

        return [
            'kode_butir' => (string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''),
            'kalimat_otomatis' => [
                'teks' => $kalimat,
                'is_locked' => true,
                'status' => $statusKalimat,
                'generated_at' => $narasi->generatedAtIso(),
                'sumber' => data_get($narasi->data_snapshot ?? [], 'sources', []),
            ],
            'narasi_pic' => $narasiPic,
            'narasi_lengkap' => $narasi->narasiLengkap(),
            'status_narasi' => $statusNarasi,
            'status_evidence' => $hasBukti ? 'Terunggah' : 'Belum Terunggah',
            'has_bukti' => $hasBukti,
            'evidence' => [
                'auto' => $autoEvidence,
                'pic' => $picEvidence,
            ],
            'kelengkapan_aspek' => [
                'total' => $evaluasi['total'],
                'terpenuhi' => $evaluasi['terpenuhi'],
                'persentase' => $evaluasi['persentase_kelengkapan_indikator'],
                'persentase_kelengkapan_data' => $evaluasi['persentase_kelengkapan_data'],
                'syarat_unggul_terpenuhi' => $evaluasi['syarat_unggul_terpenuhi'],
                'syarat_unggul_teks' => $evaluasi['syarat_unggul_teks'],
                'detail' => $evaluasi['detail'],
            ],
            'can_edit' => [
                'kalimat_otomatis' => false,
                'narasi_pic' => $canEditPic,
                'link_evidence_pic' => $canEditPic,
                'link_evidence_api' => false,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatEvidence(ProjectIndicatorEvidence $evidence): array
    {
        return [
            'id' => $evidence->id,
            'sumber' => (string) ($evidence->sumber ?? ProjectIndicatorEvidence::SUMBER_PIC),
            'link_evidence' => $evidence->link_evidence,
            'endpoint' => $evidence->endpoint ?? [],
            'api_snapshot' => $evidence->api_snapshot ?? [],
            'is_immutable' => (bool) $evidence->is_immutable,
            'generated_at' => $evidence->generatedAtIso(),
            'refreshed_at' => $evidence->refreshedAtIso(),
            'updated_at' => $evidence->updated_at?->toISOString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function syaratUnggulFromAspeks(array $detail): string
    {
        if ($detail === []) {
            return '';
        }

        $parts = [];
        foreach ($detail as $item) {
            $nomor = (int) $item['nomor'];
            $parts[] = match ((string) $item['mode']) {
                IndikatorAspek::MODE_WAJIB => "Memenuhi aspek {$nomor}",
                IndikatorAspek::MODE_SEBAGIAN => "memenuhi sebagian aspek {$nomor}",
                default => "aspek {$nomor} (opsional)",
            };
        }

        return implode(', ', $parts).'.';
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function resolveStatus(string $field, array $data, array $snapshot): string
    {
        $value = array_key_exists($field, $data) ? $data[$field] : data_get($data, $field);
        if ($value === null || $value === '') {
            return self::STATUS_BELUM_DINILAI;
        }
        if (is_bool($value)) {
            return $value ? self::STATUS_TERPENUHI : self::STATUS_TIDAK_TERPENUHI;
        }
        if (is_array($value)) {
            return $value !== [] ? self::STATUS_TERPENUHI : self::STATUS_TIDAK_TERPENUHI;
        }
        if (is_numeric($value)) {
            $threshold = data_get($snapshot, "thresholds.{$field}")
                ?? data_get($snapshot, "transformasi.thresholds.{$field}");
            if (is_numeric($threshold) && (float) $threshold > 0) {
                $ratio = (float) $value / (float) $threshold;

                return match (true) {
                    $ratio >= 1 => self::STATUS_TERPENUHI,
                    $ratio >= 0.25 => self::STATUS_SEBAGIAN,
                    default => self::STATUS_TIDAK_TERPENUHI,
                };
            }

            return (float) $value > 0 ? self::STATUS_TERPENUHI : self::STATUS_TIDAK_TERPENUHI;
        }

        $text = strtolower(trim((string) $value));

        return match (true) {
            in_array($text, ['true', 'tersedia', 'aktif', 'ada', 'lengkap', 'valid'], true) => self::STATUS_TERPENUHI,
            in_array($text, ['false', 'tidak', 'kosong', 'belum', 'invalid'], true) => self::STATUS_TIDAK_TERPENUHI,
            default => self::STATUS_SEBAGIAN,
        };
    }

    private function scoreFor(string $status): ?float
    {
        return match ($status) {
            self::STATUS_TERPENUHI => 1.0,
            self::STATUS_SEBAGIAN => 0.5,
            self::STATUS_TIDAK_TERPENUHI => 0.0,
            default => null,
        };
    }

    private function percent(float $numerator, float $denominator): float
    {
        if ($denominator <= 0) {
            return 0.0;
        }

        return round(($numerator / $denominator) * 100, 2);
    }

    /**
     * @param  array<string, mixed>  $evaluasi
     */
    private function prefixFor(array $evaluasi): string
    {
        if ($evaluasi['syarat_unggul_terpenuhi'] === true) {
            return self::PREFIX_TERPENUHI;
        }
        if (($evaluasi['available'] ?? false) && ($evaluasi['persentase_kelengkapan_data'] ?? 0) > 0) {
            return self::PREFIX_SEBAGIAN;
        }

        return self::PREFIX_BELUM;
    }

    /**
     * Konteks dinamis yang dipakai placeholder template: data API + identitas butir + aspek.
     *
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $evaluasi
     * @return array<string, mixed>
     */
    private function templateContext(
        Indikator $indikator,
        array $snapshot,
        array $evaluasi,
        ?TemplateNarasiIndikator $template,
    ): array {
        $indikator->loadMissing('subkriteria.kriteria');
        $subkriteria = $indikator->subkriteria;
        $kriteria = $subkriteria?->kriteria;
        $data = (array) data_get($snapshot, 'data', []);

        $daftarAspek = collect($evaluasi['detail'] ?? [])
            ->pluck('teks')
            ->filter(fn ($teks): bool => filled($teks))
            ->implode(', ');
        $syaratUnggul = filled($evaluasi['syarat_unggul_teks'] ?? null)
            ? (string) $evaluasi['syarat_unggul_teks']
            : (filled($indikator->syarat_unggul) ? (string) $indikator->syarat_unggul : null);

        $context = array_merge($data, [
            'nama_subkriteria' => $subkriteria?->nama_subkriteria,
            'kode_subkriteria' => $subkriteria?->kode_subkriteria,
            'nama_kriteria' => $kriteria?->nama_kriteria,
            'kode_kriteria' => $kriteria?->kode_kriteria,
            'kode_butir' => $indikator->kode_butir ?? $indikator->kode_indikator,
            'deskripsi_indikator' => $indikator->deskripsi_indikator,
            'elemen_penilaian' => $indikator->elemen_penilaian,
            'daftar_aspek' => $daftarAspek !== '' ? $daftarAspek : null,
            'syarat_unggul' => $syaratUnggul,
        ]);

        // Alias untuk field_mapping lama yang memakai notasi "prodi.nama_prodi" atau "upps.nama_upps/nama".
        $context['prodi.kode_prodi'] ??= data_get($data, 'kode_prodi');
        $context['prodi.nama_prodi'] ??= data_get($data, 'nama_program_studi');
        $context['prodi.nama'] ??= data_get($data, 'nama_program_studi');
        $context['upps.nama_upps'] ??= data_get($data, 'nama_perguruan_tinggi');
        $context['upps.nama'] ??= data_get($data, 'nama_perguruan_tinggi');

        foreach ((array) ($template->field_mapping ?? []) as $field) {
            if (! is_string($field) || $field === '') {
                continue;
            }
            $key = $this->normalizePlaceholder($field);
            if ($key !== '' && ! array_key_exists($key, $context)) {
                $context[$key] = null;
            }
        }

        return $context;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillTemplate(string $template, array $data): string
    {
        if ($template === '') {
            return '';
        }

        return preg_replace_callback('/\{([^{}]+)\}/', function (array $matches) use ($data): string {
            $key = $this->normalizePlaceholder($matches[1]);
            // field_api lama memakai kunci dotted/bracket seperti "kegiatan.anggota[].id_dosen".
            // Kunci tersebut sengaja disimpan flat di snapshot, jadi cek literal lebih dulu.
            $value = array_key_exists($key, $data) ? $data[$key] : data_get($data, $key);

            if ($value === null || $value === '') {
                return '[belum tersedia]';
            }
            if (is_float($value)) {
                return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
            }
            if (is_array($value)) {
                return (string) count($value);
            }
            if (is_bool($value)) {
                return $value ? 'ya' : 'tidak';
            }

            return (string) $value;
        }, $template) ?? $template;
    }

    /**
     * Render tiap kalimat/deskriptor secara mandiri.
     *
     * Template narasi boleh memuat beberapa kalimat untuk beberapa deskriptor.
     * Bila satu deskriptor belum punya data, kalimat/fragmennya dibuang; bagian
     * lain yang datanya tersedia tetap ditampilkan. Tidak ada angka yang diarang.
     *
     * @param  array<string, mixed>  $data
     */
    private function renderAvailableSentences(string $template, array $data): string
    {
        $template = trim($template);
        if ($template === '') {
            return '';
        }

        // Prefix status ditambahkan renderKalimat, bukan bagian dari deskriptor.
        $template = preg_replace(
            '/^(Terpenuhi|Sebagian terpenuhi|Belum terpenuhi)\.\s*/u',
            '',
            $template,
        ) ?? $template;

        $sentences = preg_split('/(?<=[.!?])\s+(?=[\p{L}\p{N}])/u', trim($template)) ?: [$template];
        $merged = [];

        // "1. Sarana ..., 2. DTPR ..." bukan dua kalimat terpisah.
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($merged !== [] && preg_match('/^\d+[\.\)]$/u', (string) end($merged)) === 1) {
                $key = array_key_last($merged);
                $merged[$key] .= ' '.$sentence;

                continue;
            }

            $merged[] = $sentence;
        }

        $rendered = [];
        foreach ($merged as $sentence) {
            if ($sentence === '') {
                continue;
            }

            $filled = $this->fillTemplate($sentence, $data);
            if (! str_contains($filled, '[belum tersedia]')) {
                $rendered[] = $filled;

                continue;
            }

            $partial = $this->renderAvailableClauses($filled);
            if ($partial !== '') {
                $rendered[] = $partial;
            }
        }

        return implode(' ', $rendered);
    }

    /**
     * Buang fragmen deskriptor yang belum tersedia, simpan fragmen yang nyata.
     */
    private function renderAvailableClauses(string $sentence): string
    {
        $parts = preg_split('/\s*[,;]\s*/u', $sentence) ?: [$sentence];
        $kept = [];

        foreach ($parts as $part) {
            $part = trim($part, " \t\n\r\0\x0B,;");
            if ($part === '' || str_contains($part, '[belum tersedia]')) {
                continue;
            }

            $kept[] = $part;
        }

        if ($kept === []) {
            return '';
        }

        $result = count($kept) === 1
            ? (string) $kept[0]
            : implode(', ', array_slice($kept, 0, -1)).' dan '.(string) end($kept);

        return preg_match('/[.!?]$/u', $result) === 1 ? $result : $result.'.';
    }

    /**
     * Bersihkan notasi placeholder lama menjadi kunci data yang bisa dicari.
     */
    private function normalizePlaceholder(string $key): string
    {
        $key = trim($key);
        if (str_contains($key, ' (')) {
            $key = trim(explode(' (', $key, 2)[0]);
        }
        if (str_contains($key, '/')) {
            $key = trim(explode('/', $key, 2)[0]);
        }

        return $key;
    }
}
