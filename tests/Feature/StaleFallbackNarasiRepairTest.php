<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\VersiInstrumen;
use App\Services\JwtService;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kalimat otomatis yang dibekukan sebagai fallback harus diperbaiki massal
 * bila snapshot lama sebenarnya sudah berisi data API nyata.
 */
class StaleFallbackNarasiRepairTest extends TestCase
{
    use RefreshDatabase;

    private const ID_PRODI = 101;

    private ProjectAkreditasi $project;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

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
    }

    public function test_migrasi_memperbaiki_semua_fallback_yang_datanya_sudah_ada_dari_api(): void
    {
        $dosen = $this->narasiFallback('2.2.A', $this->snapshotDosen());
        $penelitian = $this->narasiFallback('3.2.A', $this->snapshotPenelitian());
        $kosong = $this->narasiFallback('4.2.B', $this->snapshotKosong());

        $migration = require database_path('migrations/2026_11_30_000004_repair_stale_fallback_narasi_from_snapshot.php');
        $migration->up();
        $migration->up();
        $migration->down();

        $dosen->refresh();
        $penelitian->refresh();
        $kosong->refresh();

        $this->assertSame('otomatis', $dosen->status_kalimat);
        $this->assertStringContainsString('3', (string) $dosen->kalimat_otomatis);
        $this->assertStringContainsString('120', (string) $dosen->kalimat_otomatis);
        $this->assertStringContainsString('40', (string) $dosen->kalimat_otomatis);
        $this->assertStringNotContainsString('{', (string) $dosen->kalimat_otomatis);
        $this->assertTrue((bool) data_get($dosen->data_snapshot, 'available'));
        $this->assertFalse((bool) data_get($dosen->data_snapshot, 'is_simulation'));
        $this->assertSame(
            $this->snapshotDosen()['data'],
            data_get($dosen->data_snapshot, 'data'),
            'Nilai angka dari API tidak boleh diubah migrasi.',
        );
        $requiredDosen = (array) data_get($dosen->data_snapshot, 'required_sources');
        $this->assertCount(3, $requiredDosen);
        $this->assertContains('dosen', $requiredDosen);
        $this->assertContains('mahasiswa', $requiredDosen);
        $this->assertContains('prodi', $requiredDosen);

        $this->assertSame('otomatis', $penelitian->status_kalimat);
        $this->assertStringContainsString('Penelitian A', (string) $penelitian->kalimat_otomatis);
        $this->assertStringNotContainsString('{', (string) $penelitian->kalimat_otomatis);
        $this->assertSame(['penelitian'], data_get($penelitian->data_snapshot, 'required_sources'));

        $this->assertSame('tidak_tersedia', $kosong->status_kalimat);
        $this->assertFalse((bool) data_get($kosong->data_snapshot, 'available'));
        foreach ([$dosen, $penelitian, $kosong] as $narasi) {
            $this->assertSame('Narasi PIC yang tidak boleh hilang.', $narasi->narasi_pic);
        }

        $response = $this->withToken($this->token)
            ->getJson($this->path($dosen))
            ->assertOk()
            ->assertJsonPath('data.status_kalimat', 'otomatis')
            ->assertJsonPath('data.alasan_fallback', null);

        $this->assertStringContainsString('120', (string) $response->json('data.kalimat_otomatis'));

        $fallbackResponse = $this->withToken($this->token)
            ->getJson($this->path($kosong))
            ->assertOk()
            ->assertJsonPath('data.status_kalimat', 'tidak_tersedia');

        $this->assertStringContainsString(
            'belum tersedia',
            strtolower((string) $fallbackResponse->json('data.alasan_fallback')),
        );
    }

    private function narasiFallback(string $kode, array $snapshot): NarasiIndikator
    {
        $indikator = Indikator::query()->where('kode_butir', $kode)->firstOrFail();

        return NarasiIndikator::create([
            'id_project' => $this->project->id,
            'id_indikator' => $indikator->id,
            'kalimat_otomatis' => 'Data butir '.$kode.' belum tersedia dari API; gunakan bukti manual dan isi narasi PIC.',
            'narasi_pic' => 'Narasi PIC yang tidak boleh hilang.',
            'data_snapshot' => $snapshot,
            'source_fingerprint' => 'sha256:lama-'.$kode,
            'generated_at' => now()->subDay(),
            'status_kalimat' => 'tidak_tersedia',
        ]);
    }

    /**
     * Snapshot lama 2.2.A: angka benar, tetapi required_sources salah sehingga
     * available=false dan kalimat otomatis dibekukan sebagai fallback.
     *
     * @return array<string, mixed>
     */
    private function snapshotDosen(): array
    {
        return [
            'data' => [
                'jumlah_dosen_homebase' => 3,
                'jumlah_mahasiswa' => 120,
                'rasio_mahasiswa_per_dosen' => 40,
                'rasio_format' => '40',
                'dosen.nidn' => '001',
            ],
            'sources' => $this->sources([
                'dosen' => true,
                'mahasiswa' => true,
                'prodi' => true,
            ]),
            'required_sources' => ['dosen', 'mahasiswa', 'prodi', 'penelitian', 'pkm', 'publikasi', 'hki', 'kerjasama', 'kurikulum'],
            'available' => false,
            'is_simulation' => false,
            'catatan' => ['Sumber penelitian belum tersedia.'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotPenelitian(): array
    {
        return [
            'data' => [
                'kegiatan.id' => 101,
                'kegiatan.judul_kegiatan' => 'Penelitian A',
                'kegiatan.tahun_usulan' => 2026,
            ],
            'sources' => $this->sources(['penelitian' => true]),
            'required_sources' => ['dosen', 'mahasiswa', 'prodi', 'penelitian', 'pkm', 'publikasi', 'hki', 'kerjasama', 'kurikulum'],
            'available' => false,
            'is_simulation' => false,
            'catatan' => ['Sumber dosen belum tersedia.'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotKosong(): array
    {
        return [
            'data' => [],
            'sources' => $this->sources([]),
            'required_sources' => ['penelitian'],
            'available' => false,
            'is_simulation' => false,
            'catatan' => [],
        ];
    }

    /**
     * @param  array<string, bool>  $available
     * @return array<string, array<string, mixed>>
     */
    private function sources(array $available): array
    {
        $keys = ['dosen', 'mahasiswa', 'prodi', 'kurikulum', 'penelitian', 'pkm', 'publikasi', 'hki', 'kerjasama'];

        return collect($keys)
            ->mapWithKeys(fn (string $key): array => [$key => [
                'source' => 'api:/'.$key,
                'available' => (bool) ($available[$key] ?? false),
                'is_simulation' => false,
            ]])
            ->all();
    }

    private function path(NarasiIndikator $narasi): string
    {
        return '/api/v1/projects/'.$this->project->id.'/indicators/'.$narasi->id_indikator.'/narasi-template';
    }
}
