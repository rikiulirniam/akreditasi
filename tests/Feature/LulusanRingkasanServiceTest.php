<?php

namespace Tests\Feature;

use App\Services\External\ProdiApiService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LulusanRingkasanServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        Http::fake([
            '*/api/prodi*' => Http::response(['success' => true, 'data' => []]),
        ]);
    }

    public function test_it_normalizes_lulusan_ringkasan_from_academic_api(): void
    {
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

        $result = app(ProdiApiService::class)->getLulusanRingkasan(202, 2026, 'lulusan-success-token');

        $this->assertSame(412, $result['total']);
        $this->assertSame(2.5, $result['waktu_tunggu_bulan']);
        $this->assertSame('82%', $result['kesesuaian_bidang']);
        $this->assertSame(78, $result['bekerja']);
        $this->assertSame(91, $result['tepat_waktu']);
        $this->assertTrue($result['_meta']['available']);
        $this->assertFalse($result['_meta']['is_simulation']);
        $this->assertSame('akademik:/api/lulusan/ringkasan', $result['_meta']['source']);

        Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'GET'
            && str_contains($request->url(), '/api/lulusan/ringkasan')
            && (string) $request->data()['id_prodi'] === '202'
            && (string) $request->data()['tahun'] === '2026');
    }

    public function test_it_keeps_pending_when_ringkasan_is_not_available(): void
    {
        Http::fake([
            '*/api/prodi*' => Http::response(['success' => true, 'data' => []]),
            '*/api/lulusan/ringkasan*' => Http::response(['success' => false], 503),
        ]);

        $result = app(ProdiApiService::class)->getLulusanRingkasan(202, 2026, 'lulusan-error-token');

        $this->assertNull($result['total']);
        $this->assertNull($result['waktu_tunggu_bulan']);
        $this->assertFalse($result['_meta']['available']);
        $this->assertFalse($result['_meta']['is_simulation']);
    }
}
