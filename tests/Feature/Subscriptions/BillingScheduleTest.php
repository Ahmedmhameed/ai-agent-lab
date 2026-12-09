<?php

namespace Tests\Feature\Subscriptions;

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class BillingScheduleTest extends TestCase
{
    public function test_billing_is_scheduled_once_a_day_at_00_05_in_gaza(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(fn (Event $event) => str_contains((string) $event->command, 'subscriptions:bill'));

        $this->assertCount(1, $events);

        $event = $events->first();

        $this->assertSame('5 0 * * *', $event->expression);
        $this->assertSame('Asia/Gaza', $event->timezone);

        // 00:05 on 10 March in Gaza is still 9 March in UTC.
        $this->travelTo(CarbonImmutable::parse('2026-03-09 22:05:00', 'UTC'));
        $this->assertTrue($event->isDue($this->app));
    }
}
