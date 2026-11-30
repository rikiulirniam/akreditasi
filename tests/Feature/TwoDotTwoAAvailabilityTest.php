<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use App\Models\VersiInstrumen;
use App\Services\Akreditasi\AutoEvidenceAttachService;
use App\Services\JwtService;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * 2.2.A harus memakai data API nyata walaupun sumber lain belum tersedia.
 */
class TwoDotTwoAAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private const ID_PRODI = 101;

    private ProjectAkreditasi $project;

    private Indikator $indikator;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->seed(SarjanaLamInfokomSeeder::class);

        $this->token = app(JwtService::class)->generateToken([
            'sub' => '20',
            'nama' => 'Kaprodi Sarjana',
            'email' => 'kaprodi@example.test',
            'role' => 'KAPRODI',
            'permissions' => ['*'],
        ]);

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

        $this->indikator = Indikator::query()->where('kode_butir', '2.2.A')->firstOrFail();
    }

    public function test_snapshot_2_2_a_tersedia_dari_tiga_endpoint_yang_relevan(): void
    {
        $this->fakeApisYangRelevan();
        app(AutoEvidenceAttachService::class)->attachForProject($this->project, null, true);

        $narasi = $this->narasi();
        $snapshot = (array) $narasi->data_snapshot;

        $this->assertTrue((bool) data_get($snapshot, 'available'));
        $this->assertFalse((bool) data_get($snapshot, 'is_simulation'));
        $this->assertContains('dosen', (array) data_get($snapshot, 'required_sources'));
        $this->assertContains('mahasiswa', (array) data_get($snapshot, 'required_sources'));
        $this->assertNotContains('penelitian', (array) data_get($snapshot, 'required_sources'));
        $this->assertNotContains('pkm', (array) data_get($snapshot, 'required_sources'));

        $this->assertSame(3, data_get($snapshot, 'data.jumlah_dosen_homebase'));
        $this->assertSame(120, data_get($snapshot, 'data.jumlah_mahasiswa'));
        $this->assertSame(40, data_get($snapshot, 'data.rasio_mahasiswa_per_dosen'));
        $this->assertSame('40', data_get($snapshot, 'data.rasio_format'));

        $this->assertSame('otomatis', $narasi->status_kalimat);
        $kalimat = (string) $narasi->kalimat_otomatis;
        $this->assertStringContainsString('3', $kalimat);
        $this->assertStringContainsString('120', $kalimat);
        $this->assertStringContainsString('40', $kalimat);
        $this->assertStringNotContainsString('[belum tersedia]', $kalimat);
        $this->assertStringNotContainsString('{', $kalimat);
    }

    public function test_segarkan_bukti_regenerate_kalimat_2_2_a_yang_masih_tidak_tersedia(): void
    {
        $this->fakeApisYangRelevan();

        $narasi = NarasiIndikator::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'kalimat_otomatis' => 'Data butir 2.2.A belum tersedia dari API; gunakan bukti manual dan isi narasi PIC.',
            'narasi_pic' => 'Narasi PIC yang sudah dibuat dosen.',
            'data_snapshot' => ['data' => [], 'sources' => [], 'available' => false, 'is_simulation' => false],
            'source_fingerprint' => 'sha256:lama',
            'generated_at' => now()->subDay(),
            'status_kalimat' => 'tidak_tersedia',
        ]);

        $response = $this->withToken($this->token)
            ->postJson('/api/v1/projects/'.$this->project->id.'/auto-evidence/refresh', [
                'kode_butir' => '2.2.A',
            ])
            ->assertOk()
            ->assertJsonPath('data.narasi_tidak_diubah', false);

        $this->assertNotSame([], $response->json('data.refreshed'));
        $this->assertSame(1, ProjectIndicatorEvidence::query()
            ->where('id_project', $this->project->id)
            ->where('id_indikator', $this->indikator->id)
            ->auto()
            ->count());

        $narasi->refresh();
        $this->assertSame('otomatis', $narasi->status_kalimat);
        $this->assertStringContainsString('3', (string) $narasi->kalimat_otomatis);
        $this->assertStringContainsString('120', (string) $narasi->kalimat_otomatis);
        $this->assertStringContainsString('40', (string) $narasi->kalimat_otomatis);
        $this->assertSame('Narasi PIC yang sudah dibuat dosen.', $narasi->narasi_pic);
        $this->assertTrue($narasi->generated_at->greaterThan(now()->subMinutes(5)));

        $templateResponse = $this->withToken($this->token)
            ->getJson('/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikator->id.'/narasi-template')
            ->assertOk()
            ->assertJsonPath('data.status_kalimat', 'otomatis');

        $this->assertStringContainsString('3', (string) $templateResponse->json('data.kalimat_otomatis'));
        $this->assertStringContainsString('120', (string) $templateResponse->json('data.kalimat_otomatis'));
        $this->assertStringContainsString('40', (string) $templateResponse->json('data.kalimat_otomatis'));
    }

    public function test_satu_deskriptor_kosong_tidak_menghilangkan_deskriptor_yang_tersedia(): void
    {
        $this->fakeApisYangRelevan(true);
        app(AutoEvidenceAttachService::class)->attachForProject($this->project, null, true);

        $narasi = $this->narasi();
        $kalimat = (string) $narasi->kalimat_otomatis;

        $this->assertSame('otomatis', $narasi->status_kalimat);
        $this->assertStringContainsString('rasionya 1:40', $kalimat);
        $this->assertStringNotContainsString('Jumlah Dosen', $kalimat);
        $this->assertStringNotContainsString('[belum tersedia]', $kalimat);
        $this->assertStringNotContainsString('{', $kalimat);
    }

    public function test_endpoint_mengirim_teks_status_dan_skor_aspek(): void
    {
        $this->fakeApisYangRelevan();
        app(AutoEvidenceAttachService::class)->attachForProject($this->project, null, true);

        $response = $this->withToken($this->token)
            ->getJson('/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikator->id.'/narasi-template')
            ->assertOk();

        $aspek = collect($response->json('data.aspek') ?? [])
            ->firstWhere('nomor', 1);

        $this->assertNotNull($aspek);
        $this->assertSame('Sarana dan prasarana pendidikan,', $aspek['teks']);
        $this->assertSame('wajib', $aspek['mode']);
        $this->assertSame('terpenuhi', $aspek['status']);
        $this->assertEquals(1.0, $aspek['skor']);
        $this->assertEquals(1.0, $aspek['bobot']);
        $this->assertTrue($aspek['terpenuhi']);
    }

    private function narasi(): NarasiIndikator
    {
        return NarasiIndikator::query()
            ->where('id_project', $this->project->id)
            ->where('id_indikator', $this->indikator->id)
            ->firstOrFail();
    }

    /**
     * Hanya /api/dosen, /v1/dosen/rasio, /api/mahasiswa, dan /api/prodi yang hidup.
     * Endpoint Tridharma lain sengaja gagal untuk mereproduksi kondisi user.
     */
    private function fakeApisYangRelevan(bool $dosenKosong = false): void
    {
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(function (ClientRequest $request) use ($dosenKosong) {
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
                    'data' => $dosenKosong ? [] : [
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
                str_ends_with($path, '/mahasiswa') => Http::response(['total' => 120]),
                default => Http::response([], 500),
            };
        });
    }
}
