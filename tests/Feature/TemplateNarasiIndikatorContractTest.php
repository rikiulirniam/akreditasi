<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\Kriteria;
use App\Models\LembagaAkreditasi;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\Subkriteria;
use App\Models\TemplateNarasiIndikator;
use App\Models\TemplateNarasiSubkriteria;
use App\Models\VersiInstrumen;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kontrak template narasi per indikator untuk frontend Detail Project.
 */
class TemplateNarasiIndikatorContractTest extends TestCase
{
    use RefreshDatabase;

    private ProjectAkreditasi $project;

    private Indikator $indikatorBertemplate;

    private Indikator $indikatorTanpaTemplate;

    private string $kaprodiToken;

    private string $dosenToken;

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

        $subkriteriaBertemplate = Subkriteria::create([
            'id_kriteria' => $criterion->id,
            'kode_subkriteria' => 'C.2.2',
            'nama_subkriteria' => 'Dosen tetap',
        ]);
        $subkriteriaTanpaTemplate = Subkriteria::create([
            'id_kriteria' => $criterion->id,
            'kode_subkriteria' => 'C.2.3',
            'nama_subkriteria' => 'Narasi manual',
        ]);

        $this->indikatorBertemplate = Indikator::create([
            'id_subkriteria' => $subkriteriaBertemplate->id,
            'kode_indikator' => 'IND-C.2.2.1',
            'kode_butir' => '2.2.a',
            'deskripsi_indikator' => 'Rasio dosen terhadap mahasiswa',
            'kategori_automasi' => 'dosen',
            'bobot' => 4,
        ]);
        $this->indikatorTanpaTemplate = Indikator::create([
            'id_subkriteria' => $subkriteriaTanpaTemplate->id,
            'kode_indikator' => 'IND-C.2.3.1',
            'kode_butir' => '2.3.a',
            'deskripsi_indikator' => 'Narasi yang belum punya template',
            'kategori_automasi' => 'manual',
            'bobot' => 2,
        ]);

