<?php

namespace Tests\Feature;

use App\Enums\ChangeRequestStatus;
use App\Enums\ChangeSource;
use App\Enums\ChangeType;
use App\Models\AuditEvent;
use App\Models\ChangeRequest;
use App\Models\StatusHistory;
use App\Services\AuditRecorder;
use App\Services\StatusHistoryRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * Issue m9: audit resilience.
 * AC1 = 500 handler without internal details, AC2 / AU-05 = rollback when the
 * audit or history write fails, AC3 / AU-06 = resubmitted decision gives 409 without a
 * duplicate event.
 */
class AuditResilienceTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const ANALYZED = '019a0000-6666-7666-8666-000000000003';

    private const PM = '019a0000-f101-7000-8000-000000000007';

    private const TW = '019a0000-f101-7000-8000-000000000091';

    private const SECRET = 'rahasia-db-password-123 di /var/www/app/Secret.php';

    private function makeAnalyzed(): void
    {
        ChangeRequest::forceCreate([
            'id' => self::ANALYZED,
            'project_id' => '019a0000-d101-7000-8000-000000000014',
            'mom_id' => '019a0000-2222-7222-8222-000000000003',
            'change_description' => 'Penambahan validasi login',
            'source' => ChangeSource::USER,
            'change_type' => ChangeType::SCOPE,
            'is_formal_cr' => true,
            'baseline_item_id' => '019a0000-e301-7000-8000-000000014001',
            'impact' => 'Dampak rendah',
            'analyzed_by' => '019a0000-f101-7000-8000-000000000042',
            'status' => ChangeRequestStatus::ANALYZED,
            'created_by' => self::PM,
        ]);
    }

    private function decide(array $body, string $account = self::PM)
    {
        return $this->withToken("mock-{$account}")
            ->patchJson('/api/v1/change-requests/'.self::ANALYZED.'/decision', $body);
    }

    private function historyCount(): int
    {
        return StatusHistory::where('entity_type', ChangeRequest::HISTORY_TYPE)
            ->where('entity_id', self::ANALYZED)
            ->count();
    }

    // AC1: unexpected API error -> 500 INTERNAL_ERROR, no internal details, X-Request-Id present.
    public function test_unexpected_api_error_is_500_without_internal_details(): void
    {
        Route::get('/api/v1/_test/boom', fn () => throw new RuntimeException(self::SECRET));

        $response = $this->getJson('/api/v1/_test/boom');

        $response->assertStatus(500)->assertExactJson([
            'code' => 'INTERNAL_ERROR',
            'message' => 'Terjadi kesalahan pada server',
        ]);
        $this->assertStringNotContainsString('rahasia', $response->getContent());
        $this->assertStringNotContainsString('Secret.php', $response->getContent());
        $this->assertStringNotContainsString('trace', $response->getContent());
        $this->assertTrue(Str::isUuid($response->headers->get('X-Request-Id')));
    }

    // AC1: web pages are not answered with the JSON INTERNAL_ERROR.
    public function test_unexpected_web_error_is_not_json_internal_error(): void
    {
        Route::get('/_test/boom', fn () => throw new RuntimeException(self::SECRET));

        $response = $this->get('/_test/boom');

        $response->assertStatus(500);
        $this->assertStringNotContainsString('application/json', (string) $response->headers->get('Content-Type'));
        // The body is an HTML error page, not the API's { code, message } JSON.
        $this->assertNull(json_decode($response->getContent(), true));
    }

    // AC1: the existing 401/404/400/403 responses keep their own codes.
    public function test_existing_errors_keep_their_codes(): void
    {
        $this->makeAnalyzed();

        $this->getJson('/api/v1/me')
            ->assertStatus(401)->assertJsonPath('code', 'UNAUTHORIZED');

        $this->getJson('/api/v1/endpoint-yang-tidak-ada')
            ->assertStatus(404)->assertJsonPath('code', 'NOT_FOUND');

        $this->decide(['decision' => 'APPROVED', 'decisionNote' => ''])
            ->assertStatus(400)->assertJsonPath('code', 'VALIDATION_ERROR');

        // The mock guard keeps the previous user, so reset it before switching accounts.
        $this->app['auth']->forgetGuards();

        $this->decide(['decision' => 'APPROVED', 'decisionNote' => 'x'], self::TW)
            ->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');

        $this->assertSame('ANALYZED', ChangeRequest::find(self::ANALYZED)->status->value);
    }

    // AC3 / AU-06: a resubmitted decision is 409 and writes no duplicate event.
    public function test_resubmitted_decision_is_409_without_duplicate_history(): void
    {
        $this->makeAnalyzed();
        $body = ['decision' => 'APPROVED', 'decisionNote' => 'Disetujui'];

        $this->decide($body)->assertOk()->assertJsonPath('status', 'APPROVED');

        $countAfterFirst = $this->historyCount();
        $decidedAtAfterFirst = ChangeRequest::find(self::ANALYZED)->getRawOriginal('decided_at');
        $this->assertNotNull($decidedAtAfterFirst);

        $this->travel(5)->minutes();

        $this->decide($body)
            ->assertStatus(409)->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');

        $this->assertSame($countAfterFirst, $this->historyCount());
        $this->assertSame(1, AuditEvent::count());
        $changeRequest = ChangeRequest::find(self::ANALYZED);
        $this->assertSame($decidedAtAfterFirst, $changeRequest->getRawOriginal('decided_at'));
        $this->assertSame('APPROVED', $changeRequest->status->value);
    }

    // AC2 / AU-05: if the audit write fails, the whole decision is rolled back.
    public function test_failed_audit_write_rolls_back_decision(): void
    {
        $this->makeAnalyzed();
        $countBefore = $this->historyCount();

        $this->mock(AuditRecorder::class, function ($mock) {
            $mock->shouldReceive('record')->andThrow(new RuntimeException(self::SECRET));
        });

        $response = $this->decide(['decision' => 'APPROVED', 'decisionNote' => 'Disetujui']);

        $response->assertStatus(500)->assertExactJson([
            'code' => 'INTERNAL_ERROR',
            'message' => 'Terjadi kesalahan pada server',
        ]);
        $this->assertStringNotContainsString('rahasia', $response->getContent());

        $changeRequest = ChangeRequest::find(self::ANALYZED);
        $this->assertSame('ANALYZED', $changeRequest->status->value);
        $this->assertNull($changeRequest->decided_at);
        $this->assertNull($changeRequest->decided_by);
        $this->assertSame($countBefore, $this->historyCount());
        $this->assertSame(0, AuditEvent::count());
    }

    // AU-05 (extra): if the status history write fails, the decision is rolled back too.
    public function test_failed_history_write_rolls_back_decision(): void
    {
        $this->makeAnalyzed();
        $countBefore = $this->historyCount();

        $this->mock(StatusHistoryRecorder::class, function ($mock) {
            $mock->shouldReceive('record')->andThrow(new RuntimeException(self::SECRET));
        });

        $response = $this->decide(['decision' => 'APPROVED', 'decisionNote' => 'Disetujui']);

        $response->assertStatus(500)->assertExactJson([
            'code' => 'INTERNAL_ERROR',
            'message' => 'Terjadi kesalahan pada server',
        ]);
        $this->assertStringNotContainsString('rahasia', $response->getContent());

        $changeRequest = ChangeRequest::find(self::ANALYZED);
        $this->assertSame('ANALYZED', $changeRequest->status->value);
        $this->assertNull($changeRequest->decided_at);
        $this->assertNull($changeRequest->decided_by);
        $this->assertSame($countBefore, $this->historyCount());
        $this->assertSame(0, AuditEvent::count());
    }
}
