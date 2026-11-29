<?php

namespace App\Services\Narration;

use App\Models\NarasiSubkriteria;
use App\Models\ProjectAkreditasi;
use App\Models\Subkriteria;
use App\Models\TemplateNarasiSubkriteria;
use App\Services\External\DosenApiService;
use App\Services\External\ProdiApiService;
use App\Services\External\TridharmaApiService;

class NarrationTemplateService
{
    /**
     * Menyuntikkan layanan data dosen, prodi, dan tridharma untuk generator narasi.
     */
    public function __construct(
        protected DosenApiService $dosenApiService,
        protected ProdiApiService $prodiApiService,
        protected ?TridharmaApiService $tridharmaApiService = null,
    ) {
        $this->tridharmaApiService = $tridharmaApiService ?? app(TridharmaApiService::class);
    }

    /**
     * Menghasilkan draft narasi beserta data agregasi, variabel pakem, dan status kelengkapannya.
     *
     * @return array<string, mixed>
     */
    public function generate(ProjectAkreditasi $project, Subkriteria $subkriteria): array
    {
        $aggregate = $this->getAggregation($project);
        $aggregate['nama_subkriteria'] = $subkriteria->nama_subkriteria;
        $prodi = $this->prodiApiService->getProdiById($project->id_prodi);
        $namaProdi = $prodi['nama_prodi']
            ?? $prodi['nama']
            ?? $prodi['name']
            ?? 'Teknologi Rekayasa Komputer (TRK)';
        $aggregate['nama_program_studi'] = $namaProdi;

        $kategoriData = TemplateNarasiSubkriteria::categoryFor($subkriteria);
        $templateRecord = TemplateNarasiSubkriteria::resolveFor($subkriteria, $kategoriData);
        $source = $aggregate['data_sources'][$kategoriData] ?? [
            'source' => 'unknown',
            'status' => 'belum_tersedia',
            'available' => false,
            'is_simulation' => false,
        ];
        $fields = $templateRecord?->field_mapping ?? [];
        $variabelPakem = collect($fields)
            ->mapWithKeys(fn (string $field): array => [$field => $aggregate[$field] ?? null])
            ->all();
        $hasValues = collect($variabelPakem)->contains(fn (mixed $value): bool => $value !== null && $value !== '');
        $isComplete = $fields !== []
            && collect($variabelPakem)->every(fn (mixed $value): bool => $value !== null && $value !== '');
        $sourceCategories = $kategoriData === 'dosen' ? ['dosen', 'mahasiswa'] : [$kategoriData];
        $requiredSources = collect($sourceCategories)
            ->map(fn (string $category): array => $aggregate['data_sources'][$category] ?? $source)
            ->all();
        $anySourceAvailable = collect($requiredSources)->contains(fn (array $item): bool => $item['available']);
        $allSourcesAvailable = collect($requiredSources)->every(fn (array $item): bool => $item['available']);
        $dataSimulasi = collect($requiredSources)->contains(fn (array $item): bool => $item['is_simulation']);

        if ($dataSimulasi) {
            $statusKetersediaan = 'Data simulasi - belum terverifikasi';
        } elseif (! $anySourceAvailable) {
            $statusKetersediaan = 'Data tidak tersedia';
        } else {
            $statusKetersediaan = $isComplete && $allSourcesAvailable ? 'Tersedia Lengkap' : 'Data tersedia sebagian';
        }

        $template = $templateRecord
            ? (($anySourceAvailable && $hasValues) || ($dataSimulasi && $hasValues)
                ? $templateRecord->template_tersedia
                : $templateRecord->template_tidak_tersedia)
            : $this->getTemplate($subkriteria);
        $draft = $this->fillTemplate($template ?? '', $aggregate);
        if ($dataSimulasi && $hasValues) {
            $draft = '[DATA SIMULASI - BELUM TERVERIFIKASI] '.$draft;
        }

        $saved = NarasiSubkriteria::query()
            ->where('id_project', $project->id)
            ->where('id_subkriteria', $subkriteria->id)
            ->first();

        $draftNarasi = $saved?->narasi ?? $draft;

        return [
            'id_project' => $project->id,
            'project_id' => $project->id,
            'id_subkriteria' => $subkriteria->id,
            'subkriteria_id' => $subkriteria->id,
            'kode_subkriteria' => (string) ($subkriteria->kode_subkriteria ?? ''),
            'nama_subkriteria' => (string) ($subkriteria->nama_subkriteria ?? ''),
            'status_ketersediaan_data' => $statusKetersediaan,
            'variabel_pakem' => $variabelPakem,
            'data' => $variabelPakem,
            'narasi' => $draftNarasi,
            'draf_narasi' => $draft,
            'draft_narasi' => $draft,
            'data_agregasi' => $aggregate,
            'kategori_data' => $kategoriData,
            'template_id' => $templateRecord?->id,
            'sumber_data' => $templateRecord?->sumber_data ?? [],
            'sumber_data_detail' => $source,
            'status_sumber_data' => $aggregate['data_sources'],
            'is_simulasi' => $dataSimulasi,
            'data_lengkap' => $isComplete && $allSourcesAvailable,
            'template' => $template,
            'narasi_tersimpan' => $saved?->narasi,
            'catatan' => $aggregate['catatan'],
            'subkriteria' => [
                'id' => $subkriteria->id,
                'kode_subkriteria' => $subkriteria->kode_subkriteria,
                'nama_subkriteria' => $subkriteria->nama_subkriteria,
            ],
        ];
    }

