<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use App\Models\SelfAssessment;
use App\Models\VersiInstrumen;
use App\Services\Akreditasi\AutoEvidenceAttachService;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Regresi: refresh/sync evidence API tidak boleh menghapus atau menimpa
 * narasi PIC, catatan pengguna, dan bukti PIC manual.
 */
class AutoEvidenceSyncPreservesManualDataTest extends TestCase
{
    use RefreshDatabase;

    private const ID_PRODI = 101;

    private ProjectAkreditasi $project;

    private Indikator $indikator;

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

        $this->indikator = Indikator::query()->where('kode_butir', '2.2.A')->firstOrFail();
    }

    public function test_refresh_menjaga_narasi_pic_catatan_dan_bukti_manual(): void
    {
        $this->fakeApis();

        $narasi = NarasiIndikator::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'kalimat_otomatis' => 'Data butir 2.2.A belum tersedia dari API; gunakan bukti manual dan isi narasi PIC.',
            'narasi_pic' => 'Narasi PIC yang sudah disunting dan tidak boleh hilang.',
            'data_snapshot' => ['data' => [], 'sources' => [], 'available' => false, 'is_simulation' => false],
            'source_fingerprint' => 'sha256:lama',
            'generated_at' => now()->subDay(),
            'status_kalimat' => 'tidak_tersedia',
            'disunting_oleh' => 'PIC Data',
            'catatan_revisi' => 'Catatan revisi PIC yang harus dipertahankan.',
        ]);

        $auto = ProjectIndicatorEvidence::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'sumber' => ProjectIndicatorEvidence::SUMBER_API,
            'link_evidence' => 'https://api.example.test/lama',
            'api_snapshot' => ['available' => false],
            'idempotency_key' => 'api:'.$this->project->id.':'.$this->indikator->id,
            'is_immutable' => true,
        ]);

        $picSatu = ProjectIndicatorEvidence::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
            'link_evidence' => 'https://drive.google.com/drive/folders/bukti-pic-satu',
            'judul' => 'Bukti PIC satu',
            'urutan' => 1,
            'id_user' => 55,
        ]);

        $picDua = ProjectIndicatorEvidence::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
            'link_evidence' => 'https://drive.google.com/drive/folders/bukti-pic-dua',
            'judul' => 'Bukti PIC dua',
            'urutan' => 2,
            'id_user' => 55,
        ]);

        $assessment = SelfAssessment::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'catatan_reviewer' => 'Catatan reviewer yang tidak boleh berubah.',
            'tanggapan_kaprodi' => 'Tanggapan prodi yang tidak boleh berubah.',
        ]);

        $response = app(AutoEvidenceAttachService::class)
            ->refreshForProject($this->project, null, $this->indikator->id);

        $this->assertNotSame([], $response['refreshed'], 'Refresh harus memproses butir ber-API.');

        // Narasi PIC dan catatan pengguna tetap utuh.
        $narasi->refresh();
        $this->assertSame('Narasi PIC yang sudah disunting dan tidak boleh hilang.', $narasi->narasi_pic);
        $this->assertSame('Catatan revisi PIC yang harus dipertahankan.', $narasi->catatan_revisi);
        $this->assertSame('PIC Data', $narasi->disunting_oleh);

        // Bukti PIC manual tidak hilang, tidak berubah, dan tidak bertambah.
        $this->assertSame(2, ProjectIndicatorEvidence::query()
            ->where('id_project', $this->project->id)
            ->where('id_indikator', $this->indikator->id)
            ->pic()
            ->count());

        $this->assertDatabaseHas('project_indicator_evidence', [
            'id' => $picSatu->id,
            'link_evidence' => 'https://drive.google.com/drive/folders/bukti-pic-satu',
            'judul' => 'Bukti PIC satu',
            'urutan' => 1,
            'id_user' => 55,
        ]);
        $this->assertDatabaseHas('project_indicator_evidence', [
            'id' => $picDua->id,
            'link_evidence' => 'https://drive.google.com/drive/folders/bukti-pic-dua',
            'judul' => 'Bukti PIC dua',
            'urutan' => 2,
            'id_user' => 55,
        ]);

        // Catatan self assessment juga tidak tersentuh.
        $assessment->refresh();
        $this->assertSame('Catatan reviewer yang tidak boleh berubah.', $assessment->catatan_reviewer);
        $this->assertSame('Tanggapan prodi yang tidak boleh berubah.', $assessment->tanggapan_kaprodi);

        // Bukti API tetap satu baris dan snapshot-nya diperbarui.
        $this->assertSame(1, ProjectIndicatorEvidence::query()
            ->where('id_project', $this->project->id)
            ->where('id_indikator', $this->indikator->id)
            ->auto()
            ->count());
        $auto->refresh();
        $this->assertNotNull($auto->refreshed_at);
        $this->assertTrue((bool) data_get($auto->api_snapshot, 'available'));

        // Refresh kedua tetap idempotent terhadap data manual.
        app(AutoEvidenceAttachService::class)
            ->refreshForProject($this->project, null, $this->indikator->id);

        $this->assertSame(2, ProjectIndicatorEvidence::query()
            ->where('id_project', $this->project->id)
            ->where('id_indikator', $this->indikator->id)
            ->pic()
            ->count());
        $this->assertSame(1, ProjectIndicatorEvidence::query()
            ->where('id_project', $this->project->id)
            ->where('id_indikator', $this->indikator->id)
            ->auto()
            ->count());

        $narasi->refresh();
        $this->assertSame('Narasi PIC yang sudah disunting dan tidak boleh hilang.', $narasi->narasi_pic);
        $this->assertSame('Catatan revisi PIC yang harus dipertahankan.', $narasi->catatan_revisi);
    }

    private function fakeApis(): void
    {
        Cache::flush();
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
                str_ends_with($path, '/mahasiswa') => Http::response(['total' => 120]),
                default => Http::response([], 500),
            };
        });
    }
}
