<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvalidUtf8Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[DataProvider('invalidUtf8Values')]
    public function test_create_rejects_invalid_utf8(string $contentType, string $field, string $value): void
    {
        $this->send('POST', '/api/members', $contentType, [
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            'phone' => '0770',
            $field => $value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => 'valid UTF-8']);

        $this->assertDatabaseCount('members', 0);
    }

    #[DataProvider('invalidUtf8Values')]
    public function test_update_rejects_invalid_utf8(string $contentType, string $field, string $value): void
    {
        $member = Member::factory()->create(['phone' => '0770']);
        $before = DB::table('members')->get()->toJson();

        $this->send('PATCH', "/api/members/{$member->id}", $contentType, [$field => $value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => 'valid UTF-8']);

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    public function test_invalid_utf8_in_status_is_an_error_for_status_only(): void
    {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();
        $valid = ['name' => 'Sara Ali', 'email' => 'sara@example.com', 'phone' => '0770'];

        foreach ([['POST', '/api/members'], ['PATCH', "/api/members/{$member->id}"]] as [$method, $uri]) {
            $response = $this->send($method, $uri, 'application/json', [...$valid, 'status' => "\xC3\x28"])
                ->assertUnprocessable();

            $this->assertSame(['status'], array_keys($response->json('errors')));
        }

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidUtf8Values(): array
    {
        // 0xC3 opens a two-byte sequence, and 0x28 cannot close it.
        $values = [
            'name' => "Sara \xC3\x28",
            'email' => "sara\xC3\x28@example.com",
            'phone' => "0770 \xC3\x28",
        ];
        $cases = [];

        foreach (['application/json', 'application/x-www-form-urlencoded'] as $contentType) {
            foreach ($values as $field => $value) {
                $cases["{$field}, {$contentType}"] = [$contentType, $field, $value];
            }
        }

        return $cases;
    }

    /**
     * Send the raw bytes. postJson cannot, because json_encode fails on invalid UTF-8.
     *
     * @param  array<string, string>  $data
     */
    private function send(string $method, string $uri, string $contentType, array $data): TestResponse
    {
        $server = ['CONTENT_TYPE' => $contentType, 'HTTP_ACCEPT' => 'application/json'];

        if ($contentType !== 'application/json') {
            return $this->call($method, $uri, $data, server: $server);
        }

        // The test values need no JSON escaping.
        $pairs = array_map(fn (string $key) => "\"{$key}\":\"{$data[$key]}\"", array_keys($data));

        return $this->call($method, $uri, server: $server, content: '{'.implode(',', $pairs).'}');
    }
}
