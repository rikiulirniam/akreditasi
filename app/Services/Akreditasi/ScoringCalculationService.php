<?php

namespace App\Services\Akreditasi;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\Kriteria;
use App\Models\ProjectAkreditasi;
use App\Models\SelfAssessment;
use App\Models\Subkriteria;
use App\Services\External\DosenApiService;
use App\Services\External\ProdiApiService;
use App\Services\External\TridharmaApiService;
use Illuminate\Support\Collection;

class ScoringCalculationService
{
    /**
     * Nama-nama predikat akreditasi LAM-INFOKOM.
     */
    public const PREDIKAT_UNGGUL = 'Terakreditasi Unggul';

    public const PREDIKAT_BAIK_SEKALI = 'Terakreditasi Baik Sekali';

    public const PREDIKAT_BAIK = 'Terakreditasi Baik';

    public const PREDIKAT_TIDAK_TERAKREDITASI = 'Tidak Terakreditasi';

    /**
     * Kode Kriteria Suplemen / Threshold D.
     */
    public const KRITERIA_D_CODE = 'D';

    /**
     * Skor rubrik minimum untuk memenuhi Threshold Kriteria D.
     */
    public const THRESHOLD_KRITERIA_D_MIN_SKOR = 3;

    /**
     * Batas minimum total skor untuk masing-masing predikat (desimal).
     */
    public const THRESHOLD_PREDIKAT_UNGGUL = 361.0;

    public const THRESHOLD_PREDIKAT_BAIK_SEKALI = 301.0;

    public const THRESHOLD_PREDIKAT_BAIK = 200.0;

    /**
     * Batas skor rubrik maksimum untuk kategori butir di bawah target.
     */
    public const SKOR_DI_BAWAH_TARGET_MAX = 2;

    /**
     * Skor rubrik maksimum pada instrumen LAM-INFOKOM.
     */
    public const SKOR_RUBRIK_MAKSIMAL = 4.0;

    /**
     * Skor maksimum setelah pembobotan (total bobot 400).
     */
    public const SKALA_SKOR_MAKSIMAL = 400.0;

    /**
     * Total bobot instrumen Sarjana LAM-INFOKOM.
     */
    public const BOBOT_TOTAL_MAKSIMAL = 400.0;

    /**
     * Skor default untuk butir ber-API yang belum memiliki penilaian.
     */
    public const SKOR_DEFAULT_SIMULASI = 3;

    /**
     * Peta butir skor otomatis ke sumber perhitungannya.
     *
     * Kunci adalah kode butir resmi yang dibaca dari metadata Indikator;
     * nilai hanya memilih kalkulator. Bobot dan kode butir yang dikirim ke
     * response selalu berasal dari model Indikator, bukan dari peta ini.
     *
     * @var array<string, string>
     */
    private const AUTO_SCORING_RULES = [
        '2.2.A' => 'dosen',
        '3.2.A' => 'penelitian',
        '3.2.B' => 'penelitian_mahasiswa',
        '3.2.C' => 'publikasi',
        '4.2.A' => 'pkm',
        '4.2.B' => 'pkm_mahasiswa',
        '4.2.C' => 'luaran_pkm',
        '6.2' => 'kerjasama',
        'Suplemen 1' => 'suplemen_1',
        'Suplemen 2' => 'suplemen_2',
        'Suplemen 3' => 'suplemen_3',
        'Suplemen 4' => 'suplemen_4',
        'Suplemen 5' => 'suplemen_5',
    ];

    /**
     * Taksonomi eksplisit 15 jenis luaran terverifikasi pada API Tridharma.
     *
     * @var array<string, string>
     */
    private const JENIS_LUARAN_TAKSONOMI = [
        'Jurnal Ilmiah Internasional Scopus' => 'internasional',
        'Jurnal Ilmiah Internasional' => 'internasional',
        'Jurnal Ilmiah Nasional SINTA' => 'nasional',
        'Jurnal Ilmiah Nasional' => 'nasional',
        'Prosiding Seminar Internasional IEEE' => 'prosiding',
        'Prosiding Seminar Internasional' => 'prosiding',
        'Prosiding Seminar Nasional' => 'prosiding',
        'Buku ISBN' => 'buku',
        'HKI Paten' => 'hki',
        'HKI Hak Cipta' => 'hki',
        'HKI Merek' => 'hki',
        'Produk Teknologi Tepat Guna' => 'produk',
        'Produk Penelitian' => 'produk',
        'Luaran PkM' => 'pkm',
        'Laporan Penelitian' => 'laporan',
    ];

    /**
     * Menghitung skor terbobot untuk satu butir penilaian.
     *
     * @param  float|int|string  $bobot  Nilai bobot indikator
     * @param  int|null  $skorRubrik  Skor rubrik terpilih (1 - 4)
     * @return float|null Skor terbobot atau null jika belum dinilai
     */
    public function calculateItemScore(float|int|string $bobot, ?int $skorRubrik): ?float
    {
        if ($skorRubrik === null) {
            return null;
        }

        return $this->calculateWeightedScore($bobot, $skorRubrik);
    }

    /**
     * Menghitung skor terbobot dengan skala rubrik 1 - 4.
     *
     * Rumus: bobot × (skor / 4), sehingga total bobot 400 menghasilkan
     * skor maksimal 400. Helper ini satu-satunya jalur perkalian bobot.
     */
    protected function calculateWeightedScore(float|int|string $bobot, float|int $skor): float
    {
        return round(((float) $bobot) * ((float) $skor / self::SKOR_RUBRIK_MAKSIMAL), 2);
    }

    /**
     * Menentukan predikat simulasi akreditasi berdasarkan total skor dan keterpenuhan Threshold D.
     * Menggunakan perbandingan desimal langsung tanpa pembulatan ke integer.
     *
     * @param  float  $totalSkor  Total akumulasi skor terbobot (skala 0 - 400)
     * @param  bool  $thresholdDMet  Status keterpenuhan ambang batas Kriteria D
     * @return string Label predikat akreditasi
     */
    public function determinePredikat(float $totalSkor, bool $thresholdDMet): string
    {
        if ($totalSkor >= self::THRESHOLD_PREDIKAT_UNGGUL) {
            return $thresholdDMet ? self::PREDIKAT_UNGGUL : self::PREDIKAT_BAIK_SEKALI;
        }

        if ($totalSkor >= self::THRESHOLD_PREDIKAT_BAIK_SEKALI) {
            return self::PREDIKAT_BAIK_SEKALI;
        }

        if ($totalSkor >= self::THRESHOLD_PREDIKAT_BAIK) {
            return self::PREDIKAT_BAIK;
        }

        return self::PREDIKAT_TIDAK_TERAKREDITASI;
    }

