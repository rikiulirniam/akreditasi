<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\Akreditasi\DataSummaryController;
use App\Models\Instrumen;
use App\Models\JenisInstrumen;
use App\Models\Jenjang;
use App\Models\LembagaAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Models\VersiInstrumen;
use App\Services\External\DosenApiService;
use App\Services\External\TridharmaApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class DataSummaryLulusanIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.external.akademik_url' => 'https://akademik.test/api']);

        Http::fake([
            '*/api/prodi*' => Http::response(['success' => true, 'data' => []]),
            '*/api/lulusan/ringkasan*' => Http::response([
                'success' => true,
                'data' => [
                    'total_lulusan' => 412,
                    'rata_rata_masa_tunggu_bulan' => 2.5,
                    'persentase_sesuai_bidang' => '82%',
                    'persentase_bekerja' => 78,
                    'persentase_lulus_tepat_waktu' => 91,
                ],
            ]),
        ]);
    }

    public function test_data_summary_memakai_ringkasan_lulusan_dan_tidak_menandainya_pending(): void
    {
        $project = $this->makeProject();

        $dosen = Mockery::mock(DosenApiService::class);
        $dosen->shouldReceive('getDtpsProfile')->andReturn([
            'total_dosen' => 23,
            '_meta' => ['source' => 'api', 'available' => true, 'is_simulation' => false],
        ]);
        $this->app->instance(DosenApiService::class, $dosen);

        $tridharma = Mockery::mock(TridharmaApiService::class);
        $tridharma->shouldReceive('getSummary')->andReturn([
            'penelitian' => ['total_kegiatan' => 42],
            '_meta' => [
                'source' => 'api',
                'available' => true,
                'is_simulation' => false,
                'sources' => [],
                'pending' => ['api:pendanaan kegiatan'],
            ],
        ]);
        $this->app->instance(TridharmaApiService::class, $tridharma);

        $response = app(DataSummaryController::class)->show($project->id);
        $data = $response->getData(true)['data'];

        $this->assertSame(412, $data['lulusan']['total']);
        $this->assertSame(2.5, $data['lulusan']['waktu_tunggu_bulan']);
        $this->assertSame('82%', $data['lulusan']['kesesuaian_bidang']);
        $this->assertSame(78, $data['lulusan']['bekerja']);
        $this->assertSame(91, $data['lulusan']['tepat_waktu']);
        $this->assertSame('api', $data['sumber_data']['lulusan']['status']);
        $this->assertSame('akademik:/api/lulusan/ringkasan', $data['sumber_data']['lulusan']['source']);
        $this->assertNotContains('akademik:/api/lulusan', $data['meta']['pending']);
        $this->assertContains('akademik:/api/tracer-study', $data['meta']['pending']);
        $this->assertContains('akademik:/api/prestasi', $data['meta']['pending']);
        $this->assertContains('api:pendanaan kegiatan', $data['meta']['pending']);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/api/lulusan/ringkasan')
            && (string) $request->data()['id_prodi'] === '202'
            && (string) $request->data()['tahun'] === '2026');
    }

    private function makeProject(): ProjectAkreditasi
    {
        $institution = LembagaAkreditasi::create(['nama_lembaga' => 'LAM-INFOKOM']);
        $version = VersiInstrumen::create([
            'id_lembaga' => $institution->id,
            'nomor_versi' => '2.1',
            'tanggal_berlaku' => '2026-01-25',
            'status_aktif' => true,
        ]);
        $jenjang = Jenjang::create(['nama_jenjang' => 'Sarjana Terapan']);
        $jenis = JenisInstrumen::create(['nama_jenis' => 'Instrumen APS untuk Status Terakreditasi Unggul']);
        Instrumen::create([
            'id_versi_instrumen' => $version->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenis->id,
        ]);

        return ProjectAkreditasi::create([
            'id_prodi' => 202,
            'id_versi_instrumen' => $version->id,
            'id_jenjang' => $jenjang->id,
            'id_jenis_instrumen' => $jenis->id,
            'nama_project' => 'Akreditasi TRK 2026',
            'tahun_target_submit' => 2026,
            'status_project' => 'Draft',
        ]);
    }
}
