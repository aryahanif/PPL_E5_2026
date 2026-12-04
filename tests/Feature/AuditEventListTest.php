<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** m9-be-05 GET /api/v1/projects/{projectId}/audit-events. */
class AuditEventListTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const PROJECT = '019a0000-d101-7000-8000-000000000014';

    private const PM = '019a0000-f101-7000-8000-000000000007';

    private const TL = '019a0000-f101-7000-8000-000000000042';

    private const TW = '019a0000-f101-7000-8000-000000000091';

    private const NON_MEMBER = '019a0000-f101-7000-8000-000000000092';

    private const EVENT = 'a1b2c3d4-1111-4111-8111-123456789001';

    private const MOM = '019a0000-2222-7222-8222-000000000003';

    private function list(
        string $projectId = self::PROJECT,
        string $account = self::PM,
        string $query = '',
    ) {
        return $this->withToken("mock-{$account}")
            ->getJson("/api/v1/projects/{$projectId}/audit-events{$query}");
    }

    private function createEvent(array $attributes = []): AuditEvent
    {
        return AuditEvent::forceCreate(array_replace([
            'id' => self::EVENT,
            'occurred_at' => '2026-11-30 16:30:00',
            'actor_account_id' => self::TL,
            'actor_role' => 'TL',
            'action' => 'MOM_FINALIZED',
            'entity_type' => 'MOM',
            'entity_id' => self::MOM,
            'project_id' => self::PROJECT,
            'before' => ['status' => 'IN_REVIEW'],
            'after' => ['status' => 'FINAL'],
            'result' => 'SUCCESS',
            'reason' => null,
            'request_id' => null,
            'app_version' => 'dev',
        ], $attributes));
    }

    public function test_pm_gets_exact_audit_event_without_wrapper(): void
    {
        $this->createEvent();

        $response = $this->list()->assertOk();

        $response->assertExactJson([[
            'eventId' => self::EVENT,
            'occurredAt' => '2026-11-30T16:30:00Z',
            'actorAccountId' => self::TL,
            'actorRole' => 'TL',
            'action' => 'MOM_FINALIZED',
            'entityType' => 'MOM',
            'entityId' => self::MOM,
            'projectId' => self::PROJECT,
            'before' => ['status' => 'IN_REVIEW'],
            'after' => ['status' => 'FINAL'],
            'result' => 'SUCCESS',
            'reason' => null,
            'requestId' => null,
            'appVersion' => 'dev',
        ]]);

        $response->assertJsonMissingPath('data');

        $decoded = json_decode($response->getContent());

        $this->assertIsArray($decoded);
        $this->assertIsObject($decoded[0]->before);
        $this->assertIsObject($decoded[0]->after);
    }

    public function test_nullable_and_empty_snapshot_fields_match_contract(): void
    {
        $requestId = 'b1b2c3d4-2222-4222-8222-123456789002';

        $this->createEvent([
            'before' => null,
            'after' => [],
            'reason' => 'Catatan pengujian audit',
            'request_id' => $requestId,
            'app_version' => null,
        ]);

        $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789002',
            'occurred_at' => '2026-11-30 16:40:00',
            'before' => [],
            'after' => null,
        ]);

        $response = $this->list()
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.before', null)
            ->assertJsonPath('0.reason', 'Catatan pengujian audit')
            ->assertJsonPath('0.requestId', $requestId)
            ->assertJsonPath('0.appVersion', null)
            ->assertJsonPath('1.after', null);

        $decoded = json_decode($response->getContent());

        $this->assertNull($decoded[0]->before);
        $this->assertSame('{}', json_encode($decoded[0]->after));
        $this->assertSame('{}', json_encode($decoded[1]->before));
        $this->assertNull($decoded[1]->after);
    }

    public function test_tl_member_can_read_audit_events(): void
    {
        $this->createEvent();

        $this->list(account: self::TL)
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.eventId', self::EVENT);
    }

    public function test_empty_audit_events_returns_empty_array(): void
    {
        $this->list()
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_events_are_ordered_oldest_first_and_limited_to_project(): void
    {
        $newest = $this->createEvent();

        $oldest = $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789002',
            'occurred_at' => '2026-11-29 09:00:00',
        ]);

        $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789003',
            'project_id' => '019a0000-d101-7000-8000-000000000016',
            'occurred_at' => '2026-11-28 09:00:00',
        ]);

        $this->list()
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('*.eventId', [
                $oldest->id,
                $newest->id,
            ]);
    }

    public function test_filters_by_entity_type_and_entity_id(): void
    {
        $mom = $this->createEvent();

        $otherMom = $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789002',
            'entity_id' => '7c1e2a90-1b3d-4f8a-9e21-5a6b7c8d9e01',
            'occurred_at' => '2026-11-30 16:40:00',
        ]);

        $change = $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789003',
            'actor_account_id' => self::PM,
            'actor_role' => 'PM',
            'action' => 'CHANGE_REQUEST_DECIDED',
            'entity_type' => 'CHANGE_REQUEST',
            'entity_id' => '9c765e11-6b55-42be-9a26-4dc6d4fac511',
            'occurred_at' => '2026-11-30 16:50:00',
            'before' => ['status' => 'ANALYZED'],
            'after' => ['status' => 'APPROVED'],
        ]);

        $this->list(query: '?entityType=MOM')
            ->assertOk()
            ->assertJsonPath('*.eventId', [
                $mom->id,
                $otherMom->id,
            ]);

        $this->list(query: '?entityType=CHANGE_REQUEST')
            ->assertOk()
            ->assertJsonPath('*.eventId', [$change->id]);

        $this->list(query: '?entityId='.$otherMom->entity_id)
            ->assertOk()
            ->assertJsonPath('*.eventId', [$otherMom->id]);

        $this->list(query: '?entityType=MOM&entityId='.$mom->entity_id)
            ->assertOk()
            ->assertJsonPath('*.eventId', [$mom->id]);

        $this->list(query: '?entityType=MOM&entityId='.$change->entity_id)
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_wib_period_boundaries_are_inclusive(): void
    {
        $before = $this->createEvent([
            'occurred_at' => '2026-11-29 16:59:59',
        ]);

        $start = $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789002',
            'occurred_at' => '2026-11-29 17:00:00',
        ]);

        $end = $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789003',
            'occurred_at' => '2026-11-30 16:59:59',
        ]);

        $after = $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789004',
            'occurred_at' => '2026-11-30 17:00:00',
        ]);

        $this->list(query: '?periodStart=2026-11-30&periodEnd=2026-11-30')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('*.eventId', [
                $start->id,
                $end->id,
            ]);

        $this->list(query: '?periodStart=2026-11-30')
            ->assertOk()
            ->assertJsonPath('*.eventId', [
                $start->id,
                $end->id,
                $after->id,
            ]);

        $this->list(query: '?periodEnd=2026-11-30')
            ->assertOk()
            ->assertJsonPath('*.eventId', [
                $before->id,
                $start->id,
                $end->id,
            ]);
    }

    public function test_all_filters_are_applied_together(): void
    {
        $matching = $this->createEvent();

        $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789002',
            'entity_type' => 'CHANGE_REQUEST',
            'action' => 'CHANGE_REQUEST_DECIDED',
        ]);

        $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789003',
            'entity_id' => '7c1e2a90-1b3d-4f8a-9e21-5a6b7c8d9e01',
        ]);

        $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789004',
            'occurred_at' => '2026-11-29 16:59:59',
        ]);

        $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789005',
            'occurred_at' => '2026-12-01 17:00:00',
        ]);

        $this->createEvent([
            'id' => 'a1b2c3d4-1111-4111-8111-123456789006',
            'project_id' => '019a0000-d101-7000-8000-000000000016',
        ]);

        $this->list(
            query: '?entityType=MOM&entityId='.self::MOM
                .'&periodStart=2026-11-30&periodEnd=2026-12-01',
        )
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.eventId', $matching->id);
    }

    public function test_reversed_period_is_400(): void
    {
        $this->list(query: '?periodStart=2026-11-30&periodEnd=2026-11-29')
            ->assertStatus(400)
            ->assertExactJson([
                'code' => 'INVALID_PERIOD',
                'message' => 'Periode audit tidak valid atau periodEnd lebih awal dari periodStart',
            ]);
    }

    public function test_invalid_period_format_is_400(): void
    {
        $expected = [
            'code' => 'INVALID_PERIOD',
            'message' => 'Periode audit tidak valid atau periodEnd lebih awal dari periodStart',
        ];

        $this->list(query: '?periodStart=30-11-2026')
            ->assertStatus(400)
            ->assertExactJson($expected);

        $this->list(query: '?periodEnd=30-11-2026')
            ->assertStatus(400)
            ->assertExactJson($expected);

        $this->list(query: '?periodStart=2026-11-31')
            ->assertStatus(400)
            ->assertExactJson($expected);
    }

    public function test_array_period_parameters_are_400(): void
    {
        $expected = [
            'code' => 'INVALID_PERIOD',
            'message' => 'Periode audit tidak valid atau periodEnd lebih awal dari periodStart',
        ];

        $queries = [
            '?periodStart[]=2026-11-01&periodEnd=2026-11-30',
            '?periodStart=2026-11-01&periodEnd[]=2026-11-30',
            '?periodStart[]=2026-11-01',
            '?periodEnd[]=2026-11-30',
            '?periodStart[]=2026-11-01&periodEnd[]=2026-11-30',
        ];

        foreach ($queries as $query) {
            $this->list(query: $query)
                ->assertStatus(400)
                ->assertExactJson($expected);
        }
    }

    public function test_invalid_entity_filters_are_400(): void
    {
        $queries = [
            ['?entityId=invalid-uuid', 'entityId'],
            ['?entityId[]=invalid-uuid', 'entityId'],
            ['?entityType[]=MOM', 'entityType'],
            ['?entityType=', 'entityType'],
            ['?entityId=', 'entityId'],
        ];

        foreach ($queries as [$query, $field]) {
            $this->list(query: $query)
                ->assertStatus(400)
                ->assertExactJson([
                    'code' => 'VALIDATION_ERROR',
                    'message' => "Data tidak valid: {$field}",
                ]);
        }
    }

    public function test_empty_period_parameters_are_400(): void
    {
        $queries = [
            '?periodStart=',
            '?periodEnd=',
            '?periodStart=&periodEnd=',
        ];

        foreach ($queries as $query) {
            $this->list(query: $query)
                ->assertStatus(400)
                ->assertExactJson([
                    'code' => 'INVALID_PERIOD',
                    'message' => 'Periode audit tidak valid atau periodEnd lebih awal dari periodStart',
                ]);
        }
    }

    public function test_missing_token_is_401(): void
    {
        $this->getJson('/api/v1/projects/'.self::PROJECT.'/audit-events')
            ->assertStatus(401)
            ->assertExactJson([
                'code' => 'UNAUTHORIZED',
                'message' => 'Token tidak ada atau tidak sah',
            ]);
    }

    public function test_unknown_token_is_401(): void
    {
        $this->list(account: 'acc-unknown')
            ->assertStatus(401)
            ->assertExactJson([
                'code' => 'UNAUTHORIZED',
                'message' => 'Token tidak ada atau tidak sah',
            ]);
    }

    public function test_tw_member_is_403(): void
    {
        $this->createEvent();

        $this->list(account: self::TW)
            ->assertStatus(403)
            ->assertExactJson([
                'code' => 'FORBIDDEN',
                'message' => 'Hanya PM atau TL yang dapat melihat jejak audit',
            ]);
    }

    public function test_non_member_is_403(): void
    {
        $this->createEvent();

        $this->list(account: self::NON_MEMBER)
            ->assertStatus(403)
            ->assertExactJson([
                'code' => 'FORBIDDEN',
                'message' => 'Anda bukan anggota proyek ini',
            ]);
    }

    public function test_tl_non_member_is_403(): void
    {
        $this->list(
            projectId: '019a0000-d101-7000-8000-000000000015',
            account: self::TL,
        )
            ->assertStatus(403)
            ->assertExactJson([
                'code' => 'FORBIDDEN',
                'message' => 'Anda bukan anggota proyek ini',
            ]);
    }

    public function test_unknown_project_is_404(): void
    {
        $projectId = '019a0000-d101-7000-8000-000000000999';

        $this->list(projectId: $projectId)
            ->assertStatus(404)
            ->assertExactJson([
                'code' => 'PROJECT_NOT_FOUND',
                'message' => "Proyek {$projectId} tidak ditemukan",
            ]);
    }

    public function test_pm_can_read_audit_events_of_inactive_project(): void
    {
        $projectId = '019a0000-d101-7000-8000-000000000015';

        $this->createEvent([
            'project_id' => $projectId,
        ]);

        $this->list(projectId: $projectId)
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.eventId', self::EVENT);
    }

    public function test_patch_audit_events_is_405(): void
    {
        $event = $this->createEvent();

        $original = $event->getRawOriginal();

        $this->withToken('mock-'.self::PM)
            ->patchJson(
                '/api/v1/projects/'.self::PROJECT.'/audit-events',
                ['reason' => 'Catatan audit diubah'],
            )
            ->assertStatus(405)
            ->assertExactJson([
                'code' => 'METHOD_NOT_ALLOWED',
                'message' => 'Metode HTTP tidak didukung',
            ]);

        $this->assertDatabaseCount('audit_events', 1);

        $this->assertSame(
            $original,
            AuditEvent::sole()->getRawOriginal(),
        );
    }

    public function test_delete_audit_events_is_405(): void
    {
        $event = $this->createEvent();

        $original = $event->getRawOriginal();

        $this->withToken('mock-'.self::PM)
            ->deleteJson(
                '/api/v1/projects/'.self::PROJECT.'/audit-events',
            )
            ->assertStatus(405)
            ->assertExactJson([
                'code' => 'METHOD_NOT_ALLOWED',
                'message' => 'Metode HTTP tidak didukung',
            ]);

        $this->assertDatabaseCount('audit_events', 1);

        $this->assertSame(
            $original,
            AuditEvent::sole()->getRawOriginal(),
        );
    }
}
