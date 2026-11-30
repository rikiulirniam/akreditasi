<?php

namespace Tests\Feature;

use App\Models\DataSarprasProdi;
use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\Kriteria;
use App\Models\LembagaAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Models\Subkriteria;
use App\Models\VersiInstrumen;
use App\Services\Akreditasi\ScoringCalculationService;
use App\Services\JwtService;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class ScoringScale400Test extends TestCase
{
    use RefreshDatabase;

    protected JwtService $jwtService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jwtService = app(JwtService::class);
    }

    protected function generateToken(string $role): string
    {
        return $this->jwtService->generateToken([
            'sub' => '1',
            'nama' => 'Test '.ucfirst($role),
            'email' => strtolower($role).'@polines.ac.id',
            'role' => strtoupper($role),
            'permissions' => ['*'],
        ]);
    }

    /**
     * @return array{0: ProjectAkreditasi, 1: Instrumen}
     */
    protected function createBaseProject(): array
    {
        $lembaga = LembagaAkreditasi::create(['nama_lembaga' => 'LAM-INFOKOM']);
        $versi = VersiInstrumen::create([
            'id_lembaga' => $lembaga->id,
            'nomor_versi' => '2.1',
            'tanggal_berlaku' => '2026-01-25',
            'status_aktif' => true,
        ]);
        $jenjang = Jenjang::create(['nama_jenjang' => 'Sarjana']);
        $jenis = JenisInstrumen::create(['nama_jenis' => 'Instrumen APS Sarjana']);
        $instrumen = Instrumen::create([
            'id_versi_instrumen' => $versi->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenis->id,
        ]);
        $project = ProjectAkreditasi::create([
            'id_prodi' => 202,
            'id_versi_instrumen' => $versi->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenis->id,
            'nama_project' => 'Akreditasi Sarjana Teknik Informatika',
            'tahun_target_submit' => 2026,
            'status_project' => 'In Progress',
        ]);

        return [$project, $instrumen];
    }

    /**
     * Membuat indikator berskor otomatis. Kode butir/kategori hanya ditulis
     * bila kolom metadata sudah tersedia dari migrasi instrumen Sarjana.
     */
    protected function createAutoIndikator(
        Instrumen $instrumen,
        string $kodeButir,
        float $bobot,
        ?string $kodeIndikator = null
    ): Indikator {
        $kodeKriteria = str_starts_with($kodeButir, 'Suplemen') ? 'Suplemen' : 'Utama';
        $kriteria = Kriteria::firstOrCreate(
            ['id_instrumen' => $instrumen->id, 'kode_kriteria' => $kodeKriteria],
            ['nama_kriteria' => 'Kriteria '.$kodeKriteria]
        );
        $subkriteria = Subkriteria::firstOrCreate(
            ['id_kriteria' => $kriteria->id, 'kode_subkriteria' => $kodeKriteria.'.1'],
            ['nama_subkriteria' => 'Subkriteria '.$kodeKriteria]
        );

        $rulePetunjuk = [
            '2.2.A' => 'rasio dosen tetap terhadap mahasiswa',
            '3.2.A' => 'pembiayaan penelitian dan peta jalan',
            '3.2.B' => 'pelibatan mahasiswa dalam penelitian',
            '3.2.C' => 'publikasi ilmiah dan HKI',
            '4.2.A' => 'pembiayaan PkM dan peta jalan PkM',
            '4.2.B' => 'pelibatan mahasiswa dalam PkM',
            '4.2.C' => 'luaran PkM',
            '6.2' => 'kerjasama dengan DUDIKA',
            'Suplemen 1' => 'mata kuliah inti komputasi',
            'Suplemen 2' => 'mata kuliah domain TRK',
            'Suplemen 3' => 'mata kuliah matematika',
            'Suplemen 4' => 'proyek utama capstone',
            'Suplemen 5' => 'produk infokom',
        ];
        $attributes = [
            'id_subkriteria' => $subkriteria->id,
            'kode_indikator' => $kodeIndikator ?? $kodeButir,
            'deskripsi_indikator' => 'Butir '.$kodeButir.': '.($rulePetunjuk[$kodeButir] ?? 'penilaian kualitatif'),
            'bobot' => $bobot,
        ];
        if (Schema::hasColumn('indikator', 'kode_butir')) {
            $attributes['kode_butir'] = $kodeButir;
        }
        if (Schema::hasColumn('indikator', 'kategori_automasi')) {
            $attributes['kategori_automasi'] = 'SKOR OTOMATIS (simulasi backend)';
        }

        return Indikator::create($attributes);
    }

    public function test_item_score_divides_by_four_and_threshold_361_stays_valid(): void
    {
        $service = new ScoringCalculationService;

        $this->assertSame(9.0, $service->calculateItemScore(9, 4));
        $this->assertSame(6.75, $service->calculateItemScore(9, 3));
        $this->assertSame(4.5, $service->calculateItemScore(9, 2));
        $this->assertSame(2.25, $service->calculateItemScore(9, 1));
        $this->assertNull($service->calculateItemScore(9, null));

        // Tidak boleh ada perkalian mentah bobot × skor (9 × 3 = 27).
        $this->assertNotEquals(27.0, $service->calculateItemScore(9, 3));

        $this->assertSame(400.0, ScoringCalculationService::SKALA_SKOR_MAKSIMAL);
        $this->assertSame(361.0, ScoringCalculationService::THRESHOLD_PREDIKAT_UNGGUL);
        $this->assertSame(ScoringCalculationService::PREDIKAT_UNGGUL, $service->determinePredikat(361.0, true));
        $this->assertSame(ScoringCalculationService::PREDIKAT_BAIK_SEKALI, $service->determinePredikat(361.0, false));
        $this->assertSame(ScoringCalculationService::PREDIKAT_BAIK_SEKALI, $service->determinePredikat(360.99, true));
    }

    public function test_breakdown_is_metadata_driven_and_keeps_suplemen_1_to_5_separate(): void
    {
        [, $instrumen] = $this->createBaseProject();

        // Bobot sengaja diubah dari nilai bawaan untuk membuktikan breakdown
        // membaca bobot dari model, bukan dari hardcode.
        $bobotModel = [
            '2.2.A' => 10.0,
            '3.2.A' => 8.0,
            '3.2.B' => 6.0,
            '3.2.C' => 18.0,
            '4.2.A' => 7.0,
            '4.2.B' => 6.0,
            '4.2.C' => 15.0,
            '6.2' => 8.0,
            'Suplemen 1' => 4.0,
            'Suplemen 2' => 3.0,
            'Suplemen 3' => 3.0,
            'Suplemen 4' => 5.0,
            'Suplemen 5' => 5.0,
        ];
        foreach ($bobotModel as $kodeButir => $bobot) {
            $this->createAutoIndikator($instrumen, $kodeButir, $bobot);
        }

        $service = new ScoringCalculationService;
        $method = new ReflectionMethod($service, 'buildQuantitativeIndicatorsBreakdown');
        $method->setAccessible(true);
        $rincian = $method->invoke(
            $service,
            10,
            3.0,
            ['nilai' => 20, 'skor' => 4.0],
            ['persentase' => 50, 'skor' => 4.0],
            [
                'penelitian' => ['total_kegiatan' => 10, 'melibatkan_mahasiswa' => 8, 'hibah_nasional_bima' => 1],
                'pkm' => ['total_kegiatan' => 8, 'melibatkan_mahasiswa' => 6, 'hibah_pkm_nasional' => 1],
                'publikasi' => ['jurnal_internasional_scopus' => 2, 'jurnal_nasional_sinta' => 4, 'prosiding_seminar_ieee' => 1],
                'hki' => ['paten_terdaftar' => 1, 'hak_cipta_program_komputer' => 2],
                'kerjasama_dudika_aktif' => 10,
            ],
            [
                'mk_inti_komputasi' => 5,
                'mk_domain_trk' => 3,
                'mk_matematika' => 2,
                'mk_capstone' => 1,
            ],
            null
        );

        $this->assertCount(13, $rincian);
        $this->assertSame(array_keys($bobotModel), array_column($rincian, 'kode_butir'));
        $this->assertSame(array_values($bobotModel), array_column($rincian, 'bobot'));

        $suplemen = collect($rincian)->filter(fn (array $row): bool => str_starts_with((string) $row['kode_butir'], 'Suplemen'));
        $this->assertCount(5, $suplemen);
        $this->assertSame(
            ['Suplemen 1', 'Suplemen 2', 'Suplemen 3', 'Suplemen 4', 'Suplemen 5'],
            array_values($suplemen->pluck('kode_butir')->all())
        );
        $this->assertTrue((bool) $suplemen->firstWhere('kode_butir', 'Suplemen 5')['butuh_verifikasi_manual']);

        foreach ($rincian as $row) {
            $expected = round((float) $row['bobot'] * ((float) $row['nilai_mentah'] / ScoringCalculationService::SKOR_RUBRIK_MAKSIMAL), 2);
            $this->assertEquals($expected, (float) $row['skor_terbobot']);
        }

        if (Schema::hasColumn('indikator', 'kode_butir')) {
            $this->assertSame('kode_butir', $rincian[0]['sumber_kode']);
        } else {
            $this->assertSame('kode_indikator_fallback', $rincian[0]['sumber_kode']);
        }
    }

    public function test_seeded_sarjana_instrument_produces_13_auto_items_with_bobot_97(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $service = new ScoringCalculationService;
        $method = new ReflectionMethod($service, 'buildQuantitativeIndicatorsBreakdown');
        $method->setAccessible(true);
        $rincian = $method->invoke(
            $service,
            10,
            3.0,
            ['nilai' => 20, 'skor' => 4.0],
            ['persentase' => 50, 'skor' => 4.0],
            [
                'penelitian' => [],
                'pkm' => [],
                'publikasi' => [],
                'hki' => [],
                'kerjasama_dudika_aktif' => 0,
            ],
            [],
            null
        );

        $this->assertCount(13, $rincian);
        $this->assertEquals(97.0, array_sum(array_column($rincian, 'bobot')));
        $this->assertSame('kode_butir', $rincian[0]['sumber_kode']);
        $this->assertCount(5, collect($rincian)->filter(
            fn (array $row): bool => str_starts_with((string) $row['kode_butir'], 'Suplemen')
        ));
    }

    public function test_simulation_is_read_only_and_flags_fallback_data(): void
    {
        [$project] = $this->createBaseProject();
        DataSarprasProdi::create([
            'id_project' => $project->id,
            'kapasitas' => 120,
            'keterangan' => 'Laboratorium TRK',
        ]);

        Http::fake([
            '*/dosen' => Http::response([
                'data' => array_map(static fn (int $i): array => [
                    'nip_nidn' => (string) $i,
                    'nama_lengkap' => 'Dosen '.$i,
                    'gelar' => 'S2',
                    'jabatan_fungsional' => 'Lektor',
                    'status_homebase' => true,
                ], range(1, 6)),
            ], 200),
            '*/kegiatan' => Http::response(['data' => []], 200),
            '*/luaran' => Http::response(['data' => []], 200),
            '*/kerja-sama' => Http::response(['data' => []], 200),
            '*/mata-kuliah' => Http::response(['data' => []], 200),
            '*/mahasiswa' => Http::response(['data' => []], 200),
            '*/prodi' => Http::response(['data' => []], 200),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->generateToken('KAPRODI'))
            ->getJson("/api/v1/projects/{$project->id}/scoring-simulation");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_simulated', true)
            ->assertJsonPath('data.status_data.nilai_final', false)
            ->assertJsonPath('data.status_data.adopsi_mitra', 'manual');

        $this->assertDatabaseCount('self_assessment', 0);
    }
}
