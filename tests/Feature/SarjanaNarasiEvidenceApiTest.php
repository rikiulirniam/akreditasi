<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\MappingTimAkreditasi;
use App\Models\NarasiIndikator;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use App\Models\VersiInstrumen;
use App\Services\JwtService;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Kontrak narasi PIC dan evidence API untuk instrumen Sarjana LAM-INFOKOM 2.1.
 */
class SarjanaNarasiEvidenceApiTest extends TestCase
{
    use RefreshDatabase;

    private const KODE_BUTIR = '2.1.B';

    private const ID_PRODI = 101;

    private const USER_KAPRODI = 20;

    private const USER_PIC = 55;

    private const USER_TANPA_PENUGASAN = 77;

    private string $kaprodiToken;

    private string $dosenPicToken;

    private string $dosenTanpaPenugasanToken;

    private ProjectAkreditasi $project;

    private Indikator $indikator;

    private VersiInstrumen $versi;

    private Jenjang $jenjang;

    private JenisInstrumen $jenisInstrumen;

    /**
     * Menyiapkan instrument 2.1, project Sarjana, dan token JWT deterministik.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->fakeExternalApis();
        $this->seed(SarjanaLamInfokomSeeder::class);

        $this->kaprodiToken = $this->makeToken(self::USER_KAPRODI, 'KAPRODI', 'Kaprodi Sarjana');
        $this->dosenPicToken = $this->makeToken(self::USER_PIC, 'DOSEN', 'Dosen PIC');
        $this->dosenTanpaPenugasanToken = $this->makeToken(self::USER_TANPA_PENUGASAN, 'DOSEN', 'Dosen Biasa');

        $this->versi = VersiInstrumen::query()->where('nomor_versi', '2.1')->firstOrFail();
        $this->jenjang = Jenjang::query()->where('nama_jenjang', 'Sarjana')->firstOrFail();
        $this->jenisInstrumen = JenisInstrumen::query()
            ->where('nama_jenis', 'Instrumen APS untuk Status Terakreditasi Unggul')
            ->firstOrFail();

        $this->project = ProjectAkreditasi::create([
            'id_prodi' => self::ID_PRODI,
            'id_versi_instrumen' => $this->versi->id,
            'id_jenjang' => $this->jenjang->id,
            'id_jenis_instrumen' => $this->jenisInstrumen->id,
            'nama_project' => 'Akreditasi Program Studi Sarjana '.now()->year,
            'tahun_target_submit' => now()->year,
            'status_project' => 'Draft',
        ]);

        $this->indikator = Indikator::query()->where('kode_butir', self::KODE_BUTIR)->firstOrFail();
        $this->assignDosen(self::USER_PIC, 'PIC');
    }

    /**
     * Template butir mengembalikan kalimat beku, aspek, status evidence, dan hak edit PIC.
     */
    public function test_narasi_template_contract_marks_auto_sentence_readonly(): void
    {
        $narasi = $this->createNarasi('Kalimat otomatis yang dibekukan.', null);
        $templatePath = $this->templatePath();

        $response = $this->withToken($this->kaprodiToken)
            ->getJson($templatePath)
            ->assertOk()
            ->assertJsonPath('data.id_project', $this->project->id)
            ->assertJsonPath('data.id_indikator', $this->indikator->id)
            ->assertJsonPath('data.kode_butir', self::KODE_BUTIR)
            ->assertJsonPath('data.kalimat_otomatis', 'Kalimat otomatis yang dibekukan.')
            ->assertJsonPath('data.narasi_pic', null)
            ->assertJsonPath('data.narasi_lengkap', 'Kalimat otomatis yang dibekukan.')
            ->assertJsonPath('data.is_locked', true)
            ->assertJsonPath('data.can_edit.kalimat_otomatis', false)
            ->assertJsonPath('data.can_edit.narasi_pic', true)
            ->assertJsonPath('data.can_edit.link_evidence_api', false)
            ->assertJsonPath('data.status_evidence', 'Belum Terunggah');

        $this->assertNotEmpty($response->json('data.aspek'));
        $this->assertNotEmpty($response->json('data.syarat_unggul'));
        $this->assertIsInt($response->json('data.kelengkapan_aspek.total'));
        $this->assertIsInt($response->json('data.kelengkapan_aspek.terpenuhi'));
        $this->assertArrayHasKey('persentase_kelengkapan_data', $response->json('data.kelengkapan_aspek'));
        $this->assertArrayHasKey('persentase_kelengkapan_indikator', $response->json('data.kelengkapan_aspek'));
        $this->assertArrayHasKey('syarat_unggul_terpenuhi', $response->json('data.kelengkapan_aspek'));

        $this->createPicEvidence('https://example.test/evidence/pic');
        $this->withToken($this->kaprodiToken)
            ->getJson($templatePath)
            ->assertOk()
            ->assertJsonPath('data.status_evidence', 'Terunggah')
            ->assertJsonPath('data.has_bukti', true);

        $this->assertSame('Kalimat otomatis yang dibekukan.', $narasi->fresh()->kalimat_otomatis);
    }

