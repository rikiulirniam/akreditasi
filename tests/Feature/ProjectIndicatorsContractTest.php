<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\IndikatorAspek;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\Kriteria;
use App\Models\LembagaAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Models\Rubrik;
use App\Models\Subkriteria;
use App\Models\VersiInstrumen;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kontrak daftar indikator per project untuk halaman reviewer/penilaian.
 */
class ProjectIndicatorsContractTest extends TestCase
{
    use RefreshDatabase;

    private ProjectAkreditasi $project;

    private Indikator $indikatorPertama;

    private Indikator $indikatorKedua;

    private Indikator $indikatorLain;

    private Instrumen $instrumenProject;

    private VersiInstrumen $versiTanpaInstrumen;

    private Jenjang $jenjang;

    private string $reviewerToken;

    private string $penilaiToken;

    protected function setUp(): void
    {
        parent::setUp();

        $institution = LembagaAkreditasi::create(['nama_lembaga' => 'LAM-INFOKOM']);
        $version = VersiInstrumen::create([
            'id_lembaga' => $institution->id,
            'nomor_versi' => '2.1',
            'tanggal_berlaku' => '2026-01-25',
            'status_aktif' => true,
        ]);
        $jenjang = Jenjang::create(['nama_jenjang' => 'Sarjana']);
        $jenis = JenisInstrumen::create(['nama_jenis' => 'Instrumen APS untuk Status Terakreditasi Unggul']);
        $this->instrumenProject = Instrumen::create([
            'id_versi_instrumen' => $version->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenis->id,
        ]);
        $criterion = Kriteria::create([
            'id_instrumen' => $this->instrumenProject->id,
            'kode_kriteria' => 'C.2',
            'nama_kriteria' => 'Relevansi Pendidikan',
        ]);
        $subkriteria = Subkriteria::create([
            'id_kriteria' => $criterion->id,
            'kode_subkriteria' => 'C.2.2',
            'nama_subkriteria' => 'Dosen tetap',
        ]);

        $this->indikatorPertama = Indikator::create([
            'id_subkriteria' => $subkriteria->id,
            'kode_indikator' => 'IND-C.2.2.1',
            'kode_butir' => '2.2.a',
            'deskripsi_indikator' => 'Rasio dosen tetap terhadap mahasiswa',
            'elemen_penilaian' => 'Kualifikasi dan kecukupan dosen tetap',
            'urutan_butir' => 1,
            'bobot' => 4,
            'kategori_automasi' => 'dosen',
            'mode_skoring' => 'otomatis',
            'syarat_unggul' => 'Memiliki minimal 5 dosen tetap homebase',
            'sumber_data' => ['tridharma:/api/dosen'],
            'endpoint' => ['/api/dosen'],
        ]);
        $this->indikatorKedua = Indikator::create([
            'id_subkriteria' => $subkriteria->id,
            'kode_indikator' => 'IND-C.2.2.2',
            'kode_butir' => '2.2.b',
            'deskripsi_indikator' => 'Narasi manual dosen',
            'urutan_butir' => 2,
            'bobot' => 2,
            'kategori_automasi' => 'manual',
        ]);

        IndikatorAspek::create([
            'id_indikator' => $this->indikatorPertama->id,
            'nomor_aspek' => 1,
            'teks_aspek' => 'Dosen tetap homebase',
            'mode_pemenuhan' => IndikatorAspek::MODE_WAJIB,
            'bobot_aspek' => 1,
        ]);
        IndikatorAspek::create([
            'id_indikator' => $this->indikatorPertama->id,
            'nomor_aspek' => 2,
            'teks_aspek' => 'Dosen tetap tidak homebase',
            'mode_pemenuhan' => IndikatorAspek::MODE_OPSIONAL,
            'bobot_aspek' => 0.5,
        ]);
        Rubrik::create([
            'id_indikator' => $this->indikatorPertama->id,
            'skor' => 4,
            'deskripsi_rubrik' => 'Sangat baik',
        ]);

        // Indikator dari instrumen lain harus tidak ikut tercampur.
        $instrumenLain = Instrumen::create([
            'id_versi_instrumen' => $version->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => JenisInstrumen::create(['nama_jenis' => 'Instrumen Diploma'])->id,
        ]);
        $kriteriaLain = Kriteria::create([
            'id_instrumen' => $instrumenLain->id,
            'kode_kriteria' => 'C.9',
            'nama_kriteria' => 'Kriteria instrumen lain',
        ]);
        $subkriteriaLain = Subkriteria::create([
            'id_kriteria' => $kriteriaLain->id,
            'kode_subkriteria' => 'C.9.1',
            'nama_subkriteria' => 'Subkriteria instrumen lain',
        ]);
        $this->indikatorLain = Indikator::create([
            'id_subkriteria' => $subkriteriaLain->id,
            'kode_indikator' => 'IND-C.9.1.1',
            'kode_butir' => '9.1.a',
            'deskripsi_indikator' => 'Indikator dari project lain',
            'bobot' => 1,
        ]);

        $this->project = ProjectAkreditasi::create([
            'id_prodi' => 101,
            'id_versi_instrumen' => $version->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenis->id,
            'nama_project' => 'Akreditasi Sarjana 2026',
            'tahun_target_submit' => 2026,
            'status_project' => 'Draft',
        ]);
        $this->versiTanpaInstrumen = VersiInstrumen::create([
            'id_lembaga' => $institution->id,
            'nomor_versi' => '3.0',
            'tanggal_berlaku' => '2027-01-25',
            'status_aktif' => false,
        ]);
        $this->jenjang = $jenjang;

        $this->reviewerToken = app(JwtService::class)->generateToken([
            'sub' => '31',
            'nama' => 'Reviewer',
            'email' => 'reviewer@contoh.test',
            'role' => 'REVIEWER',
            'permissions' => ['*'],
        ]);
        $this->penilaiToken = app(JwtService::class)->generateToken([
            'sub' => '32',
            'nama' => 'Penilai tanpa akses',
            'email' => 'penilai@contoh.test',
            'role' => 'MAHASISWA',
            'permissions' => ['*'],
        ]);
    }

