<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\VersiInstrumen;
use App\Services\Akreditasi\AutoEvidenceAttachService;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Placeholder count/detail pada 13 butir eksplisit harus terisi dari API nyata.
 */
class ExplicitRulePlaceholderFillingTest extends TestCase
{
    use RefreshDatabase;

    private const ID_PRODI = 101;

    private ProjectAkreditasi $project;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->seed(SarjanaLamInfokomSeeder::class);

        $versi = VersiInstrumen::query()->where('nomor_versi', '2.1')->firstOrFail();
        $jenjang = Jenjang::query()->where('nama_jenjang', 'Sarjana')->firstOrFail();
        $jenis = JenisInstrumen::query()
            ->where('nama_jenis', 'Instrumen APS untuk Status Terakreditasi Unggul')
            ->firstOrFail();

        $this->project = ProjectAkreditasi::create([
            'id_prodi' => self::ID_PRODI,
            'id_versi_instrumen' => $versi->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenis->id,
            'nama_project' => 'Akreditasi Sarjana 2026',
            'tahun_target_submit' => 2026,
            'status_project' => 'Draft',
        ]);
    }

    /**
     * Seluruh placeholder pada 13 butir eksplisit terisi dari payload API nyata.
     */
    public function test_semua_placeholder_count_dan_detail_terisi_dari_api(): void
    {
        $this->fakeExternalApis();
        app(AutoEvidenceAttachService::class)->attachForProject($this->project, null, true);

        $ekspektasi = [
            '2.2.A' => ['3', '120', '40'],
            '3.2.A' => ['901', 'Riset Tambahan', '2026'],
            '3.2.B' => ['901', '1'],
            '3.2.C' => ['701', '901', '3'],
            '4.2.A' => ['902', 'PkM Mitra', '2025'],
            '4.2.B' => ['902', '2'],
            '4.2.C' => ['701', '901', '3'],
            '6.2' => ['501', 'Kerjasama DUDIKA', 'PT Mitra'],
            'Suplemen 1' => ['11', 'IF101', 'Algoritma dan Pemrograman'],
            'Suplemen 2' => ['12', 'IF201', 'Jaringan Komputer'],
            'Suplemen 3' => ['13', 'IF301', 'Matematika Diskrit'],
            'Suplemen 4' => ['14', 'IF401', 'Proyek Capstone'],
            'Suplemen 5' => ['701', '901', '3'],
        ];

        foreach ($ekspektasi as $kode => $nilai) {
            $narasi = $this->narasiUntuk($kode);
            $kalimat = (string) $narasi->kalimat_otomatis;

            $this->assertSame('otomatis', $narasi->status_kalimat, $kode);
            $this->assertStringNotContainsString('[belum tersedia]', $kalimat, $kode);
            $this->assertStringNotContainsString('{', $kalimat, $kode);
            foreach ($nilai as $item) {
                $this->assertStringContainsString((string) $item, $kalimat, $kode);
            }
        }

        $snapshot = $this->narasiUntuk('2.2.A')->data_snapshot;
        $this->assertSame(3, $snapshot['data']['jumlah_dosen_homebase']);
        $this->assertSame(120, $snapshot['data']['jumlah_mahasiswa']);
        $this->assertSame(40, $snapshot['data']['rasio_mahasiswa_per_dosen']);
        $this->assertSame('40', $snapshot['data']['rasio_format']);
        $this->assertSame(33.33, $snapshot['data']['persentase_doktor']);
        $this->assertSame(3, $snapshot['data']['dosen_tersertifikasi']);
        $this->assertSame(1, $snapshot['data']['penelitian_total_kegiatan']);
        $this->assertSame(1, $snapshot['data']['pkm_total_kegiatan']);
        $this->assertSame(1, $snapshot['data']['publikasi_internasional']);
        $this->assertSame(0, $snapshot['data']['publikasi_nasional']);
        $this->assertSame(0, $snapshot['data']['publikasi_prosiding']);
        $this->assertSame(1, $snapshot['data']['kerjasama_aktif']);
        $this->assertSame(90, $snapshot['data']['lulusan_total']);
        $this->assertSame(6, $snapshot['data']['lulusan_waktu_tunggu']);
        $this->assertSame(85, $snapshot['data']['lulusan_kesesuaian']);
    }

    /**
     * Sumber kosong/simulasi tidak boleh mengarang angka; status tetap tidak_tersedia.
     */
    public function test_sumber_kosong_tidak_mengarang_angka(): void
    {
        $this->fakeEmptyApis();
        app(AutoEvidenceAttachService::class)->attachForProject($this->project, null, true);

        foreach (['2.2.A', '3.2.A', '6.2', 'Suplemen 1', 'Suplemen 5'] as $kode) {
            $narasi = $this->narasiUntuk($kode);
            $kalimat = (string) $narasi->kalimat_otomatis;

            $this->assertSame('tidak_tersedia', $narasi->status_kalimat, $kode);
            $this->assertStringContainsString('belum tersedia dari API', $kalimat, $kode);
            $this->assertStringNotContainsString('{', $kalimat, $kode);
            foreach (['120', '901', '501', 'IF101', '70'] as $angka) {
                $this->assertStringNotContainsString($angka, $kalimat, $kode);
            }
        }
    }

    /**
     * Kalimat otomatis yang sudah dibekukan tidak ditimpa oleh attach/regenerate.
     */
    public function test_kalimat_otomatis_beku_tidak_ditimpa(): void
    {
        $this->fakeExternalApis();
        $indikator = Indikator::query()->where('kode_butir', '2.2.A')->firstOrFail();
        NarasiIndikator::create([
            'id_project' => $this->project->id,
            'id_indikator' => $indikator->id,
            'kalimat_otomatis' => 'KALIMAT OTOMATIS YANG SUDAH DIBEKUKAN.',
            'narasi_pic' => null,
            'data_snapshot' => ['data' => [], 'sources' => [], 'available' => false, 'is_simulation' => false],
            'source_fingerprint' => 'sha256:'.hash('sha256', 'beku'),
            'generated_at' => now()->subDay(),
            'status_kalimat' => 'otomatis',
        ]);

        app(AutoEvidenceAttachService::class)->attachForProject($this->project, null, true);

        $this->assertSame(
            'KALIMAT OTOMATIS YANG SUDAH DIBEKUKAN.',
            $this->narasiUntuk('2.2.A')->kalimat_otomatis,
        );
    }

    private function narasiUntuk(string $kode): NarasiIndikator
    {
        return NarasiIndikator::query()
            ->where('id_project', $this->project->id)
            ->whereHas('indikator', fn ($query) => $query->where('kode_butir', $kode))
            ->firstOrFail();
    }

    private function fakeEmptyApis(): void
    {
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(fn () => Http::response([]));
    }

    private function fakeExternalApis(): void
    {
        Http::preventStrayRequests();
        Http::fake(function (ClientRequest $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            return match (true) {
                str_contains($path, '/dosen/rasio') => Http::response([
                    'data' => [
                        'total_mahasiswa_k1' => 120,
                        'total_dtps' => 3,
                        'total_dosen_aktif' => 3,
                        'rasio_dosen_mahasiswa' => 40,
                        'status_rasio' => 'memenuhi',
                        'sebaran_jabatan' => ['guru_besar' => 1],
                    ],
                ]),
                str_ends_with($path, '/dosen') => Http::response([
                    'data' => [
                        ['id' => 1, 'id_prodi' => self::ID_PRODI, 'nidn' => '001', 'nama' => 'Dr. Satu', 'pendidikan_terakhir' => 'S3', 'jabatan_fungsional' => 'Lektor', 'status_dosen' => 'DTPS', 'sertifikasi_dosen' => true],
                        ['id' => 2, 'id_prodi' => self::ID_PRODI, 'nidn' => '002', 'nama' => 'Dua', 'pendidikan_terakhir' => 'S2', 'jabatan_fungsional' => 'Lektor', 'status_dosen' => 'DTPS', 'sertifikasi_dosen' => true],
                        ['id' => 3, 'id_prodi' => self::ID_PRODI, 'nidn' => '003', 'nama' => 'Tiga', 'pendidikan_terakhir' => 'S2', 'jabatan_fungsional' => 'Lektor', 'status_dosen' => 'DTPS', 'sertifikasi_dosen' => true],
                    ],
                ]),
                str_ends_with($path, '/prodi/'.self::ID_PRODI) => Http::response([
                    'id' => self::ID_PRODI,
                    'kode_prodi' => 'TRK',
                    'nama_prodi' => 'Teknologi Rekayasa Komputer',
                    'source' => 'api',
                ]),
                str_ends_with($path, '/prodi') => Http::response([
                    'data' => [
                        ['id' => self::ID_PRODI, 'kode_prodi' => 'TRK', 'nama_prodi' => 'Teknologi Rekayasa Komputer'],
                    ],
                ]),
                str_ends_with($path, '/mahasiswa') => Http::response(['total' => 120]),
                str_ends_with($path, '/mata-kuliah') => Http::response([
                    'data' => [
                        ['id' => 11, 'kode_mata_kuliah' => 'IF101', 'nama_mata_kuliah' => 'Algoritma dan Pemrograman', 'sks_teori' => 3, 'sks_praktik' => 1],
                        ['id' => 12, 'kode_mata_kuliah' => 'IF201', 'nama_mata_kuliah' => 'Jaringan Komputer', 'sks_teori' => 2, 'sks_praktik' => 1],
                        ['id' => 13, 'kode_mata_kuliah' => 'IF301', 'nama_mata_kuliah' => 'Matematika Diskrit', 'sks_teori' => 3, 'sks_praktik' => 0],
                        ['id' => 14, 'kode_mata_kuliah' => 'IF401', 'nama_mata_kuliah' => 'Proyek Capstone', 'sks_teori' => 2, 'sks_praktik' => 2],
                    ],
                ]),
                str_ends_with($path, '/kegiatan') => Http::response([
                    'data' => [
                        [
                            'id' => 901,
                            'id_jenis_kegiatan' => 1,
                            'judul_kegiatan' => 'Riset Tambahan',
                            'tahun_usulan' => 2026,
                            'tahun_kegiatan' => 2026,
                            'tahun_pelaksanaan' => 2026,
                            'jenis_skim' => 'Bima',
                            'status_kegiatan' => 'Aktif',
                            'anggota' => [['id_dosen' => 1, 'id_mahasiswa' => 11, 'jenis_anggota' => 'Mahasiswa', 'peran' => 'Anggota']],
                            'pendanaan' => [],
                            'luaran' => [],
                            'evidence' => [],
                        ],
                        [
                            'id' => 902,
                            'id_jenis_kegiatan' => 2,
                            'judul_kegiatan' => 'PkM Mitra',
                            'tahun_usulan' => 2025,
                            'tahun_kegiatan' => 2025,
                            'tahun_pelaksanaan' => 2025,
                            'jenis_skim' => 'PkM Nasional',
                            'status_kegiatan' => 'Aktif',
                            'anggota' => [['id_dosen' => 2, 'id_mahasiswa' => 22, 'jenis_anggota' => 'Mahasiswa', 'peran' => 'Anggota']],
                            'pendanaan' => [],
                            'luaran' => [],
                            'evidence' => [],
                        ],
                    ],
                ]),
                str_ends_with($path, '/luaran') => Http::response([
                    'data' => [
                        [
                            'id' => 701,
                            'id_kegiatan' => 901,
                            'id_jenis_luaran' => 3,
                            'jenis_luaran' => ['nama_jenis_luaran' => 'Jurnal Internasional Scopus', 'indeks' => 'Scopus'],
                            'indeksasi' => 'Scopus',
                            'nomor_sertifikat_hki' => null,
                            'tautan_jurnal' => 'https://example.test/jurnal',
                            'nama_produk' => null,
                            'jenis_produk' => null,
                            'status_pengembangan' => null,
                            'tingkat_kesiapanterapan' => null,
                            'deskripsi_produk' => null,
                        ],
                    ],
                ]),
                str_ends_with($path, '/kerja-sama') => Http::response([
                    'data' => [
                        [
                            'id' => 501,
                            'judul_kerja_sama' => 'Kerjasama DUDIKA',
                            'mitra' => ['nama_mitra' => 'PT Mitra'],
                            'jenis_kerja_sama' => ['nama_jenis_kerjasama' => 'Penelitian'],
                            'tingkat' => 'Nasional',
                            'status' => 'Aktif',
                            'tanggal_mulai' => '2026-01-01',
                            'tanggal_selesai' => '2026-12-31',
                            'bentuk_kegiatan' => 'Magang',
                            'bukti_dokumen' => 'https://example.test/mou',
                        ],
                    ],
                ]),
                str_contains($path, '/lulusan/ringkasan') => Http::response([
                    'data' => [
                        'total_lulusan' => 90,
                        'rata_rata_masa_tunggu_bulan' => 6,
                        'persentase_sesuai_bidang' => 85,
                    ],
                ]),
                default => Http::response([]),
            };
        });
    }
}
