<?php

namespace Tests\Feature\Subscriptions;

use App\Models\Debt;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SubscriptionInputTest extends TestCase
{
    use RefreshDatabase;

    /** A subscription with an unpaid debt, for the payment route. */
    private Subscription $existing;

    /** A member and plan that a create would accept. */
    private Member $member;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->existing = Subscription::factory()->create();
        Debt::factory()->create(['subscription_id' => $this->existing->id]);
        $this->member = Member::factory()->create();
        $this->plan = Plan::factory()->create();
    }

    #[TestWith(['start_date', "2026-01-15\n"])]
    #[TestWith(['start_date', "\t2026-01-15"])]
    #[TestWith(['start_date', "2026-01-15\0"])]
    #[TestWith(['start_date', "\r\n"])]
    #[TestWith(['start_date', "Bad \xC3\x28"])]
    #[TestWith(['member_id', "1\n"])]
    #[TestWith(['plan_id', "1\x7F"])]
    #[TestWith(['member_id', "\xC3\x28"])]
    public function test_create_rejects_unsafe_text_in_form_data(string $field, string $value): void
    {
        $this->assertRejected($this->form('/api/subscriptions', [...$this->input(), $field => $value]), $field);
    }

    #[TestWith(["100\n"])]
    #[TestWith(["100\0"])]
    #[TestWith(["\xC3\x28"])]
    #[TestWith([' 100'])]
    #[TestWith(['1.5'])]
    #[TestWith(['-1'])]
    public function test_a_payment_rejects_a_form_value_that_is_not_a_digit_string(string $value): void
    {
        $this->assertRejected($this->form($this->paymentUrl(), ['amount' => $value]), 'amount');
    }

    #[TestWith(['member_id', '"1"'])]
    #[TestWith(['member_id', '1.0'])]
    #[TestWith(['plan_id', '"1"'])]
    #[TestWith(['plan_id', 'true'])]
    #[TestWith(['start_date', '20260115'])]
    #[TestWith(['start_date', '"2026/01/15"'])]
    #[TestWith(['start_date', '"2026-01-15T00:00:00"'])]
    #[TestWith(['start_date', '["2026-01-15"]'])]
    #[TestWith(['start_date', '"2026-01-15\n"'])]
    public function test_create_rejects_a_wrong_json_type_or_format(string $field, string $json): void
    {
        $values = [
            'member_id' => (string) $this->member->id,
            'plan_id' => (string) $this->plan->id,
            'start_date' => '"2026-01-15"',
            $field => $json,
        ];
        $body = '{'.collect($values)->map(fn (string $value, string $key) => "\"{$key}\":{$value}")->implode(',').'}';

        $this->assertRejected($this->send('/api/subscriptions', $body), $field);
    }

    #[DataProvider('malformedBodies')]
    public function test_create_rejects_a_malformed_body(string $body, string $errorKey): void
    {
        $this->assertRejected($this->send('/api/subscriptions', $body), $errorKey);
    }

    #[DataProvider('malformedBodies')]
    public function test_a_payment_rejects_a_malformed_body(string $body, string $errorKey): void
    {
        $this->assertRejected($this->send($this->paymentUrl(), $body), $errorKey);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function malformedBodies(): array
    {
        $bad = "\"\xC3\x28\"";

        return [
            'invalid UTF-8 in member_id' => ["{\"member_id\":{$bad}}", 'member_id'],
            'invalid UTF-8 in plan_id' => ["{\"plan_id\":{$bad}}", 'plan_id'],
            'invalid UTF-8 in start_date' => ["{\"start_date\":{$bad}}", 'start_date'],
            'invalid UTF-8 in amount' => ["{\"amount\":{$bad}}", 'amount'],
            'invalid UTF-8 in status' => ["{\"status\":{$bad}}", 'status'],
            'invalid UTF-8 in price' => ["{\"price\":{$bad}}", 'price'],
            'invalid UTF-8 in currency' => ["{\"currency\":{$bad}}", 'currency'],
            'invalid UTF-8 in the interval' => ["{\"billing_interval_months\":{$bad}}", 'billing_interval_months'],
            'invalid UTF-8 in another field' => ["{\"note\":{$bad}}", 'body'],
            'syntax error' => ['{"amount":100', 'body'],
            'whitespace only' => [" \t\r\n ", 'body'],
            'a number' => ['5', 'body'],
            'null' => ['null', 'body'],
            'a non-empty array' => ['[{"amount":100}]', 'body'],
        ];
    }

    #[TestWith(['freeze'])]
    #[TestWith(['resume'])]
    #[TestWith(['cancel'])]
    public function test_a_state_change_rejects_a_malformed_body(string $action): void
    {
        $this->assertRejected($this->send("/api/subscriptions/{$this->existing->id}/{$action}", '{"status":'), 'body');
    }

    #[TestWith(['text/plain'])]
    #[TestWith(['multipart/mixed; boundary=x'])]
    #[TestWith(['multipart/form-data; boundary=x; y=/json'])]
    public function test_other_content_types_are_rejected(string $contentType): void
    {
        $this->assertRejected($this->send($this->paymentUrl(), '{"amount":100}', $contentType), 'body');
        $this->assertRejected($this->send('/api/subscriptions', json_encode($this->input()), $contentType), 'body');
    }

    public function test_an_empty_body_is_accepted(): void
    {
        $this->send("/api/subscriptions/{$this->existing->id}/freeze", '')->assertOk();
    }

    public function test_create_accepts_multipart_digit_strings(): void
    {
        $this->call('POST', '/api/subscriptions', array_map('strval', $this->input()), server: [
            'CONTENT_TYPE' => 'multipart/form-data; boundary=x',
            'HTTP_ACCEPT' => 'application/json',
        ])->assertCreated();
    }

    private function assertRejected(TestResponse $response, string $errorKey): void
    {
        $response->assertUnprocessable()->assertJsonValidationErrors($errorKey);

        $this->assertDatabaseCount('subscriptions', 1);
        $this->assertDatabaseCount('debts', 1);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('active', DB::table('subscriptions')->value('status'));
        $this->assertSame(500, DB::table('debts')->value('amount_owed'));
    }

    /**
     * @return array<string, mixed>
     */
    private function input(): array
    {
        return ['member_id' => $this->member->id, 'plan_id' => $this->plan->id, 'start_date' => '2026-01-15'];
    }

    private function paymentUrl(): string
    {
        return "/api/subscriptions/{$this->existing->id}/payments";
    }

    private function form(string $uri, array $input): TestResponse
    {
        return $this->call('POST', $uri, $input, server: [
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'HTTP_ACCEPT' => 'application/json',
        ]);
    }

    private function send(string $uri, string $body, string $contentType = 'application/json'): TestResponse
    {
        $server = ['CONTENT_TYPE' => $contentType, 'HTTP_ACCEPT' => 'application/json'];

        return $this->call('POST', $uri, server: $server, content: $body);
    }
}