    /**
     * Mengkalkulasi rekapitulasi penilaian review (review-summary) untuk suatu project akreditasi.
     *
     * @param  ProjectAkreditasi|int  $project  Instance atau ID project akreditasi
     * @return array<string, mixed> Struktur data rekapitulasi skor, predikat, butir di bawah target, dan catatan reviewer
     */
    public function calculateProjectReviewSummary(ProjectAkreditasi|int $project): array
    {
        if (is_int($project)) {
            $project = ProjectAkreditasi::with(['versiInstrumen', 'jenjang', 'jenisInstrumen'])->findOrFail($project);
        }

        // Ambil seluruh penilaian self assessment yang ada untuk project ini
        $assessments = SelfAssessment::forProject($project->id)
            ->withRubrikAndIndikator()
            ->get()
            ->keyBy('id_indikator');

        // Dapatkan hierarki Kriteria -> Subkriteria -> Indikator untuk project ini
        $kriterias = $this->resolveKriteriasForProject($project, $assessments);

        $totalSkor = 0.0;
        $jumlahTotal = 0;
        $jumlahDinilai = 0;

        $rincianKriteria = [];
        $butirDiBawahTarget = [];
        $catatanReviewer = [];
        $tanggapanPenjelasanProdi = [];

        $detailSimulasi = [];
        $hasAnySimulated = false;

        $kriteriaDIndikatorCount = 0;
        $kriteriaDMetCount = 0;

        foreach ($kriterias as $kriteria) {
            $kriteriaKode = (string) $kriteria->kode_kriteria;
            $kriteriaNama = (string) $kriteria->nama_kriteria;
            $isKriteriaD = strtoupper(trim($kriteriaKode)) === self::KRITERIA_D_CODE;

            $kriteriaSkorTerbobot = 0.0;
            $kriteriaBobotTotal = 0.0;
            $kriteriaJumlahIndikator = 0;
            $kriteriaJumlahDinilai = 0;
            $indikatorList = [];

            // Kumpulkan seluruh indikator di bawah kriteria ini
            $kriteriaIndikators = $this->extractIndikatorsFromKriteria($kriteria);

            foreach ($kriteriaIndikators as $ind) {
                $jumlahTotal++;
                $kriteriaJumlahIndikator++;

                $bobot = (float) ($ind->bobot ?? 0.0);
                $kriteriaBobotTotal += $bobot;

                $kodeIndikator = (string) $ind->kode_indikator;
                $isSimulatable = $this->isSimulatableIndikator($ind);
                $indIsSimulated = false;

                $assessment = $assessments->get($ind->id);
                $hasRubrik = $assessment !== null && $assessment->id_rubrik !== null && $assessment->rubrik !== null;

                if ($hasRubrik) {
                    $skorRubrik = (int) $assessment->rubrik->skor;
                    $skorTerbobot = $this->calculateItemScore($bobot, $skorRubrik);
                    $status = 'dinilai';

                    $jumlahDinilai++;
                    $kriteriaJumlahDinilai++;
                    $totalSkor += $skorTerbobot;
                    $kriteriaSkorTerbobot += $skorTerbobot;

                    // Butir di bawah target (skor rubrik <= 2)
                    if ($skorRubrik <= self::SKOR_DI_BAWAH_TARGET_MAX) {
                        $butirDiBawahTarget[] = [
                            'id_assessment' => $assessment->id,
                            'id_indikator' => $ind->id,
                            'kode_indikator' => $ind->kode_indikator,
                            'deskripsi_indikator' => $ind->deskripsi_indikator,
                            'kode_kriteria' => $kriteriaKode,
                            'nama_kriteria' => $kriteriaNama,
                            'bobot' => $bobot,
                            'skor_rubrik' => $skorRubrik,
                            'skor_terbobot' => $skorTerbobot,
                            'catatan_reviewer' => $assessment->catatan_reviewer,
                            'tanggapan_kaprodi' => $assessment->tanggapan_kaprodi,
                        ];
                    }

                    // Pengecekan Threshold Kriteria D
                    if ($isKriteriaD) {
                        $kriteriaDIndikatorCount++;
                        if ($skorRubrik >= self::THRESHOLD_KRITERIA_D_MIN_SKOR) {
                            $kriteriaDMetCount++;
                        }
                    }
                } elseif ($isSimulatable) {
                    // Butir ber-API yang belum dinilai: pakai skor default simulasi.
                    $skorRubrik = self::SKOR_DEFAULT_SIMULASI;
                    $skorTerbobot = $this->calculateItemScore($bobot, $skorRubrik);
                    $status = 'simulasi';
                    $indIsSimulated = true;
                    $hasAnySimulated = true;

                    $totalSkor += $skorTerbobot;
                    $kriteriaSkorTerbobot += $skorTerbobot;

                    if ($isKriteriaD) {
                        $kriteriaDIndikatorCount++;
                        if ($skorRubrik >= self::THRESHOLD_KRITERIA_D_MIN_SKOR) {
                            $kriteriaDMetCount++;
                        }
                    }

                    $detailSimulasi[] = [
                        'id_indikator' => $ind->id,
                        'kode_indikator' => $ind->kode_indikator,
                        'kode_butir' => $this->indikatorKodeButir($ind),
                        'nama_indikator' => $ind->deskripsi_indikator ?? $ind->kode_indikator,
                        'skor_default' => self::SKOR_DEFAULT_SIMULASI,
                        'keterangan' => 'Menggunakan skor default simulasi pada butir ber-API yang belum dinilai',
                    ];
                } else {
                    $skorRubrik = null;
                    $skorTerbobot = 0.0;
                    $status = 'belum_dinilai';

                    // Butir belum dinilai pada Kriteria D dihitung gagal memenuhi threshold
                    if ($isKriteriaD) {
                        $kriteriaDIndikatorCount++;
                    }
                }

                // Catatan reviewer
                if ($assessment && ! empty($assessment->catatan_reviewer)) {
                    $catatanReviewer[] = [
                        'id_assessment' => $assessment->id,
                        'id_indikator' => $ind->id,
                        'kode_indikator' => $ind->kode_indikator,
                        'deskripsi_indikator' => $ind->deskripsi_indikator,
                        'kode_kriteria' => $kriteriaKode,
                        'catatan_reviewer' => $assessment->catatan_reviewer,
                        'tanggapan_kaprodi' => $assessment->tanggapan_kaprodi,
                    ];
                }

                // Tanggapan / Penjelasan prodi
                if ($assessment && ! empty($assessment->tanggapan_kaprodi)) {
                    $tanggapanPenjelasanProdi[] = [
                        'id_assessment' => $assessment->id,
                        'id_indikator' => $ind->id,
                        'kode_indikator' => $ind->kode_indikator,
                        'deskripsi_indikator' => $ind->deskripsi_indikator,
                        'kode_kriteria' => $kriteriaKode,
                        'catatan_reviewer' => $assessment->catatan_reviewer,
                        'tanggapan_kaprodi' => $assessment->tanggapan_kaprodi,
                    ];
                }

                $indikatorList[] = [
                    'id_assessment' => $assessment?->id,
                    'id_indikator' => $ind->id,
                    'kode_indikator' => $ind->kode_indikator,
                    'deskripsi_indikator' => $ind->deskripsi_indikator,
                    'bobot' => $bobot,
                    'id_rubrik' => $hasRubrik ? $assessment->id_rubrik : null,
                    'skor_rubrik' => $skorRubrik,
                    'skor_terbobot' => $skorTerbobot,
                    'status' => $status,
                    'is_simulated' => $indIsSimulated,
                    'catatan_reviewer' => $assessment?->catatan_reviewer,
                    'tanggapan_kaprodi' => $assessment?->tanggapan_kaprodi,
                    'tanggal_penilaian' => $assessment?->tanggal_penilaian?->toISOString(),
                    'reviewer_id' => $assessment?->reviewer_id,
                ];
            }

            $rincianKriteria[] = [
                'id_kriteria' => $kriteria->id,
                'kode_kriteria' => $kriteriaKode,
                'nama_kriteria' => $kriteriaNama,
                'total_skor_terbobot' => round($kriteriaSkorTerbobot, 2),
                'total_bobot' => round($kriteriaBobotTotal, 2),
                'jumlah_indikator' => $kriteriaJumlahIndikator,
                'jumlah_dinilai' => $kriteriaJumlahDinilai,
                'jumlah_belum_dinilai' => $kriteriaJumlahIndikator - $kriteriaJumlahDinilai,
                'indikator' => $indikatorList,
            ];
        }

        // Kriteria D terpenuhi jika ada indikator Kriteria D dan seluruhnya berskor >= THRESHOLD_KRITERIA_D_MIN_SKOR
        $thresholdDMet = ($kriteriaDIndikatorCount > 0) && ($kriteriaDMetCount === $kriteriaDIndikatorCount);

        $totalSkorFinal = round($totalSkor, 2);
        $predikat = $this->determinePredikat($totalSkorFinal, $thresholdDMet);

        return [
            'project_id' => $project->id,
            'nama_project' => $project->nama_project,
            'tahun_target_submit' => $project->tahun_target_submit,
            'status_project' => $project->status_project,
            'total_skor' => $totalSkorFinal,
            'predikat' => $predikat,
            'is_simulated' => $hasAnySimulated,
            'detail_simulasi' => $detailSimulasi,
            'threshold_kriteria_d' => [
                'kode_kriteria' => self::KRITERIA_D_CODE,
                'terpenuhi' => $thresholdDMet,
                'skor_minimum' => self::THRESHOLD_KRITERIA_D_MIN_SKOR,
                'jumlah_indikator' => $kriteriaDIndikatorCount,
                'jumlah_memenuhi' => $kriteriaDMetCount,
                'keterangan' => $thresholdDMet
                    ? 'Memenuhi ambang batas wajib Kriteria D (seluruh butir berskor >= '.self::THRESHOLD_KRITERIA_D_MIN_SKOR.')'
                    : 'Belum memenuhi ambang batas wajib Kriteria D (minimal skor rubrik '.self::THRESHOLD_KRITERIA_D_MIN_SKOR.')',
            ],
            'jumlah_total' => $jumlahTotal,
            'jumlah_dinilai' => $jumlahDinilai,
            'jumlah_belum_dinilai' => $jumlahTotal - $jumlahDinilai,
            'persentase_kelengkapan' => $jumlahTotal > 0 ? round(($jumlahDinilai / $jumlahTotal) * 100, 2) : 0.0,
            'rincian_kriteria' => $rincianKriteria,
            'butir_di_bawah_target' => $butirDiBawahTarget,
            'catatan_reviewer' => $catatanReviewer,
            'tanggapan_penjelasan_prodi' => $tanggapanPenjelasanProdi,
        ];
    }