    /**
     * Mengambil dan mengagregasi data dosen, doktor, mahasiswa, serta rasio SDM.
     *
     * @return array<string, mixed>
     */
    public function getAggregation(ProjectAkreditasi $project): array
    {
        $dosen = $this->dosenApiService->getAllDosen();
        $dosenProfile = $this->dosenApiService->getDtpsProfile();
        $prodi = $this->prodiApiService->getProdiById($project->id_prodi);
        $mahasiswaSummary = $this->prodiApiService->getMahasiswaAktifSummary();
        $tridharmaSummary = $this->tridharmaApiService->getSummary();
        $prodiCode = (string) ($prodi['kode_prodi'] ?? $prodi['singkatan'] ?? '');
        $prodiName = (string) ($prodi['nama_prodi'] ?? $prodi['nama'] ?? $prodi['name'] ?? '');

        $homebaseDosen = collect($dosen)->filter(function (array $item) use ($project, $prodiCode, $prodiName): bool {
            $itemProdiId = $item['id_prodi'] ?? $item['prodi_id'] ?? null;
            $itemProdiCode = (string) ($item['kode_prodi'] ?? '');
            $itemProdiName = (string) ($item['nama_prodi'] ?? '');

            if ($itemProdiId !== null) {
                return (int) $itemProdiId === (int) $project->id_prodi;
            }
            if ($prodiCode !== '' && $itemProdiCode !== '') {
                return strcasecmp($itemProdiCode, $prodiCode) === 0;
            }
            if ($prodiName !== '' && $itemProdiName !== '') {
                return strcasecmp($itemProdiName, $prodiName) === 0;
            }

            return true;
        })->values();

        $profileTotalDosen = $this->extractNumeric([
            $dosenProfile['total_dosen'] ?? null,
            $dosenProfile['data']['total_dosen'] ?? null,
        ]);
        $profileTotalDoktor = $this->extractNumeric([
            $dosenProfile['total_s3_doktor'] ?? null,
            $dosenProfile['data']['total_s3_doktor'] ?? null,
        ]);
        $jumlahDosenHomebase = $profileTotalDosen !== null
            ? (int) $profileTotalDosen
            : $homebaseDosen->count();
        $jumlahDoktorFromList = $homebaseDosen->filter(function (array $item): bool {
            $education = strtoupper((string) (
                $item['pendidikan_terakhir']
                ?? $item['pendidikan']
                ?? $item['kualifikasi']
                ?? ''
            ));
            $gelar = (string) ($item['gelar'] ?? '');
            $name = (string) ($item['nama'] ?? '');

            return str_contains($education, 'S3')
                || str_contains($education, 'DOKTOR')
                || str_contains($gelar, 'Dr.')
                || str_contains($gelar, 'D.')
                || str_contains($name, 'Dr.');
        })->count();
        $jumlahDoktor = $profileTotalDoktor !== null
            ? (int) $profileTotalDoktor
            : $jumlahDoktorFromList;

        $ratioPayload = $this->dosenApiService->getRasioDosenMahasiswa(
            (int) $project->tahun_target_submit,
            $prodiCode !== '' ? $prodiCode : $prodiName
        );

        $ratioMahasiswaSource = $mahasiswaSummary['_meta'];
        $jumlahMahasiswa = $this->extractNumeric([
            $ratioPayload['jumlah_mahasiswa'] ?? null,
            $ratioPayload['mahasiswa'] ?? null,
            $ratioPayload['total_mahasiswa'] ?? null,
            $ratioPayload['data']['jumlah_mahasiswa'] ?? null,
            $ratioPayload['data']['mahasiswa'] ?? null,
        ]);
        if ($jumlahMahasiswa === null) {
            $jumlahMahasiswa = $mahasiswaSummary['total_aktif'];
        } elseif ($ratioPayload !== []) {
            $ratioMahasiswaSource = [
                'source' => 'tridharma:/v1/dosen/rasio',
                'available' => true,
                'is_simulation' => false,
            ];
        }
        $jumlahDosenRatio = $this->extractNumeric([
            $ratioPayload['jumlah_dosen'] ?? null,
            $ratioPayload['dosen'] ?? null,
            $ratioPayload['total_dosen'] ?? null,
            $ratioPayload['data']['jumlah_dosen'] ?? null,
            $ratioPayload['data']['dosen'] ?? null,
        ]);
        $rasioMahasiswaPerDosen = $this->extractNumeric([
            $ratioPayload['rasio_mahasiswa_per_dosen'] ?? null,
            $ratioPayload['rasio'] ?? null,
            $ratioPayload['data']['rasio_mahasiswa_per_dosen'] ?? null,
            $ratioPayload['data']['rasio'] ?? null,
        ]);

        if ($rasioMahasiswaPerDosen === null
            && $jumlahMahasiswa !== null
            && $jumlahDosenHomebase > 0) {
            $rasioMahasiswaPerDosen = round($jumlahMahasiswa / $jumlahDosenHomebase, 2);
        }

        $minimumDosenRatio = $jumlahMahasiswa !== null
            ? (int) ceil($jumlahMahasiswa / 20)
            : null;
        $persentaseDoktor = $jumlahDosenHomebase > 0
            ? round(($jumlahDoktor / $jumlahDosenHomebase) * 100, 2)
            : null;

        $dosenSource = $this->normalizeSource($dosenProfile['_meta'] ?? []);
        $mahasiswaSource = $this->normalizeSource($ratioMahasiswaSource);
        $tridharmaMeta = $tridharmaSummary['_meta'] ?? [];
        $tridharmaSources = $tridharmaMeta['sources'] ?? [];
        $tridharmaSource = fn (string $category): array => $this->normalizeSource(
            $tridharmaSources[$category] ?? $tridharmaMeta
        );
        $unavailableSource = static fn (string $source): array => [
            'source' => $source,
            'status' => 'belum_tersedia',
            'available' => false,
            'is_simulation' => false,
        ];

        $dosenLengkap = $dosenSource['available'] && $jumlahDosenHomebase > 0;
        $doktorLengkap = $dosenSource['available'] && $jumlahDosenHomebase > 0;
        $mahasiswaLengkap = $mahasiswaSource['available'] && $jumlahMahasiswa !== null;
        $dataLengkap = $dosenLengkap && $doktorLengkap && $mahasiswaLengkap;

        $catatan = [];
        if (! $dosenLengkap) {
            $catatan[] = 'Jumlah dosen homebase belum tersedia dan perlu dilengkapi.';
        }
        if (! $doktorLengkap) {
            $catatan[] = 'Jumlah dosen berkualifikasi doktor belum dapat diverifikasi.';
        }
        if (! $mahasiswaLengkap) {
            $catatan[] = 'Jumlah mahasiswa atau rasio dosen-mahasiswa belum tersedia.';
        }
        if ($minimumDosenRatio !== null && $jumlahDosenHomebase > 0
            && $jumlahDosenHomebase < $minimumDosenRatio) {
            $catatan[] = 'Jumlah dosen belum memenuhi ketentuan minimum untuk rasio 1:20.';
        }
        if ($persentaseDoktor !== null && $persentaseDoktor < 30) {
            $catatan[] = 'Persentase dosen doktor masih di bawah acuan 30%.';
        }

        return [
            'jumlah_dosen_homebase' => $jumlahDosenHomebase,
            'jumlah_doktor' => $jumlahDoktor,
            'jumlah_mahasiswa' => $jumlahMahasiswa,
            'rasio_mahasiswa_per_dosen' => $rasioMahasiswaPerDosen,
            'jumlah_dosen_rasio' => $jumlahDosenRatio,
            'persentase_doktor' => $persentaseDoktor,
            'minimum_dosen_1_per_20' => $minimumDosenRatio,
            'data_lengkap' => $dataLengkap,
            'catatan' => $catatan,
            'dosen_tersertifikasi' => $dosenProfile['dosen_tersertifikasi'] ?? null,
            'data_sumber' => $tridharmaMeta,
            'data_sources' => [
                'dosen' => $dosenSource,
                'mahasiswa' => $mahasiswaSource,
                'tracer' => $unavailableSource('akademik:/api/tracer-study'),
                'penelitian' => $tridharmaSource('penelitian'),
                'pkm' => $tridharmaSource('pkm'),
                'hibah' => $tridharmaSource('hibah'),
                'publikasi' => $tridharmaSource('publikasi'),
                'hki' => $tridharmaSource('hki'),
                'prestasi' => $unavailableSource('akademik:/api/prestasi'),
                'kerjasama' => $tridharmaSource('kerjasama'),
                'umum' => $unavailableSource('belum ditentukan'),
            ],
            'penelitian_total_kegiatan' => data_get($tridharmaSummary, 'penelitian.total_kegiatan'),
            'penelitian_melibatkan_mahasiswa' => data_get($tridharmaSummary, 'penelitian.melibatkan_mahasiswa'),
            'penelitian_hibah_nasional' => data_get($tridharmaSummary, 'penelitian.hibah_nasional_bima'),
            'penelitian_hibah_internal' => data_get($tridharmaSummary, 'penelitian.hibah_internal_polines'),
            'penelitian_hibah_internasional' => data_get($tridharmaSummary, 'penelitian.hibah_internasional'),
            'pkm_total_kegiatan' => data_get($tridharmaSummary, 'pkm.total_kegiatan'),
            'pkm_melibatkan_mahasiswa' => data_get($tridharmaSummary, 'pkm.melibatkan_mahasiswa'),
            'pkm_hibah_nasional' => data_get($tridharmaSummary, 'pkm.hibah_pkm_nasional'),
            'pkm_hibah_internal' => data_get($tridharmaSummary, 'pkm.hibah_internal'),
            'pkm_hibah_internasional' => data_get($tridharmaSummary, 'pkm.hibah_internasional'),
            'publikasi_internasional' => data_get($tridharmaSummary, 'publikasi.jurnal_internasional_scopus'),
            'publikasi_nasional' => data_get($tridharmaSummary, 'publikasi.jurnal_nasional_sinta'),
            'publikasi_prosiding' => data_get($tridharmaSummary, 'publikasi.prosiding_seminar_ieee'),
            'hki_paten' => data_get($tridharmaSummary, 'hki.paten_terdaftar'),
            'hki_hak_cipta' => data_get($tridharmaSummary, 'hki.hak_cipta_program_komputer'),
            'kerjasama_aktif' => $tridharmaSummary['kerjasama_dudika_aktif'] ?? null,
            'prestasi_total' => null,
            'lulusan_total' => null,
            'lulusan_waktu_tunggu' => null,
            'lulusan_kesesuaian' => null,
        ];
    }

