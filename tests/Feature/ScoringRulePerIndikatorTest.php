<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\Kriteria;
use App\Models\LembagaAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Models\Subkriteria;
use App\Models\TemplateNarasiIndikator;
use App\Models\VersiInstrumen;
use App\Services\Akreditasi\ScoringCalculationService;
use App\Services\JwtService;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rule perhitungan harus spesifik per indikator, bukan satu rumus generik.
 */
class ScoringRulePerIndikatorTest extends TestCase
{
    use RefreshDatabase;

    private Subkriteria $subkriteria;

    private ProjectAkreditasi $project;

    private Indikator $dosen;

    private Indikator $publikasi;

    private Indikator $capstone;

    private Indikator $manual;

    private string $kaprodiToken;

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
        $this->subkriteria = Subkriteria::create([
            'id_kriteria' => $criterion->id,
            'kode_subkriteria' => 'C.2.2',
            'nama_subkriteria' => 'Butir kuantitatif',
        ]);

        $this->dosen = $this->makeIndikator([
            'kode_indikator' => 'IND-2.2.A',
            'kode_butir' => '2.2.A',
            'urutan_butir' => 1,
            'deskripsi_indikator' => 'Sarana, DTPR, pembiayaan, dan rasio dosen tetap terhadap mahasiswa',
            'elemen_penilaian' => 'Rasio dosen tetap terhadap mahasiswa',
            'kategori_automasi' => 'skor_otomatis',
            'mode_skoring' => 'auto',
            'sumber_data' => ['Tridharma (K2)', 'Akademik (K1)'],
            'endpoint' => ['/api/dosen', '/api/v1/dosen/rasio'],
            'transformasi' => ['field_api' => ['rasio.total_dtps', 'dosen.pendidikan_terakhir']],
        ]);
        $this->publikasi = $this->makeIndikator([
            'kode_indikator' => 'IND-3.2.C',
            'kode_butir' => '3.2.C',
            'urutan_butir' => 2,
            'deskripsi_indikator' => 'Publikasi lokal, nasional, internasional, dan perolehan HKI',
            'elemen_penilaian' => 'Produktivitas publikasi ilmiah dan HKI',
            'kategori_automasi' => 'skor_otomatis',
            'mode_skoring' => 'auto',
            'sumber_data' => ['Tridharma (K2)'],
            'endpoint' => ['/api/luaran'],
            'transformasi' => ['field_api' => ['luaran.jenis_luaran.nama_jenis_luaran']],
        ]);
        $this->capstone = $this->makeIndikator([
            'kode_indikator' => 'IND-SUP-4',
            'kode_butir' => 'Suplemen 4',
            'urutan_butir' => 3,
            'deskripsi_indikator' => 'Proyek Utama (Capstone Project): proyek integratif multi-semester',
            'elemen_penilaian' => 'Ketersediaan capstone project',
            'kategori_automasi' => 'skor_otomatis',
            'mode_skoring' => 'auto',
            'sumber_data' => ['Akademik (K1)'],
            'endpoint' => ['/api/mata-kuliah'],
            'transformasi' => ['field_api' => ['mata_kuliah.nama_mata_kuliah']],
        ]);
        $this->manual = $this->makeIndikator([
            'kode_indikator' => 'IND-2.2.B',
            'kode_butir' => '2.2.B',
            'urutan_butir' => 4,
            'deskripsi_indikator' => 'Kurikulum outcome-based education dan keterlibatan pemangku kepentingan',
            'elemen_penilaian' => 'Kesesuaian kurikulum dan masukan stakeholder',
            'kategori_automasi' => 'data_otomatis_skor_manual',
            'mode_skoring' => 'manual',
            'sumber_data' => ['Akademik (K1)'],
            'endpoint' => ['/api/mata-kuliah'],
            'transformasi' => ['field_api' => ['mata_kuliah.kode_mata_kuliah']],
        ]);

