<?php

namespace Tests\Feature;

use App\Enums\ChangeRequestStatus;
use App\Enums\ChangeSource;
use App\Enums\ChangeType;
use App\Enums\MomStatus;
use App\Models\AuditEvent;
use App\Models\ChangeRequest;
use App\Models\Meeting;
use App\Models\Mom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use LogicException;
use Tests\TestCase;

/** m9-be-02: audit_events written by App\Services\AuditRecorder. */
class AuditEventTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const PENDING = '019a0000-6666-7666-8666-000000000002';

    private const ANALYZED = '019a0000-6666-7666-8666-000000000003';

    private const PROJECT = '019a0000-d101-7000-8000-000000000014';

    private const DONE_NO_MOM = '019a0000-1111-7111-8111-000000000002';

    private const PM = '019a0000-f101-7000-8000-000000000007';

    private const TL = '019a0000-f101-7000-8000-000000000042';

    private const TW = '019a0000-f101-7000-8000-000000000091';

    private function makeAnalyzed(): void
    {
        ChangeRequest::forceCreate([
            'id' => self::ANALYZED,
            'project_id' => self::PROJECT,
            'mom_id' => '019a0000-2222-7222-8222-000000000003',
            'change_description' => 'Penambahan validasi login',
            'source' => ChangeSource::USER,
            'change_type' => ChangeType::SCOPE,
            'is_formal_cr' => true,
            'baseline_item_id' => '019a0000-e301-7000-8000-000000014001',
            'impact' => 'Dampak rendah',
            'analyzed_by' => self::TL,
            'status' => ChangeRequestStatus::ANALYZED,
            'created_by' => self::PM,
        ]);
    }

    private function decide(string $id, array $body, string $account = self::PM, array $headers = [])
    {
        return $this->withToken("mock-{$account}")
            ->withHeaders($headers)
            ->patchJson("/api/v1/change-requests/{$id}/decision", $body);
    }

    public function test_cr_decision_writes_one_complete_audit_event(): void
    {
        $this->makeAnalyzed();
        config()->set('app.version', 'm9-audit-test');

        $response = $this->decide(self::ANALYZED, ['decision' => 'APPROVED', 'decisionNote' => 'Disetujui'])
            ->assertOk();

        $this->assertSame(1, AuditEvent::count());
        $event = AuditEvent::first();

        $this->assertTrue(\Illuminate\Support\Str::isUuid($event->id));
        $this->assertSame('CHANGE_REQUEST_DECIDED', $event->action);
        $this->assertSame(self::PM, $event->actor_account_id);
        $this->assertSame('PM', $event->actor_role);
        $this->assertSame('CHANGE_REQUEST', $event->entity_type);
        $this->assertSame(self::ANALYZED, $event->entity_id);
        $this->assertSame(self::PROJECT, $event->project_id);
        $this->assertSame(['status' => 'ANALYZED', 'decisionNote' => null], $event->before);
        $this->assertSame(['status' => 'APPROVED', 'decisionNote' => 'Disetujui'], $event->after);
        $this->assertSame('SUCCESS', $event->result);
        $this->assertSame('Disetujui', $event->reason);
        $this->assertSame($response->headers->get('X-Request-Id'), $event->request_id);
        $this->assertSame('m9-audit-test', $event->app_version);
        $this->assertNotNull($event->occurred_at);
    }

    public function test_client_request_id_is_stored_exactly(): void
    {
        $this->makeAnalyzed();
        $requestId = '550e8400-e29b-41d4-a716-446655440000';

        $this->decide(self::ANALYZED, ['decision' => 'REJECTED', 'decisionNote' => 'Di luar anggaran'], self::PM, ['X-Request-Id' => $requestId])
            ->assertOk()
            ->assertHeader('X-Request-Id', $requestId);

        $this->assertSame($requestId, AuditEvent::sole()->request_id);
    }

    public function test_mom_finalization_writes_one_mom_finalized_event(): void
    {
        $mom = Mom::create([
            'meeting_id' => self::DONE_NO_MOM,
            'meeting_date' => now()->subDays(2)->toDateString(),
            'discussion' => 'Bahasan',
            'decision' => 'Keputusan',
            'status' => MomStatus::IN_REVIEW,
            'written_by' => self::TW,
        ]);

        // Only TL may review (finalize) a MoM.
        $this->withToken('mock-'.self::TL)
            ->patchJson("/api/v1/moms/{$mom->id}/status", ['status' => 'FINAL'])
            ->assertOk()->assertJsonPath('status', 'FINAL');

        $event = AuditEvent::sole();
        $this->assertSame('MOM_FINALIZED', $event->action);
        $this->assertSame('MOM', $event->entity_type);
        $this->assertSame($mom->id, $event->entity_id);
        $this->assertSame(Meeting::find(self::DONE_NO_MOM)->project_id, $event->project_id);
        $this->assertSame(self::TL, $event->actor_account_id);
        $this->assertSame('TL', $event->actor_role);
        $this->assertSame(['status' => 'IN_REVIEW'], $event->before);
        $this->assertSame(['status' => 'FINAL'], $event->after);
        $this->assertNull($event->reason);
    }

    public function test_rejected_requests_write_no_event(): void
    {
        $this->makeAnalyzed();

        // 400: empty decisionNote
        $this->decide(self::ANALYZED, ['decision' => 'APPROVED', 'decisionNote' => ''])
            ->assertStatus(400)->assertJsonPath('code', 'VALIDATION_ERROR');

        // 409: invalid transition (PENDING_ANALYSIS cannot be decided)
        $this->decide(self::PENDING, ['decision' => 'APPROVED', 'decisionNote' => 'x'])
            ->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');

        $this->assertSame(0, AuditEvent::count());

        // 403: TW may not decide. The mock guard keeps the previous user, so reset it.
        $this->app['auth']->forgetGuards();
        $this->decide(self::ANALYZED, ['decision' => 'APPROVED', 'decisionNote' => 'x'], self::TW)
            ->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');

        $this->assertSame(0, AuditEvent::count());
    }

    public function test_second_decision_is_409_and_writes_no_second_event(): void
    {
        $this->makeAnalyzed();
        $body = ['decision' => 'APPROVED', 'decisionNote' => 'Disetujui'];

        $this->decide(self::ANALYZED, $body)->assertOk();
        $this->decide(self::ANALYZED, $body)
            ->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');

        $this->assertSame(1, AuditEvent::count());
    }

    public function test_audit_event_cannot_be_updated_or_deleted(): void
    {
        $this->makeAnalyzed();
        $this->decide(self::ANALYZED, ['decision' => 'APPROVED', 'decisionNote' => 'Disetujui'])->assertOk();

        $event = AuditEvent::sole();

        try {
            $event->update(['reason' => 'diubah']);
            $this->fail('Update should throw');
        } catch (LogicException $e) {
            $this->assertSame('Audit event tidak boleh diubah atau dihapus', $e->getMessage());
        }

        try {
            $event->delete();
            $this->fail('Delete should throw');
        } catch (LogicException $e) {
            $this->assertSame('Audit event tidak boleh diubah atau dihapus', $e->getMessage());
        }

        $fresh = AuditEvent::sole();
        $this->assertSame($event->id, $fresh->id);
        $this->assertSame('Disetujui', $fresh->reason);
    }

    public function test_occurred_at_is_stored_in_utc(): void
    {
        $this->makeAnalyzed();
        Carbon::setTestNow(Carbon::parse('2026-11-29 03:00:00', 'UTC'));

        // Even if PHP's default timezone is WIB, the stored value must be UTC.
        $original = date_default_timezone_get();
        date_default_timezone_set('Asia/Jakarta');

        try {
            $this->decide(self::ANALYZED, ['decision' => 'APPROVED', 'decisionNote' => 'Disetujui'])->assertOk();
        } finally {
            date_default_timezone_set($original);
            Carbon::setTestNow();
        }

        $this->assertSame('2026-11-29 03:00:00', AuditEvent::sole()->getRawOriginal('occurred_at'));
    }
}