    /**
     * Mengumpulkan koleksi model Kriteria yang relevan untuk project.
     * Menggunakan hierarki instrumen dengan fallback ke kriteria pada self-assessment.
     *
     * @param  Collection<int, SelfAssessment>  $assessments
     * @return Collection<int, Kriteria>
     */
    protected function resolveKriteriasForProject(ProjectAkreditasi $project, $assessments)
    {
        // 1. Coba cari Instrumen yang cocok dengan konfigurasi project
        $instrumen = Instrumen::where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
            ->first();

        if ($instrumen) {
            $kriterias = Kriteria::where('id_instrumen', $instrumen->id)
                ->with([
                    'subkriteria' => fn ($q) => $q->orderBy('kode_subkriteria'),
                    'subkriteria.indikator' => fn ($q) => $q->orderBy('kode_indikator'),
                ])
                ->orderBy('kode_kriteria')
                ->get();

            if ($kriterias->isNotEmpty()) {
                return $kriterias;
            }
        }

        // 2. Fallback: ambil kriteria berdasarkan indikator yang ada di self-assessment
        $indikatorIds = $assessments->keys()->all();
        if (! empty($indikatorIds)) {
            $kriterias = Kriteria::whereHas('subkriteria.indikator', function ($q) use ($indikatorIds) {
                $q->whereIn('id', $indikatorIds);
            })->with([
                'subkriteria' => fn ($q) => $q->orderBy('kode_subkriteria'),
                'subkriteria.indikator' => fn ($q) => $q->orderBy('kode_indikator'),
            ])->orderBy('kode_kriteria')->get();

            if ($kriterias->isNotEmpty()) {
                return $kriterias;
            }
        }

        // 3. Fallback umum: ambil seluruh kriteria yang ada di sistem
        return Kriteria::with([
            'subkriteria' => fn ($q) => $q->orderBy('kode_subkriteria'),
            'subkriteria.indikator' => fn ($q) => $q->orderBy('kode_indikator'),
        ])->orderBy('kode_kriteria')->get();
    }

    /**
     * Mengekstrak seluruh Indikator dari relasi Subkriteria pada Kriteria.
     *
     * @return Collection<int, Indikator>
     */
    protected function extractIndikatorsFromKriteria(Kriteria $kriteria)
    {
        $indikators = collect();

        foreach ($kriteria->subkriteria as $sub) {
            foreach ($sub->indikator as $ind) {
                $indikators->push($ind);
            }
        }

        return $indikators;
    }