    /**
     * Menentukan template narasi yang sesuai dengan kode atau nama subkriteria.
     */
    public function getTemplate(Subkriteria $subkriteria): string
    {
        $templateRecord = TemplateNarasiSubkriteria::resolveFor(
            $subkriteria,
            TemplateNarasiSubkriteria::categoryFor($subkriteria)
        );
        if ($templateRecord) {
            return $templateRecord->template_tersedia;
        }

        return 'Template untuk subkriteria {nama_subkriteria} belum dikonfigurasi. Lengkapi template dan verifikasi sumber datanya sebelum menggunakan angka.';
    }

    /**
     * Mengganti placeholder template dengan nilai agregasi aktual atau penanda belum tersedia.
     *
     * @param  array<string, mixed>  $aggregate
     */
    public function fillTemplate(string $template, array $aggregate): string
    {
        return preg_replace_callback('/\{([a-zA-Z0-9_]+)\}/', function (array $matches) use ($aggregate): string {
            return $this->formatValue($aggregate[$matches[1]] ?? null);
        }, $template) ?? $template;
    }

    /**
     * Mengambil nilai numerik pertama dari kumpulan kemungkinan nama field payload.
     *
     * @param  array<mixed>  $values
     */
    private function extractNumeric(array $values): ?float
    {
        foreach ($values as $value) {
            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }

    /**
     * Normalizes source metadata so simulated and unavailable values are never presented as official API data.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{source: string, status: string, available: bool, is_simulation: bool}
     */
    private function normalizeSource(array $metadata): array
    {
        $isSimulation = (bool) ($metadata['is_simulation'] ?? false);
        $available = (bool) ($metadata['available'] ?? false);

        return [
            'source' => (string) ($metadata['source'] ?? 'unknown'),
            'status' => $isSimulation ? 'simulasi' : ($available ? 'api' : 'belum_tersedia'),
            'available' => $available,
            'is_simulation' => $isSimulation,
        ];
    }

    /**
     * Mengubah nilai agregasi menjadi teks yang aman untuk ditampilkan pada draft narasi.
     */
    private function formatValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '[belum tersedia]';
        }

        return is_float($value) ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') : (string) $value;
    }
}
