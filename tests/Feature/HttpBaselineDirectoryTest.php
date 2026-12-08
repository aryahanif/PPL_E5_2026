<?php

namespace Tests\Feature;

use App\Contracts\BaselineDirectory;
use App\Data\BaselineItem;
use App\Exceptions\ApiException;
use App\Integrations\Http\HttpBaselineDirectory;
use App\Models\ChangeRequest;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The real E-3 client: GET /projects/{projectId}/planning-references, E-3 contract v0.4.1. */
class HttpBaselineDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const A = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const SCOPE_ITEM = '01924b1e-7f32-7b01-8c01-111111111111';

    private const TIMELINE_ITEM = '01924b1e-7f32-7b01-8c01-333333333333';

    private const DELIVERABLE_ITEM = '01924b1e-7f32-7b01-8c01-222222222222';

    // Seeded data (mock F-1 / D-1 stay mock): a PENDING_ANALYSIS CR of project 14, and its TL.
    private const SEEDED_PROJECT = '019a0000-d101-7000-8000-000000000014';

    private const PENDING_CR = '019a0000-6666-7666-8666-000000000002';

    private const TL = '019a0000-f101-7000-8000-000000000042';

    private const PM = '019a0000-f101-7000-8000-000000000007';

    private const TW = '019a0000-f101-7000-8000-000000000091';

    protected function setUp(): void
    {
        parent::setUp();

        config(['e5.modes.e3' => 'live', 'e5.live.e3.base_url' => 'http://e3.test/api/v1', 'e5.live.e3.token' => null]);
        $this->app->forgetInstance(BaselineDirectory::class);
    }

    private function directory(): BaselineDirectory
    {
        return $this->app->make(BaselineDirectory::class);
    }

    private function asCaller(string $token = 'f1-user-token'): void
    {
        $this->app['request']->headers->set('Authorization', "Bearer {$token}");
    }

    /** Replace every earlier fake (Http::fake alone only adds stubs after the existing ones). */
    private function fakeE3(mixed $answer): void
    {
        Http::swap(new Factory);
        Http::fake(['e3.test/*' => $answer]);
    }

    /** The E-3 example answer of getPlanningReferences (approved baseline). */
    private function full(string $projectId = self::A): array
    {
        return [
            'projectId' => $projectId,
            'baselineId' => '01938a2e-5c1b-7d44-9f0a-2b6c8e1d4a77',
            'baselineVersion' => 1,
            'approvedAt' => '2026-10-14T10:00:00+07:00',
            'planId' => '01938a2e-5c1b-7d44-9f0a-444444444444',
            'baselineItems' => [
                ['baselineItemId' => self::SCOPE_ITEM, 'name' => 'Modul Registrasi & Rekam Medis Pasien', 'type' => 'SCOPE'],
                ['baselineItemId' => self::TIMELINE_ITEM, 'name' => 'Fase Desain & Persiapan Lingkungan', 'type' => 'TIMELINE'],
            ],
            'targetProgress' => [
                ['date' => '2026-10-20', 'progress' => 15],
                ['date' => '2026-10-27', 'progress' => 35],
                ['date' => '2026-11-03', 'progress' => 60],
            ],
        ];
    }

    /** E-3 answer when the project has no APPROVED baseline yet. */
    private function empty(string $projectId = self::A): array
    {
        return [
            'projectId' => $projectId,
            'baselineId' => null,
            'baselineVersion' => null,
            'approvedAt' => null,
            'planId' => null,
            'baselineItems' => [],
            'targetProgress' => [],
        ];
    }

    /** E-3 v0.4.1/v0.5.0 answer after a baseline is approved: scope, deliverable and timeline items. */
    private function withDeliverable(string $projectId = self::A): array
    {
        $body = $this->full($projectId);
        $body['baselineItems'] = [
            ['baselineItemId' => self::SCOPE_ITEM, 'name' => 'Modul Registrasi & Rekam Medis Pasien', 'type' => 'SCOPE'],
            ['baselineItemId' => self::DELIVERABLE_ITEM, 'name' => 'Dokumen Spesifikasi Kebutuhan', 'type' => 'DELIVERABLE'],
            ['baselineItemId' => self::TIMELINE_ITEM, 'name' => 'Fase Desain & Persiapan Lingkungan', 'type' => 'TIMELINE'],
        ];

        return $body;
    }

    private function thrown(callable $call): ApiException
    {
        try {
            $call();
        } catch (ApiException $e) {
            return $e;
        }

        $this->fail('Expected ApiException');
    }

    public function test_full_answer_gives_items_with_the_baseline_version(): void
    {
        $this->fakeE3(Http::response($this->full()));
        $this->asCaller();

        $items = $this->directory()->forProject(self::A);

        $this->assertCount(2, $items);
        $this->assertSame([self::SCOPE_ITEM, self::TIMELINE_ITEM], array_map(fn ($i) => $i->baselineItemId, $items));
        $this->assertSame('Modul Registrasi & Rekam Medis Pasien', $items[0]->name);
        $this->assertSame('SCOPE', $items[0]->type);
        $this->assertSame('TIMELINE', $items[1]->type);
        $this->assertSame(self::A, $items[0]->projectId);
        $this->assertSame(1, $items[0]->baselineVersion);
        $this->assertSame('01938a2e-5c1b-7d44-9f0a-2b6c8e1d4a77', $items[0]->baselineId);
    }

    public function test_find_looks_in_the_project_items(): void
    {
        $this->fakeE3(Http::response($this->full()));
        $this->asCaller();

        $this->assertSame('Fase Desain & Persiapan Lingkungan', $this->directory()->find(self::A, self::TIMELINE_ITEM)->name);
        $this->assertNull($this->directory()->find(self::A, '01924b1e-7f32-7b01-8c01-999999999999'));
    }

    public function test_scope_deliverable_and_timeline_items_are_all_accepted(): void
    {
        $this->fakeE3(Http::response($this->withDeliverable()));
        $this->asCaller();
        $dir = $this->directory();

        $items = $dir->forProject(self::A);

        $this->assertSame(['SCOPE', 'DELIVERABLE', 'TIMELINE'], array_map(fn ($i) => $i->type, $items));
        $this->assertSame([self::SCOPE_ITEM, self::DELIVERABLE_ITEM, self::TIMELINE_ITEM], array_map(fn ($i) => $i->baselineItemId, $items));

        $deliverable = $dir->find(self::A, self::DELIVERABLE_ITEM);
        $this->assertSame('DELIVERABLE', $deliverable->type);
        $this->assertSame('Dokumen Spesifikasi Kebutuhan', $deliverable->name);
        $this->assertSame(1, $deliverable->baselineVersion);
    }

    public function test_target_progress_is_the_last_target_on_or_before_the_date(): void
    {
        $this->fakeE3(Http::response($this->full()));
        $this->asCaller();
        $dir = $this->directory();

        $this->assertNull($dir->targetProgress(self::A, CarbonImmutable::parse('2026-10-19')), 'before the first target');
        $this->assertSame(15.0, $dir->targetProgress(self::A, CarbonImmutable::parse('2026-10-20')), 'on the first target');
        $this->assertSame(35.0, $dir->targetProgress(self::A, CarbonImmutable::parse('2026-10-27')), 'on a target');
        $this->assertSame(35.0, $dir->targetProgress(self::A, CarbonImmutable::parse('2026-11-01')), 'between two targets');
        $this->assertSame(60.0, $dir->targetProgress(self::A, CarbonImmutable::parse('2027-01-01')), 'after the last target');
    }

    public function test_target_order_from_e3_does_not_matter(): void
    {
        $body = $this->full();
        $body['targetProgress'] = array_reverse($body['targetProgress']);
        $this->fakeE3(Http::response($body));
        $this->asCaller();

        $this->assertSame(35.0, $this->directory()->targetProgress(self::A, CarbonImmutable::parse('2026-11-01')));
    }

    public function test_no_approved_baseline_is_no_data(): void
    {
        $this->fakeE3(Http::response($this->empty()));
        $this->asCaller();
        $dir = $this->directory();

        $this->assertSame([], $dir->forProject(self::A));
        $this->assertNull($dir->find(self::A, self::SCOPE_ITEM));
        $this->assertNull($dir->targetProgress(self::A, CarbonImmutable::parse('2027-01-01')));
    }

    public function test_401_and_403_are_503_not_an_empty_baseline(): void
    {
        $this->asCaller();

        foreach ([401 => 'UNAUTHENTICATED', 403 => 'FORBIDDEN'] as $status => $code) {
            $this->fakeE3(Http::response(['code' => $code, 'message' => 'x'], $status));
            $this->app->forgetInstance(BaselineDirectory::class);

            $e = $this->thrown(fn () => $this->directory()->forProject(self::A));

            $this->assertSame(503, $e->status, (string) $status);
            $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode, (string) $status);
            $this->assertSame('Layanan E-3 menolak kredensial E-5', $e->getMessage());
        }
    }

    public function test_404_and_400_are_no_data(): void
    {
        $this->asCaller();

        foreach ([404 => 'PROJECT_NOT_FOUND', 400 => 'INVALID_PROJECT_ID_FORMAT'] as $status => $code) {
            $this->fakeE3(Http::response(['code' => $code, 'message' => 'x'], $status));
            $this->app->forgetInstance(BaselineDirectory::class);
            $dir = $this->directory();

            $this->assertSame([], $dir->forProject(self::A), (string) $status);
            $this->assertNull($dir->find(self::A, self::SCOPE_ITEM), (string) $status);
            $this->assertNull($dir->targetProgress(self::A, CarbonImmutable::parse('2027-01-01')), (string) $status);
        }
    }

    public function test_an_answer_about_another_project_is_no_data(): void
    {
        $this->fakeE3(Http::response($this->full('01924b1e-7f32-7a81-9b12-45e8a1234002')));
        $this->asCaller();

        $this->assertSame([], $this->directory()->forProject(self::A));
    }

    public function test_5xx_and_connection_failure_are_503_unavailable(): void
    {
        $this->asCaller();

        $this->fakeE3(Http::response(['code' => 'SERVICE_UNAVAILABLE'], 503));
        $e = $this->thrown(fn () => $this->directory()->forProject(self::A));
        $this->assertSame(503, $e->status);
        $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode);

        $this->app->forgetInstance(BaselineDirectory::class);
        $this->fakeE3(fn () => throw new ConnectionException('Connection timed out'));
        $e = $this->thrown(fn () => $this->directory()->targetProgress(self::A, CarbonImmutable::parse('2027-01-01')));
        $this->assertSame(503, $e->status);
        $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode);
        $this->assertSame('Layanan E-3 tidak dapat dihubungi', $e->getMessage());
    }

    public function test_an_answer_outside_the_contract_is_503_invalid_response(): void
    {
        $this->asCaller();
        $bad = [
            'not json' => Http::response('<html>oops</html>', 200, ['Content-Type' => 'text/html']),
            'no projectId' => Http::response(['baselineItems' => []]),
            'items not a list' => Http::response(['baselineItems' => 'x'] + $this->full()),
            'unknown type' => Http::response(['baselineItems' => [['baselineItemId' => 'x', 'name' => 'n', 'type' => 'BUDGET']]] + $this->full()),
            'type FOO next to a deliverable' => Http::response(['baselineItems' => [
                ['baselineItemId' => self::DELIVERABLE_ITEM, 'name' => 'n', 'type' => 'DELIVERABLE'],
                ['baselineItemId' => 'x', 'name' => 'n', 'type' => 'FOO'],
            ]] + $this->full()),
            'type null' => Http::response(['baselineItems' => [['baselineItemId' => 'x', 'name' => 'n', 'type' => null]]] + $this->full()),
            'type number' => Http::response(['baselineItems' => [['baselineItemId' => 'x', 'name' => 'n', 'type' => 1]]] + $this->full()),
            'type lowercase' => Http::response(['baselineItems' => [['baselineItemId' => 'x', 'name' => 'n', 'type' => 'deliverable']]] + $this->full()),
            'no targets' => Http::response(array_diff_key($this->full(), ['targetProgress' => true])),
            'bad target date' => Http::response(['targetProgress' => [['date' => '20/10/2026', 'progress' => 15]]] + $this->full()),
            'version not int' => Http::response(['baselineVersion' => 'v1'] + $this->full()),
            'other 4xx' => Http::response(['code' => 'TOO_MANY'], 429),
        ];

        foreach ($bad as $case => $answer) {
            $this->fakeE3($answer);
            $this->app->forgetInstance(BaselineDirectory::class);

            $e = $this->thrown(fn () => $this->directory()->forProject(self::A));

            $this->assertSame(503, $e->status, $case);
            $this->assertSame('UPSTREAM_INVALID_RESPONSE', $e->errorCode, $case);
        }
    }

    public function test_the_caller_token_is_forwarded_to_the_right_url(): void
    {
        $this->fakeE3(Http::response($this->full()));
        $this->asCaller('f1-pm-token');

        $this->directory()->forProject(self::A);

        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === 'http://e3.test/api/v1/projects/'.self::A.'/planning-references'
            && $request->hasHeader('Authorization', 'Bearer f1-pm-token'));
    }

    public function test_e3_token_is_used_when_configured(): void
    {
        config(['e5.live.e3.token' => 'e3-service-token']);
        $this->app->forgetInstance(BaselineDirectory::class);
        $this->fakeE3(Http::response($this->full()));
        $this->asCaller('f1-user-token');

        $this->directory()->forProject(self::A);

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer e3-service-token'));
    }

    public function test_one_call_per_project_per_request(): void
    {
        $this->fakeE3(Http::response($this->full()));
        $this->asCaller();
        $dir = $this->directory();

        $dir->forProject(self::A);
        $dir->find(self::A, self::SCOPE_ITEM);
        $dir->targetProgress(self::A, CarbonImmutable::parse('2026-11-01'));
        $this->directory()->find(self::A, self::TIMELINE_ITEM);

        Http::assertSentCount(1);
    }

    public function test_live_adapter_is_scoped_to_the_request(): void
    {
        $first = $this->directory();
        $this->app->forgetScopedInstances();

        $this->assertInstanceOf(HttpBaselineDirectory::class, $first);
        $this->assertNotSame($first, $this->directory());
    }

    public function test_cr_analysis_in_live_mode_records_the_baseline_version(): void
    {
        $body = $this->full(self::SEEDED_PROJECT);
        $body['baselineVersion'] = 3;
        $this->fakeE3(Http::response($body));

        $this->withToken('mock-'.self::TL)
            ->patchJson('/api/v1/change-requests/'.self::PENDING_CR.'/analysis', [
                'impact' => 'Jadwal desain bergeser satu minggu',
                'baselineItemId' => self::TIMELINE_ITEM,
                'affectedTaskIds' => [],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'ANALYZED')
            ->assertJsonPath('baselineItemId', self::TIMELINE_ITEM);

        $cr = ChangeRequest::find(self::PENDING_CR);
        $this->assertSame(3, $cr->baseline_version);
        $this->assertSame('01938a2e-5c1b-7d44-9f0a-2b6c8e1d4a77', $cr->baseline_id);

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/projects/'.self::SEEDED_PROJECT.'/planning-references'));
    }

    public function test_scope_cr_analysis_in_live_mode_accepts_a_deliverable_item(): void
    {
        // The seeded pending CR is a SCOPE change; the item type does not have to match it.
        $body = $this->withDeliverable(self::SEEDED_PROJECT);
        $body['baselineVersion'] = 2;
        $this->fakeE3(Http::response($body));

        $this->withToken('mock-'.self::TL)
            ->patchJson('/api/v1/change-requests/'.self::PENDING_CR.'/analysis', [
                'impact' => 'Dokumen spesifikasi perlu bab autentikasi baru',
                'baselineItemId' => self::DELIVERABLE_ITEM,
                'affectedTaskIds' => [],
            ])
            ->assertOk()
            ->assertJsonPath('changeType', 'SCOPE')
            ->assertJsonPath('status', 'ANALYZED')
            ->assertJsonPath('baselineItemId', self::DELIVERABLE_ITEM);

        $cr = ChangeRequest::find(self::PENDING_CR);
        $this->assertSame('ANALYZED', $cr->status->value);
        $this->assertSame(self::DELIVERABLE_ITEM, $cr->baseline_item_id);
        $this->assertSame(2, $cr->baseline_version);
        $this->assertSame('01938a2e-5c1b-7d44-9f0a-2b6c8e1d4a77', $cr->baseline_id);
    }

    public function test_project_indicator_in_live_mode_with_a_deliverable_item_is_200(): void
    {
        $this->travelTo('2026-11-05 09:00:00');
        $this->fakeE3(Http::response($this->withDeliverable(self::SEEDED_PROJECT)));

        $this->withToken('mock-'.self::PM)
            ->getJson('/api/v1/projects/'.self::SEEDED_PROJECT.'/indicator')
            ->assertOk()
            ->assertJsonPath('projectId', self::SEEDED_PROJECT)
            ->assertJsonPath('targetProgress', 60)
            ->assertJsonPath('sources.target.mode', 'live');
    }

    public function test_cr_analysis_in_live_mode_with_an_unknown_baseline_item_is_400(): void
    {
        $this->fakeE3(Http::response($this->full(self::SEEDED_PROJECT)));

        $this->withToken('mock-'.self::TL)
            ->patchJson('/api/v1/change-requests/'.self::PENDING_CR.'/analysis', [
                'impact' => 'Dampak',
                'baselineItemId' => '01924b1e-7f32-7b01-8c01-999999999999',
                'affectedTaskIds' => [],
            ])
            ->assertStatus(400)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        $cr = ChangeRequest::find(self::PENDING_CR);
        $this->assertSame('PENDING_ANALYSIS', $cr->status->value);
        $this->assertNull($cr->baseline_version);
    }

    /** The seeded pending CR, analyzed earlier against E-3 baseline version 4. */
    private function analyzedCr(): void
    {
        ChangeRequest::findOrFail(self::PENDING_CR)->forceFill([
            'status' => 'ANALYZED', 'impact' => 'Tambah 3 hari', 'baseline_item_id' => self::SCOPE_ITEM,
            'baseline_id' => '01938a2e-5c1b-7d44-9f0a-2b6c8e1d4a77', 'baseline_version' => 4, 'analyzed_by' => self::TL,
        ])->save();
    }

    public function test_tw_opens_an_analyzed_cr_while_e3_refuses_and_sees_the_stored_baseline(): void
    {
        $this->analyzedCr();
        $this->fakeE3(Http::response(['code' => 'FORBIDDEN', 'message' => 'x'], 403));
        $this->post('/dev-login', ['accountId' => self::TW]);

        $this->get('/change-requests/'.self::PENDING_CR)
            ->assertOk()
            ->assertSee(self::SCOPE_ITEM)
            ->assertSee('versi 4')
            ->assertSee('Nama baseline tidak tersedia (E-3 tidak dapat dihubungi atau menolak akses)')
            ->assertDontSee('Modul Registrasi');
    }

    public function test_tw_opening_a_pending_cr_does_not_call_e3(): void
    {
        $this->fakeE3(Http::response(['code' => 'FORBIDDEN', 'message' => 'x'], 403));
        $this->post('/dev-login', ['accountId' => self::TW]);

        $this->get('/change-requests/'.self::PENDING_CR)
            ->assertOk()
            ->assertDontSee('name="baselineItemId"', false);

        Http::assertNothingSent();
    }

    public function test_an_analyzed_cr_shows_the_e3_name_when_e3_answers(): void
    {
        $this->analyzedCr();
        $this->fakeE3(Http::response($this->full(self::SEEDED_PROJECT)));
        $this->post('/dev-login', ['accountId' => self::PM]);

        $this->get('/change-requests/'.self::PENDING_CR)
            ->assertOk()
            ->assertSee('Modul Registrasi &amp; Rekam Medis Pasien', false)
            ->assertSee('versi 4')
            ->assertDontSee('Nama baseline tidak tersedia');
    }

    public function test_tl_sees_the_e3_baseline_choices_on_a_pending_cr(): void
    {
        $this->fakeE3(Http::response($this->full(self::SEEDED_PROJECT)));
        $this->post('/dev-login', ['accountId' => self::TL]);

        $this->get('/change-requests/'.self::PENDING_CR)
            ->assertOk()
            ->assertSee('name="baselineItemId"', false)
            ->assertSee('value="'.self::SCOPE_ITEM.'"', false)
            ->assertSee('value="'.self::TIMELINE_ITEM.'"', false)
            ->assertSee('Fase Desain &amp; Persiapan Lingkungan', false);
    }

    public function test_tl_sees_a_deliverable_item_among_the_baseline_choices(): void
    {
        $this->fakeE3(Http::response($this->withDeliverable(self::SEEDED_PROJECT)));
        $this->post('/dev-login', ['accountId' => self::TL]);

        $this->get('/change-requests/'.self::PENDING_CR)
            ->assertOk()
            ->assertSee('value="'.self::DELIVERABLE_ITEM.'"', false)
            ->assertSee('Dokumen Spesifikasi Kebutuhan (DELIVERABLE)', false);
    }

    public function test_the_page_only_absorbs_a_503_from_e3(): void
    {
        $this->analyzedCr();
        $this->app->instance(BaselineDirectory::class, new class implements BaselineDirectory
        {
            public function find(string $projectId, string $baselineItemId): ?BaselineItem
            {
                throw new ApiException(409, 'SOMETHING_ELSE', 'Bukan gangguan E-3');
            }

            public function forProject(string $projectId): array
            {
                return [];
            }

            public function targetProgress(string $projectId, CarbonInterface $date): ?float
            {
                return null;
            }
        });
        $this->post('/dev-login', ['accountId' => self::TW]);

        $this->get('/change-requests/'.self::PENDING_CR)->assertStatus(409);
    }

    public function test_cr_analysis_when_e3_refuses_is_503_and_nothing_is_saved(): void
    {
        $this->fakeE3(Http::response(['code' => 'FORBIDDEN', 'message' => 'x'], 403));

        $this->withToken('mock-'.self::TL)
            ->patchJson('/api/v1/change-requests/'.self::PENDING_CR.'/analysis', [
                'impact' => 'Dampak',
                'baselineItemId' => self::SCOPE_ITEM,
                'affectedTaskIds' => [],
            ])
            ->assertStatus(503)
            ->assertExactJson(['code' => 'UPSTREAM_UNAVAILABLE', 'message' => 'Layanan E-3 menolak kredensial E-5']);

        $this->assertSame('PENDING_ANALYSIS', ChangeRequest::find(self::PENDING_CR)->status->value);
    }
}
