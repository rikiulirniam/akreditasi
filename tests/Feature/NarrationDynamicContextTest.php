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
use App\Models\Subkriteria;
use App\Models\TemplateNarasiIndikator;
use App\Models\VersiInstrumen;
use App\Services\JwtService;
use App\Services\Narration\NarrationIndikatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Placeholder dinamis pada template narasi harus terisi dari konteks indikator/project.
 */
class NarrationDynamicContextTest extends TestCase
{
    use RefreshDatabase;

    private Indikator $indikator;

    private TemplateNarasiIndikator $template;

    private ProjectAkreditasi $project;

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
        $instrument = Instrumen::create([
            'id_versi_instrumen' => $version->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenis->id,
        ]);
        $criterion = Kriteria::create([
            'id_instrumen' => $instrument->id,
            'kode_kriteria' => 'C.2',
            'nama_kriteria' => 'Relevansi Pendidikan',
        ]);
        $subkriteria = Subkriteria::create([
            'id_kriteria' => $criterion->id,
            'kode_subkriteria' => 'C.2.2',
            'nama_subkriteria' => 'Dosen tetap',
        ]);
        $this->indikator = Indikator::create([
            'id_subkriteria' => $subkriteria->id,
            'kode_indikator' => 'IND-2.2.A',
            'kode_butir' => '2.2.A',
            'deskripsi_indikator' => 'Rasio dosen terhadap mahasiswa',
            'elemen_penilaian' => 'Kecukupan dosen tetap',
            'syarat_unggul' => 'Memiliki minimal 5 dosen homebase',
            'bobot' => 4,
            'kategori_automasi' => 'data_otomatis_skor_manual',
        ]);
        IndikatorAspek::create([
            'id_indikator' => $this->indikator->id,
            'nomor_aspek' => 1,
            'teks_aspek' => 'Dosen tetap homebase',
            'mode_pemenuhan' => IndikatorAspek::MODE_WAJIB,
            'bobot_aspek' => 1,
            'field_api' => 'jumlah_dosen_homebase',
        ]);
        IndikatorAspek::create([
            'id_indikator' => $this->indikator->id,
            'nomor_aspek' => 2,
            'teks_aspek' => 'Dosen tidak homebase',
            'mode_pemenuhan' => IndikatorAspek::MODE_SEBAGIAN,
            'bobot_aspek' => 0.5,
            'field_api' => 'jumlah_dosen',
        ]);

        $this->template = TemplateNarasiIndikator::create([
            'id_indikator' => $this->indikator->id,
            'kategori_data' => 'dosen',
            'nama_template' => 'Template dinamis',
            'template_tersedia' => 'Aspek {daftar_aspek} pada {nama_subkriteria}.',
            'template_tidak_tersedia' => 'Data dukung untuk subkriteria {nama_subkriteria} pada Program Studi {nama_program_studi} belum tersedia.',
            'template_kalimat_otomatis' => 'Terpenuhi. {daftar_aspek}. Syarat Unggul: {syarat_unggul}. Subkriteria {nama_subkriteria}, Program Studi {nama_program_studi}.',
            'field_mapping' => ['jumlah_dosen_homebase'],
            'prioritas' => 1,
            'is_active' => true,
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
    }

    /**
     * Placeholder nama subkriteria, daftar aspek, syarat unggul, dan nama prodi ikut terisi saat data tersedia.
     */
    public function test_render_mengisi_placeholder_dinamis_dari_konteks(): void
    {
        $service = app(NarrationIndikatorService::class);
        $snapshot = [
            'available' => true,
            'is_simulation' => false,
            'data' => [
                'nama_program_studi' => 'Teknologi Rekayasa Komputer',
                'jumlah_dosen_homebase' => 6,
                'jumlah_dosen' => 8,
            ],
        ];
        $evaluasi = $service->evaluate($this->indikator, $snapshot, $this->indikator->aspeks);

        $hasil = $service->renderKalimat($this->indikator, $this->template, $snapshot, $evaluasi, 'umum');

        $this->assertSame('otomatis', $hasil['status_kalimat']);
        $this->assertStringContainsString('Dosen tetap homebase, Dosen tidak homebase', $hasil['kalimat_otomatis']);
        $this->assertStringContainsString('Memiliki minimal 5 dosen homebase', $hasil['kalimat_otomatis']);
        $this->assertStringContainsString('Subkriteria Dosen tetap', $hasil['kalimat_otomatis']);
        $this->assertStringContainsString('Program Studi Teknologi Rekayasa Komputer', $hasil['kalimat_otomatis']);
        $this->assertStringNotContainsString('[belum tersedia]', $hasil['kalimat_otomatis']);
        $this->assertStringNotContainsString('{', $hasil['kalimat_otomatis']);
    }

    /**
     * Fallback tetap memakai teks template, tetapi placeholder dinamisnya tidak dibiarkan kosong.
     */
    public function test_fallback_mengisi_nama_subkriteria_dan_nama_prodi(): void
    {
        $service = app(NarrationIndikatorService::class);
        $snapshot = [
            'available' => false,
            'is_simulation' => false,
            'data' => ['nama_program_studi' => 'Teknologi Rekayasa Komputer'],
        ];
        $evaluasi = $service->evaluate($this->indikator, $snapshot, $this->indikator->aspeks);

        $hasil = $service->renderKalimat($this->indikator, $this->template, $snapshot, $evaluasi, 'umum');

        $this->assertSame('tidak_tersedia', $hasil['status_kalimat']);
        $this->assertSame(
            'Data dukung untuk subkriteria Dosen tetap pada Program Studi Teknologi Rekayasa Komputer belum tersedia.',
            $hasil['kalimat_otomatis']
        );
    }

    /**
     * Endpoint narasi per indikator langsung menampilkan placeholder yang sudah terisi walau belum ada snapshot.
     */
    public function test_endpoint_narasi_template_mengembalikan_placeholder_terisi(): void
    {
        $token = app(JwtService::class)->generateToken([
            'sub' => '20',
            'nama' => 'Kaprodi',
            'email' => 'kaprodi@contoh.test',
            'role' => 'KAPRODI',
            'permissions' => ['*'],
        ]);

        $response = $this->withToken($token)
            ->getJson('/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikator->id.'/narasi-template')
            ->assertOk()
            ->assertJsonPath('data.status_kalimat', 'tidak_tersedia')
            ->assertJsonPath('data.template_fallback', false);

        $kalimat = (string) $response->json('data.kalimat_otomatis');
        $this->assertStringContainsString('subkriteria Dosen tetap', $kalimat);
        $this->assertStringNotContainsString('{nama_subkriteria}', $kalimat);
    }
}