    /**
     * Mengambil kode butir resmi dari metadata Indikator.
     *
     * Kolom kode_butir ditambahkan pada migrasi instrumen Sarjana. Jika
     * belum tersedia, kode_indikator dipakai sebagai fallback.
     */
    protected function indikatorKodeButir(Indikator $indikator): ?string
    {
        foreach (['kode_butir', 'kode_indikator'] as $field) {
            $value = trim((string) ($indikator->{$field} ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Normalisasi kode butir untuk pencocokan metadata (case-insensitive).
     */
    protected function normalizeKodeButir(?string $kodeButir): ?string
    {
        if ($kodeButir === null || trim($kodeButir) === '') {
            return null;
        }

        $normalized = preg_replace('/\s+/', ' ', trim($kodeButir));
        if ($normalized === null) {
            return null;
        }

        if (preg_match('/^\d+(?:\.\d+)*\.[a-z]$/i', $normalized)) {
            return strtoupper($normalized);
        }

        return ucwords(strtolower($normalized));
    }

    /**
     * Memetakan nama jenis luaran ke kategori penilaian berdasarkan taksonomi eksplisit.
     */
    protected function normalisasiJenisLuaran(string $nama): ?string
    {
        $nama = trim($nama);
        if ($nama === '') {
            return null;
        }

        if (isset(self::JENIS_LUARAN_TAKSONOMI[$nama])) {
            return self::JENIS_LUARAN_TAKSONOMI[$nama];
        }

        foreach (self::JENIS_LUARAN_TAKSONOMI as $jenis => $kategori) {
            if (strcasecmp($jenis, $nama) === 0) {
                return $kategori;
            }
        }

        return null;
    }

    /**
     * Menentukan apakah butir boleh memakai skor default simulasi.
     *
     * Instrumen Sarjana tidak memakai daftar kode D4 statis; penentuan
     * didasarkan pada metadata kategori_automasi/kode_butir yang tersedia.
     */
    protected function isSimulatableIndikator(Indikator $indikator): bool
    {
        $kategori = strtoupper(str_replace(['_', '-'], ' ', trim((string) ($indikator->kategori_automasi ?? ''))));

        if ($kategori !== '') {
            return str_contains($kategori, 'SKOR OTOMATIS') || str_contains($kategori, 'SIMULASI');
        }

        if (strtolower(trim((string) ($indikator->mode_skoring ?? ''))) === 'auto') {
            return true;
        }

        $kodeButir = $this->normalizeKodeButir($this->indikatorKodeButir($indikator));

        return $kodeButir !== null && array_key_exists($kodeButir, self::AUTO_SCORING_RULES);
    }

    /**
     * Mengambil seluruh Indikator berskor otomatis berdasarkan metadata.
     *
     * @return Collection<int, Indikator>
     */
    protected function resolveAutoScoringIndikators(?ProjectAkreditasi $project = null): Collection
    {
        $query = Indikator::query();

        if ($project !== null) {
            $instrumen = Instrumen::where('id_versi_instrumen', $project->id_versi_instrumen)
                ->where('id_jenjang', $project->id_jenjang)
                ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
                ->first();

            if ($instrumen !== null) {
                $query->whereHas('subkriteria.kriteria', function ($q) use ($instrumen): void {
                    $q->where('id_instrumen', $instrumen->id);
                });
            }
        }

        return $query->get()
            ->filter(fn (Indikator $indikator): bool => $this->isSimulatableIndikator($indikator))
            ->sortBy(function (Indikator $indikator): int {
                $kode = $this->normalizeKodeButir($this->indikatorKodeButir($indikator));

                return $kode !== null
                    ? (int) array_search($kode, array_keys(self::AUTO_SCORING_RULES), true)
                    : PHP_INT_MAX;
            })
            ->values();
    }

    /**
     * Menghitung hasil simulasi akreditasi dengan rekapitulasi per subkriteria,
     * Nilai Akhir (total_na), predikat, flag simulasi, dan status minimum terpenuhi.
     *
     * @return array<string, mixed>
     */
    public function calculateScoringResult(ProjectAkreditasi|int $project): array
    {
        $summary = $this->calculateProjectReviewSummary($project);

        // Indeks data kalkulasi indikator dari review-summary
        $calculatedIndikators = [];
        foreach ($summary['rincian_kriteria'] as $kriteria) {
            foreach ($kriteria['indikator'] as $indItem) {
                $calculatedIndikators[$indItem['id_indikator']] = $indItem;
            }
        }

        $indikatorIds = array_keys($calculatedIndikators);

        // Query independen ke model Subkriteria untuk indikator project terkait
        $subkriterias = Subkriteria::whereHas('indikator', function ($q) use ($indikatorIds) {
            $q->whereIn('id', $indikatorIds);
        })->with(['indikator' => function ($q) use ($indikatorIds) {
            $q->whereIn('id', $indikatorIds)->orderBy('kode_indikator');
        }])->orderBy('kode_subkriteria')->get();

        $skorPerSubkriteria = [];
        foreach ($subkriterias as $sub) {
            $subSkorTerbobot = 0.0;
            $subJumlahIndikator = 0;
            $subJumlahDinilai = 0;

            foreach ($sub->indikator as $ind) {
                $calc = $calculatedIndikators[$ind->id] ?? null;
                if (! $calc) {
                    continue;
                }

                $subJumlahIndikator++;
                $subSkorTerbobot += (float) ($calc['skor_terbobot'] ?? 0.0);

                if (($calc['status'] ?? '') === 'dinilai') {
                    $subJumlahDinilai++;
                }
            }

            $skorPerSubkriteria[] = [
                'id_subkriteria' => (int) $sub->id,
                'kode_subkriteria' => (string) $sub->kode_subkriteria,
                'nama_subkriteria' => (string) $sub->nama_subkriteria,
                'total_skor_terbobot' => round($subSkorTerbobot, 2),
                'jumlah_indikator' => $subJumlahIndikator,
                'jumlah_dinilai' => $subJumlahDinilai,
            ];
        }

        return [
            'project_id' => (int) $summary['project_id'],
            'nama_project' => (string) $summary['nama_project'],
            'total_na' => (float) $summary['total_skor'],
            'predikat' => (string) $summary['predikat'],
            'skor_per_subkriteria' => $skorPerSubkriteria,
            'is_simulated' => (bool) $summary['is_simulated'],
            'minimum_not_met' => ! (bool) ($summary['threshold_kriteria_d']['terpenuhi'] ?? false),
            'detail_simulasi' => $summary['detail_simulasi'],
        ];
    }

    /**
     * Menjalankan simulasi skor kuantitatif SDM Dosen LAM-INFOKOM terintegrasi data live Kelompok 2.
     *
     * Menghitung 3 butir kuantitatif SDM Dosen LAM-INFOKOM pada skala skor 0 - 4:
     * 1. RMD  : Rasio Mahasiswa terhadap Dosen Tetap Homebase
     * 2. PDS3 : Persentase Dosen Tetap Homebase berpendidikan Doktor / S3
     * 3. PJLK : Persentase Dosen Tetap Homebase berpangkat Lektor Kepala & Guru Besar
     *
     * Kontrak Output JSON:
     * {
     *   "skor_per_subkriteria": {
     *     "rmd": { "nilai": 0, "skor": 0.0 },
     *     "pds3": { "persentase": 0, "skor": 0.0 },
     *     "pjlk": { "persentase": 0, "skor": 0.0 }
     *   },
     *   "total_na": 0.0,
     *   "is_simulated": true,
     *   "minimum_not_met": false
     * }
     *
     * Business Rule Homebase:
     * Jika total dosen tetap homebase < 5, minimum_not_met bernilai true dan disertakan pesan peringatan.
     *
     * @param  ProjectAkreditasi  $project  Instance project akreditasi
     * @param  int  $mahasiswaInput  Jumlah mahasiswa aktif (opsional / parameter override)
     * @return array{
     *     skor_per_subkriteria: array{
     *         rmd: array{nilai: float|int, skor: float},
     *         pds3: array{persentase: float|int, skor: float},
     *         pjlk: array{persentase: float|int, skor: float}
     *     },
     *     total_na: float,
     *     is_simulated: bool,
     *     minimum_not_met: bool,
     *     warning?: string
     * }
     */
    public function simulateDosenScoring(ProjectAkreditasi $project, int $mahasiswaInput = 0): array
    {
        $allDosen = app(DosenApiService::class)->getAllDosen();

        // Hanya data dengan status_homebase eksplisit yang dihitung. Field ini
        // tidak tersedia pada /api/dosen live, sehingga tidak pernah di-default true.
        $homebaseDosen = array_values(array_filter($allDosen, function (array $dosen): bool {
            if (! array_key_exists('status_homebase', $dosen) || $dosen['status_homebase'] === null) {
                return false;
            }

            return filter_var($dosen['status_homebase'], FILTER_VALIDATE_BOOLEAN);
        }));

        $totalDth = count($homebaseDosen);
        $minimumNotMet = $totalDth < 5;

        $jumlahMahasiswa = $this->resolveJumlahMahasiswa($project, $mahasiswaInput);

        $rmdResult = $this->calculateRmd($jumlahMahasiswa, $totalDth);
        $pds3Result = $this->calculatePds3($homebaseDosen, $totalDth);
        $pjlkResult = $this->calculatePjlk($homebaseDosen, $totalDth);

        $totalNa = round(($rmdResult['skor'] + $pds3Result['skor'] + $pjlkResult['skor']) / 3.0, 2);

        $tridharmaSummary = app(TridharmaApiService::class)->getSummary();
        $mkSummary = app(ProdiApiService::class)->getMataKuliahSummary();

        $rincianKuantitatif = $this->buildQuantitativeIndicatorsBreakdown(
            $totalDth,
            $totalNa,
            $rmdResult,
            $pds3Result,
            $tridharmaSummary,
            $mkSummary,
            $project
        );

        $totalSkorKuantitatif = round(array_sum(array_column($rincianKuantitatif, 'skor_terbobot')), 2);
        $totalBobotKuantitatif = array_sum(array_column($rincianKuantitatif, 'bobot'));

        // Dengan rumus bobot × (skor/4), skor maksimal sama dengan total bobot.
        $skorMaksimalKuantitatif = round(
            $totalBobotKuantitatif * (self::SKALA_SKOR_MAKSIMAL / self::BOBOT_TOTAL_MAKSIMAL),
            2
        );
        $persentaseCapaian = $skorMaksimalKuantitatif > 0
            ? round(($totalSkorKuantitatif / $skorMaksimalKuantitatif) * 100.0, 2)
            : 0.0;

        // Skor kuantitatif sudah berada pada skala 400, tidak perlu diproyeksikan ulang.
        $proyeksiSkala400 = $totalSkorKuantitatif;
        $publikasiButir = collect($rincianKuantitatif)->firstWhere('rule', 'publikasi');
        $publikasiSkor = (float) ($publikasiButir['nilai_mentah'] ?? 0.0);
        $thresholdDtpsMet = $totalNa >= 3.5 && ! $minimumNotMet;
        $thresholdPublikasiMet = $publikasiSkor >= 3.5;
        $thresholdUnggulMet = $thresholdDtpsMet && $thresholdPublikasiMet;

        $response = [
            'skor_per_subkriteria' => [
                'rmd' => $rmdResult,
                'pds3' => $pds3Result,
                'pjlk' => $pjlkResult,
            ],
            'total_na' => $totalNa,
            'is_simulated' => true,
            'minimum_not_met' => $minimumNotMet,
            'status_data' => [
                'nilai_final' => false,
                'keterangan' => 'RMD, PDS3, dan PJLK masih berupa estimasi sampai field terverifikasi tersedia.',
                'tridharma_fallback' => (bool) ($tridharmaSummary['_meta']['is_simulation'] ?? false),
                'mata_kuliah_klasifikasi_otoritatif' => false,
                'adopsi_mitra' => 'manual',
                'status_homebase_eksplisit' => count($homebaseDosen) > 0,
            ],
            'rincian_butir_kuantitatif' => $rincianKuantitatif,
            'ringkasan_kuantitatif' => [
                'jumlah_butir_terhitung' => count($rincianKuantitatif),
                'total_bobot_kuantitatif' => $totalBobotKuantitatif,
                'total_skor_kuantitatif' => $totalSkorKuantitatif,
                'skor_maksimal_kuantitatif' => $skorMaksimalKuantitatif,
                'persentase_capaian' => $persentaseCapaian,
                'proyeksi_skor_skala_400' => $proyeksiSkala400,
                'predikat_proyeksi' => $this->determinePredikat($proyeksiSkala400, $thresholdUnggulMet),
                'threshold_syarat_unggul' => [
                    'terpenuhi' => $thresholdUnggulMet,
                    'dtps_ge_3_5' => $thresholdDtpsMet,
                    'publikasi_ge_3_5' => $thresholdPublikasiMet,
                ],
            ],
        ];

        if ($minimumNotMet) {
            $response['warning'] = 'Jumlah dosen tetap homebase kurang dari 5 (syarat minimum LAM-INFOKOM tidak terpenuhi).';
        }

        return $response;
    }

    /**
     * Menyusun rincian skor kuantitatif untuk seluruh indikator LAM-INFOKOM yang tersedia di API K1 & K2.
     *
     * @param  array{nilai: float|int, skor: float}  $rmdResult
     * @param  array{persentase: float|int, skor: float}  $pds3Result
     * @param  array<string, mixed>  $tridharma
     * @param  array<string, int>  $mkSummary
     * @param  ProjectAkreditasi|null  $project  Pembatas instrumen saat metadata tersedia
     * @return array<int, array<string, mixed>>
     */
    protected function buildQuantitativeIndicatorsBreakdown(
        int $totalDth,
        float $totalNaDosen,
        array $rmdResult,
        array $pds3Result,
        array $tridharma,
        array $mkSummary,
        ?ProjectAkreditasi $project = null
    ): array {
        $penelitian = $tridharma['penelitian'] ?? [];
        $pkm = $tridharma['pkm'] ?? [];
        $publikasi = $tridharma['publikasi'] ?? [];
        $hki = $tridharma['hki'] ?? [];
        $kerjasamaAktif = (int) ($tridharma['kerjasama_dudika_aktif'] ?? 0);

        $penelitianScore = $this->calculatePenelitianScore($penelitian, $totalDth);
        $publikasiScore = $this->calculatePublikasiHkiScore($publikasi, $hki, $totalDth);
        $pkmScore = $this->calculatePkmScore($pkm, $hki, $totalDth);
        $diferensiasiScore = $this->calculateDiferensiasiScore($kerjasamaAktif);
        $suplemenScore = $this->calculateSuplemenScore($mkSummary, $hki);

        // Kode butir dan bobot tidak ditulis di sini; keduanya dibaca dari
        // Indikator. Peta rule hanya memilih kalkulator yang sesuai metadata.
        $nilaiPerRule = [
            'dosen' => [
                'nilai_mentah' => $totalNaDosen,
                'sumber_data' => 'API Tridharma (/api/dosen) & Akademik (/api/mahasiswa)',
                'formula' => "DTH={$totalDth}; RMD={$rmdResult['nilai']} (skor {$rmdResult['skor']}); S3={$pds3Result['persentase']}% (skor {$pds3Result['skor']})",
                'catatan' => 'RMD/PDS3/PJLK masih estimasi, bukan angka final.',
            ],
            'penelitian' => [
                'nilai_mentah' => $penelitianScore['skor_pelaksanaan'],
                'sumber_data' => 'API Tridharma (/api/kegiatan?id_jenis_kegiatan=1)',
                'formula' => $penelitianScore['formula_pelaksanaan'],
            ],
            'penelitian_mahasiswa' => [
                'nilai_mentah' => $penelitianScore['skor_mahasiswa'],
                'sumber_data' => 'API Tridharma (/api/kegiatan relasi anggota)',
                'formula' => $penelitianScore['formula_mahasiswa'],
            ],
            'publikasi' => [
                'nilai_mentah' => $publikasiScore['skor'],
                'sumber_data' => 'API Tridharma (/api/luaran)',
                'formula' => $publikasiScore['formula'],
                'catatan' => 'Taksonomi eksplisit '.count(self::JENIS_LUARAN_TAKSONOMI).' jenis luaran; adopsi mitra diisi manual.',
            ],
            'pkm' => [
                'nilai_mentah' => $pkmScore['skor_pelaksanaan'],
                'sumber_data' => 'API Tridharma (/api/kegiatan?id_jenis_kegiatan=2)',
                'formula' => $pkmScore['formula_pelaksanaan'],
            ],
            'pkm_mahasiswa' => [
                'nilai_mentah' => $pkmScore['skor_mahasiswa'],
                'sumber_data' => 'API Tridharma (/api/kegiatan relasi anggota)',
                'formula' => $pkmScore['formula_mahasiswa'],
            ],
            'luaran_pkm' => [
                'nilai_mentah' => $pkmScore['skor_luaran'],
                'sumber_data' => 'API Tridharma (/api/luaran)',
                'formula' => $pkmScore['formula_luaran'],
                'catatan' => 'Adopsi/pemanfaatan mitra harus dibuktikan manual.',
            ],
            'kerjasama' => [
                'nilai_mentah' => $diferensiasiScore['skor'],
                'sumber_data' => 'API Tridharma (/api/kerja-sama, /api/v1/kerjasama/aktif)',
                'formula' => $diferensiasiScore['formula'],
                'catatan' => '/api/aktivitas-kerja-sama live tetapi kosong; belum dipakai sebagai angka final.',
            ],
        ];

        foreach ($suplemenScore['per_suplemen'] as $kodeSuplemen => $detailSuplemen) {
            $rule = self::AUTO_SCORING_RULES[$this->normalizeKodeButir($kodeSuplemen)];
            $nilaiPerRule[$rule] = $detailSuplemen;
        }

        $rincian = [];
        foreach ($this->resolveAutoScoringIndikators($project) as $indikator) {
            $kodeButir = $this->indikatorKodeButir($indikator);
            $kodeNormal = $this->normalizeKodeButir($kodeButir);
            if ($kodeNormal === null || ! isset(self::AUTO_SCORING_RULES[$kodeNormal])) {
                continue;
            }

            $rule = self::AUTO_SCORING_RULES[$kodeNormal];
            $nilai = $nilaiPerRule[$rule];
            $bobot = (float) $indikator->bobot;
            $kodeButirTersedia = trim((string) ($indikator->kode_butir ?? '')) !== '';

            $rincian[] = [
                'id_indikator' => (int) $indikator->id,
                'kode_butir' => $kodeButir,
                'kode_indikator' => (string) $indikator->kode_indikator,
                'sumber_kode' => $kodeButirTersedia ? 'kode_butir' : 'kode_indikator_fallback',
                'elemen' => (string) ($indikator->deskripsi_indikator ?: $kodeButir),
                'rule' => $rule,
                'bobot' => $bobot,
                'nilai_mentah' => $nilai['nilai_mentah'],
                'skor_terbobot' => $this->calculateWeightedScore($bobot, $nilai['nilai_mentah']),
                'sumber_data' => $nilai['sumber_data'] ?? '',
                'formula' => $nilai['formula'] ?? '',
                'klasifikasi' => $nilai['klasifikasi'] ?? null,
                'klasifikasi_otoritatif' => (bool) ($nilai['klasifikasi_otoritatif'] ?? true),
                'butuh_verifikasi_manual' => (bool) ($nilai['butuh_verifikasi_manual'] ?? false),
                'catatan' => $nilai['catatan'] ?? null,
                'nilai_final' => false,
            ];
        }

        return $rincian;
    }

    /**
     * Menghitung skor Butir 3.2.A & 3.2.B (Penelitian & Pelibatan Mahasiswa).
     *
     * @param  array<string, mixed>  $penelitian
     * @return array{skor_pelaksanaan: float, skor_mahasiswa: float, formula_pelaksanaan: string, formula_mahasiswa: string}
     */
    protected function calculatePenelitianScore(array $penelitian, int $totalDth): array
    {
        $total = (int) ($penelitian['total_kegiatan'] ?? 0);
        $mhs = (int) ($penelitian['melibatkan_mahasiswa'] ?? 0);
        $hibahNasional = (int) ($penelitian['hibah_nasional_bima'] ?? 0);
        $divisor = max(1, $totalDth);

        // Rasio judul penelitian per dosen + bonus hibah nasional
        $rasioPerDosen = $total / $divisor;
        $skorPelaksanaan = min(4.0, round(2.0 + ($rasioPerDosen * 1.0) + min(0.8, $hibahNasional * 0.1), 2));

        $persenMhs = $total > 0 ? round(($mhs / $total) * 100.0, 2) : 0.0;
        $skorMahasiswa = $persenMhs >= 75.0
            ? 4.0
            : min(4.0, round(1.5 + ($persenMhs / 100.0) * 3.0, 2));

        return [
            'skor_pelaksanaan' => $skorPelaksanaan,
            'skor_mahasiswa' => $skorMahasiswa,
            'formula_pelaksanaan' => "Total riset={$total}, Hibah Nasional={$hibahNasional}, Rasio/DTPS=".round($rasioPerDosen, 2),
            'formula_mahasiswa' => "Riset libatkan mhs={$mhs}/{$total} ({$persenMhs}%)",
        ];
    }

    /**
     * Menghitung skor Butir 3.2.C (Produktivitas Publikasi Ilmiah & HKI).
     *
     * @param  array<string, mixed>  $publikasi
     * @param  array<string, mixed>  $hki
     * @return array{skor: float, formula: string}
     */
    protected function calculatePublikasiHkiScore(array $publikasi, array $hki, int $totalDth): array
    {
        $scopus = (int) ($publikasi['jurnal_internasional_scopus'] ?? 0);
        $sinta = (int) ($publikasi['jurnal_nasional_sinta'] ?? 0);
        $ieee = (int) ($publikasi['prosiding_seminar_ieee'] ?? 0);
        $paten = (int) ($hki['paten_terdaftar'] ?? 0);
        $hakCipta = (int) ($hki['hak_cipta_program_komputer'] ?? 0);

        // Jika data luaran mentah tersedia, pakai taksonomi eksplisit 15 jenis
        // luaran terverifikasi alih-alih menebak dari nama atau indeksasi.
        $luaranItems = $publikasi['luaran_items'] ?? [];
        $taksonomi = [];
        if (is_array($luaranItems) && $luaranItems !== []) {
            foreach ($luaranItems as $item) {
                $kategori = $this->normalisasiJenisLuaran((string) data_get($item, 'jenis_luaran.nama_jenis_luaran', ''));
                if ($kategori !== null) {
                    $taksonomi[$kategori] = ($taksonomi[$kategori] ?? 0) + 1;
                }
            }
            $scopus = $taksonomi['internasional'] ?? 0;
            $sinta = $taksonomi['nasional'] ?? 0;
            $ieee = $taksonomi['prosiding'] ?? 0;
        }

        $divisor = max(1, $totalDth);
        $poinTertimbang = ($scopus * 3.0) + ($sinta * 1.0) + ($ieee * 1.5) + ($paten * 3.0) + ($hakCipta * 1.0);
        $rasioProduktivitas = $poinTertimbang / $divisor;

        $skor = min(4.0, round(1.5 + min(2.5, $rasioProduktivitas * 0.35), 2));

        $sumberTaksonomi = $taksonomi !== []
            ? 'Taksonomi eksplisit '.count(self::JENIS_LUARAN_TAKSONOMI).' jenis luaran; '
            : '';

        return [
            'skor' => $skor,
            'formula' => $sumberTaksonomi."Scopus={$scopus}, SINTA={$sinta}, IEEE={$ieee}, Paten={$paten}, Hak Cipta={$hakCipta} (Indeks/DTPS=".round($rasioProduktivitas, 2).')',
            'adopsi_mitra' => 'manual',
        ];
    }

    /**
     * Menghitung skor Butir 4.2.A, 4.2.B, & 4.2.C (PkM, Pelibatan Mhs, & Luaran Terapan).
     *
     * @param  array<string, mixed>  $pkm
     * @param  array<string, mixed>  $hki
     * @return array{skor_pelaksanaan: float, skor_mahasiswa: float, skor_luaran: float, formula_pelaksanaan: string, formula_mahasiswa: string, formula_luaran: string}
     */
    protected function calculatePkmScore(array $pkm, array $hki, int $totalDth): array
    {
        $total = (int) ($pkm['total_kegiatan'] ?? 0);
        $mhs = (int) ($pkm['melibatkan_mahasiswa'] ?? 0);
        $hibahNasional = (int) ($pkm['hibah_pkm_nasional'] ?? 0);
        $hakCipta = (int) ($hki['hak_cipta_program_komputer'] ?? 0);
        $divisor = max(1, $totalDth);

        $rasioPerDosen = $total / $divisor;
        $skorPelaksanaan = min(4.0, round(2.0 + ($rasioPerDosen * 1.2) + min(0.6, $hibahNasional * 0.15), 2));

        $persenMhs = $total > 0 ? round(($mhs / $total) * 100.0, 2) : 0.0;
        $skorMahasiswa = $persenMhs >= 75.0
            ? 4.0
            : min(4.0, round(1.5 + ($persenMhs / 100.0) * 3.0, 2));

        $skorLuaran = min(4.0, round(2.0 + min(2.0, ($hakCipta + $hibahNasional) * 0.08), 2));

        return [
            'skor_pelaksanaan' => $skorPelaksanaan,
            'skor_mahasiswa' => $skorMahasiswa,
            'skor_luaran' => $skorLuaran,
            'formula_pelaksanaan' => "Total PkM={$total}, Hibah Nasional={$hibahNasional}",
            'formula_mahasiswa' => "PkM libatkan mhs={$mhs}/{$total} ({$persenMhs}%)",
            'formula_luaran' => "HKI produk terapan={$hakCipta}, Hibah PkM Nasional={$hibahNasional}",
        ];
    }

    /**
     * Menghitung skor Butir 6.2 (Kemitraan DUDIKA aktif).
     *
     * @return array{skor: float, formula: string}
     */
    protected function calculateDiferensiasiScore(int $kerjasamaAktif): array
    {
        $skor = $kerjasamaAktif >= 10
            ? 4.0
            : min(4.0, round(1.5 + ($kerjasamaAktif * 0.25), 2));

        return [
            'skor' => $skor,
            'formula' => "Kerjasama DUDIKA aktif={$kerjasamaAktif} mitra",
        ];
    }

    /**
     * Menghitung skor Suplemen 1-5 sebagai lima butir terpisah.
     *
     * Klasifikasi mata kuliah API belum memiliki field kategori resmi,
     * sehingga hasilnya ditandai sebagai fallback non-otoritatif. Kode butir
     * tetap diambil dari metadata Indikator saat menyusun rincian.
     *
     * @param  array<string, int>  $mkSummary
     * @param  array<string, mixed>  $hki
     * @return array{skor: float, formula: string, per_suplemen: array<string, array<string, mixed>>}
     */
    protected function calculateSuplemenScore(array $mkSummary, array $hki): array
    {
        $inti = (int) ($mkSummary['mk_inti_komputasi'] ?? 0);
        $domain = (int) ($mkSummary['mk_domain_trk'] ?? 0);
        $matematika = (int) ($mkSummary['mk_matematika'] ?? 0);
        $capstone = (int) ($mkSummary['mk_capstone'] ?? 0);
        $hkiCount = (int) ($hki['hak_cipta_program_komputer'] ?? 0) + (int) ($hki['paten_terdaftar'] ?? 0);

        $klasifikasiFallback = [
            'klasifikasi' => 'regex_fallback',
            'klasifikasi_otoritatif' => false,
        ];

        $perSuplemen = [
            'Suplemen 1' => $klasifikasiFallback + [
                'nilai_mentah' => min(4.0, round(($inti / 5.0) * 4.0, 2)),
                'sumber_data' => 'API Akademik (/api/mata-kuliah)',
                'formula' => "MK inti komputasi={$inti} dari target 5",
            ],
            'Suplemen 2' => $klasifikasiFallback + [
                'nilai_mentah' => min(4.0, round(($domain / 3.0) * 4.0, 2)),
                'sumber_data' => 'API Akademik (/api/mata-kuliah)',
                'formula' => "MK domain TRK={$domain} dari target 3",
            ],
            'Suplemen 3' => $klasifikasiFallback + [
                'nilai_mentah' => min(4.0, round(($matematika / 2.0) * 4.0, 2)),
                'sumber_data' => 'API Akademik (/api/mata-kuliah)',
                'formula' => "MK matematika={$matematika} dari target 2",
            ],
            'Suplemen 4' => $klasifikasiFallback + [
                'nilai_mentah' => min(4.0, round(($capstone / 1.0) * 4.0, 2)),
                'sumber_data' => 'API Akademik (/api/mata-kuliah)',
                'formula' => "MK capstone/proyek={$capstone} dari target 1",
            ],
            'Suplemen 5' => [
                'nilai_mentah' => min(4.0, round(($hkiCount / 1.0) * 4.0, 2)),
                'sumber_data' => 'API Tridharma (/api/luaran)',
                'formula' => "Luaran HKI/produk={$hkiCount} dari target 1",
                'butuh_verifikasi_manual' => true,
                'catatan' => 'Adopsi/pemanfaatan mitra tidak punya field eksplisit; wajib bukti manual.',
            ],
        ];

        $totalSkor = array_sum(array_column($perSuplemen, 'nilai_mentah'));

        return [
            'skor' => round($totalSkor / count($perSuplemen), 2),
            'formula' => 'Suplemen 1='.$perSuplemen['Suplemen 1']['nilai_mentah']
                .', 2='.$perSuplemen['Suplemen 2']['nilai_mentah']
                .', 3='.$perSuplemen['Suplemen 3']['nilai_mentah']
                .', 4='.$perSuplemen['Suplemen 4']['nilai_mentah']
                .', 5='.$perSuplemen['Suplemen 5']['nilai_mentah'],
            'per_suplemen' => $perSuplemen,
        ];
    }

    /**
     * Menghitung RMD (Rasio Mahasiswa terhadap Dosen Tetap Homebase) dan skornya (0 - 4).
     *
     * @return array{nilai: float|int, skor: float}
     */
    protected function calculateRmd(int $jumlahMahasiswa, int $totalDth): array
    {
        if ($totalDth <= 0) {
            return [
                'nilai' => 0,
                'skor' => 0.0,
            ];
        }

        $rmd = round($jumlahMahasiswa / $totalDth, 2);

        if ($rmd >= 15 && $rmd <= 25) {
            $skor = 4.0;
        } elseif ($rmd < 15 && $rmd > 0) {
            $skor = round((4.0 * $rmd) / 15.0, 2);
        } elseif ($rmd > 25 && $rmd <= 35) {
            $skor = round((35.0 - $rmd) / 2.5, 2);
        } else {
            $skor = 0.0;
        }

        $skor = max(0.0, min(4.0, $skor));

        return [
            'nilai' => $rmd,
            'skor' => $skor,
        ];
    }

    /**
     * Menghitung PDS3 (Persentase Dosen S3/Doktor) dan skornya (0 - 4).
     *
     * @param  array<int, array<string, mixed>>  $homebaseDosen
     * @return array{persentase: float|int, skor: float}
     */
    protected function calculatePds3(array $homebaseDosen, int $totalDth): array
    {
        if ($totalDth <= 0) {
            return [
                'persentase' => 0,
                'skor' => 0.0,
            ];
        }

        $totalS3 = count(array_filter($homebaseDosen, fn ($d) => $this->isDoktor($d)));
        $persentase = round(($totalS3 / $totalDth) * 100.0, 2);

        if ($persentase >= 50.0) {
            $skor = 4.0;
        } else {
            $skor = round(2.0 + (4.0 * ($persentase / 100.0)), 2);
        }

        $skor = max(0.0, min(4.0, $skor));

        return [
            'persentase' => $persentase,
            'skor' => $skor,
        ];
    }

    /**
     * Menghitung PJLK (Persentase Dosen Lektor Kepala & Guru Besar) dan skornya (0 - 4).
     *
     * @param  array<int, array<string, mixed>>  $homebaseDosen
     * @return array{persentase: float|int, skor: float}
     */
    protected function calculatePjlk(array $homebaseDosen, int $totalDth): array
    {
        if ($totalDth <= 0) {
            return [
                'persentase' => 0,
                'skor' => 0.0,
            ];
        }

        $totalLkGb = count(array_filter($homebaseDosen, fn ($d) => $this->isLektorKepalaOrGuruBesar($d)));
        $persentase = round(($totalLkGb / $totalDth) * 100.0, 2);

        if ($persentase >= 70.0) {
            $skor = 4.0;
        } else {
            $skor = round(2.0 + (2.0 * ($persentase / 70.0)), 2);
        }

        $skor = max(0.0, min(4.0, $skor));

        return [
            'persentase' => $persentase,
            'skor' => $skor,
        ];
    }

    /**
     * Menentukan estimasi jumlah mahasiswa aktif untuk project akreditasi.
     */
    private function resolveJumlahMahasiswa(ProjectAkreditasi $project, int $mahasiswaInput): int
    {
        if ($mahasiswaInput > 0) {
            return $mahasiswaInput;
        }

        $sarprasKapasitas = (int) $project->dataSarprasProdi()->sum('kapasitas');
        if ($sarprasKapasitas > 0) {
            return $sarprasKapasitas;
        }

        $apiMahasiswaCount = app(ProdiApiService::class)->getMahasiswaAktifCount();

        return $apiMahasiswaCount > 0 ? $apiMahasiswaCount : 100;
    }

    /**
     * Mendeteksi kualifikasi akademik Doktor / S3 dari gelar atau nama lengkap dosen.
     *
     * @param  array<string, mixed>  $dosen
     */
    private function isDoktor(array $dosen): bool
    {
        $gelar = strtoupper((string) ($dosen['gelar'] ?? ''));
        $nama = strtoupper((string) ($dosen['nama_lengkap'] ?? $dosen['nama'] ?? ''));

        return str_contains($gelar, 'S3')
            || str_contains($gelar, 'DOKTOR')
            || str_contains($gelar, 'PH.D')
            || str_contains($gelar, 'DR.')
            || str_contains($nama, 'DR.')
            || str_contains($nama, 'PH.D');
    }

    /**
     * Mendeteksi jabatan fungsional Lektor Kepala atau Guru Besar / Profesor.
     *
     * @param  array<string, mixed>  $dosen
     */
    private function isLektorKepalaOrGuruBesar(array $dosen): bool
    {
        $jafung = strtoupper((string) ($dosen['jabatan_fungsional'] ?? ''));

        return str_contains($jafung, 'LEKTOR KEPALA')
            || str_contains($jafung, 'GURU BESAR')
            || str_contains($jafung, 'PROFESOR');
    }
}
