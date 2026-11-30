<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\IndikatorAspek;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\Kriteria;
use App\Models\LembagaAkreditasi;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\Subkriteria;
use App\Models\TemplateNarasiIndikator;
use App\Models\VersiInstrumen;
use App\Services\Narration\NarrationIndikatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Template narasi tidak boleh menunggu semua deskriptor lengkap.
 */
class PartialDescriptorNarasiTest extends TestCase
{
    use RefreshDatabase;

    private const TEMPLATE = 'Terpenuhi. Sarana dan prasarana {sarana}, DTPR {dtpr}, pembiayaan {pembiayaan}. Jumlah dosen {jumlah_dosen_homebase}, mahasiswa {jumlah_mahasiswa}. Keterangan {keterangan}.';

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
            'nama_kriteria' => 'Sarana dan DTPR',
        ]);
        $subkriteria = Subkriteria::create([
            'id_kriteria' => $criterion->id,
            'kode_subkriteria' => 'C.2.2',
            'nama_subkriteria' => 'Pelaksanaan sarana',
        ]);

        $this->indikator = Indikator::create([
            'id_subkriteria' => $subkriteria->id,
            'kode_indikator' => 'IND-2.2.A',
            'kode_butir' => '2.2.A',
            'deskripsi_indikator' => 'Sarana, DTPR, dan rasio dosen',
            'elemen_penilaian' => 'Sarana dan prasarana, DTPR',
            'syarat_unggul' => 'Memenuhi aspek 1 dan 2',
            'bobot' => 4,
            'kategori_automasi' => 'skor_otomatis',
        ]);
        IndikatorAspek::create([
            'id_indikator' => $this->indikator->id,
            'nomor_aspek' => 1,
            'teks_aspek' => 'Sarana dan prasarana pendidikan',
            'mode_pemenuhan' => IndikatorAspek::MODE_WAJIB,
            'bobot_aspek' => 1,
            'field_api' => 'dtpr',
        ]);

        $this->template = TemplateNarasiIndikator::create([
            'id_indikator' => $this->indikator->id,
            'kategori_data' => 'dosen',
            'nama_template' => 'Template deskriptor parsial',
            'template_tersedia' => 'Data butir 2.2.A tersedia.',
            'template_tidak_tersedia' => 'Data butir 2.2.A belum tersedia dari API; gunakan bukti manual.',
            'template_kalimat_otomatis' => self::TEMPLATE,
            'field_mapping' => ['sarana', 'dtpr', 'pembiayaan', 'jumlah_dosen_homebase'],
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

    public function test_deskriptor_kosong_dibuang_dan_yang_tersedia_tetap_muncul(): void
    {
        $service = app(NarrationIndikatorService::class);
        $snapshot = $this->snapshotParsial();
        $evaluasi = $service->evaluate($this->indikator, $snapshot, $this->indikator->aspeks);

        $hasil = $service->renderKalimat($this->indikator, $this->template, $snapshot, $evaluasi, 'dosen');
        $kalimat = (string) $hasil['kalimat_otomatis'];

        $this->assertSame('otomatis', $hasil['status_kalimat']);
        $this->assertStringContainsString('DTPR 12', $kalimat);
        $this->assertStringContainsString('pembiayaan 4', $kalimat);
        $this->assertStringContainsString('Jumlah dosen 6', $kalimat);
        $this->assertStringNotContainsString('Sarana dan prasarana', $kalimat);
        $this->assertStringNotContainsString('mahasiswa', $kalimat);
        $this->assertStringNotContainsString('Keterangan', $kalimat);
        $this->assertStringNotContainsString('[belum tersedia]', $kalimat);
        $this->assertStringNotContainsString('{', $kalimat);
    }

    public function test_semua_deskriptor_kosong_tetap_memakai_fallback(): void
    {
        $service = app(NarrationIndikatorService::class);
        $snapshot = [
            'available' => true,
            'is_simulation' => false,
            'sources' => [],
            'data' => [],
        ];
        $evaluasi = $service->evaluate($this->indikator, $snapshot, $this->indikator->aspeks);

        $hasil = $service->renderKalimat($this->indikator, $this->template, $snapshot, $evaluasi, 'dosen');

        $this->assertSame('tidak_tersedia', $hasil['status_kalimat']);
        $this->assertStringContainsString('belum tersedia dari API', (string) $hasil['kalimat_otomatis']);
        $this->assertStringNotContainsString('[belum tersedia]', (string) $hasil['kalimat_otomatis']);
    }

    public function test_migrasi_memperbaiki_fallback_partial_tanpa_menyentuh_narasi_pic(): void
    {
        $snapshot = $this->snapshotParsial();
        $narasi = NarasiIndikator::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'kalimat_otomatis' => 'Data butir 2.2.A belum tersedia dari API; gunakan bukti manual.',
            'narasi_pic' => 'Narasi PIC yang sudah dibuat.',
            'data_snapshot' => $snapshot,
            'source_fingerprint' => 'sha256:lama',
            'generated_at' => now()->subDay(),
            'status_kalimat' => 'tidak_tersedia',
        ]);

        $migration = require database_path('migrations/2026_11_30_000006_regenerate_partial_fallback_narasi.php');
        $migration->up();
        $narasi->refresh();

        $this->assertSame('otomatis', $narasi->status_kalimat);
        $this->assertStringContainsString('DTPR 12', (string) $narasi->kalimat_otomatis);
        $this->assertStringNotContainsString('Sarana dan prasarana', (string) $narasi->kalimat_otomatis);
        $this->assertSame('Narasi PIC yang sudah dibuat.', $narasi->narasi_pic);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotParsial(): array
    {
        return [
            'available' => true,
            'is_simulation' => false,
            'sources' => [],
            'data' => [
                'sarana' => null,
                'dtpr' => 12,
                'pembiayaan' => 4,
                'jumlah_dosen_homebase' => 6,
                'jumlah_mahasiswa' => null,
                'keterangan' => null,
            ],
        ];
    }
}