    /**
     * Endpoint mengembalikan daftar indikator milik project dengan field yang siap dipakai frontend.
     */
    public function test_project_indicators_returns_scoped_sorted_indicators_with_clear_fields(): void
    {
        $response = $this->withToken($this->reviewerToken)
            ->getJson('/api/v1/projects/'.$this->project->id.'/indicators')
            ->assertOk()
            ->assertJsonPath('data.id_project', $this->project->id)
            ->assertJsonPath('data.id_instrumen', $this->instrumenProject->id)
            ->assertJsonPath('data.total', 2)
            ->assertJsonCount(2, 'data.indikator')
            ->assertJsonPath('data.indikator.0.id', $this->indikatorPertama->id)
            ->assertJsonPath('data.indikator.0.id_indikator', $this->indikatorPertama->id)
            ->assertJsonPath('data.indikator.0.kode_butir', '2.2.a')
            ->assertJsonPath('data.indikator.0.label', '2.2.a - Kualifikasi dan kecukupan dosen tetap')
            ->assertJsonPath('data.indikator.0.bobot', 4)
            ->assertJsonPath('data.indikator.0.kode_subkriteria', 'C.2.2')
            ->assertJsonPath('data.indikator.0.kode_kriteria', 'C.2')
            ->assertJsonPath('data.indikator.0.jumlah_aspek', 2)
            ->assertJsonPath('data.indikator.0.jumlah_rubrik', 1);

        $item = $response->json('data.indikator.0');
        foreach ([
            'id', 'id_indikator', 'kode_indikator', 'kode_butir', 'deskripsi_indikator',
            'elemen_penilaian', 'label', 'bobot', 'urutan_butir', 'kategori_automasi',
            'mode_skoring', 'syarat_unggul', 'sumber_data', 'endpoint', 'id_subkriteria',
            'kode_subkriteria', 'nama_subkriteria', 'id_kriteria', 'kode_kriteria',
            'nama_kriteria', 'jumlah_aspek', 'jumlah_rubrik',
        ] as $field) {
            $this->assertArrayHasKey($field, $item, "Field {$field} harus tersedia di kontrak indikator");
        }
        $this->assertSame(['tridharma:/api/dosen'], $item['sumber_data']);
        $this->assertSame(['/api/dosen'], $item['endpoint']);
        $this->assertSame(0, (int) $response->json('data.indikator.1.jumlah_aspek'));

        $ids = collect($response->json('data.indikator'))->pluck('id')->all();
        $this->assertContains($this->indikatorKedua->id, $ids);
        $this->assertNotContains($this->indikatorLain->id, $ids);
        $this->assertSame(
            ['2.2.a', '2.2.b'],
            collect($response->json('data.indikator'))->pluck('kode_butir')->all()
        );
    }

    /**
     * Project tanpa instrumen yang cocok atau tanpa indikator tetap mengembalikan payload kosong yang jelas.
     */
    public function test_project_indicators_returns_empty_payload_for_project_without_matching_instrument_or_indicator(): void
    {
        $projectTanpaInstrumen = ProjectAkreditasi::create([
            'id_prodi' => 102,
            'id_versi_instrumen' => $this->versiTanpaInstrumen->id,
            'id_jenjang' => $this->jenjang->id,
            'id_jenis_instrumen' => $this->instrumenProject->id_jenis_instrumen,
            'nama_project' => 'Project tanpa instrumen',
            'tahun_target_submit' => 2027,
            'status_project' => 'Draft',
        ]);

        $this->withToken($this->reviewerToken)
            ->getJson('/api/v1/projects/'.$projectTanpaInstrumen->id.'/indicators')
            ->assertOk()
            ->assertJsonPath('data.id_project', $projectTanpaInstrumen->id)
            ->assertJsonPath('data.id_instrumen', null)
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.indikator');
    }

    /**
     * Project tidak ditemukan dan role tanpa akses ditolak dengan status yang jelas.
     */
    public function test_project_indicators_handles_missing_project_and_forbidden_role(): void
    {
        $this->withToken($this->reviewerToken)
            ->getJson('/api/v1/projects/999999/indicators')
            ->assertNotFound()
            ->assertJsonPath('success', false);

        $this->withToken($this->penilaiToken)
            ->getJson('/api/v1/projects/'.$this->project->id.'/indicators')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }
}
