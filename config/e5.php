<?php

return [

    'version' => env('APP_VERSION', 'dev'),

    /*
    | How E-5 talks to other groups' services (PRD §9).
    | mock: read fixtures from database/mocks (default until the real APIs exist)
    | live: call the real service. Implemented for F-1, D-1 and E-3; E-4 stays mock.
    |
    | INTEGRATION_MODE is the default for every integration; F1_MODE, D1_MODE, E3_MODE and
    | E4_MODE override it one by one, e.g. INTEGRATION_MODE=mock + F1_MODE=live + D1_MODE=live.
    */
    'integration_mode' => env('INTEGRATION_MODE', 'mock'),

    'modes' => [
        'f1' => env('F1_MODE', env('INTEGRATION_MODE', 'mock')),
        'd1' => env('D1_MODE', env('INTEGRATION_MODE', 'mock')),
        'e3' => env('E3_MODE', env('INTEGRATION_MODE', 'mock')),
        'e4' => env('E4_MODE', env('INTEGRATION_MODE', 'mock')),
    ],

    /*
    | Settings used only when an integration runs in `live` mode. See doc/INTEGRASI_LIVE.md.
    */
    'live' => [
        // Seconds to wait for another group's service before answering 503 UPSTREAM_UNAVAILABLE.
        'timeout' => (int) env('UPSTREAM_TIMEOUT', 3),

        'f1' => [
            // Contract: https://api.anaheim-nimbus.internal/api/v1. F-1's demo server has NO /api/v1.
            'base_url' => env('F1_BASE_URL'),
            // Must be identical to F-1's JWT_SECRET; tokens are verified locally with it.
            'jwt_secret' => env('F1_JWT_SECRET'),
            // Optional token for lookups made without a user request. F-1 has no service token yet.
            'service_token' => env('F1_SERVICE_TOKEN'),
            // F-1 roleCode => E-5 role. F-1 v0.5.0 has PM, TL and TW as login roles (next to CEO,
            // COO, CTO, CFO, ADMIN, AM, EMPLOYEE, SPECIALIST), so the identity map is enough. A
            // role missing from this map is not an E-5 user.
            'role_map' => (function () {
                $pairs = [];

                foreach (array_filter(explode(',', (string) env('F1_ROLE_MAP', 'PM:PM,TL:TL,TW:TW'))) as $pair) {
                    [$from, $to] = array_pad(array_map('trim', explode(':', $pair, 2)), 2, '');

                    if ($from !== '' && $to !== '') {
                        $pairs[$from] = $to;
                    }
                }

                return $pairs;
            })(),
        ],

        'd1' => [
            // e.g. http://localhost:3000/api/v1
            'base_url' => env('D1_BASE_URL'),
            // D-1's detail endpoint needs a Bearer token. Sent when set; otherwise the F-1 token of
            // the user being served is forwarded.
            'token' => env('D1_TOKEN'),
            // Statuses listed from D-1, and the meaning of "active" when an answer has no `active`
            // flag. D-1's detail answer has one (REGISTERED = true) and then wins.
            'active_statuses' => array_values(array_filter(array_map('trim', explode(',', (string) env('D1_ACTIVE_STATUSES', 'REGISTERED'))))),
        ],

        'e3' => [
            // E-3 server base URL; E-5 calls GET {base_url}/projects/{projectId}/planning-references
            'base_url' => env('E3_BASE_URL'),
            // Optional. Sent when set; otherwise the F-1 token of the user being served is forwarded.
            // E-3 grants plan.read to PM and TL only, so a forwarded TW token is refused (503).
            'token' => env('E3_TOKEN'),
        ],

        'e4' => [
            // e.g. http://localhost:8002/api/v1
            'base_url' => env('E4_BASE_URL'),
        ],

        // Interim source of project members (nobody publishes them yet): {"<D-1 projectId>": ["<F-1 accountId>"]}.
        'project_members_file' => env('E5_PROJECT_MEMBERS_FILE', storage_path('app/project_members.json')),
    ],

    // Data is stored in UTC; pages show and "overdue" is calculated in this timezone.
    'display_timezone' => env('DISPLAY_TIMEZONE', 'Asia/Jakarta'),

    /*
    | BL-12 safe/late indicator. A project is DELAYED when actual progress is lower than
    | target progress by more than `tolerance` percentage points. Q-10 (threshold) is
    | still open with the partner, so it is configuration, not code.
    */
    'indicator' => [
        'tolerance' => (float) env('INDICATOR_TOLERANCE', 0),
    ],

    'mocks' => [
        'accounts' => database_path('mocks/f1_accounts.json'),
        'projects' => database_path('mocks/d1_projects.json'),
        'baselines' => database_path('mocks/e3_baselines.json'),
        'tasks' => database_path('mocks/e4_tasks.json'),
    ],

];
