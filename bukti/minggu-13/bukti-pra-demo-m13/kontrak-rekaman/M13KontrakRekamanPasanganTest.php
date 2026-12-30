<?php

namespace Tests\Feature;

use App\Contracts\BaselineDirectory;
use App\Contracts\ProjectDirectory;
use App\Contracts\TaskDirectory;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\Support\LiveIntegration;
use Tests\TestCase;

/**
 * Pemeriksaan kontrak minggu 13 (sebelum demo): respons yang DIREKAM kelompok pasangan di repo mereka
 * diputar ulang ke adapter live E5. Ini bukan panggilan ke API nyata.
 *
 * Sumber berkas di tests/Fixtures/m13:
 * - d1-202604-B06a.json: D-1 main 8ecac02, bukti/minggu13/B-06a (29 Des 2026, server Vercel)
 * - e3-202604-planning-references.json: E-3 branch docs/bukti-minggu-13 893fe2c, DEMO-03B/server/10 (30 Des 2026)
 * - e3-4002-planning-references-kosong.json: E-3 893fe2c, DEMO-03C/server_C1 (30 Des 2026)
 * - e4-contoh-k04-01-deliverable-progress.json: E-4 main 2645940, docs/api/examples (contoh kontrak, bukan rekaman)
 */
class M13KontrakRekamanPasanganTest extends TestCase
{
    use LiveIntegration;
    use RefreshDatabase;

    private const P202604 = '01a2c114-6e16-75b5-aa9f-91065d29de55';

    private const P4002 = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    private const P4567 = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    // Akun uji F-1 untuk E5 (accountId F-1, bukan employeeId F-2).
    private const PM_UJI = '01929b4a-e567-73bb-8c78-6a7b8c9d0e14';

    private const TL = '01929b4a-c345-7199-bf56-4d5e6f708192';

    private const TW = '01929b4a-b234-7088-af45-3c4d5e6f7081';

    private function fixture(string $name): array
    {
        return json_decode(file_get_contents(base_path('tests/Fixtures/m13/'.$name)), true, flags: JSON_THROW_ON_ERROR);
    }

    private function asCaller(): void
    {
        $this->app['request']->headers->set('Authorization', 'Bearer f1-user-token');
    }

    private function liveE3AndE4(): void
    {
        config([
            'e5.modes.e3' => 'live', 'e5.live.e3.base_url' => 'http://e3.test/api/v1', 'e5.live.e3.token' => null,
            'e5.modes.e4' => 'live', 'e5.live.e4.base_url' => 'http://e4.test/api/v1',
        ]);
        foreach ([BaselineDirectory::class, TaskDirectory::class] as $abstract) {
            $this->app->forgetInstance($abstract);
        }
    }

    public function test_d1_202604_rekaman_29_des_dibaca_aktif_registered_dengan_anggota_dari_berkas(): void
    {
        $this->useLiveProjects([self::P202604 => [self::PM_UJI, self::TL, self::TW]]);
        Http::swap(new Factory);
        Http::fake(['d1.test/api/v1/projects/'.self::P202604 => Http::response($this->fixture('d1-202604-B06a.json'))]);
        $this->asCaller();

        $project = $this->app->make(ProjectDirectory::class)->find(self::P202604);

        $this->assertSame(self::P202604, $project->projectId);
        $this->assertSame('Implementasi Portal Integrasi Demo E2E M13', $project->name);
        $this->assertSame('REGISTERED', $project->d1Status);
        $this->assertTrue($project->active);
        $this->assertTrue($project->hasMember(self::PM_UJI));
        // pmEmployeeId D-1 (ID F-2) tidak dipakai E5 untuk keanggotaan.
        $this->assertFalse($project->hasMember('01929b4a-5f10-7a22-9d44-3c8f1b2e7a98'));
    }

    public function test_e3_202604_rekaman_30_des_diterima_9_item_tetapi_target_progres_kosong(): void
    {
        $this->liveE3AndE4();
        Http::swap(new Factory);
        Http::fake(['e3.test/api/v1/projects/'.self::P202604.'/planning-references' => Http::response($this->fixture('e3-202604-planning-references.json'))]);
        $this->asCaller();

        $baselines = $this->app->make(BaselineDirectory::class);
        $items = $baselines->forProject(self::P202604);
        $types = array_count_values(array_map(fn ($item) => $item->type, $items));
        ksort($types);

        $this->assertCount(9, $items);
        $this->assertSame(['DELIVERABLE' => 3, 'SCOPE' => 3, 'TIMELINE' => 3], $types);
        $this->assertSame(1, $items[0]->baselineVersion);
        $this->assertNull($baselines->targetProgress(self::P202604, CarbonImmutable::parse('2026-12-31')));
    }

    public function test_e3_4002_tanpa_baseline_approved_adalah_data_kosong_bukan_kegagalan(): void
    {
        $this->liveE3AndE4();
        Http::swap(new Factory);
        Http::fake(['e3.test/api/v1/projects/'.self::P4002.'/planning-references' => Http::response($this->fixture('e3-4002-planning-references-kosong.json'))]);
        $this->asCaller();

        $baselines = $this->app->make(BaselineDirectory::class);

        $this->assertSame([], $baselines->forProject(self::P4002));
        $this->assertNull($baselines->targetProgress(self::P4002, CarbonImmutable::parse('2026-12-31')));
    }

    public function test_contoh_kontrak_e4_k04_01_terbaca_sebagai_progres_aktual(): void
    {
        $this->liveE3AndE4();
        Http::swap(new Factory);
        Http::fake(['e4.test/api/v1/projects/'.self::P4567.'/deliverable-progress' => Http::response($this->fixture('e4-contoh-k04-01-deliverable-progress.json'))]);
        $this->asCaller();

        $this->assertSame(33.33, $this->app->make(TaskDirectory::class)->actualProgress(self::P4567));
    }
}
