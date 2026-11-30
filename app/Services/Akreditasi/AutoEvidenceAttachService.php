<?php

namespace App\Services\Akreditasi;

use App\Models\AutoAttachLog;
use App\Models\Indikator;
use App\Models\IndikatorAspek;
use App\Models\Instrumen;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use App\Models\TemplateNarasiIndikator;
use App\Services\External\DosenApiService;
use App\Services\External\ProdiApiService;
use App\Services\External\TridharmaApiService;
use App\Services\Narration\NarrationIndikatorService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Mengambil data API eksternal, membekukan kalimat otomatis, dan menulis evidence API per butir.
 */
class AutoEvidenceAttachService
{
    /** id_jenis_kegiatan resmi untuk Penelitian (diverifikasi dari kelompok API). */
    public const JENIS_KEGIATAN_PENELITIAN = 1;

    /** id_jenis_kegiatan resmi untuk Pengabdian kepada Masyarakat. */
    public const JENIS_KEGIATAN_PKM = 2;

    /** Penanda audit ketika sumber API gagal/tidak tersedia. */
    public const MARKER_TEMPLATE_TIDAK_TERSEDIA = 'template_tidak_tersedia';

    /** Taksonomi eksplisit jenis_luaran — tidak memakai regex sebagai angka resmi. */
    private const JENIS_LUARAN_TAKSONOMI = [
        'scopus' => 'publikasi.jurnal_internasional_scopus',
        'sinta' => 'publikasi.jurnal_nasional_sinta',
        'ieee' => 'publikasi.prosiding_seminar_ieee',
        'hki' => 'hki.paten_terdaftar',
        'hak_cipta' => 'hki.hak_cipta_program_komputer',
    ];

    /** Klasifikasi Suplemen memakai kode_butir resmi, bukan regex nama mata kuliah. */
    private const SUPLEMEN_KODE_FIELD = [
        'Suplemen 1' => 'mk_inti_komputasi',
        'Suplemen 2' => 'mk_domain_trk',
        'Suplemen 3' => 'mk_matematika',
        'Suplemen 4' => 'mk_capstone',
        'Suplemen 5' => 'publikasi_total',
    ];

    /** Pola klasifikasi Suplemen mata kuliah — sama dengan ProdiApiService::classifyMataKuliah(). */
    private const SUPLEMEN_MK_PATTERN = [
        'Suplemen 1' => '/algoritma|pemrograman|basis data|sistem operasi|struktur data|arsitektur/i',
        'Suplemen 2' => '/embedded|iot|jaringan|mikroprosesor|keamanan|sensor|robotik|cloud/i',
        'Suplemen 3' => '/matematika|kalkulus|aljabar|statistik|probabilitas|diskrit/i',
        'Suplemen 4' => '/capstone|proyek terapan|tugas akhir|skripsi|proyek akhir/i',
    ];

    private const SOURCE_ALIASES = [
        'dosen' => 'dosen',
        'dtps' => 'dosen',
        'mahasiswa' => 'mahasiswa',
        'prodi' => 'prodi',
        'akademik' => 'prodi',
        'k1' => 'akademik',
        'tridharma' => 'tridharma',
        'k2' => 'tridharma',
        'kurikulum' => 'kurikulum',
        'mata-kuliah' => 'kurikulum',
        'mata_kuliah' => 'kurikulum',
        'penelitian' => 'penelitian',
        'riset' => 'penelitian',
        'pkm' => 'pkm',
        'pengabdian' => 'pkm',
        'publikasi' => 'publikasi',
        'luaran' => 'publikasi',
        'hki' => 'hki',
        'kerjasama' => 'kerjasama',
        'kerja-sama' => 'kerjasama',
    ];

    /**
     * Label penyedia (K1/K2) bukan sumber data. Sumber yang benar-benar dipakai
     * butir ditentukan dari field_api/endpoint, lalu dibatasi ke penyedia ini.
     *
     * @var array<string, array<int, string>>
     */
    private const PROVIDER_SOURCES = [
        'tridharma' => ['dosen', 'penelitian', 'pkm', 'publikasi', 'hki', 'kerjasama'],
        'akademik' => ['prodi', 'mahasiswa', 'kurikulum'],
    ];

    public function __construct(
        protected NarrationIndikatorService $narrationService,
        protected DosenApiService $dosenApiService,
        protected ProdiApiService $prodiApiService,
        protected TridharmaApiService $tridharmaApiService,
    ) {}

    /**
     * Attach evidence dan snapshot kalimat untuk semua butir ber-API pada project.
     *
     * @return array<string, mixed>
     */
    public function attachForProject(
        ProjectAkreditasi $project,
        ?string $token = null,
        bool $force = false,
        array $options = [],
    ): array {
        $alasan = $this->optionString($options, 'alasan');
        $query = $this->indikatorsForProject($project);
        $this->applyIndicatorSelection($query, $options);
        $indikators = $query->get();
        $ids = $indikators->pluck('id')->all();
        $aspeks = IndikatorAspek::query()
            ->whereIn('id_indikator', $ids)
            ->orderBy('nomor_aspek')
            ->get()
            ->groupBy('id_indikator');
        $templates = TemplateNarasiIndikator::query()
            ->active()
            ->whereIn('id_indikator', $ids)
            ->get()
            ->groupBy('id_indikator');

        $summary = [
            'total' => $indikators->count(),
            'total_otomatis' => 0,
            'sukses' => 0,
            'gagal' => 0,
            'dilewati' => 0,
            'errors' => [],
        ];
        $snapshotKalimat = [];
        $autoEvidence = [];

        foreach ($indikators as $indikator) {
            $kategori = strtolower((string) ($indikator->kategori_automasi ?? ''));
            $isManual = str_contains($kategori, 'manual') && ! str_contains($kategori, 'otomatis');
            if (! $isManual) {
                $summary['total_otomatis']++;
            }

            $existingNarasi = NarasiIndikator::query()
                ->where('id_project', $project->id)
                ->where('id_indikator', $indikator->id)
                ->first();
            $existingEvidence = ProjectIndicatorEvidence::query()
                ->auto()
                ->where('id_project', $project->id)
                ->where('id_indikator', $indikator->id)
                ->first();

            if (! $force && $existingEvidence !== null && $existingNarasi !== null && filled($existingNarasi->kalimat_otomatis)) {
                $summary['dilewati']++;
                $snapshotKalimat[] = $this->formatSnapshotKalimat($existingNarasi);
                $autoEvidence[] = $this->formatEvidence($existingEvidence);

                continue;
            }

            try {
                $snapshot = $isManual
                    ? $this->emptySnapshot()
                    : $this->buildSnapshot($project, $indikator, $token);
                $template = $this->resolveTemplate($indikator, $templates->get($indikator->id, collect()), $kategori);
                $evaluasi = $this->narrationService->evaluate(
                    $indikator,
                    $snapshot,
                    $aspeks->get($indikator->id, collect())->values(),
                );
                $kalimat = $this->narrationService->renderKalimat($indikator, $template, $snapshot, $evaluasi, $kategori);
                $narasi = $this->narrationService->writeNarasi(
                    $this->narrationService->buildNarasiAttributes($project, $indikator, $snapshot, $kalimat),
                );

                if (! $isManual && ($snapshot['available'] ?? false) && ! ($snapshot['is_simulation'] ?? false)) {
                    $evidence = $this->attachEvidence($project, $indikator, $snapshot, $template);
                    $evidence->wasRecentlyCreated ? $summary['sukses']++ : $summary['dilewati']++;
                    $autoEvidence[] = $this->formatEvidence($evidence);
                    $this->logAttempt($project, $indikator, AutoAttachLog::STATUS_SUKSES, null, $snapshot, $alasan);
                } elseif (! $isManual) {
                    $error = implode(' ', array_filter([
                        self::MARKER_TEMPLATE_TIDAK_TERSEDIA.':',
                        'Sumber API tidak tersedia atau terdeteksi sebagai data simulasi.',
                        implode(' ', (array) data_get($snapshot, 'catatan', [])),
                    ]));
                    $this->logAttempt($project, $indikator, AutoAttachLog::STATUS_GAGAL, $error, $snapshot, $alasan);
                    $summary['gagal']++;
                    $summary['errors'][] = [
                        'id_indikator' => $indikator->id,
                        'kode_butir' => (string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''),
                        'error' => $error,
                    ];
                } else {
                    $this->logAttempt($project, $indikator, AutoAttachLog::STATUS_DILEWATI, 'Butir manual tanpa data API.', $snapshot, $alasan);
                    $summary['dilewati']++;
                }

                $snapshotKalimat[] = $this->formatSnapshotKalimat($narasi);
            } catch (Throwable $exception) {
                $rawError = $exception->getMessage() !== '' ? $exception->getMessage() : 'Gagal mengambil data API.';
                $error = self::MARKER_TEMPLATE_TIDAK_TERSEDIA.': '.$rawError;
                $this->logAttempt($project, $indikator, AutoAttachLog::STATUS_GAGAL, $error, [], $alasan);
                $summary['gagal']++;
                $summary['errors'][] = [
                    'id_indikator' => $indikator->id,
                    'kode_butir' => (string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''),
                    'error' => $error,
                ];

                $template = $this->resolveTemplate($indikator, $templates->get($indikator->id, collect()), $kategori);
                $fallback = (string) ($template?->template_tidak_tersedia ?? 'Template tidak tersedia.');
                $narasi = $this->narrationService->writeNarasi([
                    ...$this->narrationService->buildNarasiAttributes(
                        $project,
                        $indikator,
                        $this->emptySnapshot(),
                        ['kalimat_otomatis' => $fallback, 'status_kalimat' => 'tidak_tersedia'],
                    ),
                    'source_fingerprint' => 'sha256:'.hash('sha256', 'unavailable:'.$project->id.':'.$indikator->id),
                ]);
                $snapshotKalimat[] = $this->formatSnapshotKalimat($narasi);
            }
        }

        return [
            'project_id' => $project->id,
            'snapshot_kalimat' => $snapshotKalimat,
            'auto_evidence' => $autoEvidence,
            'completion_percent' => $summary['total_otomatis'] === 0
                ? 0.0
                : round(($summary['sukses'] / $summary['total_otomatis']) * 100, 2),
            'auto_attach' => $summary,
        ];
    }

