<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\TemplateNarasiIndikator;
use App\Services\JwtService;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Template narasi untuk 13 butir dengan rule perhitungan eksplisit.
 */
class ExplicitRuleNarasiTemplateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, string>
     */
    private const KATEGORI_EKSPLISIT = [
        '2.2.A' => 'dosen',
        '3.2.A' => 'penelitian',
        '3.2.B' => 'pkm',
        '3.2.C' => 'publikasi',
        '4.2.A' => 'penelitian',
        '4.2.B' => 'pkm',
        '4.2.C' => 'publikasi',
        '6.2' => 'kerjasama',
        'Suplemen 1' => 'suplemen',
        'Suplemen 2' => 'suplemen',
        'Suplemen 3' => 'suplemen',
        'Suplemen 4' => 'suplemen',
        'Suplemen 5' => 'suplemen',
    ];

    public function test_seeder_membuat_template_semantik_untuk_semua_13_butir_eksplisit(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        foreach (self::KATEGORI_EKSPLISIT as $kode => $kategori) {
            $indikator = Indikator::query()->where('kode_butir', $kode)->firstOrFail();
            $template = TemplateNarasiIndikator::query()
                ->where('id_indikator', $indikator->id)
                ->where('kategori_data', $kategori)
                ->firstOrFail();

            $this->assertTrue((bool) $template->is_active, $kode.' harus aktif');
            $this->assertSame('Template butir '.$kode, $template->nama_template);
            $this->assertNotEmpty((string) $template->template_kalimat_otomatis, $kode.' harus punya template kalimat');
            $this->assertNotEmpty((array) $template->field_mapping, $kode.' harus punya field mapping');
        }

        $this->assertSame(13, TemplateNarasiIndikator::query()
            ->whereHas('indikator', fn ($query) => $query->whereIn('kode_butir', array_keys(self::KATEGORI_EKSPLISIT)))
            ->whereIn('kategori_data', array_values(self::KATEGORI_EKSPLISIT))
            ->count());
    }

    public function test_resolver_mengembalikan_template_dan_perhitungan_untuk_semua_13_butir(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);
        $token = $this->token();

        foreach (self::KATEGORI_EKSPLISIT as $kode => $kategori) {
            $indikator = Indikator::query()->where('kode_butir', $kode)->firstOrFail();

            $response = $this->withToken($token)
                ->getJson('/api/v1/narasi-templates/resolve?id_indikator='.$indikator->id)
                ->assertOk()
                ->assertJsonPath('data.kode_butir', $kode)
                ->assertJsonPath('data.kategori_data', $kategori)
                ->assertJsonPath('data.fallback', false)
                ->assertJsonPath('data.status_kalimat', 'tersedia')
                ->assertJsonPath('data.template.id_indikator', $indikator->id)
                ->assertJsonPath('data.template.kategori_data', $kategori)
                ->assertJsonPath('data.template.indikator.perhitungan.status', 'tersedia')
                ->assertJsonPath('data.template.indikator.perhitungan.kode_rule', $kode)
                ->assertJsonPath('data.perhitungan.kode_rule', $kode);

            $this->assertFalse((bool) $response->json('data.fallback'), $kode.' tidak boleh fallback');
            $this->assertNotNull($response->json('data.template'), $kode.' harus punya template');
        }
    }

    public function test_endpoint_narasi_template_4_2_b_tidak_lagi_fallback(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $indikator = Indikator::query()->where('kode_butir', '4.2.B')->firstOrFail();
        $instrumen = Instrumen::query()->firstOrFail();
        $project = ProjectAkreditasi::create([
            'id_prodi' => 101,
            'id_versi_instrumen' => $instrumen->id_versi_instrumen,
            'id_jenjang' => $instrumen->id_jenjang,
            'id_jenis_instrumen' => $instrumen->id_jenis_instrumen,
            'nama_project' => 'Akreditasi Sarjana 2026',
            'tahun_target_submit' => 2026,
            'status_project' => 'Draft',
        ]);

        $response = $this->withToken($this->token())
            ->getJson('/api/v1/projects/'.$project->id.'/indicators/'.$indikator->id.'/narasi-template')
            ->assertOk()
            ->assertJsonPath('data.kode_butir', '4.2.B')
            ->assertJsonPath('data.template_fallback', false)
            ->assertJsonPath('data.template.kategori_data', 'pkm')
            ->assertJsonPath('data.template.nama_template', 'Template butir 4.2.B')
            ->assertJsonPath('data.template.template_kalimat_otomatis', 'Terpenuhi. Data butir 4.2.B: {kegiatan.id}, {kegiatan.id_jenis_kegiatan}, {kegiatan.anggota[].id_dosen}.')
            ->assertJsonPath('data.status_kalimat', 'tidak_tersedia');

        $this->assertNotNull($response->json('data.template'));
        $this->assertStringContainsString(
            'belum tersedia',
            strtolower((string) $response->json('data.alasan_fallback')),
        );
        $this->assertStringNotContainsString(
            'belum dikonfigurasi',
            strtolower((string) $response->json('data.kalimat_otomatis')),
        );
    }

    public function test_migrasi_backfill_additif_tidak_menimpa_template_lama(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $indikator = Indikator::query()->where('kode_butir', '4.2.B')->firstOrFail();
        $lama = TemplateNarasiIndikator::query()
            ->where('id_indikator', $indikator->id)
            ->where('kategori_data', 'pkm')
            ->firstOrFail();
        $lama->update(['nama_template' => 'Template PIC yang sudah diedit']);

        $migration = require database_path('migrations/2026_11_30_000002_backfill_template_narasi_indikator_for_explicit_rules.php');
        $migration->up();
        $migration->up();
        $migration->down();

        $this->assertDatabaseHas('template_narasi_indikator', [
            'id' => $lama->id,
            'nama_template' => 'Template PIC yang sudah diedit',
            'kategori_data' => 'pkm',
        ]);
        $this->assertSame(1, TemplateNarasiIndikator::query()
            ->where('id_indikator', $indikator->id)
            ->where('kategori_data', 'pkm')
            ->count());
        $this->assertDatabaseHas('template_narasi_indikator', [
            'id_indikator' => $indikator->id,
            'kategori_data' => 'pkm',
            'is_active' => true,
        ]);
    }

    public function test_migrasi_backfill_membuat_template_aktif_untuk_semua_butir(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);
        TemplateNarasiIndikator::query()->delete();

        $migration = require database_path('migrations/2026_11_30_000003_backfill_template_narasi_indikator_for_all_indicators.php');
        $migration->up();
        $migration->up();
        $migration->down();

        $this->assertSame(82, Indikator::query()->count());
        $this->assertSame(82, TemplateNarasiIndikator::query()->active()->count());

        foreach (Indikator::query()->get() as $indikator) {
            $template = TemplateNarasiIndikator::query()
                ->active()
                ->where('id_indikator', $indikator->id)
                ->firstOrFail();

            $this->assertNotEmpty(
                (string) $template->template_kalimat_otomatis,
                (string) ($indikator->kode_butir ?? $indikator->kode_indikator).' harus punya template',
            );
            $this->assertStringNotContainsString(
                'belum dikonfigurasi',
                strtolower((string) $template->template_kalimat_otomatis),
            );
        }
    }

    public function test_migrasi_regenerate_kalimat_lama_yang_masih_belum_dikonfigurasi(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $indikator = Indikator::query()->where('kode_butir', '2.2.A')->firstOrFail();
        $instrumen = Instrumen::query()->firstOrFail();
        $project = ProjectAkreditasi::create([
            'id_prodi' => 101,
            'id_versi_instrumen' => $instrumen->id_versi_instrumen,
            'id_jenjang' => $instrumen->id_jenjang,
            'id_jenis_instrumen' => $instrumen->id_jenis_instrumen,
            'nama_project' => 'Akreditasi Sarjana 2026',
            'tahun_target_submit' => 2026,
            'status_project' => 'Draft',
        ]);

        $narasi = NarasiIndikator::create([
            'id_project' => $project->id,
            'id_indikator' => $indikator->id,
            'kalimat_otomatis' => 'Template narasi untuk butir 2.2.A belum dikonfigurasi.',
            'narasi_pic' => 'Narasi PIC yang sudah dibuat dosen.',
            'data_snapshot' => [
                'data' => [
                    'jumlah_dosen_homebase' => 3,
                    'jumlah_mahasiswa' => 120,
                    'rasio_format' => '40',
                ],
                'sources' => [],
                'available' => true,
                'is_simulation' => false,
            ],
            'source_fingerprint' => 'sha256:lama',
            'generated_at' => now()->subDay(),
            'status_kalimat' => 'tidak_tersedia',
        ]);

        $migration = require database_path('migrations/2026_11_30_000003_backfill_template_narasi_indikator_for_all_indicators.php');
        $migration->up();

        $narasi->refresh();
        $kalimat = (string) $narasi->kalimat_otomatis;

        $this->assertStringNotContainsString('belum dikonfigurasi', strtolower($kalimat));
        $this->assertStringContainsString('3', $kalimat);
        $this->assertStringContainsString('120', $kalimat);
        $this->assertStringContainsString('40', $kalimat);
        $this->assertSame('Narasi PIC yang sudah dibuat dosen.', $narasi->narasi_pic);
    }

    private function token(): string
    {
        return app(JwtService::class)->generateToken([
            'sub' => '20',
            'nama' => 'Kaprodi',
            'email' => 'kaprodi@contoh.test',
            'role' => 'KAPRODI',
            'permissions' => ['*'],
        ]);
    }
}
