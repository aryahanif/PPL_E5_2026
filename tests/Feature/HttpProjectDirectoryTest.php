<?php

namespace Tests\Feature;

use App\Contracts\ProjectDirectory;
use App\Exceptions\ApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\LiveIntegration;
use Tests\TestCase;

/** The real D-1 client (API-K01-07 detail, API-K01-08 list), D-1 contract v0.3.0. */
class HttpProjectDirectoryTest extends TestCase
{
    use LiveIntegration;

    private const A = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const B = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    // Mock F-1 account (F-1 stays mock in the endpoint tests, like the d1 profile).
    private const MOCK_PM = '019a0000-f101-7000-8000-000000000007';

    private function directory(): ProjectDirectory
    {
        return $this->app->make(ProjectDirectory::class);
    }

    private function asCaller(string $token = 'f1-user-token'): void
    {
        $this->app['request']->headers->set('Authorization', "Bearer {$token}");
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

    public function test_registered_project_is_active_and_gets_its_members(): void
    {
        $this->useLiveProjects([self::A => ['acc-pm', 'acc-tw']]);
        $this->fakeD1([self::A => $this->d1Project(self::A)]);
        $this->asCaller();

        $project = $this->directory()->find(self::A);

        $this->assertSame(self::A, $project->projectId);
        $this->assertSame('Proyek '.self::A, $project->name);
        $this->assertTrue($project->active);
        $this->assertSame('REGISTERED', $project->d1Status);
        $this->assertTrue($project->hasMember('acc-tw'));
        $this->assertFalse($project->hasMember('acc-tl'));
    }

    public function test_the_d1_active_flag_wins_over_the_status(): void
    {
        $this->useLiveProjects([]);
        $this->asCaller();

        // D-1 says active=false although the status is in our configured list.
        $this->fakeD1([self::A => $this->d1Project(self::A, extra: ['active' => false])]);
        $this->assertFalse($this->directory()->find(self::A)->active);

        // And the other way round.
        $this->resetAdapters();
        $this->fakeD1([self::A => $this->d1Project(self::A, 'UNDER_REVIEW', extra: ['active' => true])]);
        $this->assertTrue($this->directory()->find(self::A)->active);
    }

    public function test_other_d1_statuses_are_not_active(): void
    {
        $this->useLiveProjects([self::A => ['acc-pm']]);
        $this->asCaller();

        foreach (['DRAFT', 'UNDER_REVIEW', 'REVISI_HANDOVER'] as $status) {
            $this->fakeD1([self::A => $this->d1Project(self::A, $status)]);
            $this->resetAdapters();

            $this->assertFalse($this->directory()->find(self::A)->active, $status);
        }
    }

    public function test_without_an_active_flag_the_status_decides(): void
    {
        $this->useLiveProjects([], activeStatuses: ['REGISTERED', 'UNDER_REVIEW']);
        $this->asCaller();
        $detail = $this->d1Project(self::A, 'UNDER_REVIEW');
        unset($detail['active']);
        $this->fakeD1([self::A => $detail]);

        $this->assertTrue($this->directory()->find(self::A)->active);
    }

    public function test_d1_member_list_is_used_when_the_answer_has_one(): void
    {
        $this->useLiveProjects([self::A => ['from-file']]);
        $this->fakeD1([self::A => $this->d1Project(self::A, extra: ['memberAccountIds' => ['acc-pm', 'acc-tl']])]);
        $this->asCaller();

        $project = $this->directory()->find(self::A);

        $this->assertSame(['acc-pm', 'acc-tl'], $project->memberAccountIds);
    }

    public function test_a_malformed_d1_member_list_falls_back_to_the_file(): void
    {
        $this->useLiveProjects([self::A => ['from-file']]);
        $this->asCaller();

        foreach (['acc-pm', [1, 2], ['acc-pm', ''], ['a' => 'acc-pm']] as $bad) {
            $this->resetAdapters();
            $this->fakeD1([self::A => $this->d1Project(self::A, extra: ['memberAccountIds' => $bad])]);

            $this->assertSame(['from-file'], $this->directory()->find(self::A)->memberAccountIds, json_encode($bad));
        }
    }

    public function test_project_without_known_members_has_none(): void
    {
        $this->useLiveProjects([]);
        $this->fakeD1([self::A => $this->d1Project(self::A)]);
        $this->asCaller();

        $this->assertSame([], $this->directory()->find(self::A)->memberAccountIds);
    }

    public function test_unknown_project_is_null(): void
    {
        $this->useLiveProjects([]);
        $this->fakeD1([]);
        $this->asCaller();

        $this->assertNull($this->directory()->find('01924b1e-0000-7000-8000-000000000999'));
    }

    public function test_a_non_uuid_id_such_as_the_canonical_code_is_not_found(): void
    {
        $this->useLiveProjects([self::A => ['acc-pm']]);
        $this->fakeD1([self::A => $this->d1Project(self::A, code: '202601')]);
        $this->asCaller();

        $this->assertNull($this->directory()->find('202601'), 'D-1 answers 400 INVALID_PROJECT_ID_FORMAT');
    }

    public function test_an_answer_about_another_project_is_not_this_project(): void
    {
        $this->useLiveProjects([]);
        $this->fakeHttp(['d1.test/*' => Http::response($this->d1Project(self::B))]);
        $this->asCaller();

        $this->assertNull($this->directory()->find(self::A));
    }

    public function test_the_id_is_url_encoded(): void
    {
        $this->useLiveProjects([]);
        $this->fakeD1([]);
        $this->asCaller();

        $this->directory()->find('../x?y=1');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/projects/..%2Fx%3Fy%3D1'));
    }

    public function test_the_callers_f1_token_is_forwarded_to_d1(): void
    {
        $this->useLiveProjects([]);
        $this->fakeD1([self::A => $this->d1Project(self::A)]);
        $this->asCaller('abc.def.ghi');

        $this->assertNotNull($this->directory()->find(self::A));

        Http::assertSent(fn (Request $r) => $r->header('Authorization') === ['Bearer abc.def.ghi']);
    }

    public function test_the_configured_d1_token_takes_precedence(): void
    {
        $this->useLiveProjects([]);
        config(['e5.live.d1.token' => 'd1-service-token']);
        $this->resetAdapters();
        $this->fakeD1([self::A => $this->d1Project(self::A)]);
        $this->asCaller('abc.def.ghi');

        $this->directory()->find(self::A);

        Http::assertSent(fn (Request $r) => $r->header('Authorization') === ['Bearer d1-service-token']);
    }

    public function test_without_any_token_d1_refuses_and_that_is_a_503_not_a_missing_project(): void
    {
        $this->useLiveProjects([]);
        $this->fakeD1([self::A => $this->d1Project(self::A)]);

        $e = $this->thrown(fn () => $this->directory()->find(self::A));

        $this->assertSame(503, $e->status);
        $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode);
        $this->assertSame('Layanan D-1 menolak kredensial E-5', $e->getMessage());
    }