    /**
     * Refresh snapshot API dengan audit. Kalimat otomatis yang masih fallback
     * diregenerasi bila snapshot baru berasal dari data API nyata. Narasi PIC
     * tidak pernah disentuh.
     *
     * @return array<string, mixed>
     */
    public function refreshForProject(
        ProjectAkreditasi $project,
        ?string $token = null,
        ?int $indicatorId = null,
        array $options = [],
    ): array {
        $options = $indicatorId !== null
            ? array_replace($options, ['id_indikator' => $indicatorId])
            : $options;
        $alasan = $this->optionString($options, 'alasan');

        $this->forgetApiCaches($token);

        $query = $this->indikatorsForProject($project);
        $this->applyIndicatorSelection($query, $options);
        $indikators = $query->get();

        $refreshed = [];
        $skipped = [];
        $errors = [];
        $narasiDiregenerasi = [];

        foreach ($indikators as $indikator) {
            $kategori = strtolower((string) ($indikator->kategori_automasi ?? ''));
            $isManual = str_contains($kategori, 'manual') && ! str_contains($kategori, 'otomatis');
            $narasi = NarasiIndikator::query()
                ->where('id_project', $project->id)
                ->where('id_indikator', $indikator->id)
                ->first();
            $evidence = ProjectIndicatorEvidence::query()
                ->auto()
                ->where('id_project', $project->id)
                ->where('id_indikator', $indikator->id)
                ->first();

            if ($isManual || ($evidence === null && $narasi === null)) {
                $skipped[] = $indikator->id;

                continue;
            }

            try {
                $snapshot = $this->buildSnapshot($project, $indikator, $token);
                $snapshotAvailable = (bool) data_get($snapshot, 'available', false)
                    && ! (bool) data_get($snapshot, 'is_simulation', false);

                if ($evidence === null) {
                    if (! $snapshotAvailable) {
                        $error = self::MARKER_TEMPLATE_TIDAK_TERSEDIA.': Sumber API tidak tersedia atau memakai simulasi; evidence otomatis tidak dibuat.';
                        $this->logAttempt($project, $indikator, AutoAttachLog::STATUS_GAGAL, $error, $snapshot, $alasan);
                        $errors[] = [
                            'id_indikator' => $indikator->id,
                            'error' => $error,
                        ];

                        continue;
                    }

                    $template = $this->resolveTemplate(
                        $indikator,
                        TemplateNarasiIndikator::query()->active()->where('id_indikator', $indikator->id)->get(),
                        $kategori,
                    );
                    $evidence = $this->attachEvidence($project, $indikator, $snapshot, $template);
                } else {
                    $evidence->update([
                        'api_snapshot' => $snapshot,
                        'response_digest' => $this->digest($snapshot),
                        'refreshed_at' => now(),
                        'endpoint' => $snapshot['endpoints'] ?? [],
                        'request_params' => $snapshot['request_params'] ?? [],
                    ]);
                }

                $kalimatDiubah = false;
                if ($narasi !== null && $this->shouldRegenerateKalimat($narasi, $snapshot)) {
                    $template = $this->resolveTemplate(
                        $indikator,
                        TemplateNarasiIndikator::query()->active()->where('id_indikator', $indikator->id)->get(),
                        $kategori,
                    );
                    $evaluasi = $this->narrationService->evaluate($indikator, $snapshot, $indikator->aspeks);
                    $kalimat = $this->narrationService->renderKalimat(
                        $indikator,
                        $template,
                        $snapshot,
                        $evaluasi,
                        $this->narrationService->kategoriDataFor($indikator, $kategori),
                    );
                    $attributes = $this->narrationService->buildNarasiAttributes($project, $indikator, $snapshot, $kalimat);
                    $narasi->update([
                        'kalimat_otomatis' => $attributes['kalimat_otomatis'],
                        'status_kalimat' => $attributes['status_kalimat'],
                        'data_snapshot' => $attributes['data_snapshot'],
                        'source_fingerprint' => $attributes['source_fingerprint'],
                        'generated_at' => $attributes['generated_at'],
                    ]);
                    $narasiDiregenerasi[] = $indikator->id;
                    $kalimatDiubah = true;
                }

                $catatan = 'Refresh snapshot evidence oleh '.($this->actorName() !== '' ? $this->actorName() : 'sistem').' pada '.now()->toISOString().'.';
                $catatan .= $kalimatDiubah
                    ? ' Kalimat otomatis diregenerasi dari data API nyata; narasi PIC tidak diubah.'
                    : ' Kalimat otomatis dan narasi PIC tidak diubah.';
                if ($alasan !== null) {
                    $catatan .= ' Alasan: '.$alasan.'.';
                }
                $this->logAttempt(
                    $project,
                    $indikator,
                    AutoAttachLog::STATUS_SUKSES,
                    $catatan,
                    $snapshot,
                );
                $refreshed[] = $this->formatEvidence($evidence->fresh() ?? $evidence);
            } catch (Throwable $exception) {
                $error = $exception->getMessage() !== '' ? $exception->getMessage() : 'Gagal me-refresh data API.';
                $this->logAttempt($project, $indikator, AutoAttachLog::STATUS_GAGAL, $error, [], $alasan);
                $errors[] = [
                    'id_indikator' => $indikator->id,
                    'error' => $error,
                ];
            }
        }

        return [
            'project_id' => $project->id,
            'refreshed' => $refreshed,
            'skipped' => $skipped,
            'errors' => $errors,
            'narasi_tidak_diubah' => $narasiDiregenerasi === [],
            'narasi_diregenerasi' => $narasiDiregenerasi,
        ];
    }

