<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MalformedJsonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[DataProvider('malformedBodies')]
    public function test_create_rejects_a_malformed_body(string $body, string $errorKey): void
    {
        $this->send('POST', '/api/members', $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errorKey);

        $this->assertDatabaseCount('members', 0);
    }

    #[DataProvider('malformedBodies')]
    public function test_update_rejects_a_malformed_body(string $body, string $errorKey): void
    {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();

        $this->send('PATCH', "/api/members/{$member->id}", $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errorKey);

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    public function test_deactivate_rejects_a_malformed_body(): void
    {
        $member = Member::factory()->create();

        $this->send('POST', "/api/members/{$member->id}/deactivate", '{"name":')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->assertSame('active', $member->refresh()->status);
    }

    public function test_a_form_content_type_that_laravel_reads_as_json_is_still_checked(): void
    {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();

        $this->send('PATCH', "/api/members/{$member->id}", '{"name":', 'application/x-www-form-urlencoded; x=/json')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    #[TestWith(['text/plain', '{"name":"New Name"}'])]
    #[TestWith(['', '{"name":"New Name"}'])]
    #[TestWith(['application/vnd.api+json', '{"name":'])]
    #[TestWith(['multipart/mixed; boundary=x', "--x\r\n\r\nNew Name\r\n--x--\r\n"])]
    #[TestWith(['multipart/related; boundary=x', "--x\r\n\r\nNew Name\r\n--x--\r\n"])]
    public function test_update_rejects_other_content_types_and_malformed_json_suffix_types(string $contentType, string $body): void
    {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();

        // An empty content type here sends an empty header, which Symfony leaves out of the header bag.
        // The next test covers a request with no Content-Type header at all.
        $this->send('PATCH', "/api/members/{$member->id}", $body, $contentType)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    public function test_update_rejects_a_body_with_no_content_type_header(): void
    {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();
        $hadHeader = null;

        Event::listen(function (RouteMatched $event) use (&$hadHeader): void {
            $hadHeader = $event->request->headers->has('Content-Type');
        });

        // The test client always adds a Content-Type to a PATCH, so the request is built and the header removed.
        $request = Request::create("/api/members/{$member->id}", 'PATCH', server: ['HTTP_ACCEPT' => 'application/json'], content: '{"name":"New Name"}');
        $request->headers->remove('Content-Type');
        $request->server->remove('CONTENT_TYPE');

        TestResponse::fromBaseResponse($this->app->handle($request))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->assertFalse($hadHeader);
        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    public function test_update_rejects_a_key_that_starts_with_a_null_character(): void
    {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();

        // Valid JSON, but PHP cannot make an object property of this key.
        $this->send('PATCH', "/api/members/{$member->id}", '{"\u0000key":1,"name":"New Name"}')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    /**
     * A real server gives the app an empty body here, because PHP has consumed it. The test client
     * passes the content on, so both are sent. The JSON object would be applied if it were not rejected.
     */
    #[TestWith(['PATCH', '{"name":"New Name","email":"new@example.com"}'])]
    #[TestWith(['PATCH', ''])]
    #[TestWith(['POST', '{"name":"New Name","email":"new@example.com"}'])]
    #[TestWith(['POST', ''])]
    #[TestWith(['PATCH', '{"name":"New Name","email":"new@example.com"}', 'multipart/form-data, application/json; boundary=x'])]
    #[TestWith(['POST', '{"name":"New Name","email":"new@example.com"}', 'multipart/form-data, application/json; boundary=x'])]
    #[TestWith(['PATCH', '{"name":"New Name","email":"new@example.com"}', 'multipart/form-data boundary=x; y=/json'])]
    #[TestWith(['POST', '{"name":"New Name","email":"new@example.com"}', 'multipart/form-data boundary=x; y=/json'])]
    #[TestWith(['POST', '', 'multipart/form-data, application/json; boundary=x'])]
    #[TestWith(['POST', '', 'multipart/form-data boundary=x; y=/json'])]
    public function test_a_multipart_type_that_mentions_json_is_rejected(
        string $method,
        string $body,
        string $contentType = 'multipart/form-data; boundary=x; y=/json',
    ): void {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();
        $uri = $method === 'PATCH' ? "/api/members/{$member->id}" : '/api/members';

        $this->send($method, $uri, $body, $contentType)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    public function test_list_and_show_reject_a_malformed_body(): void
    {
        $member = Member::factory()->create();

        foreach (['/api/members', "/api/members/{$member->id}"] as $uri) {
            $this->send('GET', $uri, '{"name":')
                ->assertUnprocessable()
                ->assertJsonValidationErrors('body');
        }
    }

    public function test_a_malformed_body_for_an_unknown_member_is_not_found(): void
    {
        foreach ([['GET', ''], ['PATCH', ''], ['POST', '/deactivate']] as [$method, $suffix]) {
            $this->send($method, "/api/members/999999{$suffix}", '{"name":')->assertNotFound();
        }

        $this->assertDatabaseCount('members', 0);
    }

    /**
     * Each body is otherwise a valid create, so only the malformed part can cause the rejection.
     *
     * @return array<string, array{string, string}>
     */
    public static function malformedBodies(): array
    {
        $valid = '"email":"sara@example.com","phone":"0770"';

        return [
            'invalid UTF-8' => ["{\"name\":\"Sara \xC3\x28\",{$valid}}", 'name'],
            'invalid UTF-8 in an unknown field' => ["{\"name\":\"Sara\",{$valid},\"note\":\"\xC3\x28\"}", 'body'],
            'raw control byte in a string' => ["{\"name\":\"Sa\x01ra\",{$valid}}", 'body'],
            'lone low surrogate escape' => ["{\"name\":\"Sara \\udc00\",{$valid}}", 'body'],
            'lone high surrogate escape' => ["{\"name\":\"Sara \\ud800\",{$valid}}", 'body'],
            'syntax error' => ["{\"name\":\"Sara\",{$valid}", 'body'],
            'lone null byte' => ["\0", 'body'],
            'whitespace only' => [" \t\r\n ", 'body'],
            'a number' => ['5', 'body'],
            'a string' => ['"Sara"', 'body'],
            'a boolean' => ['true', 'body'],
            'null' => ['null', 'body'],
            'a non-empty array' => ['[{"name":"Sara"}]', 'body'],
        ];
    }

    private function send(string $method, string $uri, string $body, string $contentType = 'application/json'): TestResponse
    {
        $server = ['CONTENT_TYPE' => $contentType, 'HTTP_ACCEPT' => 'application/json'];

        return $this->call($method, $uri, server: $server, content: $body);
    }
}
