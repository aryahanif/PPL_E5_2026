<?php

namespace Tests\Support;

use App\Contracts\BaselineDirectory;
use App\Contracts\IdentityProvider;
use App\Contracts\ProjectDirectory;
use App\Contracts\ProjectMemberSource;
use App\Integrations\Http\BearerTokenAuthenticator;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/** Helpers to run F-1 / D-1 in live mode against faked HTTP, shaped like the real services. */
trait LiveIntegration
{
    protected string $jwtSecret = 'unit-test-secret-at-least-32-characters';

    /** Real F-1 seed accounts (F-1 repo, seed/seed-accounts.json), as GET /identity/accounts/{id} answers. */
    protected function f1Accounts(): array
    {
        return [
            'acc-pm' => ['accountId' => 'acc-pm', 'employeeId' => 'emp-1', 'name' => 'Rina PM', 'roleCode' => 'PM', 'position' => null, 'status' => 'active'],
            'acc-tl' => ['accountId' => 'acc-tl', 'employeeId' => 'emp-2', 'name' => 'Toni TL', 'roleCode' => 'TL', 'position' => null, 'status' => 'active'],
            'acc-tw' => ['accountId' => 'acc-tw', 'employeeId' => 'emp-3', 'name' => 'Tia TW', 'roleCode' => 'TW', 'position' => null, 'status' => 'active'],
            'acc-staff' => ['accountId' => 'acc-staff', 'employeeId' => 'emp-4', 'name' => 'Dwi Staf', 'roleCode' => 'EMPLOYEE', 'position' => 'Staf Operasional', 'status' => 'active'],
            'acc-cfo' => ['accountId' => 'acc-cfo', 'employeeId' => 'emp-7', 'name' => 'Cici CFO', 'roleCode' => 'CFO', 'position' => null, 'status' => 'active'],
            'acc-locked' => ['accountId' => 'acc-locked', 'employeeId' => 'emp-5', 'name' => 'Ami Terkunci', 'roleCode' => 'TW', 'position' => null, 'status' => 'locked'],
            'acc-off' => ['accountId' => 'acc-off', 'employeeId' => 'emp-6', 'name' => 'Ica Nonaktif', 'roleCode' => 'PM', 'position' => null, 'status' => 'inactive'],
        ];
    }

    protected function useLiveIdentity(array $roleMap = ['PM' => 'PM', 'TL' => 'TL', 'TW' => 'TW'], ?string $serviceToken = null): void
    {
        config([
            'e5.modes.f1' => 'live',
            'e5.live.f1.base_url' => 'http://f1.test',
            'e5.live.f1.jwt_secret' => $this->jwtSecret,
            'e5.live.f1.service_token' => $serviceToken,
            'e5.live.f1.role_map' => $roleMap,
        ]);

        $this->fakeF1();
        $this->resetAdapters();
    }

    /** @param array<string, list<string>> $members D-1 projectId => F-1 accountIds */
    protected function useLiveProjects(array $members, array $activeStatuses = ['REGISTERED']): void
    {
        $file = tempnam(sys_get_temp_dir(), 'members');
        file_put_contents($file, json_encode($members));

        config([
            'e5.modes.d1' => 'live',
            'e5.live.d1.base_url' => 'http://d1.test/api/v1',
            'e5.live.d1.token' => null,
            'e5.live.d1.active_statuses' => $activeStatuses,
            'e5.live.project_members_file' => $file,
        ]);

        $this->resetAdapters();
    }

    /** Replace every earlier fake (Http::fake alone only adds stubs after the existing ones). */
    protected function fakeHttp(array $stubs): void
    {
        Http::swap(new Factory);
        Http::fake($stubs);
    }

    protected function fakeF1(?array $accounts = null): void
    {
        $this->fakeHttp(['f1.test/identity/accounts/*' => $this->f1Stub($accounts ?? $this->f1Accounts())]);
    }

