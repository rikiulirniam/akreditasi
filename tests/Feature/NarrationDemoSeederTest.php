<?php

namespace Tests\Feature;

use App\Models\Instrumen;
use App\Models\Kriteria;
use App\Models\NarasiSubkriteria;
use App\Models\ProjectAkreditasi;
use App\Models\Subkriteria;
use App\Models\TemplateNarasiSubkriteria;
use App\Models\VersiInstrumen;
use App\Services\External\DosenApiService;
use App\Services\External\ProdiApiService;
use App\Services\External\TridharmaApiService;
use App\Services\JwtService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class NarrationDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_supports_project_dropdown_narration_and_data_status_end_to_end(): void
    {
        $this->seed(DatabaseSeeder::class);

        $project = ProjectAkreditasi::query()
            ->where('nama_project', 'Akreditasi Program Studi Sarjana Terapan Rekayasa Perangkat Lunak 2026')
            ->firstOrFail();
        $instrument = Instrumen::query()
            ->where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
            ->firstOrFail();
        $criteria = Kriteria::query()->where('id_instrumen', $instrument->id)->get();

        $this->assertNotEmpty($criteria);
        $this->assertSame(
            0,
            $criteria->filter(fn (Kriteria $criterion): bool => $criterion->subkriteria()->doesntExist())->count()
        );
        $this->assertTrue((bool) DB::table('versi_instrumen_jenjang')
            ->where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->value('status_aktif'));

        $archivedVersion = VersiInstrumen::query()->where('nomor_versi', '2.0')->firstOrFail();
        $this->assertTrue(Instrumen::query()
            ->where('id_versi_instrumen', $archivedVersion->id)
            ->where('id_jenjang', $project->id_jenjang)
            ->exists());
        $this->assertFalse((bool) DB::table('versi_instrumen_jenjang')
            ->where('id_versi_instrumen', $archivedVersion->id)
            ->where('id_jenjang', $project->id_jenjang)
            ->value('status_aktif'));

        $templateCount = TemplateNarasiSubkriteria::count();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($templateCount, TemplateNarasiSubkriteria::count());

        $subkriteria = Subkriteria::query()
            ->whereHas('kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->where('kode_subkriteria', 'C.2.2')
            ->firstOrFail();

        $this->assertDatabaseHas('template_narasi_subkriteria', [
            'id_subkriteria' => $subkriteria->id,
            'kategori_data' => 'dosen',
        ]);

        $dosen = Mockery::mock(DosenApiService::class);
        $dosen->shouldReceive('getAllDosen')->andReturn([
            ['id_prodi' => 202, 'nama' => 'Dosen Demo', 'pendidikan_terakhir' => 'S2'],
        ]);
        $dosen->shouldReceive('getDtpsProfile')->andReturn([
            'total_dosen' => 1,
            'total_s3_doktor' => 0,
            'dosen_tersertifikasi' => 0,
            '_meta' => ['source' => 'fallback', 'available' => false, 'is_simulation' => true],
        ]);
        $dosen->shouldReceive('getRasioDosenMahasiswa')->andReturn([]);
        $this->app->instance(DosenApiService::class, $dosen);

        $prodi = Mockery::mock(ProdiApiService::class);
        $prodi->shouldReceive('getProdiById')->andReturn([
            'id' => 202,
            'kode_prodi' => 'RPL-DEMO',
            'nama_prodi' => 'Rekayasa Perangkat Lunak (Demo)',
            'nama_perguruan_tinggi' => 'Perguruan Tinggi Demo',
            'is_simulation' => true,
        ]);
        $prodi->shouldReceive('getMahasiswaAktifSummary')->andReturn([
            'total_aktif' => 345,
            '_meta' => ['source' => 'fallback', 'available' => false, 'is_simulation' => true],
        ]);
        $prodi->shouldReceive('getLulusanRingkasan')->andReturn([
            'total' => null,
            'waktu_tunggu_bulan' => null,
            'kesesuaian_bidang' => null,
            'bekerja' => null,
            'tepat_waktu' => null,
            '_meta' => [
                'source' => 'akademik:/api/lulusan/ringkasan',
                'available' => false,
                'is_simulation' => false,
            ],
        ]);
        $this->app->instance(ProdiApiService::class, $prodi);

        $tridharma = Mockery::mock(TridharmaApiService::class);
        $tridharma->shouldReceive('getSummary')->andReturn([
            'penelitian' => ['total_kegiatan' => 42, 'melibatkan_mahasiswa' => 35],
            '_meta' => [
                'source' => 'fallback',
                'available' => false,
                'is_simulation' => true,
                'sources' => [
                    'penelitian' => ['source' => 'fallback:penelitian', 'available' => false, 'is_simulation' => true],
                    'pkm' => ['source' => 'fallback:pkm', 'available' => false, 'is_simulation' => true],
                    'hibah' => ['source' => 'fallback:hibah', 'available' => false, 'is_simulation' => true],
                    'publikasi' => ['source' => 'fallback:publikasi', 'available' => false, 'is_simulation' => true],
                    'hki' => ['source' => 'fallback:hki', 'available' => false, 'is_simulation' => true],
                    'kerjasama' => ['source' => 'fallback:kerjasama', 'available' => false, 'is_simulation' => true],
                ],
            ],
        ]);
        $this->app->instance(TridharmaApiService::class, $tridharma);

        $token = app(JwtService::class)->generateToken([
            'sub' => '20',
            'nama' => 'Kaprodi Demo',
            'email' => 'kaprodi-demo@example.test',
            'role' => 'KAPRODI',
            'permissions' => ['*'],
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/projects/'.$project->id.'/composite-overview')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.profil_project.id', $project->id)
            ->assertJsonPath('data.profil_project.id_instrumen', $instrument->id)
            ->assertJsonPath('data.profil_project.program_studi.nama_perguruan_tinggi', 'Perguruan Tinggi Demo')
            ->assertJsonStructure(['data' => ['progress' => ['kriteria']]]);

        $criteriaResponse = $this->withToken($token)
            ->getJson('/api/v1/master/kriteria?id_instrumen='.$instrument->id)
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertNotEmpty($criteriaResponse->json('data'));

        $subcriteriaResponse = $this->withToken($token)
            ->getJson('/api/v1/master/subkriteria?id_kriteria='.$subkriteria->id_kriteria)
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertContains(
            $subkriteria->id,
            collect($subcriteriaResponse->json('data'))->pluck('id')->all()
        );

        $templatePath = '/api/v1/projects/'.$project->id.'/subkriteria/'.$subkriteria->id.'/narasi-template';
        $this->withToken($token)
            ->getJson($templatePath)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status_ketersediaan_data', 'Data simulasi - belum terverifikasi')
            ->assertJsonPath('data.is_simulasi', true)
            ->assertJsonPath('data.sumber_data_detail.status', 'simulasi')
            ->assertJsonPath('data.data.jumlah_dosen_homebase', 1)
            ->assertJsonPath(
                'data.narasi',
                '[DATA SIMULASI - BELUM TERVERIFIKASI] Program Studi Rekayasa Perangkat Lunak (Demo) memiliki 1 dosen homebase, termasuk 0 dosen berkualifikasi doktor dan 0 dosen tersertifikasi. Data mahasiswa aktif berjumlah 345 dengan rasio mahasiswa per dosen 345.'
            );

        $savedNarrative = 'Narasi demo yang diedit Kaprodi dan siap ditinjau kembali.';
        $narrationPath = '/api/v1/projects/'.$project->id.'/subkriteria/'.$subkriteria->id.'/narasi';
        $this->withToken($token)
            ->putJson($narrationPath, ['narasi' => $savedNarrative])
            ->assertOk()
            ->assertJsonPath('data.narasi', $savedNarrative)
            ->assertJsonPath('data.data_agregasi', null);

        $this->seed(DatabaseSeeder::class);
        $this->assertSame($savedNarrative, NarasiSubkriteria::query()
            ->where('id_project', $project->id)
            ->where('id_subkriteria', $subkriteria->id)
            ->value('narasi'));

        $this->withToken($token)
            ->getJson($templatePath)
            ->assertOk()
            ->assertJsonPath('data.narasi', $savedNarrative);

        $this->withToken($token)
            ->getJson('/api/v1/projects/'.$project->id.'/data-summary')
            ->assertOk()
            ->assertJsonPath('data.sumber_data.mahasiswa.status', 'simulasi')
            ->assertJsonPath('data.sumber_data.prestasi.status', 'belum_tersedia')
            ->assertJsonPath('data.sumber_data.penelitian.status', 'simulasi')
            ->assertJsonPath('data.meta.is_simulation', true)
            ->assertJsonFragment(['akademik:/api/tracer-study']);
    }

    public function test_partial_tridharma_response_keeps_missing_statistics_unavailable(): void
    {
        config(['services.external.tridharma_url' => 'https://tridharma.test/api']);
        Cache::flush();
        Http::fake([
            'https://tridharma.test/api/kegiatan' => Http::response([
                'data' => [['id_jenis_kegiatan' => 1]],
            ]),
            'https://tridharma.test/api/luaran' => Http::response([], 503),
            'https://tridharma.test/api/kerja-sama' => Http::response(['data' => []]),
        ]);

        $summary = app(TridharmaApiService::class)->getSummary();

        $this->assertSame(1, $summary['penelitian']['total_kegiatan']);
        $this->assertNull($summary['publikasi']['jurnal_internasional_scopus']);
        $this->assertNull($summary['hki']['paten_terdaftar']);
        $this->assertFalse($summary['_meta']['sources']['publikasi']['available']);
        $this->assertFalse($summary['_meta']['sources']['hibah']['available']);
        $this->assertSame(0, $summary['kerjasama_dudika_aktif']);
    }
}
