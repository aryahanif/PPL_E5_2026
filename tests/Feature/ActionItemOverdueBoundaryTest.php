<?php

namespace Tests\Feature;

use App\Models\ActionItem;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * TC-06 (BR-02 batas): overdue is computed on the WIB calendar day, never on the UTC one.
 * An item due on 2026-12-01 is on time until 23:59:59 WIB that day and overdue from 00:00:00 WIB
 * on 2026-12-02, which is still 2026-12-01 17:00:00 in UTC. An overdue item can still be completed.
 */
class ActionItemOverdueBoundaryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const ITEM = '019a0000-3333-7333-8333-000000000001'; // TODO, PIC TL

    private const PROJECT = '019a0000-d101-7000-8000-000000000014';

    private const TL = '019a0000-f101-7000-8000-000000000042';

    protected function setUp(): void
    {
        parent::setUp();

        config(['e5.display_timezone' => 'Asia/Jakarta']);
        ActionItem::whereKey(self::ITEM)->update(['due_date' => '2026-12-01']);
    }

    private function atWib(string $dateTime): void
    {
        $this->travelTo(CarbonImmutable::parse($dateTime, 'Asia/Jakarta'));
    }

    /** @return list<array<string, mixed>> */
    private function listItems(string $extraQuery = ''): array
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken('mock-'.self::TL)
            ->getJson('/api/v1/action-items?projectId='.self::PROJECT.$extraQuery)
            ->assertOk()->json();
    }

    private function apiOverdueFlag(): bool
    {
        return (bool) collect($this->listItems())->firstWhere('actionItemId', self::ITEM)['overdue'];
    }

    private function inOverdueFilter(): bool
    {
        return in_array(self::ITEM, array_column($this->listItems('&overdue=true'), 'actionItemId'), true);
    }

    private function change(array $body)
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken('mock-'.self::TL)->patchJson('/api/v1/action-items/'.self::ITEM.'/status', $body);
    }

    public function test_due_today_is_not_overdue_at_the_first_second_of_the_day_in_wib(): void
    {
        $this->atWib('2026-12-01 00:00:00');

        $this->assertSame('2026-11-30', now('UTC')->toDateString(), 'UTC is still the previous day');
        $this->assertFalse(ActionItem::find(self::ITEM)->isOverdue());
        $this->assertFalse($this->apiOverdueFlag());
        $this->assertFalse($this->inOverdueFilter());
    }

    public function test_due_today_is_not_overdue_at_the_last_second_of_the_day_in_wib(): void
    {
        $this->atWib('2026-12-01 23:59:59');

        $this->assertSame('2026-12-01', now('UTC')->toDateString());
        $this->assertFalse(ActionItem::find(self::ITEM)->isOverdue());
        $this->assertFalse($this->apiOverdueFlag());
        $this->assertFalse($this->inOverdueFilter());
    }

    public function test_item_is_overdue_at_midnight_wib_while_utc_is_still_the_previous_day(): void
    {
        $this->atWib('2026-12-02 00:00:00');

        $this->assertSame('2026-12-01', now('UTC')->toDateString(), 'UTC is still the due date');
        $this->assertTrue(ActionItem::find(self::ITEM)->isOverdue());
        $this->assertTrue($this->apiOverdueFlag());
        $this->assertTrue($this->inOverdueFilter());
    }

    public function test_overdue_item_can_still_be_completed_at_the_boundary(): void
    {
        $this->atWib('2026-12-02 00:00:00');

        $this->change(['status' => 'IN_PROGRESS'])->assertOk()
            ->assertJsonPath('status', 'IN_PROGRESS')
            ->assertJsonPath('overdue', true);

        $this->change(['status' => 'DONE'])->assertOk()
            ->assertJsonPath('status', 'DONE')
            ->assertJsonPath('overdue', false);

        $this->assertNotNull(ActionItem::find(self::ITEM)->completed_at);
        $this->assertFalse($this->inOverdueFilter(), 'a DONE item is never overdue');
    }
}
