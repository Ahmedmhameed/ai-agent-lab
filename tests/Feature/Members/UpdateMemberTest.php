<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UpdateMemberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith(['active'])]
    #[TestWith(['inactive'])]
    public function test_it_changes_only_the_supplied_fields(string $status): void
    {
        $member = Member::factory()->create(['phone' => '0770', 'status' => $status]);
        $before = $this->row($member);

        $this->travel(1)->hours();

        $this->patchJson("/api/members/{$member->id}", ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', $member->email)
            ->assertJsonPath('data.phone', '0770')
            ->assertJsonPath('data.status', $status);

        $after = $this->row($member);

        $this->assertSame('New Name', $after['name']);
        $this->assertNotSame($before['updated_at'], $after['updated_at']);
        $this->assertSame(
            array_diff_key($before, ['name' => true, 'updated_at' => true]),
            array_diff_key($after, ['name' => true, 'updated_at' => true]),
        );
    }

    public function test_the_email_is_stored_and_returned_lowercased(): void
    {
        $member = Member::factory()->create();

        $this->patchJson("/api/members/{$member->id}", ['email' => 'New.Address@Example.COM'])
            ->assertOk()
            ->assertJsonPath('data.email', 'new.address@example.com');

        $this->assertSame('new.address@example.com', $member->refresh()->email);
    }

    public function test_a_member_can_keep_their_own_email_in_any_letter_case(): void
    {
        $member = Member::factory()->create(['email' => 'sara@example.com']);

        $this->patchJson("/api/members/{$member->id}", ['email' => 'SARA@example.com'])
            ->assertOk()
            ->assertJsonPath('data.email', 'sara@example.com');
    }

    public function test_the_phone_can_be_cleared(): void
    {
        $member = Member::factory()->create(['phone' => '0770']);

        $this->patchJson("/api/members/{$member->id}", ['phone' => null])
            ->assertOk()
            ->assertJsonPath('data.phone', null);

        $this->assertNull($member->refresh()->phone);
    }

    public function test_a_phone_of_only_spaces_clears_the_stored_phone(): void
    {
        $member = Member::factory()->create(['phone' => '0770']);

        $this->patchJson("/api/members/{$member->id}", ['phone' => '   '])
            ->assertOk()
            ->assertJsonPath('data.phone', null);

        $this->assertNull($member->refresh()->phone);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_it_rejects_invalid_input_and_changes_nothing(array $input, string $field): void
    {
        foreach (['active', 'inactive'] as $status) {
            $member = Member::factory()->create(['status' => $status]);
            $before = $this->row($member);

            // A valid phone is sent too, to show that nothing is partly saved.
            $this->patchJson("/api/members/{$member->id}", ['phone' => '0999', ...$input])
                ->assertUnprocessable()
                ->assertJsonStructure(['message', 'errors'])
                ->assertJsonValidationErrors($field);

            $this->assertSame($before, $this->row($member));
        }
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        return CreateMemberTest::invalidInput();
    }

    #[TestWith(['active'])]
    #[TestWith(['inactive'])]
    public function test_it_rejects_the_email_of_another_member(string $otherStatus): void
    {
        Member::factory()->create(['email' => 'taken@example.com', 'status' => $otherStatus]);
        $member = Member::factory()->create();
        $before = $this->row($member);

        $this->patchJson("/api/members/{$member->id}", ['email' => 'Taken@Example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertSame($before, $this->row($member));
    }

    public function test_an_email_taken_between_validation_and_write_is_a_validation_error(): void
    {
        $member = Member::factory()->create();
        $before = $this->row($member);

        Member::updating(function (Member $member): void {
            DB::table('members')->insert([
                'name' => 'Concurrent',
                'email' => $member->email,
                'status' => 'active',
            ]);
        });

        $this->patchJson("/api/members/{$member->id}", ['email' => 'sara@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertSame($before, $this->row($member));
    }

    public function test_the_response_equals_the_stored_row_after_an_overlapping_deactivation(): void
    {
        $member = Member::factory()->create(['phone' => '0770']);

        // Deactivate the row after the update request has already loaded it as active.
        Member::updating(function (Member $member): void {
            DB::table('members')->where('id', $member->id)->update(['status' => 'inactive']);
        });

        $response = $this->patchJson("/api/members/{$member->id}", ['name' => 'New Name'])->assertOk();

        $row = $this->row($member);

        $this->assertSame('inactive', $row['status']);
        $response->assertExactJson(['data' => [
            ...$row,
            'created_at' => Carbon::parse($row['created_at'])->toJSON(),
            'updated_at' => Carbon::parse($row['updated_at'])->toJSON(),
        ]]);
    }

    public function test_a_supplied_value_is_saved_after_a_concurrent_change(): void
    {
        $member = Member::factory()->create(['name' => 'Original']);
        $changed = false;

        // Another request renames the member just after this one first loads it.
        Member::retrieved(function (Member $member) use (&$changed): void {
            if (! $changed) {
                $changed = true;
                DB::table('members')->where('id', $member->id)->update(['name' => 'Concurrent']);
            }
        });

        $this->patchJson("/api/members/{$member->id}", ['name' => 'Original'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Original');

        $this->assertSame('Original', $this->row($member)['name']);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Member $member): array
    {
        return (array) DB::table('members')->find($member->id);
    }
}
