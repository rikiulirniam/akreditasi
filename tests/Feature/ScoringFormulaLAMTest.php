<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\Kriteria;
use App\Models\LembagaAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Models\Rubrik;
use App\Models\SelfAssessment;
use App\Models\Subkriteria;
use App\Models\VersiInstrumen;
use App\Services\Akreditasi\ScoringCalculationService;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScoringFormulaLAMTest extends TestCase
{
    use RefreshDatabase;

    protected JwtService $jwtService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jwtService = app(JwtService::class);
    }

    /**
     * Helper untuk membuat JWT token pengujian berdasarkan role.
     */
    protected function generateToken(string $role, int $userId = 1): string
    {
        return $this->jwtService->generateToken([
            'sub' => (string) $userId,
            'nama' => 'Test '.ucfirst($role),
            'email' => strtolower($role).'@polines.ac.id',
            'role' => strtoupper($role),
            'permissions' => ['*'],
        ]);
    }

    /**
     * Helper untuk membuat struktur awal instrumen dan project akreditasi.
     *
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
        $jenjang = Jenjang::create(['nama_jenjang' => 'Sarjana Terapan']);
        $jenis = JenisInstrumen::create(['nama_jenis' => 'Instrumen APS Akreditasi Unggul']);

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
            'nama_project' => 'Akreditasi D4 Teknik Informatika',
            'tahun_target_submit' => 2026,
            'status_project' => 'In Progress',
        ]);

        return [$project, $instrumen];
    }

    /**
     * Helper untuk membuat kriteria, subkriteria, indikator, dan rubrik skor (1-4).
     */
    protected function createIndikatorWithRubriks(
        Instrumen $instrumen,
        string $kodeKriteria,
        string $kodeSubkriteria,
        string $kodeIndikator,
        float $bobot
    ): Indikator {
        $kriteria = Kriteria::firstOrCreate(
            ['id_instrumen' => $instrumen->id, 'kode_kriteria' => $kodeKriteria],
            ['nama_kriteria' => 'Kriteria '.$kodeKriteria]
        );

        $subkriteria = Subkriteria::firstOrCreate(
            ['id_kriteria' => $kriteria->id, 'kode_subkriteria' => $kodeSubkriteria],
            ['nama_subkriteria' => 'Subkriteria '.$kodeSubkriteria]
        );

        $indikator = Indikator::create([
            'id_subkriteria' => $subkriteria->id,
            'kode_indikator' => $kodeIndikator,
            'deskripsi_indikator' => 'Deskripsi '.$kodeIndikator,
            'bobot' => $bobot,
        ]);

        foreach ([1, 2, 3, 4] as $skor) {
            Rubrik::create([
                'id_indikator' => $indikator->id,
                'skor' => $skor,
                'deskripsi_rubrik' => "Rubrik skor $skor untuk {$kodeIndikator}",
            ]);
        }

        return $indikator;
    }

    /**
     * Uji Kasus 1: 53 indikator dengan total bobot 400 dan semua skor 4 menghasilkan Total Skor 400 & Unggul.
     */
    public function test_all_rubrik_4_with_total_bobot_400_yields_400_and_unggul(): void
    {
        [$project, $instrumen] = $this->createBaseProject();

        // 46 indikator bobot 8.0 (368) + 6 indikator bobot 4.0 (24) + 1 indikator D bobot 8.0 = 400.
        $allIndikators = [];

        for ($i = 1; $i <= 46; $i++) {
            $allIndikators[] = $this->createIndikatorWithRubriks(
                $instrumen,
                'A',
                'A.1',
                sprintf('IND-A.%02d', $i),
                8.00
            );
        }

        for ($i = 1; $i <= 6; $i++) {
            $allIndikators[] = $this->createIndikatorWithRubriks(
                $instrumen,
                'B',
                'B.1',
                sprintf('IND-B.%02d', $i),
                4.00
            );
        }

        $allIndikators[] = $this->createIndikatorWithRubriks(
            $instrumen,
            'D',
            'D.1',
            'IND-D.01',
            8.00
        );

        $this->assertCount(53, $allIndikators);
        $totalBobot = array_sum(array_map(fn ($i) => (float) $i->bobot, $allIndikators));
        $this->assertEquals(400.00, $totalBobot);

        // Skor terbobot tersimpan = bobot × (4 / 4) = bobot, bukan bobot × 4.
        foreach ($allIndikators as $ind) {
            $rubrik4 = Rubrik::where('id_indikator', $ind->id)->where('skor', 4)->first();
            SelfAssessment::create([
                'id_project' => $project->id,
                'id_indikator' => $ind->id,
                'id_rubrik' => $rubrik4->id,
                'skor_terbobot' => round((float) $ind->bobot * (4 / ScoringCalculationService::SKOR_RUBRIK_MAKSIMAL), 2),
                'catatan_reviewer' => 'Sangat memuaskan',
            ]);
        }

        $token = $this->generateToken('ADMINISTRATOR');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/projects/{$project->id}/review-summary");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_skor', 400)
            ->assertJsonPath('data.predikat', ScoringCalculationService::PREDIKAT_UNGGUL)
            ->assertJsonPath('data.threshold_kriteria_d.terpenuhi', true)
            ->assertJsonPath('data.jumlah_total', 53)
            ->assertJsonPath('data.jumlah_dinilai', 53)
            ->assertJsonPath('data.jumlah_belum_dinilai', 0)
            ->assertJsonPath('data.persentase_kelengkapan', 100);

        $rincian = collect($response->json('data.rincian_kriteria'))
            ->flatMap(fn (array $kriteria) => $kriteria['indikator'])
            ->keyBy('kode_indikator');
        $this->assertEquals(8.0, (float) $rincian['IND-A.01']['skor_terbobot']);
        $this->assertEquals(4.0, (float) $rincian['IND-B.01']['skor_terbobot']);
        $this->assertEmpty($response->json('data.butir_di_bawah_target'));
    }

    /**
     * Uji Kasus 2: Skor >= 361 tapi Threshold Kriteria D gagal (skor < 3) diturunkan ke "Terakreditasi Baik Sekali".
     */
    public function test_score_ge_361_with_failed_threshold_d_drops_to_baik_sekali(): void
    {
        [$project, $instrumen] = $this->createBaseProject();

        // 1 Indikator Kriteria A (bobot 370.0) dengan skor 4 -> skor = 370.0
        $indA = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-A.1', 370.00);
        $rubrikA4 = Rubrik::where('id_indikator', $indA->id)->where('skor', 4)->first();
        SelfAssessment::create([
            'id_project' => $project->id,
            'id_indikator' => $indA->id,
            'id_rubrik' => $rubrikA4->id,
        ]);

        // 1 Indikator Kriteria D (bobot 30.0) dengan skor 2 (gagal threshold D, karena butuh >= 3)
        $indD = $this->createIndikatorWithRubriks($instrumen, 'D', 'D.1', 'IND-D.1', 30.00);
        $rubrikD2 = Rubrik::where('id_indikator', $indD->id)->where('skor', 2)->first();
        SelfAssessment::create([
            'id_project' => $project->id,
            'id_indikator' => $indD->id,
            'id_rubrik' => $rubrikD2->id,
        ]);

        // Total skor = 370 × (4/4) + 30 × (2/4) = 370 + 15 = 385.0 (melebihi 361)
        $token = $this->generateToken('KAPRODI');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/projects/{$project->id}/review-summary");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_skor', 385)
            ->assertJsonPath('data.threshold_kriteria_d.terpenuhi', false)
            ->assertJsonPath('data.predikat', ScoringCalculationService::PREDIKAT_BAIK_SEKALI);
    }

    /**
     * Uji Kasus 3: Batas predikat 301.0 - 360.0 menghasilkan "Terakreditasi Baik Sekali".
     */
    public function test_score_between_301_and_360_yields_baik_sekali(): void
    {
        [$project, $instrumen] = $this->createBaseProject();

        // 250 × (4/4) + 100 × (3/4) = 250 + 75 = 325.0
        $ind1 = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-A.1', 250.00);
        $ind2 = $this->createIndikatorWithRubriks($instrumen, 'D', 'D.1', 'IND-D.1', 100.00);

        $rubrik1 = Rubrik::where('id_indikator', $ind1->id)->where('skor', 4)->first();
        $rubrik2 = Rubrik::where('id_indikator', $ind2->id)->where('skor', 3)->first();

        SelfAssessment::create(['id_project' => $project->id, 'id_indikator' => $ind1->id, 'id_rubrik' => $rubrik1->id]);
        SelfAssessment::create(['id_project' => $project->id, 'id_indikator' => $ind2->id, 'id_rubrik' => $rubrik2->id]);

        $token = $this->generateToken('KAPRODI');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/projects/{$project->id}/review-summary");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_skor', 325)
            ->assertJsonPath('data.predikat', ScoringCalculationService::PREDIKAT_BAIK_SEKALI);
    }

    /**
     * Uji Kasus 4: Batas predikat 200.0 - 300.0 menghasilkan "Terakreditasi Baik".
     */
    public function test_score_between_200_and_300_yields_baik(): void
    {
        [$project, $instrumen] = $this->createBaseProject();

        $ind = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-A.1', 300.00);
        $rubrik = Rubrik::where('id_indikator', $ind->id)->where('skor', 3)->first(); // 300 × (3/4) = 225.0
        SelfAssessment::create(['id_project' => $project->id, 'id_indikator' => $ind->id, 'id_rubrik' => $rubrik->id]);

        $token = $this->generateToken('DOSEN');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/projects/{$project->id}/review-summary");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_skor', 225)
            ->assertJsonPath('data.predikat', ScoringCalculationService::PREDIKAT_BAIK);
    }

    /**
     * Uji Kasus 5: Batas predikat < 200.0 menghasilkan "Tidak Terakreditasi".
     */
    public function test_score_below_200_yields_tidak_terakreditasi(): void
    {
        [$project, $instrumen] = $this->createBaseProject();

        $ind = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-A.1', 200.00);
        $rubrik = Rubrik::where('id_indikator', $ind->id)->where('skor', 3)->first(); // 200 × (3/4) = 150.0
        SelfAssessment::create(['id_project' => $project->id, 'id_indikator' => $ind->id, 'id_rubrik' => $rubrik->id]);

        $token = $this->generateToken('ADMINISTRATOR');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/projects/{$project->id}/review-summary");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_skor', 150)
            ->assertJsonPath('data.predikat', ScoringCalculationService::PREDIKAT_TIDAK_TERAKREDITASI);
    }

    /**
     * Uji Kasus 6: Butir belum dinilai tidak menambah total (null) dan TIDAK
     * masuk daftar butir di bawah target.
     */
    public function test_unassessed_items_are_null_not_added_to_total_and_not_in_under_target_list(): void
    {
        [$project, $instrumen] = $this->createBaseProject();

        $indDinilai = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-A.1', 20.00);
        $indBelumDinilai = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-A.2', 20.00);

        $rubrik3 = Rubrik::where('id_indikator', $indDinilai->id)->where('skor', 3)->first();
        SelfAssessment::create([
            'id_project' => $project->id,
            'id_indikator' => $indDinilai->id,
            'id_rubrik' => $rubrik3->id,
        ]);

        $token = $this->generateToken('ADMINISTRATOR');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/projects/{$project->id}/review-summary");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_skor', 15) // 20 × (3/4) = 15.0; butir belum dinilai tidak menambah
            ->assertJsonPath('data.jumlah_total', 2)
            ->assertJsonPath('data.jumlah_dinilai', 1)
            ->assertJsonPath('data.jumlah_belum_dinilai', 1)
            ->assertJsonPath('data.sumber_skor_final', 'manual')
            ->assertJsonPath('data.butir_di_bawah_target', []); // butir belum dinilai TIDAK boleh masuk ke list ini

        $rincian = collect($response->json('data.rincian_kriteria'))
            ->flatMap(fn (array $kriteria) => $kriteria['indikator'])
            ->keyBy('kode_indikator');

        $this->assertNull($rincian['IND-A.2']['skor_rubrik']);
        $this->assertNull($rincian['IND-A.2']['skor_terbobot']);
        $this->assertNull($rincian['IND-A.2']['skor_manual']);
        $this->assertSame('belum_dinilai', $rincian['IND-A.2']['status']);
        $this->assertNull($rincian['IND-A.2']['sumber_skor']);
    }

    /**
     * Uji Kasus 7: Butir yang dinilai dengan skor <= 2 masuk ke dalam daftar butir di bawah target.
     */
    public function test_items_with_score_le_2_included_in_under_target_list(): void
    {
        [$project, $instrumen] = $this->createBaseProject();

        $indRendah = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-RENDAH', 5.00);
        $indTinggi = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-TINGGI', 5.00);

        $rubrik2 = Rubrik::where('id_indikator', $indRendah->id)->where('skor', 2)->first();
        $rubrik4 = Rubrik::where('id_indikator', $indTinggi->id)->where('skor', 4)->first();

        SelfAssessment::create([
            'id_project' => $project->id,
            'id_indikator' => $indRendah->id,
            'id_rubrik' => $rubrik2->id,
            'catatan_reviewer' => 'Dokumen belum lengkap',
        ]);

        SelfAssessment::create([
            'id_project' => $project->id,
            'id_indikator' => $indTinggi->id,
            'id_rubrik' => $rubrik4->id,
        ]);

        $token = $this->generateToken('ADMINISTRATOR');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/projects/{$project->id}/review-summary");

        $response->assertStatus(200);

        $underTarget = $response->json('data.butir_di_bawah_target');
        $this->assertCount(1, $underTarget);
        $this->assertEquals('IND-RENDAH', $underTarget[0]['kode_indikator']);
        $this->assertEquals(2, $underTarget[0]['skor_rubrik']);
        $this->assertEquals(2.5, (float) $underTarget[0]['skor_terbobot']); // 5 × (2/4)
        $this->assertEquals('Dokumen belum lengkap', $underTarget[0]['catatan_reviewer']);
    }

    /**
     * Uji Kasus 8: Endpoint PUT /api/v1/self-assessment/{id}/penjelasan-prodi hanya dapat diakses Kaprodi dan Administrator.
     */
    public function test_penjelasan_prodi_endpoint_authorization_and_update(): void
    {
        [$project, $instrumen] = $this->createBaseProject();
        $ind = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-A.1', 5.00);
        $rubrik2 = Rubrik::where('id_indikator', $ind->id)->where('skor', 2)->first();

        $assessment = SelfAssessment::create([
            'id_project' => $project->id,
            'id_indikator' => $ind->id,
            'id_rubrik' => $rubrik2->id,
            'catatan_reviewer' => 'Perlu bukti tambahan kerjasama DUDI.',
        ]);

        $kaprodiToken = $this->generateToken('KAPRODI');
        $reviewerToken = $this->generateToken('REVIEWER');
        $adminToken = $this->generateToken('ADMINISTRATOR');

        // 1. Role REVIEWER ditolak (403 Forbidden)
        $this->withHeader('Authorization', 'Bearer '.$reviewerToken)
            ->putJson("/api/v1/self-assessment/{$assessment->id}/penjelasan-prodi", [
                'tanggapan_kaprodi' => 'Tanggapan reviewer tidak diizinkan',
            ])
            ->assertStatus(403);

        // 2. Role KAPRODI berhasil memperbarui tanggapan (200 OK)
        $responseKaprodi = $this->withHeader('Authorization', 'Bearer '.$kaprodiToken)
            ->putJson("/api/v1/self-assessment/{$assessment->id}/penjelasan-prodi", [
                'tanggapan_kaprodi' => 'Bukti MoA dan dokumentasi magang terlampir pada Google Drive prodi.',
            ]);

        $responseKaprodi->assertStatus(200)
            ->assertJsonPath('data.tanggapan_kaprodi', 'Bukti MoA dan dokumentasi magang terlampir pada Google Drive prodi.');

        $this->assertDatabaseHas('self_assessment', [
            'id' => $assessment->id,
            'tanggapan_kaprodi' => 'Bukti MoA dan dokumentasi magang terlampir pada Google Drive prodi.',
        ]);

        // 3. Role ADMINISTRATOR juga berhasil mengupdate tanggapan prodi
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->putJson("/api/v1/self-assessment/{$assessment->id}/penjelasan-prodi", [
                'tanggapan_kaprodi' => 'Update resmi dari admin/kaprodi.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.tanggapan_kaprodi', 'Update resmi dari admin/kaprodi.');
    }

    /**
     * Uji Kasus 9: storeOrUpdate() di SelfAssessmentController menghitung skor terbobot otomatis melalui ScoringCalculationService.
     */
    public function test_store_or_update_calculates_skor_terbobot_via_service(): void
    {
        [$project, $instrumen] = $this->createBaseProject();
        $ind = $this->createIndikatorWithRubriks($instrumen, 'B', 'B.1', 'IND-B.1', 3.50);
        $rubrik3 = Rubrik::where('id_indikator', $ind->id)->where('skor', 3)->first();

        // Role REVIEWER ditolak 403 Forbidden
        $reviewerToken = $this->generateToken('REVIEWER');
        $this->withHeader('Authorization', 'Bearer '.$reviewerToken)
            ->postJson('/api/v1/self-assessment', [
                'id_project' => $project->id,
                'id_indikator' => $ind->id,
                'id_rubrik' => $rubrik3->id,
            ])
            ->assertStatus(403);

        $token = $this->generateToken('KAPRODI');

        // Submit assessment: skor terbobot otomatis = 3.50 × (3/4) = 2.63
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/self-assessment', [
                'id_project' => $project->id,
                'id_indikator' => $ind->id,
                'id_rubrik' => $rubrik3->id,
                'catatan_reviewer' => 'Pelaksanaan PPEPP sudah terdokumentasi dengan baik.',
                'reviewer_id' => 10,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.skor_terbobot', '2.63')
            ->assertJsonPath('data.id_rubrik', $rubrik3->id);

        $this->assertDatabaseHas('self_assessment', [
            'id_project' => $project->id,
            'id_indikator' => $ind->id,
            'id_rubrik' => $rubrik3->id,
            'skor_terbobot' => 2.63,
        ]);
    }

    /**
     * Uji Kasus 10: Endpoint GET /api/v1/projects/{id}/review-summary dapat diakses seluruh role resmi dan menolak unauthenticated.
     */
    public function test_review_summary_accessible_by_all_authenticated_roles_and_rejects_unauthenticated(): void
    {
        [$project] = $this->createBaseProject();

        // 1. Tanpa token otentikasi -> 401 Unauthenticated
        $this->getJson("/api/v1/projects/{$project->id}/review-summary")
            ->assertStatus(401);

        // 2. Role aktif (ADMINISTRATOR, KAPRODI, DOSEN) dapat mengakses (200 OK)
        foreach (['ADMINISTRATOR', 'KAPRODI', 'DOSEN'] as $role) {
            $token = $this->generateToken($role);

            $this->withHeader('Authorization', 'Bearer '.$token)
                ->getJson("/api/v1/projects/{$project->id}/review-summary")
                ->assertStatus(200)
                ->assertJsonPath('success', true);
        }

        // 3. Role REVIEWER ditolak (403 Forbidden)
        $reviewerToken = $this->generateToken('REVIEWER');
        $this->withHeader('Authorization', 'Bearer '.$reviewerToken)
            ->getJson("/api/v1/projects/{$project->id}/review-summary")
            ->assertStatus(403);
    }

    /**
     * Uji Kasus 11: butir ber-API yang belum dinilai TIDAK memakai skor default.
     * Total hanya berasal dari penilaian manual; skor API tetap referensi read-only.
     */
    public function test_unassessed_api_indicator_never_uses_default_score_in_final_total(): void
    {
        [$project, $instrumen] = $this->createBaseProject();

        // Butir ber-API dinilai skor 4 (bobot 20.0 -> skor terbobot 20.0)
        $indData = $this->createIndikatorWithRubriks($instrumen, 'A', 'A.1', 'IND-A.1', 20.00);
        $rubrik4 = Rubrik::where('id_indikator', $indData->id)->where('skor', 4)->first();
        SelfAssessment::create([
            'id_project' => $project->id,
            'id_indikator' => $indData->id,
            'id_rubrik' => $rubrik4->id,
        ]);

        // Butir ber-API belum dinilai: default 3 (akan menjadi 3.0) TIDAK boleh dipakai.
        $butirDosen = $this->createIndikatorWithRubriks($instrumen, 'B', 'B.1', '2.2.A', 4.00);
        $butirDosen->update([
            'kode_butir' => '2.2.A',
            'deskripsi_indikator' => 'Butir 2.2.A: sarana dan rasio dosen tetap terhadap mahasiswa',
            'kategori_automasi' => 'skor_otomatis',
            'mode_skoring' => 'auto',
            'sumber_data' => ['Akademik (K1)', 'Tridharma (K2)'],
            'endpoint' => ['/api/dosen', '/api/v1/dosen/rasio'],
            'transformasi' => ['field_api' => ['rasio.total_dtps']],
        ]);

        // Kode D4 statis tidak boleh memicu simulasi pada instrumen Sarjana.
        $this->createIndikatorWithRubriks($instrumen, 'E', 'E.1', 'E.1.1', 5.00);

        $token = $this->generateToken('ADMINISTRATOR');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/projects/{$project->id}/review-summary");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_skor', 20)
            ->assertJsonPath('data.sumber_skor_final', 'manual')
            ->assertJsonPath('data.is_simulated', false)
            ->assertJsonCount(0, 'data.detail_simulasi')
            ->assertJsonPath('data.detail_referensi_api.0.kode_indikator', '2.2.A')
            ->assertJsonPath('data.detail_referensi_api.0.skor_referensi_api', null)
            ->assertJsonPath('data.detail_referensi_api.0.masuk_total', false);

        // Bukti eksplisit: total 23 (20 + default 3) tidak boleh muncul.
        $this->assertNotEquals(23.0, (float) $response->json('data.total_skor'));

        $rincian = collect($response->json('data.rincian_kriteria'))
            ->flatMap(fn (array $kriteria) => $kriteria['indikator'])
            ->keyBy('kode_indikator');

        $this->assertNull($rincian['2.2.A']['skor_rubrik']);
        $this->assertNull($rincian['2.2.A']['skor_terbobot']);
        $this->assertNull($rincian['2.2.A']['skor_manual']);
        $this->assertSame('belum_dinilai', $rincian['2.2.A']['status']);
        $this->assertTrue($rincian['2.2.A']['referensi_otomatis']['tersedia']);
        $this->assertFalse($rincian['2.2.A']['referensi_otomatis']['masuk_total']);

        $this->assertDatabaseCount('self_assessment', 1);
    }
}