    /**
     * PUT narasi menyimpan narasi PIC, bukti PIC, dan catatan revisi tanpa mengubah kalimat otomatis.
     */
    public function test_pic_narrative_update_is_persisted_without_touching_auto_sentence(): void
    {
        $narasi = $this->createNarasi('Kalimat otomatis yang dibekukan.', null);
        $generatedAt = $narasi->generated_at?->toISOString();
        $snapshot = $narasi->data_snapshot;

        $this->withToken($this->dosenPicToken)
            ->putJson($this->narasiPath(), [
                'narasi_pic' => ' Narasi PIC hasil editing. ',
                'link_evidence' => 'https://example.test/evidence/pic',
                'catatan_revisi' => 'Menambahkan bukti pendukung.',
            ])
            ->assertOk()
            ->assertJsonPath('data.kalimat_otomatis', 'Kalimat otomatis yang dibekukan.')
            ->assertJsonPath('data.narasi_pic', 'Narasi PIC hasil editing.')
            ->assertJsonPath('data.narasi_lengkap', "Kalimat otomatis yang dibekukan.\nNarasi PIC hasil editing.")
            ->assertJsonPath('data.catatan_revisi', 'Menambahkan bukti pendukung.');

        $narasi->refresh();
        $this->assertSame('Kalimat otomatis yang dibekukan.', $narasi->kalimat_otomatis);
        $this->assertSame('Narasi PIC hasil editing.', $narasi->narasi_pic);
        $this->assertSame('Menambahkan bukti pendukung.', $narasi->catatan_revisi);
        $this->assertSame($generatedAt, $narasi->generated_at?->toISOString());
        $this->assertSame($snapshot, $narasi->data_snapshot);
        $this->assertSame('Dosen PIC', $narasi->disunting_oleh);

        $this->assertDatabaseHas('project_indicator_evidence', [
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
            'link_evidence' => 'https://example.test/evidence/pic',
        ]);
    }