    public function test_d1_401_and_403_are_503_naming_d1_not_a_missing_project(): void
    {
        $this->useLiveProjects([]);
        $this->asCaller('uji-e5');

        foreach ([401 => 'UNAUTHORIZED', 403 => 'FORBIDDEN'] as $status => $code) {
            $this->fakeHttp(['d1.test/*' => Http::response(['code' => $code, 'message' => 'Akses ditolak', 'details' => []], $status)]);
            $this->resetAdapters();

            $e = $this->thrown(fn () => $this->directory()->find(self::A));

            $this->assertSame(503, $e->status, (string) $status);
            $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode, (string) $status);
            $this->assertSame('Layanan D-1 menolak kredensial E-5', $e->getMessage());
        }
    }

    public function test_d1_400_and_404_are_still_not_found(): void
    {
        $this->useLiveProjects([]);
        $this->asCaller();

        foreach ([400 => 'INVALID_PROJECT_ID_FORMAT', 404 => 'PROJECT_NOT_FOUND'] as $status => $code) {
            $this->fakeHttp(['d1.test/*' => Http::response(['code' => $code, 'message' => 'x', 'details' => []], $status)]);
            $this->resetAdapters();

            $this->assertNull($this->directory()->find(self::A), (string) $status);
        }
    }

    /** AC1 automated: d1 profile with a token D-1 does not accept (D1_TOKEN=uji-e5). */
    public function test_meetings_endpoint_is_503_not_404_when_d1_refuses_the_token(): void
    {
        $this->useLiveProjects([self::A => [self::MOCK_PM]]);
        config(['e5.live.d1.token' => 'uji-e5']);
        $this->resetAdapters();
        $this->fakeHttp(['d1.test/*' => Http::response(['code' => 'UNAUTHORIZED', 'message' => 'Akses ditolak', 'details' => []], 401)]);

        $response = $this->withToken('mock-'.self::MOCK_PM)->getJson('/api/v1/projects/'.self::A.'/meetings');

        $response->assertStatus(503)
            ->assertExactJson(['code' => 'UPSTREAM_UNAVAILABLE', 'message' => 'Layanan D-1 menolak kredensial E-5']);

        $requestId = $response->headers->get('X-Request-Id');
        $this->assertTrue(Str::isUuid($requestId));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/projects/'.self::A)
            && $r->header('Authorization') === ['Bearer uji-e5']
            && $r->header('X-Request-Id') === [$requestId]);
    }

    public function test_meetings_endpoint_is_still_404_when_d1_does_not_know_the_project(): void
    {
        $requestId = '550e8400-e29b-41d4-a716-446655440000';
        $this->useLiveProjects([]);
        config(['e5.live.d1.token' => 'd1-demo-token']);
        $this->resetAdapters();
        $this->fakeD1([]);

        $this->withHeader('X-Request-Id', $requestId)->withToken('mock-'.self::MOCK_PM)
            ->getJson('/api/v1/projects/'.self::A.'/meetings')
            ->assertStatus(404)
            ->assertJsonPath('code', 'PROJECT_NOT_FOUND')
            ->assertHeader('X-Request-Id', $requestId);

        Http::assertSent(fn (Request $r) => $r->header('X-Request-Id') === [$requestId]);
    }

    public function test_d1_down_is_a_503(): void
    {
        $this->useLiveProjects([]);
        $this->fakeHttp(['d1.test/*' => fn () => throw new ConnectionException('refused')]);
        $this->asCaller();

        $e = $this->thrown(fn () => $this->directory()->find(self::A));

        $this->assertSame(503, $e->status);
        $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode);
    }

    public function test_an_unexpected_d1_answer_is_a_503(): void
    {
        $this->useLiveProjects([]);
        $this->fakeHttp(['d1.test/*' => Http::response(['code' => 'X'], 422)]);
        $this->asCaller();

        $this->assertSame('UPSTREAM_INVALID_RESPONSE', $this->thrown(fn () => $this->directory()->find(self::A))->errorCode);
    }

    public function test_active_projects_of_an_account_are_listed_then_read_one_by_one(): void
    {
        $this->useLiveProjects([self::A => ['acc-pm'], self::B => ['acc-tw']]);
        $this->fakeD1([self::A => $this->d1Project(self::A), self::B => $this->d1Project(self::B)]);
        $this->asCaller();

        $projects = $this->directory()->activeForAccount('acc-pm');

        $this->assertSame([self::A], array_map(fn ($p) => $p->projectId, $projects));
        Http::assertSent(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/projects') && $r['status'] === 'REGISTERED' && $r['limit'] === 100 && $r['page'] === 1);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/projects/'.self::A));
    }

    public function test_the_detail_answer_is_authoritative_over_the_list_row(): void
    {
        // The list still says REGISTERED, the detail says active=false: the project is not active.
        $this->useLiveProjects([self::A => ['acc-pm']]);
        $this->fakeHttp(['d1.test/*' => fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/projects')
            ? Http::response(['data' => [$this->d1ListRow(self::A)], 'meta' => ['total' => 1, 'page' => 1, 'limit' => 100, 'totalPages' => 1]])
            : Http::response($this->d1Project(self::A, extra: ['active' => false]))]);
        $this->asCaller();

        $this->assertSame([], $this->directory()->activeForAccount('acc-pm'));
    }

    public function test_list_only_data_never_reaches_the_project(): void
    {
        // The D-1 list row carries indicativeValue and auditLogs; nothing of that is kept.
        $this->useLiveProjects([self::A => ['acc-pm']]);
        $this->fakeD1([self::A => $this->d1Project(self::A)]);
        $this->asCaller();

        $project = $this->directory()->activeForAccount('acc-pm')[0];

        $this->assertSame(['projectId', 'name', 'active', 'memberAccountIds', 'd1Status'], array_keys(get_object_vars($project)));
    }

    public function test_every_page_of_the_list_is_read(): void
    {
        $this->useLiveProjects([self::A => ['acc-pm'], self::B => ['acc-pm']]);
        $this->fakeD1([self::A => $this->d1Project(self::A), self::B => $this->d1Project(self::B)], forcePageSize: 1);
        $this->asCaller();

        $projects = $this->directory()->activeForAccount('acc-pm');

        $this->assertSame([self::A, self::B], array_map(fn ($p) => $p->projectId, $projects));
        Http::assertSent(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/projects') && $r['page'] === 2);
    }

    public function test_one_list_call_per_active_status(): void
    {
        $this->useLiveProjects([self::A => ['acc-pm'], self::B => ['acc-pm']], activeStatuses: ['REGISTERED', 'UNDER_REVIEW']);
        $this->fakeD1([self::A => $this->d1Project(self::A), self::B => $this->d1Project(self::B, 'UNDER_REVIEW', extra: ['active' => true])]);
        $this->asCaller();

        $this->assertCount(2, $this->directory()->activeForAccount('acc-pm'));
        Http::assertSent(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/projects') && $r['status'] === 'UNDER_REVIEW');
    }

    public function test_inactive_projects_of_an_account_are_listed_without_a_status_filter(): void
    {
        $other = '01924b1e-7f32-7a81-9b12-45e8a1234004';
        $this->useLiveProjects([self::A => ['acc-pm'], self::B => ['acc-pm'], $other => ['acc-tw']]);
        $this->fakeD1([
            self::A => $this->d1Project(self::A),
            self::B => $this->d1Project(self::B, 'DRAFT'),
            $other => $this->d1Project($other, 'DRAFT'),
        ]);
        $this->asCaller();

        $projects = $this->directory()->inactiveForAccount('acc-pm');

        $this->assertSame([self::B], array_map(fn ($p) => $p->projectId, $projects));
        $this->assertFalse($projects[0]->active);
        $this->assertSame('DRAFT', $projects[0]->d1Status);
        Http::assertSent(fn (Request $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/projects') && ! isset($r['status']));
        // Projects of other people are not read one by one.
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/projects/'.$other));
    }
}
