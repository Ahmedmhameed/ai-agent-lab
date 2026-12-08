<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * How the Content-Type decides the way a body is read. The bodies that must not be checked
 * as JSON are not valid JSON, so their tests fail if the check is applied to them.
 */
class RequestBodyTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = 'application/x-www-form-urlencoded';

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_create_reads_an_empty_json_body_as_no_input(): void
    {
        $this->send('POST', '/api/members', 'application/json', '')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email'])
            ->assertJsonMissingValidationErrors('body');

        $this->assertDatabaseCount('members', 0);
    }

    public function test_update_with_an_empty_json_body_changes_nothing(): void
    {
        $this->assertUpdateChangesNothing('application/json', '');
    }

    public function test_update_with_a_multipart_body_is_not_checked_as_json(): void
    {
        $body = "--x\r\nContent-Disposition: form-data; name=\"note\"\r\n\r\n{\"name\":\r\n--x--\r\n";

        $this->assertUpdateChangesNothing('multipart/form-data; boundary=x', $body);
    }

    #[TestWith(['Application/X-WWW-Form-Urlencoded', '{"name":'])]
    #[TestWith(['Multipart/Form-Data; boundary=x', "--x\r\nContent-Disposition: form-data; name=\"note\"\r\n\r\n{\r\n--x--\r\n"])]
    public function test_a_form_media_type_is_matched_in_any_letter_case(string $contentType, string $body): void
    {
        $this->assertUpdateChangesNothing($contentType, $body);
    }

    public function test_update_with_an_empty_json_array_changes_nothing(): void
    {
        $this->assertUpdateChangesNothing('application/json', '[]');
    }

    public function test_a_json_media_type_in_mixed_case_applies_a_valid_body(): void
    {
        $member = Member::factory()->create();

        $this->send('PATCH', "/api/members/{$member->id}", 'Application/JSON', '{"name":"New Name"}')
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertSame('New Name', $member->refresh()->name);
    }

    public function test_a_json_media_type_in_mixed_case_rejects_a_malformed_body(): void
    {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();

        $this->send('PATCH', "/api/members/{$member->id}", 'Application/JSON', '{"name":')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    public function test_create_with_a_json_looking_form_body_reads_it_as_form_data(): void
    {
        $this->send('POST', '/api/members', self::FORM, '{"name":')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email'])
            ->assertJsonMissingValidationErrors('body');

        $this->assertDatabaseCount('members', 0);
    }

    public function test_update_with_a_json_looking_form_body_changes_nothing(): void
    {
        $this->assertUpdateChangesNothing(self::FORM, '{"name":');
    }

    public function test_create_accepts_form_data(): void
    {
        $data = ['name' => 'Sara Ali', 'email' => 'sara@example.com'];

        $this->send('POST', '/api/members', self::FORM, http_build_query($data), $data)->assertCreated();

        $this->assertDatabaseHas('members', $data);
    }

    public function test_update_accepts_form_data(): void
    {
        $member = Member::factory()->create();
        $data = ['name' => 'New Name'];

        $this->send('PATCH', "/api/members/{$member->id}", self::FORM, http_build_query($data), $data)->assertOk();

        $this->assertSame('New Name', $member->refresh()->name);
    }

    private function assertUpdateChangesNothing(string $contentType, string $body): void
    {
        $member = Member::factory()->create();
        $before = DB::table('members')->get()->toJson();

        $this->send('PATCH', "/api/members/{$member->id}", $contentType, $body)
            ->assertOk()
            ->assertJsonPath('data.name', $member->name);

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    /**
     * The test client does not parse the content, so form fields are passed as parameters too.
     *
     * @param  array<string, string>  $parameters
     */
    private function send(string $method, string $uri, string $contentType, string $body, array $parameters = []): TestResponse
    {
        $server = ['CONTENT_TYPE' => $contentType, 'HTTP_ACCEPT' => 'application/json'];

        return $this->call($method, $uri, $parameters, server: $server, content: $body);
    }
}