    /**
     * Kalimat otomatis ditolak 409, payload invalid 422, dan dosen tanpa penugasan 403.
     */
    public function test_immutable_payload_validation_and_assignment_authorization(): void
    {
        $narasi = $this->createNarasi('Kalimat otomatis yang dibekukan.', null);

        $this->withToken($this->kaprodiToken)
            ->putJson($this->narasiPath(), [
                'kalimat_otomatis' => 'Upaya menimpa kalimat otomatis.',
                'narasi_pic' => 'Narasi PIC.',
            ])
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertSame('Kalimat otomatis yang dibekukan.', $narasi->fresh()->kalimat_otomatis);

        $this->withToken($this->kaprodiToken)
            ->putJson($this->narasiPath(), ['narasi_pic' => ['bukan', 'string']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['narasi_pic']);

        $this->withToken($this->dosenTanpaPenugasanToken)
            ->putJson($this->narasiPath(), ['narasi_pic' => 'Narasi dosen tanpa penugasan.'])
            ->assertForbidden();

        $this->assertSame(1, NarasiIndikator::query()->count());
        $this->assertNull($narasi->fresh()->narasi_pic);
    }

    /**
     * Tulisan PIC tidak pernah menimpa evidence API yang immutable.
     */
    public function test_pic_evidence_writes_keep_api_evidence_intact(): void
    {
        $api = $this->createApiEvidence([
            'data' => ['nama_program_studi' => 'S1 Informatika'],
            'available' => true,
        ], 'sha256:api-awal');

        $this->withToken($this->dosenPicToken)
            ->putJson($this->narasiPath(), [
                'narasi_pic' => 'Narasi PIC dengan bukti.',
                'link_evidence' => 'https://example.test/evidence/pic-dari-narasi',
            ])
            ->assertOk();

        $this->withToken($this->kaprodiToken)
            ->putJson($this->evidencePath(), ['link_evidence' => 'https://example.test/evidence/pic-dari-endpoint'])
            ->assertOk()
            ->assertJsonPath('data.sumber', ProjectIndicatorEvidence::SUMBER_PIC);

        $this->assertSame(2, ProjectIndicatorEvidence::query()
            ->where('id_project', $this->project->id)
            ->where('id_indikator', $this->indikator->id)
            ->count());

        $api->refresh();
        $this->assertSame('api', $api->sumber);
        $this->assertTrue($api->is_immutable);
        $this->assertSame('sha256:api-awal', $api->response_digest);
        $this->assertSame(['data' => ['nama_program_studi' => 'S1 Informatika'], 'available' => true], $api->api_snapshot);
        $this->assertSame('api:'.$this->project->id.':'.$this->indikator->id, $api->idempotency_key);
        $this->assertNull($api->refreshed_at);

        $pic = ProjectIndicatorEvidence::query()
            ->where('id_project', $this->project->id)
            ->where('id_indikator', $this->indikator->id)
            ->pic()
            ->firstOrFail();
        $this->assertSame('https://example.test/evidence/pic-dari-endpoint', $pic->link_evidence);
        $this->assertFalse($pic->is_immutable);
    }

    /**
     * Satu indikator bisa menyimpan banyak bukti PIC tanpa mengubah bukti API.
     */
    public function test_evidences_array_stores_many_pic_evidences(): void
    {
        $this->createNarasi('Kalimat otomatis yang dibekukan.', 'Narasi PIC.');
        $api = $this->createApiEvidence(['data' => ['nama_program_studi' => 'S1 Informatika'], 'available' => true], 'sha256:api-awal');
        $links = [
            'https://drive.google.com/drive/bukti-1',
            'https://drive.google.com/drive/bukti-2',
            'https://drive.google.com/drive/bukti-3',
        ];

        $response = $this->withToken($this->kaprodiToken)
            ->putJson($this->narasiPath(), [
                'narasi_pic' => ' Narasi PIC dengan banyak bukti. ',
                'evidences' => $links,
                'link_evidence' => $links[0],
            ])
            ->assertOk()
            ->assertJsonPath('data.narasi_pic', 'Narasi PIC dengan banyak bukti.')
            ->assertJsonPath('data.link_evidence_pic', $links[0]);

        $this->assertCount(3, $response->json('data.pic_evidences'));
        $this->assertCount(1, $response->json('data.api'));
        $this->assertCount(4, $response->json('data.evidences'));
        foreach ($links as $index => $link) {
            $this->assertSame($link, $response->json('data.pic_evidences.'.$index.'.link_evidence'));
            $this->assertSame($index + 1, $response->json('data.pic_evidences.'.$index.'.urutan'));
            $this->assertSame(self::USER_KAPRODI, $response->json('data.pic_evidences.'.$index.'.id_user'));
            $this->assertDatabaseHas('project_indicator_evidence', [
                'id_project' => $this->project->id,
                'id_indikator' => $this->indikator->id,
                'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
                'link_evidence' => $link,
                'urutan' => $index + 1,
            ]);
        }

        $api->refresh();
        $this->assertTrue($api->is_immutable);
        $this->assertSame('sha256:api-awal', $api->response_digest);
        $this->assertSame(1, ProjectIndicatorEvidence::query()->auto()->count());
    }

    /**
     * Mengganti evidences mempertahankan baris lama yang masih dipakai;
     * endpoint hapus hanya boleh menghapus bukti PIC, bukan bukti API.
     */
    public function test_replacing_and_deleting_pic_evidences_keeps_api_evidence_intact(): void
    {
        $api = $this->createApiEvidence(['data' => ['nama_program_studi' => 'S1 Informatika'], 'available' => true], 'sha256:api');
        $keep = $this->createPicEvidence('https://drive.google.com/drive/dipertahankan');
        $removed = $this->createPicEvidence('https://drive.google.com/drive/dihapus');

        $response = $this->withToken($this->kaprodiToken)
            ->putJson($this->narasiPath(), [
                'narasi_pic' => 'Narasi PIC.',
                'evidences' => [
                    'https://drive.google.com/drive/dipertahankan',
                    'https://drive.google.com/drive/baru-1',
                    'https://drive.google.com/drive/baru-2',
                ],
            ])
            ->assertOk();

        $this->assertCount(3, $response->json('data.pic_evidences'));
        $this->assertSame($keep->id, $response->json('data.pic_evidences.0.id'));
        $this->assertDatabaseMissing('project_indicator_evidence', ['id' => $removed->id]);
        $this->assertDatabaseHas('project_indicator_evidence', ['id' => $keep->id, 'urutan' => 1]);

        $baru = ProjectIndicatorEvidence::query()
            ->where('link_evidence', 'https://drive.google.com/drive/baru-1')
            ->firstOrFail();
        $deleteResponse = $this->withToken($this->kaprodiToken)
            ->deleteJson('/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikator->id.'/evidence/'.$baru->id)
            ->assertOk()
            ->assertJsonPath('data.sumber', ProjectIndicatorEvidence::SUMBER_PIC);
        $this->assertDatabaseMissing('project_indicator_evidence', ['id' => $baru->id]);
        $this->assertCount(2, $deleteResponse->json('data.pic_evidences'));

        $this->withToken($this->kaprodiToken)
            ->deleteJson('/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikator->id.'/evidence/'.$api->id)
            ->assertStatus(409);
        $this->assertDatabaseHas('project_indicator_evidence', ['id' => $api->id, 'sumber' => ProjectIndicatorEvidence::SUMBER_API]);
    }

    /**
     * Endpoint evidence menerima kumpulan tautan dan menolak evidences bukan array.
     */
    public function test_evidence_endpoint_accepts_many_links_and_rejects_invalid_array(): void
    {
        $this->withToken($this->kaprodiToken)
            ->putJson($this->evidencePath(), [
                'evidences' => [
                    'https://drive.google.com/drive/evidence-a',
                    'https://drive.google.com/drive/evidence-b',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.sumber', ProjectIndicatorEvidence::SUMBER_PIC)
            ->assertJsonCount(2, 'data.pic');

        $this->withToken($this->kaprodiToken)
            ->putJson($this->evidencePath(), ['evidences' => 'bukan-array'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['evidences']);

        $this->assertSame(2, ProjectIndicatorEvidence::query()->pic()->count());
    }

    /**
     * Refresh hanya mengubah snapshot/digest/refreshed_at evidence API.
     */
    public function test_refresh_updates_only_api_evidence_snapshot_and_digest(): void
    {
        $narasi = $this->createNarasi('Kalimat otomatis yang dibekukan.', 'Narasi PIC yang harus tetap ada.');
        $api = $this->createApiEvidence(['data' => ['lama' => true], 'available' => true], 'sha256:lama');
        $pic = $this->createPicEvidence('https://example.test/evidence/pic');
        $apiGeneratedAt = $api->generated_at?->toISOString();
        $narasiGeneratedAt = $narasi->generated_at?->toISOString();

        $response = $this->withToken($this->kaprodiToken)
            ->postJson('/api/v1/projects/'.$this->project->id.'/auto-evidence/refresh', [
                'id_indikator' => $this->indikator->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.project_id', $this->project->id)
            ->assertJsonPath('data.narasi_tidak_diubah', true);

        $refreshed = collect($response->json('data.refreshed') ?? [])
            ->firstWhere('id_indikator', $this->indikator->id);
        $this->assertNotNull($refreshed, 'Refresh harus memproses indikator yang diminta.');

        $api->refresh();
        $this->assertNotSame('sha256:lama', $api->response_digest);
        $this->assertStringStartsWith('sha256:', (string) $api->response_digest);
        $this->assertNotNull($api->refreshed_at);
        $this->assertSame($apiGeneratedAt, $api->generated_at?->toISOString());
        $this->assertSame('api:'.$this->project->id.':'.$this->indikator->id, $api->idempotency_key);
        $this->assertTrue($api->is_immutable);
        $this->assertArrayHasKey('data', $api->api_snapshot);
        $this->assertArrayNotHasKey('lama', $api->api_snapshot);

        $narasi->refresh();
        $this->assertSame('Kalimat otomatis yang dibekukan.', $narasi->kalimat_otomatis);
        $this->assertSame('Narasi PIC yang harus tetap ada.', $narasi->narasi_pic);
        $this->assertSame($narasiGeneratedAt, $narasi->generated_at?->toISOString());

        $pic->refresh();
        $this->assertSame('https://example.test/evidence/pic', $pic->link_evidence);
        $this->assertNull($pic->refreshed_at);
    }

    /**
     * Quick-create dua kali tidak menambah project dan tidak menduplikasi bukti per sumber.
     */
    public function test_quick_create_twice_is_idempotent_for_project_and_evidence(): void
    {
        $first = $this->withToken($this->kaprodiToken)
            ->postJson('/api/v1/projects/quick-create', ['id_prodi' => self::ID_PRODI]);

        $second = $this->withToken($this->kaprodiToken)
            ->postJson('/api/v1/projects/quick-create', ['id_prodi' => self::ID_PRODI]);

        $first->assertCreated();
        $second->assertCreated();
        $this->assertSame(
            $first->json('data.project_id'),
            $second->json('data.project_id'),
            'Quick-create berulang harus mengembalikan project yang sama.'
        );

        $projectId = (int) $first->json('data.project_id');
        $this->assertSame(1, ProjectAkreditasi::query()->where('id_prodi', self::ID_PRODI)->count());
        $this->assertSame(1, NarasiIndikator::query()
            ->where('id_project', $projectId)
            ->where('id_indikator', $this->indikator->id)
            ->count());

        $evidenceRows = ProjectIndicatorEvidence::query()
            ->where('id_project', $projectId)
            ->where('id_indikator', $this->indikator->id)
            ->get();
        $keys = $evidenceRows->map(fn (ProjectIndicatorEvidence $evidence): string => (string) $evidence->sumber)->all();
        $this->assertSame($keys, array_values(array_unique($keys)));
        $this->assertLessThanOrEqual(2, $evidenceRows->count());
    }

    /**
     * My-assignments mengikuti kontrak narasi dan evidence untuk PJ/PIC.
     */
    public function test_my_assignments_follows_narasi_evidence_contract(): void
    {
        $this->assignDosen(self::USER_PIC, 'PJ');
        $this->createNarasi('Kalimat otomatis yang dibekukan.', 'Narasi PIC pada butir ini.');
        $this->createApiEvidence(['data' => ['nama_program_studi' => 'S1 Informatika'], 'available' => true], 'sha256:api');
        $this->createPicEvidence('https://example.test/evidence/pic');

        $response = $this->withToken($this->dosenPicToken)
            ->getJson('/api/v1/dosen/my-assignments')
            ->assertOk()
            ->assertJsonPath('meta.id_user', (string) self::USER_PIC);

        $assignment = collect($response->json('data') ?? [])
            ->firstWhere('id_indikator', $this->indikator->id);
        $this->assertNotNull($assignment, 'Penugasan dosen pada butir 2.1.B harus dikembalikan.');

        $this->assertSame(self::KODE_BUTIR, $assignment['kode_butir']);
        $this->assertSame('Kalimat otomatis yang dibekukan.', $assignment['kalimat_otomatis']['teks']);
        $this->assertTrue($assignment['kalimat_otomatis']['is_locked']);
        $this->assertSame('Narasi PIC pada butir ini.', $assignment['narasi_pic']);
        $this->assertSame("Kalimat otomatis yang dibekukan.\nNarasi PIC pada butir ini.", $assignment['narasi_lengkap']);
        $this->assertSame('Otomatis + PIC', $assignment['status_narasi']);
        $this->assertSame('Terunggah', $assignment['status_evidence']);
        $this->assertArrayHasKey('total', $assignment['kelengkapan_aspek']);
        $this->assertArrayHasKey('persentase', $assignment['kelengkapan_aspek']);
        $this->assertFalse($assignment['can_edit']['kalimat_otomatis']);
        $this->assertTrue($assignment['can_edit']['narasi_pic']);
        $this->assertFalse($assignment['can_edit']['link_evidence_api']);
        $this->assertNotEmpty($assignment['evidence']['auto']);
        $this->assertNotEmpty($assignment['evidence']['pic']);
        $this->assertSame('api', $assignment['evidence']['auto'][0]['sumber']);
        $this->assertSame('pic', $assignment['evidence']['pic'][0]['sumber']);
    }

    /**
     * Role Dosen tidak boleh memanggil attach/refresh evidence otomatis.
     */
    public function test_dosen_cannot_attach_or_refresh_auto_evidence(): void
    {
        $this->withToken($this->dosenPicToken)
            ->postJson('/api/v1/projects/'.$this->project->id.'/auto-evidence/attach')
            ->assertForbidden();

        $this->withToken($this->dosenPicToken)
            ->postJson('/api/v1/projects/'.$this->project->id.'/auto-evidence/refresh', [
                'id_indikator' => $this->indikator->id,
            ])
            ->assertForbidden();
    }

    /**
     * Penugasan dibaca dari database memakai identitas token, termasuk id_user legacy
     * yang berbeda dari ID akun SSO.
     */
    public function test_my_assignments_resolves_legacy_mapping_user_id_from_token_identity(): void
    {
        $indikator = Indikator::query()
            ->where('kode_butir', 'like', '2.1.%')
            ->where('kode_butir', '!=', self::KODE_BUTIR)
            ->firstOrFail();

        $mapping = MappingTimAkreditasi::create([
            'id_project' => $this->project->id,
            'id_user' => 102,
            'id_indikator' => $indikator->id,
            'role' => 'PIC',
        ]);

        $token = $this->makeToken(999, 'DOSEN', 'Dua');

        $this->withToken($token)
            ->getJson('/api/v1/dosen/my-assignments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_mapping', $mapping->id)
            ->assertJsonPath('data.0.id_indikator', $indikator->id);
    }

    /**
     * ID akun yang sama dengan id_user mapping tetap menjadi identitas utama.
     */
    public function test_my_assignments_uses_token_id_when_mapping_id_matches(): void
    {
        $this->assignDosen(102, 'PIC');

        $token = $this->makeToken(102, 'DOSEN', 'Nama Tidak Dikenal');

        $this->withToken($token)
            ->getJson('/api/v1/dosen/my-assignments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_indikator', $this->indikator->id);
    }

    /**
     * Email pada token yang tervalidasi juga dipakai untuk mencari id_user legacy.
     */
    public function test_my_assignments_resolves_legacy_mapping_user_id_from_email(): void
    {
        $indikator = Indikator::query()
            ->where('kode_butir', 'like', '2.1.%')
            ->where('kode_butir', '!=', self::KODE_BUTIR)
            ->firstOrFail();

        $mapping = MappingTimAkreditasi::create([
            'id_project' => $this->project->id,
            'id_user' => 102,
            'id_indikator' => $indikator->id,
            'role' => 'PIC',
        ]);

        $token = $this->makeToken(999, 'DOSEN', 'Nama Tidak Dikenal', 'dua@example.test');

        $this->withToken($token)
            ->getJson('/api/v1/dosen/my-assignments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_mapping', $mapping->id);
    }

    /**
     * Membuat token JWT untuk peran dan pengguna tertentu.
     */
    private function makeToken(int $userId, string $role, string $nama, ?string $email = null): string
    {
        return app(JwtService::class)->generateToken([
            'sub' => (string) $userId,
            'nama' => $nama,
            'email' => $email ?? strtolower($role).'-'.$userId.'@example.test',
            'role' => $role,
            'permissions' => ['*'],
        ]);
    }

    private function templatePath(): string
    {
        return '/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikator->id.'/narasi-template';
    }

    private function narasiPath(): string
    {
        return '/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikator->id.'/narasi';
    }

    private function evidencePath(): string
    {
        return '/api/v1/projects/'.$this->project->id.'/indicators/'.$this->indikator->id.'/evidence';
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    private function createNarasi(string $kalimatOtomatis, ?string $narasiPic, ?array $snapshot = null): NarasiIndikator
    {
        return NarasiIndikator::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'kalimat_otomatis' => $kalimatOtomatis,
            'narasi_pic' => $narasiPic,
            'data_snapshot' => $snapshot ?? [
                'data' => ['nama_program_studi' => 'S1 Informatika'],
                'sources' => [],
                'available' => true,
                'is_simulation' => false,
            ],
            'source_fingerprint' => 'sha256:'.hash('sha256', $kalimatOtomatis),
            'generated_at' => now()->subDay(),
            'status_kalimat' => 'otomatis',
        ]);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function createApiEvidence(array $snapshot, string $digest): ProjectIndicatorEvidence
    {
        return ProjectIndicatorEvidence::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'sumber' => ProjectIndicatorEvidence::SUMBER_API,
            'link_evidence' => 'https://api.example.test/evidence',
            'endpoint' => ['akademik:/api/prodi/'.self::ID_PRODI],
            'request_params' => ['id_prodi' => self::ID_PRODI],
            'api_snapshot' => $snapshot,
            'response_digest' => $digest,
            'idempotency_key' => 'api:'.$this->project->id.':'.$this->indikator->id,
            'generated_at' => now()->subDay(),
            'refreshed_at' => null,
            'is_immutable' => true,
        ]);
    }

    private function createPicEvidence(string $link): ProjectIndicatorEvidence
    {
        return ProjectIndicatorEvidence::create([
            'id_project' => $this->project->id,
            'id_indikator' => $this->indikator->id,
            'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
            'link_evidence' => $link,
            'idempotency_key' => 'pic:'.$this->project->id.':'.$this->indikator->id,
            'is_immutable' => false,
        ]);
    }

    private function assignDosen(int $userId, string $role): void
    {
        MappingTimAkreditasi::create([
            'id_project' => $this->project->id,
            'id_user' => $userId,
            'id_indikator' => $this->indikator->id,
            'role' => $role,
        ]);
    }

    /**
     * Mengganti seluruh panggilan API eksternal dengan data deterministik lokal.
     */
    private function fakeExternalApis(): void
    {
        Http::preventStrayRequests();
        Http::fake(function (ClientRequest $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            return match (true) {
                str_contains($path, '/dosen/rasio') => Http::response([
                    'data' => ['jumlah_mahasiswa' => 120, 'rasio_mahasiswa_per_dosen' => 20],
                ]),
                str_ends_with($path, '/dosen') => Http::response([
                    'data' => [
                        ['id' => 1, 'id_prodi' => self::ID_PRODI, 'nama' => 'Dr. Satu', 'email' => 'satu@example.test', 'pendidikan_terakhir' => 'S3', 'nidn' => '001'],
                        ['id' => 2, 'id_prodi' => self::ID_PRODI, 'nama' => 'Dua', 'email' => 'dua@example.test', 'pendidikan_terakhir' => 'S2', 'nidn' => '002'],
                        ['id' => 3, 'id_prodi' => self::ID_PRODI, 'nama' => 'Tiga', 'email' => 'tiga@example.test', 'pendidikan_terakhir' => 'S2', 'nidn' => '003'],
                    ],
                ]),
                str_ends_with($path, '/prodi/'.self::ID_PRODI) => Http::response([
                    'id' => self::ID_PRODI,
                    'kode_prodi' => 'TRK',
                    'nama_prodi' => 'Teknologi Rekayasa Komputer',
                    'source' => 'api',
                ]),
                str_ends_with($path, '/prodi') => Http::response([
                    'data' => [
                        ['id' => self::ID_PRODI, 'kode_prodi' => 'TRK', 'nama_prodi' => 'Teknologi Rekayasa Komputer'],
                    ],
                ]),
                str_ends_with($path, '/mahasiswa') => Http::response(['total' => 120]),
                str_ends_with($path, '/mata-kuliah') => Http::response([
                    'data' => [
                        ['nama_mata_kuliah' => 'Algoritma dan Pemrograman'],
                        ['nama_mata_kuliah' => 'Jaringan Komputer'],
                        ['nama_mata_kuliah' => 'Matematika Diskrit'],
                        ['nama_mata_kuliah' => 'Proyek Capstone'],
                    ],
                ]),
                str_ends_with($path, '/kegiatan') => Http::response([
                    'data' => [
                        ['id_jenis_kegiatan' => 1, 'anggota' => [['id_mahasiswa' => 1]]],
                        ['id_jenis_kegiatan' => 2, 'anggota' => [['id_mahasiswa' => 2]]],
                    ],
                ]),
                str_ends_with($path, '/luaran') => Http::response([
                    'data' => [
                        ['jenis_luaran' => ['nama_jenis_luaran' => 'Jurnal Internasional Scopus']],
                    ],
                ]),
                str_ends_with($path, '/kerja-sama') => Http::response([
                    'data' => [['status' => 'Aktif']],
                ]),
                default => Http::response([]),
            };
        });
    }
}
