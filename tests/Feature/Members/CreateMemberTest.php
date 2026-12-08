<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CreateMemberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_creates_an_active_member(): void
    {
        $response = $this->postJson('/api/members', [
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            'phone' => '+964 770 000 0000',
        ]);

        $member = Member::sole();

        $response->assertCreated()->assertExactJson(['data' => [
            'id' => $member->id,
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            'phone' => '+964 770 000 0000',
            'status' => 'active',
            'created_at' => $member->created_at->toJSON(),
            'updated_at' => $member->updated_at->toJSON(),
        ]]);
        $this->assertSame('active', $member->status);
    }

    public function test_phone_is_optional_and_stored_as_null(): void
    {
        $this->postJson('/api/members', ['name' => 'Sara Ali', 'email' => 'sara@example.com'])
            ->assertCreated()
            ->assertJsonPath('data.phone', null);

        $this->assertDatabaseHas('members', ['email' => 'sara@example.com', 'phone' => null]);
    }

    public function test_the_email_is_stored_and_returned_lowercased(): void
    {
        $this->postJson('/api/members', ['name' => 'Sara Ali', 'email' => 'Sara.Ali@Example.COM'])
            ->assertCreated()
            ->assertJsonPath('data.email', 'sara.ali@example.com');

        $this->assertSame('sara.ali@example.com', Member::sole()->email);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('validBoundaries')]
    public function test_it_accepts_values_at_the_limits(array $input): void
    {
        $this->postJson('/api/members', [
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            ...$input,
        ])->assertCreated();

        $this->assertDatabaseCount('members', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function validBoundaries(): array
    {
        return [
            'name of 1 character' => [['name' => 'a']],
            'name of 120 characters' => [['name' => str_repeat('a', 120)]],
            'email of 254 characters' => [['email' => self::emailOfLength(254)]],
            'phone of 30 characters' => [['phone' => str_repeat('1', 30)]],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_it_rejects_invalid_input(array $input, string $field): void
    {
        $this->postJson('/api/members', [
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            ...$input,
        ])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('members', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'null name' => [['name' => null], 'name'],
            'empty name' => [['name' => ''], 'name'],
            'name of 121 characters' => [['name' => str_repeat('a', 121)], 'name'],
            'null email' => [['email' => null], 'email'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'email of 255 characters' => [['email' => self::emailWithShortLabels(255)], 'email'],
            'phone of 31 characters' => [['phone' => str_repeat('1', 31)], 'phone'],
            'status active' => [['status' => 'active'], 'status'],
            'status inactive' => [['status' => 'inactive'], 'status'],
            'status empty' => [['status' => ''], 'status'],
            'status null' => [['status' => null], 'status'],
        ];
    }

    public function test_an_email_of_255_characters_fails_the_length_rule(): void
    {
        $this->postJson('/api/members', ['name' => 'Sara Ali', 'email' => self::emailWithShortLabels(255)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'must not be greater than 254 characters']);

        $this->assertDatabaseCount('members', 0);
    }

    public function test_it_accepts_an_email_that_only_the_rfc_check_accepts(): void
    {
        // The filter check rejects a domain without a dot (BR-14).
        $this->postJson('/api/members', ['name' => 'Sara Ali', 'email' => 'sara@localhost'])->assertCreated();

        $this->assertDatabaseHas('members', ['email' => 'sara@localhost']);
    }

    public function test_name_and_email_are_required(): void
    {
        $this->postJson('/api/members', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email']);

        $this->assertDatabaseCount('members', 0);
    }

    public function test_it_rejects_an_email_already_used_in_any_letter_case(): void
    {
        Member::factory()->create(['email' => 'sara@example.com']);

        $this->postJson('/api/members', ['name' => 'Other', 'email' => 'SARA@Example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('members', 1);
    }

    public function test_it_rejects_the_email_of_an_inactive_member(): void
    {
        Member::factory()->inactive()->create(['email' => 'sara@example.com']);

        $this->postJson('/api/members', ['name' => 'Other', 'email' => 'Sara@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('members', 1);
    }

    public function test_an_email_taken_between_validation_and_write_is_a_validation_error(): void
    {
        Member::creating(function (Member $member): void {
            DB::table('members')->insert([
                'name' => 'Concurrent',
                'email' => $member->email,
                'status' => 'active',
            ]);
        });

        $this->postJson('/api/members', ['name' => 'Sara Ali', 'email' => 'sara@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseMissing('members', ['name' => 'Sara Ali']);
    }

    /**
     * Build a valid address of the given total length (190 to 255 characters).
     */
    private static function emailOfLength(int $length): string
    {
        $prefix = str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.';

        return $prefix.str_repeat('d', $length - strlen($prefix));
    }

    /**
     * Build an address of the given total length (246 to 255 characters) whose domain labels are short.
     */
    private static function emailWithShortLabels(int $length): string
    {
        $prefix = str_repeat('a', 64).'@'.str_repeat('bbbbbbbbb.', 18);

        return $prefix.str_repeat('d', $length - strlen($prefix));
    }
}