    /**
     * Kalimat otomatis hanya diregenerasi saat sebelumnya fallback/tidak tersedia
     * dan snapshot baru benar-benar berasal dari API nyata. Kalimat otomatis yang
     * sudah valid tetap dibekukan.
     */
    private function shouldRegenerateKalimat(NarasiIndikator $narasi, array $snapshot): bool
    {
        if (! (bool) data_get($snapshot, 'available', false) || (bool) data_get($snapshot, 'is_simulation', false)) {
            return false;
        }

        $kalimat = (string) $narasi->kalimat_otomatis;
        if ((string) $narasi->status_kalimat === 'otomatis'
            && $kalimat !== ''
            && ! str_contains($kalimat, '{')
            && ! str_contains($kalimat, '[belum tersedia]')) {
            return false;
        }

        return true;
    }

    /**
     * Terapkan filter indikator opsional dari payload klien.
     *
     * @param  array<string, mixed>  $options
     */
    private function applyIndicatorSelection($query, array $options): void
    {
        $ids = array_merge(
            $this->optionIds($options, 'indikator_ids'),
            $this->optionIds($options, 'id_indikator'),
        );
        if ($ids !== []) {
            $query->whereIn('id', array_values(array_unique($ids)));
        }

        $kodeButir = $this->optionString($options, 'kode_butir');
        if ($kodeButir !== null) {
            $query->where(function ($query) use ($kodeButir): void {
                $query->where('kode_butir', $kodeButir)
                    ->orWhere('kode_indikator', $kodeButir);
            });
        }
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<int, int>
     */
    private function optionIds(array $options, string $key): array
    {
        $value = $options[$key] ?? [];
        if (! is_array($value)) {
            $value = [$value];
        }

        return array_values(array_filter(
            array_map('intval', $value),
            static fn (int $id): bool => $id > 0,
        ));
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function optionString(array $options, string $key): ?string
    {
        $value = $options[$key] ?? null;
        if ($value === null || is_bool($value)) {
            return null;
        }
        if (is_array($value)) {
            $value = implode(' ', array_filter($value, static fn ($item): bool => is_scalar($item)));
        }

        $text = trim((string) $value);

        return $text !== '' ? mb_substr($text, 0, 1000) : null;
    }

    /**
     * Indikator yang benar-benar termasuk instrumen project.
     */
    private function indikatorsForProject(ProjectAkreditasi $project)
    {
        $instrument = Instrumen::query()
            ->where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
            ->first();

        if ($instrument === null) {
            return Indikator::query()->whereRaw('1 = 0');
        }

        return Indikator::query()
            ->whereHas('subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->with('subkriteria.kriteria');
    }

    /**
     * Satu agregasi data API yang dipakai seluruh butir dalam project.
     *
     * @return array<string, mixed>
     */
    private function buildSnapshot(ProjectAkreditasi $project, Indikator $indikator, ?string $token): array
    {
        $dosenApi = $token !== null ? new DosenApiService($token) : $this->dosenApiService;
        $prodiApi = $token !== null ? new ProdiApiService($token) : $this->prodiApiService;
        $tridharmaApi = $token !== null ? new TridharmaApiService($token) : $this->tridharmaApiService;

        $dosenProfile = $dosenApi->getDtpsProfile($token);
        $dosenList = $dosenApi->getAllDosen($token);
        $prodi = $prodiApi->getProdiById((int) $project->id_prodi, $token) ?? [];
        $mahasiswa = $prodiApi->getMahasiswaAktifSummary($token);
        $mataKuliah = $prodiApi->getMataKuliahSummary($token);
        $mataKuliahList = $prodiApi->getMataKuliahList($token);
        $tridharma = $tridharmaApi->getSummary($token);
        $tridharmaCollections = $tridharmaApi->getCollections($token);

        $prodiCode = (string) ($prodi['kode_prodi'] ?? $prodi['kode'] ?? $prodi['singkatan'] ?? '');
        $prodiName = (string) ($prodi['nama_prodi'] ?? $prodi['nama'] ?? '');
        $tahun = (int) ($project->tahun_target_submit ?? now()->year);
        $ratioPayload = $dosenApi->getRasioDosenMahasiswa($tahun, $prodiCode !== '' ? $prodiCode : $prodiName);
        $ratioAvailable = $ratioPayload !== [];
        $lulusan = $prodiApi->getLulusanRingkasan((int) $project->id_prodi, $tahun, $token);
        $lulusanAvailable = (bool) data_get($lulusan, '_meta.available', false);

        $profileAvailable = (bool) data_get($dosenProfile, '_meta.available', false);
        $profileSimulation = (bool) data_get($dosenProfile, '_meta.is_simulation', true);
        $dosenFallback = $this->isDosenFallback($dosenApi, $dosenList);
        $mahasiswaAvailable = (bool) data_get($mahasiswa, '_meta.available', false);
        $mahasiswaSimulation = (bool) data_get($mahasiswa, '_meta.is_simulation', true);
        $mkFallback = $this->isMataKuliahFallback($mataKuliah);
        $mkListAvailable = (bool) data_get($mataKuliahList, '_meta.available', false)
            && ! (bool) data_get($mataKuliahList, '_meta.is_simulation', true);
        $tridharmaAvailable = (bool) data_get($tridharma, '_meta.available', false);
        $tridharmaSimulation = (bool) data_get($tridharma, '_meta.is_simulation', true);
        $prodiSimulation = (bool) ($prodi['is_simulation'] ?? false) || str_contains((string) ($prodi['source'] ?? ''), 'synthetic');

        // Field status_homebase tidak tersedia di /api/dosen Tridharma: jangan menganggap true.
        $homebaseDosen = collect($dosenList)
            ->filter(function (array $item) use ($project, $prodiCode, $prodiName): bool {
                if (isset($item['id_prodi']) && $item['id_prodi'] !== null) {
                    return (int) $item['id_prodi'] === (int) $project->id_prodi;
                }
                if ($prodiCode !== '' && filled($item['kode_prodi'] ?? null)) {
                    return strcasecmp((string) $item['kode_prodi'], $prodiCode) === 0;
                }
                if ($prodiName !== '' && filled($item['nama_prodi'] ?? null)) {
                    return strcasecmp((string) $item['nama_prodi'], $prodiName) === 0;
                }

                return false;
            })
            ->values();
        $homebaseAvailable = ! $dosenFallback && $homebaseDosen->isNotEmpty();

        $jumlahDosen = $profileAvailable && ! $profileSimulation
            ? $this->numeric($dosenProfile, ['total_dosen', 'data.total_dosen'])
            : null;
        $jumlahDoktor = $profileAvailable && ! $profileSimulation
            ? $this->numeric($dosenProfile, ['total_s3_doktor', 'data.total_s3_doktor'])
            : null;
        $jumlahMahasiswa = $mahasiswaAvailable && ! $mahasiswaSimulation
            ? $this->numeric($ratioPayload, ['jumlah_mahasiswa', 'mahasiswa', 'total_mahasiswa', 'data.jumlah_mahasiswa'])
                ?? (int) data_get($mahasiswa, 'total_aktif', 0)
            : null;
        $rasio = $this->numeric($ratioPayload, [
            'rasio_mahasiswa_per_dosen', 'rasio_dosen_mahasiswa', 'rasio',
            'data.rasio_mahasiswa_per_dosen', 'data.rasio_dosen_mahasiswa', 'data.rasio',
        ]);
        if ($rasio === null && $jumlahMahasiswa !== null && $jumlahDosen !== null && $jumlahDosen > 0) {
            $rasio = round($jumlahMahasiswa / $jumlahDosen, 2);
        }
        if (! $homebaseAvailable) {
            $jumlahDosenHomebase = null;
        } else {
            $jumlahDosenHomebase = $homebaseDosen->count();
        }

        $data = [
            'nama_program_studi' => $prodiName !== '' ? $prodiName : null,
            'kode_prodi' => $prodiCode !== '' ? $prodiCode : null,
            'jumlah_dosen' => $jumlahDosen,
            'jumlah_dosen_homebase' => $jumlahDosenHomebase,
            'jumlah_doktor' => $jumlahDoktor,
            'persentase_doktor' => $jumlahDosen !== null && $jumlahDosen > 0 && $jumlahDoktor !== null
                ? round(($jumlahDoktor / $jumlahDosen) * 100, 2)
                : null,
            'jumlah_mahasiswa' => $jumlahMahasiswa,
            'rasio_mahasiswa_per_dosen' => $rasio,
            'rasio_format' => $rasio !== null ? rtrim(rtrim(number_format($rasio, 2, '.', ''), '0'), '.') : null,
            'jumlah_dosen_rasio' => $this->numeric($ratioPayload, ['jumlah_dosen', 'dosen', 'total_dosen', 'data.jumlah_dosen']),
            'total_mk' => $mkFallback ? null : data_get($mataKuliah, 'total_mk'),
            'mk_inti_komputasi' => $mkFallback ? null : data_get($mataKuliah, 'mk_inti_komputasi'),
            'mk_domain_trk' => $mkFallback ? null : data_get($mataKuliah, 'mk_domain_trk'),
            'mk_matematika' => $mkFallback ? null : data_get($mataKuliah, 'mk_matematika'),
            'mk_capstone' => $mkFallback ? null : data_get($mataKuliah, 'mk_capstone'),
            'penelitian_total_kegiatan' => $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, 'penelitian.total_kegiatan')
                : null,
            'penelitian_melibatkan_mahasiswa' => $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, 'penelitian.melibatkan_mahasiswa')
                : null,
            'pkm_total_kegiatan' => $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, 'pkm.total_kegiatan')
                : null,
            'pkm_melibatkan_mahasiswa' => $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, 'pkm.melibatkan_mahasiswa')
                : null,
            'publikasi_total' => null,
            'hki_total' => null,
            'publikasi_internasional' => $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, 'publikasi.jurnal_internasional_scopus')
                : null,
            'publikasi_nasional' => $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, 'publikasi.jurnal_nasional_sinta')
                : null,
            'publikasi_prosiding' => $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, 'publikasi.prosiding_seminar_ieee')
                : null,
            'dosen_tersertifikasi' => $profileAvailable && ! $profileSimulation
                ? data_get($dosenProfile, 'dosen_tersertifikasi')
                : null,
            'lulusan_total' => $lulusanAvailable ? data_get($lulusan, 'total') : null,
            'lulusan_waktu_tunggu' => $lulusanAvailable ? data_get($lulusan, 'waktu_tunggu_bulan') : null,
            'lulusan_kesesuaian' => $lulusanAvailable ? data_get($lulusan, 'kesesuaian_bidang') : null,
            'kerjasama_aktif' => $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, 'kerjasama_dudika_aktif')
                : null,
        ];

        foreach (self::JENIS_LUARAN_TAKSONOMI as $nama => $path) {
            $data['jenis_luaran_'.$nama] = $tridharmaAvailable && ! $tridharmaSimulation
                ? data_get($tridharma, $path)
                : null;
        }
        $data['publikasi_total'] = $tridharmaAvailable && ! $tridharmaSimulation
            ? data_get($tridharma, 'publikasi.jurnal_internasional_scopus', 0)
                + data_get($tridharma, 'publikasi.jurnal_nasional_sinta', 0)
                + data_get($tridharma, 'publikasi.prosiding_seminar_ieee', 0)
                + data_get($tridharma, 'publikasi.buku_isbn', 0)
            : null;
        $data['hki_total'] = $tridharmaAvailable && ! $tridharmaSimulation
            ? data_get($tridharma, 'hki.paten_terdaftar', 0) + data_get($tridharma, 'hki.hak_cipta_program_komputer', 0)
            : null;

        $data = $this->applyDetailPlaceholders($data, $indikator, [
            'dosenList' => $dosenList,
            'dosenFallback' => $dosenFallback,
            'homebaseDosen' => $homebaseDosen,
            'homebaseAvailable' => $homebaseAvailable,
            'profileAvailable' => $profileAvailable,
            'profileSimulation' => $profileSimulation,
            'ratioPayload' => $ratioPayload,
            'ratioAvailable' => $ratioAvailable,
            'mahasiswaAvailable' => $mahasiswaAvailable,
            'mahasiswaSimulation' => $mahasiswaSimulation,
            'tridharmaCollections' => $tridharmaCollections,
            'tridharmaAvailable' => $tridharmaAvailable,
            'tridharmaSimulation' => $tridharmaSimulation,
            'mkFallback' => $mkFallback,
            'mkListAvailable' => $mkListAvailable,
            'mataKuliahItems' => $mataKuliahList['items'] ?? [],
        ]);

        $data = $this->applyTransformasi($data, $indikator);
        $data = $this->applyButirKlasifikasi($data, $indikator);
        $data = $this->applyTemplateFieldMapping($data, $indikator);

        $sources = [
            'dosen' => [
                'source' => 'tridharma:/api/dosen',
                'available' => $profileAvailable || $homebaseAvailable,
                'is_simulation' => $profileSimulation || $dosenFallback,
            ],
            'mahasiswa' => [
                'source' => 'akademik:/api/mahasiswa',
                'available' => $mahasiswaAvailable,
                'is_simulation' => $mahasiswaSimulation,
            ],
            'prodi' => [
                'source' => 'akademik:/api/prodi/'.$project->id_prodi,
                'available' => $prodi !== [] && ! $prodiSimulation,
                'is_simulation' => $prodiSimulation,
            ],
            'kurikulum' => [
                'source' => 'akademik:/api/mata-kuliah',
                'available' => ! $mkFallback,
                'is_simulation' => $mkFallback,
            ],
            'penelitian' => [
                'source' => 'tridharma:/api/kegiatan?id_jenis_kegiatan='.self::JENIS_KEGIATAN_PENELITIAN,
                'available' => $tridharmaAvailable && (bool) data_get($tridharma, '_meta.sources.penelitian.available', false),
                'is_simulation' => $tridharmaSimulation,
            ],
            'pkm' => [
                'source' => 'tridharma:/api/kegiatan?id_jenis_kegiatan='.self::JENIS_KEGIATAN_PKM,
                'available' => $tridharmaAvailable && (bool) data_get($tridharma, '_meta.sources.pkm.available', false),
                'is_simulation' => $tridharmaSimulation,
            ],
            'publikasi' => [
                'source' => 'tridharma:/api/luaran',
                'available' => $tridharmaAvailable && (bool) data_get($tridharma, '_meta.sources.publikasi.available', false),
                'is_simulation' => $tridharmaSimulation,
            ],
            'hki' => [
                'source' => 'tridharma:/api/luaran',
                'available' => $tridharmaAvailable && (bool) data_get($tridharma, '_meta.sources.hki.available', false),
                'is_simulation' => $tridharmaSimulation,
            ],
            'kerjasama' => [
                'source' => 'tridharma:/api/kerja-sama',
                'available' => $tridharmaAvailable && (bool) data_get($tridharma, '_meta.sources.kerjasama.available', false),
                'is_simulation' => $tridharmaSimulation,
            ],
        ];

        $required = $this->requiredSources($indikator, $sources);
        $available = $required !== [] && collect($required)->every(fn (array $source): bool => $source['available']);
        $isSimulation = collect($required)->contains(fn (array $source): bool => $source['is_simulation']);

        $catatan = [];
        foreach ($required as $nama => $source) {
            if (! $source['available']) {
                $catatan[] = 'Sumber '.$nama.' belum tersedia.';
            }
            if ($source['is_simulation']) {
                $catatan[] = 'Sumber '.$nama.' memakai data simulasi/fallback.';
            }
        }
        // Endpoint /api/aktivitas-kerja-sama yang kosong tidak dijadikan angka resmi.
        $data['aktivitas_kerja_sama_count'] = null;

        $snapshot = [
            'data' => $data,
            'sources' => $sources,
            'required_sources' => array_keys($required),
            'available' => $available,
            'is_simulation' => $isSimulation,
            'catatan' => $catatan,
            'endpoints' => $this->resolveEndpoints($indikator->endpoint ?? []),
            'request_params' => [
                'id_prodi' => (int) $project->id_prodi,
                'tahun' => $tahun,
                'kode_prodi' => $prodiCode,
            ],
            'thresholds' => $this->thresholds($indikator),
            'generated_at' => now()->toISOString(),
        ];
        $snapshot['response_digest'] = $this->digest($snapshot);

        return $snapshot;
    }

    /**
     * Tulis evidence API secara idempotent; evidence PIC tidak pernah disentuh.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function attachEvidence(
        ProjectAkreditasi $project,
        Indikator $indikator,
        array $snapshot,
        ?TemplateNarasiIndikator $template,
    ): ProjectIndicatorEvidence {
        $endpoints = $snapshot['endpoints'] ?? [];
        $firstEndpoint = (string) (is_array($endpoints) ? ($endpoints[0] ?? '') : $endpoints);

        return ProjectIndicatorEvidence::firstOrCreate(
            [
                'id_project' => $project->id,
                'id_indikator' => $indikator->id,
                'sumber' => ProjectIndicatorEvidence::SUMBER_API,
            ],
            [
                'link_evidence' => $this->canonicalUrl($firstEndpoint),
                'endpoint' => $endpoints,
                'request_params' => $snapshot['request_params'] ?? [],
                'api_snapshot' => $snapshot,
                'response_digest' => $snapshot['response_digest'] ?? null,
                'idempotency_key' => sprintf('api:%d:%d', $project->id, $indikator->id),
                'generated_at' => now(),
                'refreshed_at' => null,
                'is_immutable' => true,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function logAttempt(
        ProjectAkreditasi $project,
        Indikator $indikator,
        string $status,
        ?string $error,
        array $snapshot,
        ?string $catatan = null,
    ): void {
        $attempts = 1 + (int) AutoAttachLog::query()
            ->forProject($project->id)
            ->forIndikator($indikator->id)
            ->latest('id')
            ->value('attempts');
        $keterangan = implode(' | ', array_filter([$catatan, $error]));

        AutoAttachLog::create([
            'id_project' => $project->id,
            'id_indikator' => $indikator->id,
            'status' => $status,
            'error' => $keterangan !== '' ? $keterangan : null,
            'response_digest' => $snapshot['response_digest'] ?? null,
            'attempts' => $attempts,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySnapshot(): array
    {
        return [
            'data' => [],
            'sources' => [],
            'available' => false,
            'is_simulation' => false,
            'catatan' => ['Butir manual tidak memakai data API.'],
            'endpoints' => [],
            'request_params' => [],
            'thresholds' => [],
        ];
    }

    /**
     * @param  Collection<int, TemplateNarasiIndikator>  $templates
     */
    private function resolveTemplate(Indikator $indikator, $templates, string $kategori): ?TemplateNarasiIndikator
    {
        $kategoriData = $this->narrationService->kategoriDataFor($indikator, $kategori);

        return $templates
            ->where(fn (TemplateNarasiIndikator $template): bool => $template->kategori_data === null
                || $template->kategori_data === $kategoriData)
            ->sortBy('prioritas')
            ->first();
    }

    /**
     * Sumber wajib untuk butir diambil dari sumber yang benar-benar dipakai
     * field_api/endpoint. Label seperti "Tridharma (K2) & Akademik (K1)" hanya
     * menunjukkan penyedia, bukan nama source key, sehingga tidak boleh
     * jatuh ke semua sumber (dulu membuat 2.2.A ikut menunggu .../kegiatan).
     *
     * @param  array<string, array<string, bool>>  $sources
     * @return array<string, array<string, bool>>
     */
    private function requiredSources(Indikator $indikator, array $sources): array
    {
        $fieldSources = $this->sourcesFromFieldApi($indikator, $sources);
        $keys = [];

        foreach ($this->declaredSourceTokens($indikator->sumber_data ?? []) as $token) {
            $normalized = self::SOURCE_ALIASES[$token] ?? $token;

            if (isset(self::PROVIDER_SOURCES[$normalized])) {
                foreach (self::PROVIDER_SOURCES[$normalized] as $sourceKey) {
                    if (isset($fieldSources[$sourceKey])) {
                        $keys[$sourceKey] = $sources[$sourceKey];
                    }
                }
                if ($normalized === 'akademik' && ! isset($keys['prodi']) && isset($sources['prodi'])) {
                    $keys['prodi'] = $sources['prodi'];
                }

                continue;
            }

            if (isset($sources[$normalized])) {
                $keys[$normalized] = $sources[$normalized];
            }
        }

        if ($keys === []) {
            $keys = $fieldSources;
        }

        return $keys === [] ? $sources : $keys;
    }

    /**
     * Hitung ulang flag ketersediaan snapshot lama memakai metadata butir yang sudah
     * diperbaiki. Angka di `data` tidak disentuh dan tidak ada API yang dipanggil:
     * hanya sumber wajib yang disesuaikan dengan field_api/endpoint butir.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    public function reevaluateSnapshotAvailability(Indikator $indikator, array $snapshot): array
    {
        $sources = (array) data_get($snapshot, 'sources', []);
        if ($sources === []) {
            return $snapshot;
        }

        $required = $this->requiredSources($indikator, $sources);
        $available = $required !== [] && collect($required)->every(
            fn (array $source): bool => (bool) ($source['available'] ?? false),
        );
        $isSimulation = collect($required)->contains(
            fn (array $source): bool => (bool) ($source['is_simulation'] ?? false),
        );

        $catatan = [];
        foreach ($required as $nama => $source) {
            if (! (bool) ($source['available'] ?? false)) {
                $catatan[] = 'Sumber '.$nama.' belum tersedia.';
            }
            if ((bool) ($source['is_simulation'] ?? false)) {
                $catatan[] = 'Sumber '.$nama.' memakai data simulasi/fallback.';
            }
        }

        $snapshot['required_sources'] = array_keys($required);
        $snapshot['available'] = $available;
        $snapshot['is_simulation'] = $isSimulation;
        $snapshot['catatan'] = $catatan;

        return $snapshot;
    }

    /**
     * @return array<int, string>
     */
    private function declaredSourceTokens(mixed $declared): array
    {
        if (is_string($declared)) {
            $declared = preg_split('/[,;]+/', $declared) ?: [];
        }

        $tokens = [];
        foreach ((array) $declared as $item) {
            $label = is_array($item) ? (string) ($item['kategori'] ?? $item['nama'] ?? '') : (string) $item;
            $parts = preg_split('/\s*(?:&|\+|,|;|\bdan\b)\s*/iu', $label) ?: [$label];
            foreach ($parts as $part) {
                $base = strtolower(trim((string) (preg_replace('/\([^)]*\)/', '', $part) ?? '')));
                if ($base !== '') {
                    $tokens[] = $base;
                }
                // "Akademik (K1)" memberi dua token: sumber "akademik" dan penyedia "k1".
                if (preg_match_all('/\(([^)]*)\)/', $part, $matches) > 0) {
                    foreach ($matches[1] as $parenthesized) {
                        $token = strtolower(trim((string) $parenthesized));
                        if ($token !== '') {
                            $tokens[] = $token;
                        }
                    }
                }
            }
        }

        return array_values(array_unique($tokens));
    }

    /**
     * @param  array<string, array<string, bool>>  $sources
     * @return array<string, array<string, bool>>
     */
    private function sourcesFromFieldApi(Indikator $indikator, array $sources): array
    {
        $fields = [];
        $transformasi = $indikator->transformasi ?? [];
        if (is_array($transformasi)) {
            $fields = array_merge($fields, $this->flattenFieldTokens(
                $transformasi['field_api'] ?? $transformasi['field_mapping'] ?? $transformasi['fields'] ?? []
            ));
        }
        foreach ((array) ($indikator->endpoint ?? []) as $endpoint) {
            if (is_string($endpoint)) {
                $fields[] = $endpoint;
            }
        }
        foreach (TemplateNarasiIndikator::query()
            ->active()
            ->where('id_indikator', $indikator->id)
            ->pluck('field_mapping') as $mapping) {
            $fields = array_merge($fields, $this->flattenFieldTokens($mapping));
        }

        $kategori = $this->narrationService->kategoriDataFor(
            $indikator,
            strtolower((string) ($indikator->kategori_automasi ?? '')),
        );
        $keys = [];

        foreach ($fields as $field) {
            $lower = strtolower($field);
            $candidates = [];

            if (str_contains($lower, 'dosen.') || str_contains($lower, '/dosen') || str_contains($lower, 'rasio.')) {
                $candidates[] = 'dosen';
            }
            if (str_contains($lower, 'mahasiswa.') || str_contains($lower, '/mahasiswa')) {
                $candidates[] = 'mahasiswa';
            }
            if (str_contains($lower, 'mata_kuliah.') || str_contains($lower, 'mata-kuliah')
                || str_contains($lower, 'kelas.') || str_contains($lower, '/kelas')) {
                $candidates[] = 'kurikulum';
            }
            if (str_contains($lower, 'kegiatan.') || str_contains($lower, '/kegiatan')) {
                $candidates[] = $kategori === 'pkm' ? 'pkm' : 'penelitian';
            }
            if (str_contains($lower, 'luaran.') || str_contains($lower, '/luaran') || str_contains($lower, 'publikasi.')) {
                $candidates[] = 'publikasi';
            }
            if (str_contains($lower, 'hki.') || str_contains($lower, 'hki_total')) {
                $candidates[] = 'hki';
            }
            if (str_contains($lower, 'kerja_sama.') || str_contains($lower, 'kerjasama') || str_contains($lower, '/kerja-sama')) {
                $candidates[] = 'kerjasama';
            }
            if (str_contains($lower, 'prodi.') || str_contains($lower, '/prodi')) {
                $candidates[] = 'prodi';
            }

            foreach ($candidates as $key) {
                if (isset($sources[$key])) {
                    $keys[$key] = $sources[$key];
                }
            }
        }

        return $keys;
    }

    /**
     * @return array<int, string>
     */
    private function flattenFieldTokens(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = preg_split('/[;,\n]+/', $raw) ?: [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $tokens = [];
        foreach ($raw as $key => $value) {
            if (is_string($key) && $key !== '') {
                $tokens[] = $key;
            }
            if (is_string($value) && $value !== '') {
                $tokens[] = $value;
            }
        }

        return array_values(array_unique(array_map('trim', $tokens)));
    }

    /**
     * Isi placeholder detail/perhitungan yang memakai notasi dotted dari field_api.
     *
     * Semua nilai hanya diambil dari respons API nyata; bila sumber kosong atau
     * simulasi, field dibiarkan null agar render memakai [belum tersedia].
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function applyDetailPlaceholders(array $data, Indikator $indikator, array $context): array
    {
        $kodeButir = trim((string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''));

        $firstDosen = $context['homebaseAvailable'] ? $context['homebaseDosen']->first() : null;
        if (is_array($firstDosen)) {
            $data['dosen'] = $firstDosen;
            $data['dosen.nidn'] = data_get($firstDosen, 'nidn') ?? data_get($firstDosen, 'nip_nidn') ?? null;
            $data['dosen.nama_dosen'] = data_get($firstDosen, 'nama_lengkap') ?? data_get($firstDosen, 'nama') ?? null;
            $data['dosen.pendidikan_terakhir'] = data_get($firstDosen, 'pendidikan_terakhir');
            $data['dosen.jabatan_akademik.nama_jabatan'] = data_get($firstDosen, 'jabatan_akademik.nama_jabatan')
                ?? data_get($firstDosen, 'jabatan_fungsional');
            $data['dosen.status_dosen'] = data_get($firstDosen, 'status_dosen');
            $data['dosen.sertifikasi_dosen'] = data_get($firstDosen, 'sertifikasi_dosen');
        }

        if ($context['ratioAvailable'] && is_array($context['ratioPayload']) && $context['ratioPayload'] !== []) {
            $data['rasio'] = $context['ratioPayload'];
            foreach ([
                'total_mahasiswa_k1',
                'total_dtps',
                'total_dosen_aktif',
                'rasio_dosen_mahasiswa',
                'status_rasio',
                'sebaran_jabatan',
            ] as $field) {
                $data['rasio.'.$field] = data_get($context['ratioPayload'], $field);
            }
        }

        if ($context['mahasiswaAvailable'] && ! $context['mahasiswaSimulation']) {
            $totalMahasiswa = data_get($data, 'jumlah_mahasiswa');
            $data['mahasiswa'] = ['total' => $totalMahasiswa, 'count' => $totalMahasiswa];
            $data['mahasiswa.total'] = $totalMahasiswa;
            $data['mahasiswa.count'] = $totalMahasiswa;
        }

        $canUseTridharma = (bool) $context['tridharmaAvailable'] && ! (bool) $context['tridharmaSimulation'];
        $collections = $canUseTridharma ? (array) $context['tridharmaCollections'] : [];

        $jenisKegiatan = match ($kodeButir) {
            '3.2.A', '3.2.B' => self::JENIS_KEGIATAN_PENELITIAN,
            '4.2.A', '4.2.B' => self::JENIS_KEGIATAN_PKM,
            default => null,
        };
        $kegiatanItems = $jenisKegiatan !== null && is_array($collections['kegiatan'] ?? null)
            ? array_values(array_filter($collections['kegiatan'], static fn (array $item): bool => (int) data_get($item, 'id_jenis_kegiatan') === $jenisKegiatan))
            : [];
        $firstKegiatan = $kegiatanItems[0] ?? null;
        if (is_array($firstKegiatan)) {
            $anggota = is_array(data_get($firstKegiatan, 'anggota')) ? array_values(data_get($firstKegiatan, 'anggota')) : [];
            $data['kegiatan'] = $firstKegiatan;
            $data['kegiatan.id'] = data_get($firstKegiatan, 'id');
            $data['kegiatan.judul_kegiatan'] = data_get($firstKegiatan, 'judul_kegiatan') ?? data_get($firstKegiatan, 'judul');
            $data['kegiatan.tahun_usulan'] = data_get($firstKegiatan, 'tahun_usulan') ?? data_get($firstKegiatan, 'tahun');
            $data['kegiatan.tahun_kegiatan'] = data_get($firstKegiatan, 'tahun_kegiatan');
            $data['kegiatan.tahun_pelaksanaan'] = data_get($firstKegiatan, 'tahun_pelaksanaan');
            $data['kegiatan.jenis_skim'] = data_get($firstKegiatan, 'jenis_skim');
            $data['kegiatan.status_kegiatan'] = data_get($firstKegiatan, 'status_kegiatan');
            $data['kegiatan.id_jenis_kegiatan'] = data_get($firstKegiatan, 'id_jenis_kegiatan');
            $data['kegiatan.anggota[]'] = $anggota;
            $data['kegiatan.anggota[].id_dosen'] = $this->joinDetailValues($anggota, 'id_dosen');
            $data['kegiatan.anggota[].id_mahasiswa'] = $this->joinDetailValues($anggota, 'id_mahasiswa');
            $data['kegiatan.anggota[].jenis_anggota'] = $this->joinDetailValues($anggota, 'jenis_anggota');
            $data['kegiatan.anggota[].peran'] = $this->joinDetailValues($anggota, 'peran');
            $data['kegiatan.pendanaan[]'] = data_get($firstKegiatan, 'pendanaan');
            $data['kegiatan.luaran[]'] = data_get($firstKegiatan, 'luaran');
            $data['kegiatan.evidence[]'] = data_get($firstKegiatan, 'evidence');
        }

        $luaranItems = is_array($collections['luaran'] ?? null) ? array_values($collections['luaran']) : [];
        $firstLuaran = $luaranItems[0] ?? null;
        if (is_array($firstLuaran)) {
            $tautan = $this->firstDetailValue($firstLuaran, [
                'tautan_buku', 'tautan_jurnal', 'tautan_seminar', 'tautan_hki', 'tautan_produk',
            ]);
            $data['luaran'] = $firstLuaran;
            $data['luaran.id'] = data_get($firstLuaran, 'id');
            $data['luaran.id_kegiatan'] = data_get($firstLuaran, 'id_kegiatan');
            $data['luaran.id_jenis_luaran'] = data_get($firstLuaran, 'id_jenis_luaran');
            $data['luaran.jenis_luaran.nama_jenis_luaran'] = data_get($firstLuaran, 'jenis_luaran.nama_jenis_luaran');
            $data['luaran.jenis_luaran.indeks'] = data_get($firstLuaran, 'jenis_luaran.indeks');
            $data['luaran.indeksasi'] = data_get($firstLuaran, 'indeksasi');
            $data['luaran.nomor_sertifikat_hki'] = data_get($firstLuaran, 'nomor_sertifikat_hki');
            $data['luaran.tautan_buku'] = $tautan;
            $data['luaran.tautan_hki'] = $tautan;
            $data['luaran.tautan_buku/jurnal/seminar/hki/produk'] = $tautan;
            $data['luaran.tautan_hki/produk/jurnal/seminar/buku'] = $tautan;
            $data['luaran.nama_produk'] = data_get($firstLuaran, 'nama_produk');
            $data['luaran.jenis_produk'] = data_get($firstLuaran, 'jenis_produk');
            $data['luaran.status_pengembangan'] = data_get($firstLuaran, 'status_pengembangan');
            $data['luaran.tingkat_kesiapanterapan'] = data_get($firstLuaran, 'tingkat_kesiapanterapan');
            $data['luaran.deskripsi_produk'] = data_get($firstLuaran, 'deskripsi_produk');
        }

        $kerjaSamaItems = is_array($collections['kerja_sama'] ?? null) ? array_values($collections['kerja_sama']) : [];
        $firstKerjaSama = $kerjaSamaItems[0] ?? null;
        if (is_array($firstKerjaSama)) {
            $data['kerja_sama'] = $firstKerjaSama;
            $data['kerja_sama.id'] = data_get($firstKerjaSama, 'id');
            $data['kerja_sama.judul_kerja_sama'] = data_get($firstKerjaSama, 'judul_kerja_sama')
                ?? data_get($firstKerjaSama, 'judul')
                ?? data_get($firstKerjaSama, 'nama');
            $data['kerja_sama.mitra.nama_mitra'] = data_get($firstKerjaSama, 'mitra.nama_mitra')
                ?? data_get($firstKerjaSama, 'nama_mitra');
            $data['kerja_sama.jenis_kerja_sama.nama_jenis_kerjasama'] = data_get($firstKerjaSama, 'jenis_kerja_sama.nama_jenis_kerjasama')
                ?? data_get($firstKerjaSama, 'jenis_kerja_sama.nama_jenis_kerja_sama');
            $data['kerja_sama.tingkat'] = data_get($firstKerjaSama, 'tingkat');
            $data['kerja_sama.status'] = data_get($firstKerjaSama, 'status');
            $data['kerja_sama.tanggal_mulai'] = data_get($firstKerjaSama, 'tanggal_mulai');
            $data['kerja_sama.tanggal_selesai'] = data_get($firstKerjaSama, 'tanggal_selesai');
            $data['kerja_sama.bentuk_kegiatan'] = data_get($firstKerjaSama, 'bentuk_kegiatan');
            $data['kerja_sama.bukti_dokumen'] = data_get($firstKerjaSama, 'bukti_dokumen');
            $data['kerjasama_aktif.total_aktif'] = count(array_filter($kerjaSamaItems, static fn (array $item): bool => strtolower((string) data_get($item, 'status')) === 'aktif'));
            $data['kerjasama_aktif.kerjasama[]'] = $kerjaSamaItems;
        }

        $pattern = self::SUPLEMEN_MK_PATTERN[$kodeButir] ?? null;
        $mataKuliahItems = is_array($context['mataKuliahItems']) ? $context['mataKuliahItems'] : [];
        if (! $context['mkFallback'] && $context['mkListAvailable'] && $pattern !== null) {
            $firstMataKuliah = null;
            foreach ($mataKuliahItems as $item) {
                $nama = (string) (data_get($item, 'nama_mata_kuliah') ?? data_get($item, 'nama') ?? '');
                if (preg_match($pattern, $nama) === 1) {
                    $firstMataKuliah = $item;

                    break;
                }
            }
            if (is_array($firstMataKuliah)) {
                $data['mata_kuliah'] = $firstMataKuliah;
                $data['mata_kuliah.id'] = data_get($firstMataKuliah, 'id');
                $data['mata_kuliah.kode_mata_kuliah'] = data_get($firstMataKuliah, 'kode_mata_kuliah');
                $data['mata_kuliah.nama_mata_kuliah'] = data_get($firstMataKuliah, 'nama_mata_kuliah') ?? data_get($firstMataKuliah, 'nama');
                $data['mata_kuliah.sks_teori'] = data_get($firstMataKuliah, 'sks_teori');
                $data['mata_kuliah.sks_praktik'] = data_get($firstMataKuliah, 'sks_praktik');
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyTransformasi(array $data, Indikator $indikator): array
    {
        $transformasi = $indikator->transformasi ?? [];
        if (! is_array($transformasi)) {
            return $data;
        }

        $fields = $transformasi['field_mapping'] ?? $transformasi['fields'] ?? $transformasi['mapping']
            ?? $transformasi['field_api'] ?? [];
        foreach ((array) $fields as $target => $source) {
            if (is_int($target) && is_string($source)) {
                $field = $this->normalizeMappingKey($source);
                if ($field !== '' && ! array_key_exists($field, $data)) {
                    $data[$field] = data_get($data, $field);
                }

                continue;
            }
            if (is_string($target) && is_string($source) && ! array_key_exists($target, $data)) {
                $data[$target] = data_get($data, $source);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyButirKlasifikasi(array $data, Indikator $indikator): array
    {
        $kodeButir = trim((string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''));
        $field = self::SUPLEMEN_KODE_FIELD[$kodeButir] ?? null;
        if ($field !== null) {
            $data['suplemen_count'] = data_get($data, $field);
            $data['klasifikasi_suplemen_sumber'] = 'kode_butir';
        } else {
            // Regex hanya penanda non-otoritatif; angka tidak dipakai sebagai data resmi.
            $nama = strtolower((string) ($indikator->deskripsi_indikator ?? ''));
            $data['suplemen_count'] = null;
            $data['klasifikasi_suplemen_sumber'] = preg_match('/algoritma|pemrograman|basis data|iot|jaringan|matematika|capstone/', $nama) === 1
                ? 'regex_fallback_non_otoritatif'
                : 'tidak_tersedia';
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyTemplateFieldMapping(array $data, Indikator $indikator): array
    {
        $templates = TemplateNarasiIndikator::query()
            ->active()
            ->where('id_indikator', $indikator->id)
            ->orderBy('prioritas')
            ->get();

        foreach ($templates as $template) {
            foreach ((array) ($template->field_mapping ?? []) as $key => $source) {
                if (is_int($key) && is_string($source)) {
                    $field = $this->normalizeMappingKey($source);
                    if ($field !== '' && ! array_key_exists($field, $data)) {
                        $data[$field] = data_get($data, $field);
                    }

                    continue;
                }
                if (! is_string($key) || $key === '' || ! is_string($source) || array_key_exists($key, $data)) {
                    continue;
                }
                $data[$key] = data_get($data, $source);
            }
        }

        return $data;
    }

    private function normalizeMappingKey(string $key): string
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

    /**
     * @return array<string, float>
     */
    private function thresholds(Indikator $indikator): array
    {
        $transformasi = $indikator->transformasi ?? [];
        $thresholds = is_array($transformasi) ? ($transformasi['thresholds'] ?? []) : [];

        return is_array($thresholds) ? $thresholds : [];
    }

    /**
     * @return array<int, string>
     */
    private function resolveEndpoints(mixed $endpoints): array
    {
        if (is_string($endpoints)) {
            $endpoints = preg_split('/[,;]+/', $endpoints) ?: [];
        }

        return collect((array) $endpoints)
            ->map(function (mixed $endpoint): string {
                if (is_array($endpoint)) {
                    return (string) ($endpoint['ref'] ?? $endpoint['url'] ?? '');
                }
                $text = trim((string) $endpoint);
                $provider = 'akademik';
                if (stripos($text, 'tridharma') !== false) {
                    $provider = 'tridharma';
                }
                if (preg_match('#(/[a-zA-Z0-9_/.?=&-]+)#', $text, $matches) === 1) {
                    return $provider.':'.$matches[1];
                }

                return $text;
            })
            ->filter(fn (string $endpoint): bool => $endpoint !== '')
            ->values()
            ->all();
    }

    private function canonicalUrl(string $endpoint): string
    {
        if ($endpoint === '') {
            return '';
        }
        [$provider, $path] = array_pad(explode(':', $endpoint, 2), 2, '');
        $base = match ($provider) {
            'tridharma' => (string) config('services.external.tridharma_url', 'https://tridharma.fayra.my.id/api'),
            'akademik' => (string) config('services.external.akademik_url', ''),
            default => '',
        };
        if ($base === '') {
            return $endpoint;
        }
        $path = '/'.ltrim($path, '/');
        if (str_starts_with($path, '/api/')) {
            $path = substr($path, 4);
        }

        return rtrim($base, '/').$path;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function numeric(array $payload, array $paths): ?float
    {
        foreach ($paths as $path) {
            $value = data_get($payload, $path);
            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function joinDetailValues(array $items, string $key): ?string
    {
        $values = [];
        foreach ($items as $item) {
            $value = data_get($item, $key);
            if (is_scalar($value) && trim((string) $value) !== '') {
                $values[] = trim((string) $value);
            }
        }

        return $values !== [] ? implode(', ', $values) : null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<int, string>  $keys
     */
    private function firstDetailValue(array $item, array $keys): mixed
    {
        foreach ($keys as $key) {
            $value = data_get($item, $key);
            if (is_scalar($value) && trim((string) $value) !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $dosenList
     */
    private function isDosenFallback(DosenApiService $dosenApi, array $dosenList): bool
    {
        $normalize = static fn (array $items): string => (string) json_encode($items, JSON_UNESCAPED_SLASHES);

        return $normalize($dosenList) === $normalize($dosenApi->getFallbackDosen());
    }

    /**
     * @param  array<string, mixed>  $mataKuliah
     */
    private function isMataKuliahFallback(array $mataKuliah): bool
    {
        return (int) data_get($mataKuliah, 'total_mk', -1) === 48
            && (int) data_get($mataKuliah, 'mk_inti_komputasi', -1) === 14
            && (int) data_get($mataKuliah, 'mk_domain_trk', -1) === 12
            && (int) data_get($mataKuliah, 'mk_matematika', -1) === 4
            && (int) data_get($mataKuliah, 'mk_capstone', -1) === 2;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function digest(array $snapshot): string
    {
        $digestSource = $snapshot;
        unset($digestSource['generated_at'], $digestSource['response_digest']);

        return 'sha256:'.hash('sha256', (string) json_encode($digestSource, JSON_UNESCAPED_SLASHES));
    }

    /**
     * Token tidak disimpan: hanya hash sementara untuk membuang cache layanan existing.
     */
    private function forgetApiCaches(?string $token): void
    {
        $suffix = md5((string) $token);
        foreach ([
            'external_dosen_dtps_profile_v2_',
            'external_dosen_list_',
            'external_akademik_mhs_summary_',
            'external_akademik_mk_summary_',
            'external_akademik_mk_list_v1_',
            'external_akademik_lulusan_ringkasan_',
            'external_tridharma_summary_v2_',
            'external_tridharma_collections_v1_',
        ] as $prefix) {
            Cache::forget($prefix.$suffix);
        }
    }

    private function actorName(): string
    {
        $user = request()?->user();

        return (string) ($user?->nama ?? $user?->name ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSnapshotKalimat(NarasiIndikator $narasi): array
    {
        $indikator = $narasi->indikator;

        return [
            'id_narasi' => $narasi->id,
            'id_project' => $narasi->id_project,
            'id_indikator' => $narasi->id_indikator,
            'kode_butir' => (string) ($indikator?->kode_butir ?? $indikator?->kode_indikator ?? ''),
            'kalimat_otomatis' => $narasi->kalimat_otomatis,
            'narasi_pic' => $narasi->narasi_pic,
            'narasi_lengkap' => $narasi->narasiLengkap(),
            'status_kalimat' => $narasi->status_kalimat,
            'template_tidak_tersedia' => $narasi->status_kalimat === 'tidak_tersedia',
            'is_locked' => true,
            'generated_at' => $narasi->generatedAtIso(),
            'source_fingerprint' => $narasi->source_fingerprint,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatEvidence(ProjectIndicatorEvidence $evidence): array
    {
        return [
            'id' => $evidence->id,
            'id_project' => $evidence->id_project,
            'id_indikator' => $evidence->id_indikator,
            'sumber' => $evidence->sumber,
            'link_evidence' => $evidence->link_evidence,
            'endpoint' => $evidence->endpoint ?? [],
            'idempotency_key' => $evidence->idempotency_key,
            'api_snapshot' => $evidence->api_snapshot ?? [],
            'response_digest' => $evidence->response_digest,
            'is_immutable' => (bool) $evidence->is_immutable,
            'generated_at' => $evidence->generatedAtIso(),
            'refreshed_at' => $evidence->refreshedAtIso(),
        ];
    }
}
