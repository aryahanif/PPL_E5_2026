<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AuditPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const PROJECT = '019a0000-d101-7000-8000-000000000014';

    private const MOM = '019a0000-2222-7222-8222-000000000003';

    private const CHANGE_REQUEST = '019a0000-6666-7666-8666-000000000002';

    private function login(string $accountId): void
    {
        $this->post('/dev-login', ['accountId' => $accountId]);
    }

    private function recordEvent(
        string $entityType,
        string $entityId,
        string $action,
        string $actorAccountId,
        string $actorRole,
        string $projectId = self::PROJECT,
        string $requestId = '550e8400-e29b-41d4-a716-446655440000',
        string $reason = 'Keputusan sesuai pembahasan proyek',
    ): AuditEvent {
        return AuditEvent::create([
            'occurred_at' => Carbon::parse('2026-11-29 03:00:00', 'UTC'),
            'actor_account_id' => $actorAccountId,
            'actor_role' => $actorRole,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'project_id' => $projectId,
            'before' => ['status' => 'IN_REVIEW'],
            'after' => ['status' => 'FINAL'],
            'result' => 'SUCCESS',
            'reason' => $reason,
            'request_id' => $requestId,
            'app_version' => 'test-version',
        ]);
    }

    private function auditUrl(string $query = ''): string
    {
        return '/projects/'.self::PROJECT.'/audit'.$query;
    }

    public function test_pm_can_view_audit_events_and_filter_by_object(): void
    {
        $this->recordEvent(
            'MOM',
            self::MOM,
            'MOM_FINALIZED',
            '019a0000-f101-7000-8000-000000000007',
            'PM',
        );
        $this->recordEvent(
            'CHANGE_REQUEST',
            self::CHANGE_REQUEST,
            'CHANGE_REQUEST_DECIDED',
            '019a0000-f101-7000-8000-000000000042',
            'TL',
        );
        $this->recordEvent(
            'MOM',
            self::MOM,
            'MOM_FINALIZED',
            '019a0000-f101-7000-8000-000000000007',
            'PM',
            '019a0000-d101-7000-8000-000000000016',
            '660e8400-e29b-41d4-a716-446655440000',
            'Catatan proyek lain',
        );
        $this->login('019a0000-f101-7000-8000-000000000007');

        $this->get($this->auditUrl())->assertOk()
            ->assertSee('Jejak Audit')
            ->assertSee('MoM difinalkan')
            ->assertSee('Keputusan CR dicatat')
            ->assertSee('PM Contoh')
            ->assertSee('TL')
            ->assertSee('29 Nov 2026 10:00')
            ->assertSee('IN_REVIEW')
            ->assertSee('FINAL')
            ->assertSee('Keputusan sesuai pembahasan proyek')
            ->assertSee('550e8400-e29b-41d4-a716-446655440000')
            ->assertDontSee('Catatan proyek lain')
            ->assertDontSee('660e8400-e29b-41d4-a716-446655440000')
            ->assertSee('href="/moms/'.self::MOM.'"', false)
            ->assertSee('href="/change-requests/'.self::CHANGE_REQUEST.'"', false);

        $this->get($this->auditUrl('?entityType=CHANGE_REQUEST&entityId='.self::CHANGE_REQUEST))->assertOk()
            ->assertSee('Keputusan CR dicatat')
            ->assertDontSee('MOM difinalkan');

        $this->get('/moms/'.self::MOM)->assertOk()
            ->assertSee('Lihat jejak audit')
            ->assertSee('/projects/'.self::PROJECT.'/audit?entityType=MOM&amp;entityId='.self::MOM, false);
        $this->get('/change-requests/'.self::CHANGE_REQUEST)->assertOk()
            ->assertSee('Lihat jejak audit')
            ->assertSee('/projects/'.self::PROJECT.'/audit?entityType=CHANGE_REQUEST&amp;entityId='.self::CHANGE_REQUEST, false);
    }

    public function test_tl_can_view_project_audit_events(): void
    {
        $this->recordEvent(
            'MOM',
            self::MOM,
            'MOM_FINALIZED',
            '019a0000-f101-7000-8000-000000000042',
            'TL',
        );
        $this->login('019a0000-f101-7000-8000-000000000042');

        $this->get($this->auditUrl())->assertOk()
            ->assertSee('MoM difinalkan')
            ->assertSee('Jejak Audit');
    }

    public function test_tw_cannot_view_audit_page_or_sidebar_link(): void
    {
        $this->login('019a0000-f101-7000-8000-000000000091');

        $this->get('/projects/'.self::PROJECT.'/change-requests')->assertOk()
            ->assertDontSee('Jejak Audit');

        $this->get($this->auditUrl())->assertForbidden();
    }

    public function test_empty_audit_page_shows_empty_state(): void
    {
        $this->login('019a0000-f101-7000-8000-000000000007');

        $this->get($this->auditUrl())->assertOk()
            ->assertSee('Belum ada jejak audit.');
    }
}