        TemplateNarasiIndikator::create([
            'id_indikator' => $this->dosen->id,
            'kategori_data' => 'dosen',
            'nama_template' => 'Template dosen',
            'template_tersedia' => 'Data dosen tersedia.',
            'template_tidak_tersedia' => 'Data dosen belum tersedia.',
            'template_kalimat_otomatis' => 'Rasio dosen tersedia.',
            'field_mapping' => ['rasio.total_dtps'],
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
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeIndikator(array $overrides): Indikator
    {
        return Indikator::create(array_merge([
            'id_subkriteria' => $this->subkriteria->id,
            'kode_indikator' => 'IND-DEFAULT',
            'deskripsi_indikator' => 'Indikator default',
            'bobot' => 1,
        ], $overrides));
    }

    /**
     * Tiga rule berbeda harus benar-benar berbeda formula/input/threshold-nya.
     */
    public function test_rule_eksplisit_dipilih_per_indikator(): void
    {
        $service = app(ScoringCalculationService::class);

        $dosen = $service->calculationFor($this->dosen->fresh());
        $publikasi = $service->calculationFor($this->publikasi->fresh());
        $capstone = $service->calculationFor($this->capstone->fresh());

        $this->assertSame('auto', $dosen['mode']);
        $this->assertSame('dosen', $dosen['rule']);
        $this->assertSame('2.2.A', $dosen['kode_rule']);
        $this->assertStringContainsString('RMD', $dosen['formula']);
        $this->assertSame(5, $dosen['threshold']['dth_minimum']);

        $this->assertSame('auto', $publikasi['mode']);
        $this->assertSame('publikasi', $publikasi['rule']);
        $this->assertSame('3.2.C', $publikasi['kode_rule']);
        $this->assertStringContainsString('scopus', $publikasi['formula']);
        $this->assertContains('luaran.jenis_luaran.nama_jenis_luaran', $publikasi['field_input']);
        $this->assertSame(3.5, $publikasi['threshold']['skor_minimum_threshold_unggul']);

        $this->assertSame('auto', $capstone['mode']);
        $this->assertSame('suplemen_4', $capstone['rule']);
        $this->assertSame('Suplemen 4', $capstone['kode_rule']);
        $this->assertSame(1, $capstone['threshold']['target_mata_kuliah']);

        $this->assertNotSame($dosen['formula'], $publikasi['formula']);
        $this->assertNotSame($publikasi['formula'], $capstone['formula']);
        $this->assertNotSame($dosen['field_input'], $capstone['field_input']);
    }

    /**
     * Indikator tanpa rule otomatis harus manual dan tidak boleh disimulasi.
     */
    public function test_indikator_tanpa_rule_eksplisit_bertanda_manual(): void
    {
        $service = app(ScoringCalculationService::class);
        $perhitungan = $service->calculationFor($this->manual->fresh());

        $this->assertSame('manual', $perhitungan['mode']);
        $this->assertSame('manual', $perhitungan['kategori']);
        $this->assertNull($perhitungan['rule']);
        $this->assertNull($perhitungan['formula']);
        $this->assertNull($perhitungan['threshold']);
        $this->assertFalse($perhitungan['dapat_disimulasi']);
        $this->assertTrue($perhitungan['butuh_verifikasi_manual']);
        $this->assertStringContainsString('manual', strtolower((string) $perhitungan['alasan']));
    }

    /**
     * Kode butir saja tidak cukup: deskriptor yang tidak cocok menolak rule.
     */
    public function test_kode_sama_tetapi_deskriptor_tidak_cocok_tidak_disimulasi(): void
    {
        $indikator = $this->makeIndikator([
            'kode_indikator' => 'IND-SPMI-2.2.A',
            'kode_butir' => '2.2.A',
            'urutan_butir' => 5,
            'deskripsi_indikator' => 'SPMI audit mutu internal dan tindak lanjut',
            'elemen_penilaian' => 'Dokumen audit internal',
            'kategori_automasi' => 'skor_otomatis',
            'mode_skoring' => 'auto',
        ]);

        $perhitungan = app(ScoringCalculationService::class)->calculationFor($indikator->fresh());

        $this->assertSame('rule_tidak_cocok', $perhitungan['status']);
        $this->assertSame('manual', $perhitungan['mode']);
        $this->assertNull($perhitungan['rule']);
        $this->assertFalse($perhitungan['dapat_disimulasi']);
        $this->assertStringContainsString('tidak sesuai', (string) $perhitungan['alasan']);
    }

    /**
     * Instrumen Sarjana yang di-seed harus memberi rule eksplisit untuk 13 butir kuantitatif.
     */
    public function test_seed_sarjana_menetapkan_rule_eksplisit_untuk_13_butir(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $kodeButir = [
            '2.2.A', '3.2.A', '3.2.B', '3.2.C', '4.2.A', '4.2.B', '4.2.C', '6.2',
            'Suplemen 1', 'Suplemen 2', 'Suplemen 3', 'Suplemen 4', 'Suplemen 5',
        ];
        $service = app(ScoringCalculationService::class);
        $indikator = Indikator::query()->whereIn('kode_butir', $kodeButir)->get()->keyBy('kode_butir');
        $formula = [];

        foreach ($kodeButir as $kode) {
            $this->assertTrue($indikator->has($kode), "Butir {$kode} wajib ada pada seeder");

            $perhitungan = $service->calculationFor($indikator->get($kode));
            $this->assertSame('auto', $perhitungan['mode'], "Butir {$kode} wajib punya rule otomatis");
            $this->assertSame($kode, $perhitungan['kode_rule']);
            $this->assertNotEmpty((string) $perhitungan['formula']);
            $formula[] = $perhitungan['formula'];
        }

        $this->assertCount(13, array_unique($formula), 'Setiap butir wajib punya formula yang berbeda');
    }

    /**
     * Endpoint daftar indikator mengekspos kontrak perhitungan yang siap dipakai Frontend.
     */
    public function test_endpoint_indicators_mengekspos_perhitungan_per_indikator(): void
    {
        $response = $this->withToken($this->kaprodiToken)
            ->getJson('/api/v1/projects/'.$this->project->id.'/indicators')
            ->assertOk()
            ->assertJsonPath('data.total', 4)
            ->assertJsonCount(4, 'data.indikator');

        $items = collect($response->json('data.indikator'))->keyBy('id');
        $auto = $items->get($this->dosen->id);
        $manual = $items->get($this->manual->id);

        $this->assertNotNull($auto);
        $this->assertNotNull($manual);
        $this->assertSame('auto', $auto['perhitungan']['mode']);
        $this->assertSame('dosen', $auto['perhitungan']['rule']);
        $this->assertStringContainsString('RMD', $auto['perhitungan']['formula']);
        $this->assertNotEmpty($auto['perhitungan']['sumber_data']);
        $this->assertNotEmpty($auto['perhitungan']['field_input']);
        $this->assertIsArray($auto['perhitungan']['threshold']);
        $this->assertNull($auto['perhitungan']['alasan']);

        $this->assertSame('manual', $manual['perhitungan']['mode']);
        $this->assertNull($manual['perhitungan']['rule']);
        $this->assertNotNull($manual['perhitungan']['alasan']);
        $this->assertFalse($manual['perhitungan']['dapat_disimulasi']);

        foreach ([
            'mode', 'kategori', 'status', 'rule', 'kode_rule', 'kode_butir', 'sumber_kode',
            'elemen_penilaian', 'formula', 'sumber_data', 'field_input', 'threshold', 'alasan',
            'catatan', 'butuh_verifikasi_manual', 'dapat_disimulasi',
        ] as $field) {
            $this->assertArrayHasKey($field, $auto['perhitungan'], "Field perhitungan.{$field} wajib ada");
        }
    }

    /**
     * Resolver narasi juga mengembalikan perhitungan yang tepat untuk halaman pengaturan narasi.
     */
    public function test_resolver_narasi_menyertakan_perhitungan_indikator(): void
    {
        $response = $this->withToken($this->kaprodiToken)
            ->getJson('/api/v1/narasi-templates/resolve?id_indikator='.$this->dosen->id.'&id_project='.$this->project->id)
            ->assertOk()
            ->assertJsonPath('data.perhitungan.mode', 'auto')
            ->assertJsonPath('data.perhitungan.rule', 'dosen')
            ->assertJsonPath('data.perhitungan.kode_rule', '2.2.A')
            ->assertJsonPath('data.template.indikator.perhitungan.rule', 'dosen');

        $perhitungan = $response->json('data.perhitungan');
        $this->assertNotEmpty($perhitungan['formula']);
        $this->assertNotEmpty($perhitungan['sumber_data']);
        $this->assertNotEmpty($perhitungan['field_input']);
        $this->assertIsArray($perhitungan['threshold']);
    }
}