        TemplateNarasiIndikator::create([
            'id_indikator' => $this->indikatorBertemplate->id,
            'kategori_data' => 'dosen',
            'nama_template' => 'Template dosen butir 2.2.a',
            'template_tersedia' => 'Terdapat {jumlah_dosen_homebase} dosen homebase.',
            'template_tidak_tersedia' => 'Data dosen belum tersedia.',
            'template_kalimat_otomatis' => 'Terdapat {jumlah_dosen_homebase} dosen homebase.',
            'field_mapping' => ['jumlah_dosen_homebase'],
            'sumber_data' => ['tridharma:/api/dosen'],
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

        $this->kaprodiToken = app(JwtService::class)->generateToken([
            'sub' => '20',
            'nama' => 'Kaprodi',
            'email' => 'kaprodi@contoh.test',
            'role' => 'KAPRODI',
            'permissions' => ['*'],
        ]);
        $this->dosenToken = app(JwtService::class)->generateToken([
            'sub' => '55',
            'nama' => 'Dosen Tanpa Penugasan',
            'email' => 'dosen@contoh.test',
            'role' => 'DOSEN',
            'permissions' => ['*'],
        ]);
    }

    /**
     * Endpoint narasi-templates sekarang berisi template level indikator, bukan subkriteria.
     */
    public function test_narasi_templates_index_returns_indicator_level_templates(): void
    {
        $response = $this->withToken($this->kaprodiToken)
            ->getJson('/api/v1/narasi-templates?id_project='.$this->project->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_indikator', $this->indikatorBertemplate->id)
            ->assertJsonPath('data.0.indikator.id', $this->indikatorBertemplate->id)
            ->assertJsonPath('data.0.indikator.nama_subkriteria', 'Dosen tetap')
            ->assertJsonPath('data.0.indikator.kode_kriteria', 'C.2')
            ->assertJsonPath('data.0.nama_template', 'Template dosen butir 2.2.a');

        $item = $response->json('data.0');
        $this->assertArrayNotHasKey('id_subkriteria', $item);
        $this->assertArrayHasKey('template_kalimat_otomatis', $item);
    }

    /**
     * Resolver mengembalikan satu template tepat untuk indikator yang dipilih.
     */
    public function test_resolve_returns_single_template_for_selected_indicator(): void
    {
        $this->withToken($this->kaprodiToken)
            ->getJson('/api/v1/narasi-templates/resolve?id_indikator='.$this->indikatorBertemplate->id.'&id_project='.$this->project->id)
            ->assertOk()
            ->assertJsonPath('data.id_indikator', $this->indikatorBertemplate->id)
            ->assertJsonPath('data.kode_butir', '2.2.a')
            ->assertJsonPath('data.fallback', false)
            ->assertJsonPath('data.status_kalimat', 'tersedia')
            ->assertJsonPath('data.template.id_indikator', $this->indikatorBertemplate->id)
            ->assertJsonPath('data.template.nama_template', 'Template dosen butir 2.2.a');
    }

    /**
     * Indikator tanpa template tetap dapat dibuka dengan fallback yang jelas.
     */
    public function test_resolve_and_per_indicator_endpoint_expose_explicit_fallback(): void
    {
        $path = '/api/v1/narasi-templates/resolve?id_indikator='.$this->indikatorTanpaTemplate->id.'&id_project='.$this->project->id;
        $response = $this->withToken($this->kaprodiToken)
            ->getJson($path)
            ->assertOk()
            ->assertJsonPath('data.template', null)
            ->assertJsonPath('data.fallback', true)
            ->assertJsonPath('data.status_kalimat', 'tidak_tersedia');

        $this->assertStringContainsString('belum tersedia', strtolower((string) $response->json('data.alasan_fallback')));

        $narasiPath = '/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikatorTanpaTemplate->id.'/narasi-template';
        $narasiResponse = $this->withToken($this->kaprodiToken)
            ->getJson($narasiPath)
            ->assertOk()
            ->assertJsonPath('data.template', null)
            ->assertJsonPath('data.template_fallback', true)
            ->assertJsonPath('data.can_edit.kalimat_otomatis', false)
            ->assertJsonPath('data.can_edit.narasi_pic', true)
            ->assertJsonPath('data.status_kalimat', 'belum_dibuat');

        $this->assertStringNotContainsString('belum dikonfigurasi', strtolower((string) $narasiResponse->json('data.kalimat_otomatis')));
        $this->assertStringContainsString('belum tersedia dari api', strtolower((string) $narasiResponse->json('data.kalimat_otomatis')));
    }

    /**
     * Backfill dari template subkriteria lama bersifat additif dan tidak menimpa template indikator.
     */
    public function test_backfill_creates_indicator_template_without_removing_legacy_data(): void
    {
        $subkriteria = Subkriteria::create([
            'id_kriteria' => $this->indikatorBertemplate->subkriteria->id_kriteria,
            'kode_subkriteria' => 'C.2.4',
            'nama_subkriteria' => 'Backfill lama',
        ]);
        $indikator = Indikator::create([
            'id_subkriteria' => $subkriteria->id,
            'kode_indikator' => 'IND-C.2.4.1',
            'kode_butir' => '2.4.a',
            'deskripsi_indikator' => 'Indikator dari template subkriteria lama',
            'bobot' => 1,
        ]);
        $legacy = TemplateNarasiSubkriteria::create([
            'id_subkriteria' => $subkriteria->id,
            'kategori_data' => 'umum',
            'nama_template' => 'Template lama subkriteria',
            'template_tersedia' => 'Data lama tersedia.',
            'template_tidak_tersedia' => 'Data lama belum tersedia.',
            'prioritas' => 10,
            'is_active' => true,
        ]);

        $migration = require database_path('migrations/2026_11_30_000001_backfill_template_narasi_indikator_from_subkriteria.php');
        $migration->up();
        $migration->down();

        $this->assertDatabaseHas('template_narasi_indikator', [
            'id_indikator' => $indikator->id,
            'nama_template' => 'Template lama subkriteria',
            'template_kalimat_otomatis' => 'Data lama tersedia.',
        ]);
        $this->assertDatabaseHas('template_narasi_subkriteria', ['id' => $legacy->id]);
        $this->assertDatabaseHas('template_narasi_indikator', ['id_indikator' => $this->indikatorBertemplate->id]);
    }

    /**
     * Narasi PIC tetap editable; kalimat otomatis immutable; role salah dan payload invalid ditolak.
     */
    public function test_narasi_pic_rules_are_kept_for_indicator_template(): void
    {
        $narasi = NarasiIndikator::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikatorBertemplate->id,
            'kalimat_otomatis' => 'Kalimat otomatis yang dibekukan.',
            'narasi_pic' => null,
            'status_kalimat' => 'otomatis',
            'generated_at' => now()->subDay(),
        ]);
        $path = '/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikatorBertemplate->id.'/narasi';

        $this->withToken($this->kaprodiToken)
            ->putJson($path, ['kalimat_otomatis' => 'Upaya menimpa kalimat otomatis.'])
            ->assertStatus(409);

        $this->withToken($this->kaprodiToken)
            ->putJson($path, ['narasi_pic' => ['bukan', 'string']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['narasi_pic']);

        $this->withToken($this->dosenToken)
            ->putJson($path, ['narasi_pic' => 'Narasi dosen tanpa penugasan.'])
            ->assertForbidden();

        $this->withToken($this->kaprodiToken)
            ->putJson($path, [
                'narasi_pic' => ' Narasi PIC baru. ',
                'link_evidence' => 'https://contoh.test/bukti',
            ])
            ->assertOk()
            ->assertJsonPath('data.narasi_pic', 'Narasi PIC baru.');

        $narasi->refresh();
        $this->assertSame('Kalimat otomatis yang dibekukan.', $narasi->kalimat_otomatis);
        $this->assertSame('Narasi PIC baru.', $narasi->narasi_pic);
    }
}
