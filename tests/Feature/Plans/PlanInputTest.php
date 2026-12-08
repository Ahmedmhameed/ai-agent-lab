<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PlanInputTest extends TestCase
{
    use RefreshDatabase;

    private const NUMBERS = '"price":500,"billing_interval_months":1';

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith(['name', "Month\tly"])]
    #[TestWith(['name', "\nMonthly"])]
    #[TestWith(['name', "Monthly\0"])]
    #[TestWith(['name', "Month\x7Fly"])]
    #[TestWith(['description', "Line one\nLine two"])]
    #[TestWith(['description', "Hot\tdesk"])]
    #[TestWith(['description', "\r\n"])]
    public function test_create_rejects_control_characters(string $field, string $value): void
    {
        $this->postJson('/api/plans', [
            'name' => 'Monthly',
            'price' => 500,
            'billing_interval_months' => 1,
            $field => $value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('plans', 0);
    }

    public function test_create_trims_spaces_and_stores_a_blank_description_as_null(): void
    {
        $this->postJson('/api/plans', [
            'name' => '  Monthly  ',
            'description' => '   ',
            'price' => 500,
            'billing_interval_months' => 1,
        ])->assertCreated();

        $plan = Plan::sole();

        $this->assertSame('Monthly', $plan->name);
        $this->assertNull($plan->description);
    }

    #[TestWith(['name'])]
    #[TestWith(['description'])]
    public function test_create_rejects_invalid_utf8_in_form_data(string $field): void
    {
        $this->call('POST', '/api/plans', [
            'name' => 'Monthly',
            'price' => '500',
            'billing_interval_months' => '1',
            $field => "Bad \xC3\x28",
        ], server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded', 'HTTP_ACCEPT' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('plans', 0);
    }

    #[DataProvider('malformedBodies')]
    public function test_create_rejects_a_malformed_body(string $body, string $errorKey): void
    {
        $this->send('POST', '/api/plans', $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errorKey);

        $this->assertDatabaseCount('plans', 0);
    }

    /**
     * Each body with a name is otherwise a valid create, so only the malformed part can cause the rejection.
     *
     * @return array<string, array{string, string}>
     */
    public static function malformedBodies(): array
    {
        $numbers = self::NUMBERS;
        $bad = "\"\xC3\x28\"";

        return [
            'invalid UTF-8 in name' => ["{\"name\":{$bad},{$numbers}}", 'name'],
            'invalid UTF-8 in description' => ["{\"name\":\"Monthly\",\"description\":{$bad},{$numbers}}", 'description'],
            'invalid UTF-8 in status' => ["{\"name\":\"Monthly\",\"status\":{$bad},{$numbers}}", 'status'],
            'invalid UTF-8 in currency' => ["{\"name\":\"Monthly\",\"currency\":{$bad},{$numbers}}", 'currency'],
            'invalid UTF-8 in price' => ["{\"name\":\"Monthly\",\"price\":{$bad},\"billing_interval_months\":1}", 'body'],
            'invalid UTF-8 in a member field' => ["{\"name\":\"Monthly\",\"email\":{$bad},{$numbers}}", 'body'],
            'raw control byte in a string' => ["{\"name\":\"Mon\x01thly\",{$numbers}}", 'body'],
            'lone surrogate escape' => ["{\"name\":\"Monthly \\udc00\",{$numbers}}", 'body'],
            'syntax error' => ["{\"name\":\"Monthly\",{$numbers}", 'body'],
            'whitespace only' => [" \t\r\n ", 'body'],
            'a number' => ['5', 'body'],
            'null' => ['null', 'body'],
            'a non-empty array' => ['[{"name":"Monthly"}]', 'body'],
            'a key that starts with a null character' => ["{\"\\u0000key\":1,\"name\":\"Monthly\",{$numbers}}", 'body'],
        ];
    }

    #[TestWith(['text/plain'])]
    #[TestWith(['multipart/mixed; boundary=x'])]
    #[TestWith(['multipart/form-data; boundary=x; y=/json'])]
    public function test_create_rejects_other_content_types(string $contentType): void
    {
        $this->send('POST', '/api/plans', '{"name":"Monthly",'.self::NUMBERS.'}', $contentType)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->assertDatabaseCount('plans', 0);
    }

    #[TestWith(['name', "Month\tly"])]
    #[TestWith(['description', "Line one\nLine two"])]
    public function test_update_rejects_control_characters(string $field, string $value): void
    {
        $plan = Plan::factory()->create();
        $before = DB::table('plans')->get()->toJson();

        $this->patchJson("/api/plans/{$plan->id}", [$field => $value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame($before, DB::table('plans')->get()->toJson());
    }

    #[DataProvider('malformedBodies')]
    public function test_update_rejects_a_malformed_body(string $body, string $errorKey): void
    {
        $plan = Plan::factory()->create();
        $before = DB::table('plans')->get()->toJson();

        $this->send('PATCH', "/api/plans/{$plan->id}", $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errorKey);

        $this->assertSame($before, DB::table('plans')->get()->toJson());
    }

    private function send(string $method, string $uri, string $body, string $contentType = 'application/json'): TestResponse
    {
        $server = ['CONTENT_TYPE' => $contentType, 'HTTP_ACCEPT' => 'application/json'];

        return $this->call($method, $uri, server: $server, content: $body);
    }
}
