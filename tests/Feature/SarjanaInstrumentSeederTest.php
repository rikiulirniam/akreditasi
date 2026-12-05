<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\IndikatorAspek;
use App\Models\Instrumen;
use App\Models\Jenjang;
use App\Models\Kriteria;
use App\Models\TemplateNarasiIndikator;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SarjanaInstrumentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_menjamin_82_butir_dan_total_bobot_400(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $butir = Indikator::query()->whereNotNull('kode_butir')->get();
        $this->assertCount(82, $butir);
        $this->assertEqualsWithDelta(400.0, (float) DB::table('indikator')->whereNotNull('kode_butir')->sum('bobot'), 0.001);

        $this->assertEqualsWithDelta(3.0, (float) $butir->firstWhere('kode_butir', '3.1.C')->bobot, 0.001);
        $this->assertEqualsWithDelta(3.0, (float) $butir->firstWhere('kode_butir', '4.5.C')->bobot, 0.001);

        $groups = $butir->groupBy('kategori_automasi');
        $this->assertCount(13, $groups->get('skor_otomatis', collect()));
        $this->assertCount(4, $groups->get('data_otomatis_skor_manual', collect()));
        $this->assertCount(65, $groups->get('manual', collect()));

        $this->assertEqualsWithDelta(97.0, (float) $groups->get('skor_otomatis')->sum(fn (Indikator $item): float => (float) $item->bobot), 0.001);
        $this->assertEqualsWithDelta(22.0, (float) $groups->get('data_otomatis_skor_manual')->sum(fn (Indikator $item): float => (float) $item->bobot), 0.001);
        $this->assertEqualsWithDelta(281.0, (float) $groups->get('manual')->sum(fn (Indikator $item): float => (float) $item->bobot), 0.001);
    }

    public function test_setiap_butir_memiliki_aspek_dan_template_narasi(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $ids = Indikator::query()->whereNotNull('kode_butir')->pluck('id');
        $this->assertSame(82, IndikatorAspek::query()->whereIn('id_indikator', $ids)->distinct('id_indikator')->count('id_indikator'));
        $this->assertSame(82, TemplateNarasiIndikator::query()->whereIn('id_indikator', $ids)->count());
    }

    public function test_syarat_unggul_diambil_dari_descriptor_aspek_lama(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $indikator = Indikator::query()->where('kode_butir', '2.1.D')->firstOrFail();

        $this->assertStringContainsString('Memenuhi aspek 1 dan 2', (string) $indikator->syarat_unggul);
    }

    public function test_seeder_idempotent_dan_menyiapkan_instrumen_sarjana(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);
        $this->seed(SarjanaLamInfokomSeeder::class);

        $jenjang = Jenjang::query()->where('nama_jenjang', 'Sarjana')->firstOrFail();
        $this->assertTrue(Instrumen::query()->where('id_jenjang', $jenjang->id)->exists());
        $this->assertSame(82, Indikator::query()->whereNotNull('kode_butir')->count());
        $this->assertSame(82, TemplateNarasiIndikator::query()->count());
    }

    public function test_nama_kriteria_resmi_untuk_kode_1_sampai_6_dan_a_b_tetap(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);
        $this->seed(SarjanaLamInfokomSeeder::class);

        foreach (SarjanaLamInfokomSeeder::NAMA_KRITERIA_RESMI as $kode => $nama) {
            $this->assertSame(
                $nama,
                Kriteria::query()->where('kode_kriteria', $kode)->value('nama_kriteria'),
                'Nama kriteria '.$kode.' wajib sesuai nama resmi.',
            );
        }

        $this->assertSame(
            'Bagian A & B',
            Kriteria::query()->where('kode_kriteria', 'A')->value('nama_kriteria'),
        );
        $this->assertSame(
            'Bagian A & B',
            Kriteria::query()->where('kode_kriteria', 'B')->value('nama_kriteria'),
        );
    }

    public function test_migrasi_memperbaiki_nama_kriteria_lama_tanpa_menghapus_data(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        foreach (['1' => 'Kriteria 1', '2' => 'Kriteria 2', '3' => 'Kriteria 3', '4' => 'Kriteria 4', '5' => 'Kriteria 5', '6' => 'Kriteria 6'] as $kode => $namaLama) {
            Kriteria::query()->where('kode_kriteria', $kode)->update(['nama_kriteria' => $namaLama]);
        }

        $jumlahKriteria = Kriteria::query()->count();
        $migrasi = require database_path('migrations/2026_12_05_000001_set_lam_infokom_criteria_names.php');
        $migrasi->up();

        foreach (SarjanaLamInfokomSeeder::NAMA_KRITERIA_RESMI as $kode => $nama) {
            $this->assertSame(
                $nama,
                Kriteria::query()->where('kode_kriteria', $kode)->value('nama_kriteria'),
            );
        }

        $this->assertSame($jumlahKriteria, Kriteria::query()->count());
    }
}