    protected function f1Stub(array $accounts): \Closure
    {
        return function (Request $request) use ($accounts) {
            if (! $request->hasHeader('Authorization')) {
                return Http::response(['code' => 'INVALID_TOKEN', 'message' => 'Token tidak ada.'], 401);
            }

            $id = basename(parse_url($request->url(), PHP_URL_PATH));

            return isset($accounts[$id])
                ? Http::response($accounts[$id])
                : Http::response(['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'accountId tidak ditemukan.'], 404);
        };
    }

    protected function resetAdapters(): void
    {
        foreach ([IdentityProvider::class, ProjectDirectory::class, ProjectMemberSource::class, BearerTokenAuthenticator::class, BaselineDirectory::class] as $abstract) {
            $this->app->forgetInstance($abstract);
        }

        $this->app['auth']->forgetGuards();
    }

    /** An F-1 style token: HS256, claims accountId + roleCode + iat + exp. */
    protected function jwt(array $claims = [], ?string $secret = null, array $header = ['alg' => 'HS256', 'typ' => 'JWT']): string
    {
        $claims += ['accountId' => 'acc-pm', 'roleCode' => 'PM', 'iat' => time(), 'exp' => time() + 3600];
        $b64 = fn (array $data) => rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');
        $signingInput = $b64($header).'.'.$b64($claims);
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $signingInput, $secret ?? $this->jwtSecret, true)), '+/', '-_'), '=');

        return "{$signingInput}.{$signature}";
    }

    /** D-1 v0.3.0 GET /projects/{id}: the canonical serializer (has `active`; no indicativeValue/auditLogs). */
    protected function d1Project(string $projectId, string $status = 'REGISTERED', string $code = '202601', array $extra = []): array
    {
        return $extra + [
            'projectId' => $projectId,
            'canonicalCode' => $code,
            'projectName' => "Proyek {$projectId}",
            'clientId' => 'CL-001',
            'clientName' => 'PT Cakra Infrastruktur',
            'amEmployeeId' => '01929b4a-6e2a-7b3f-8c71-0ab4e3d9f2a1',
            'amName' => 'Fikri Lazuardi Fadilla (AM)',
            'pmEmployeeId' => '01929b4a-5f10-7a22-9d44-3c8f1b2e7a01',
            'pmName' => 'Haekal Khadafy',
            'startDate' => '2026-03-01',
            'targetEndDate' => '2026-08-31',
            'documentsComplete' => true,
            'poReceived' => true,
            'status' => $status,
            'active' => $status === 'REGISTERED',
            'createdAt' => '2026-02-15T15:30:00+07:00',
            'updatedAt' => '2026-02-18T17:00:00+07:00',
        ];
    }

    /** D-1 v0.3.0 GET /projects row: the raw database row. No `active`, and it leaks value and audit logs. */
    protected function d1ListRow(string $projectId, string $status = 'REGISTERED'): array
    {
        $row = $this->d1Project($projectId, $status);
        unset($row['active']);

        return $row + ['indicativeValue' => 950000000, 'rejectionNotes' => null, 'auditLogs' => [['logId' => 'x', 'action' => 'CREATED']]];
    }

    /**
     * Fake D-1 like the real one: the list needs no token, the detail does (401 without a Bearer) and
     * answers 400 for a non-UUID id and 404 for an unknown one.
     *
     * @param  array<string, array>  $projects  projectId => detail answer (see d1Project)
     */
    protected function fakeD1(array $projects, ?int $forcePageSize = null): void
    {
        $this->fakeHttp(['d1.test/*' => $this->d1Stub($projects, $forcePageSize)]);
    }

    /** Both services in one fake (a later Http::fake would not override an earlier one). */
    protected function fakeServices(?array $accounts = null, array $projects = []): void
    {
        $this->fakeHttp([
            'f1.test/identity/accounts/*' => $this->f1Stub($accounts ?? $this->f1Accounts()),
            'd1.test/*' => $this->d1Stub($projects),
        ]);
    }

    protected function d1Stub(array $projects, ?int $forcePageSize = null): \Closure
    {
        return function (Request $request) use ($projects, $forcePageSize) {
            $path = parse_url($request->url(), PHP_URL_PATH);

            if ($path === '/api/v1/projects') {
                $status = $request['status'] ?? null;
                $rows = array_values(array_filter($projects, fn ($p) => ! $status || $status === 'ALL' || $p['status'] === $status));
                $page = max(1, (int) ($request['page'] ?? 1));
                $limit = $forcePageSize ?? max(1, (int) ($request['limit'] ?? 100));

                return Http::response([
                    'data' => array_map(fn ($p) => $this->d1ListRow($p['projectId'], $p['status']), array_slice($rows, ($page - 1) * $limit, $limit)),
                    'meta' => ['total' => count($rows), 'page' => $page, 'limit' => $limit, 'totalPages' => max(1, (int) ceil(count($rows) / $limit))],
                ]);
            }

            if (! $request->hasHeader('Authorization')) {
                return Http::response(['code' => 'UNAUTHORIZED', 'message' => 'Akses ditolak', 'details' => []], 401);
            }

            $id = basename($path);

            if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
                return Http::response(['code' => 'INVALID_PROJECT_ID_FORMAT', 'message' => 'Format projectId tidak valid', 'details' => []], 400);
            }

            return isset($projects[$id])
                ? Http::response($projects[$id])
                : Http::response(['code' => 'PROJECT_NOT_FOUND', 'message' => 'x', 'details' => ['requestedProjectId' => $id]], 404);
        };
    }
}
