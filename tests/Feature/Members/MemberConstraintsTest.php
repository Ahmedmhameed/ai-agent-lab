<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MemberConstraintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_database_accepts_active_and_inactive_members(): void
    {
        Member::factory()->create();
        Member::factory()->inactive()->create();

        $this->assertDatabaseCount('members', 2);
        $this->assertDatabaseHas('members', ['status' => 'active']);
        $this->assertDatabaseHas('members', ['status' => 'inactive']);
    }

    public function test_the_database_rejects_emails_that_differ_only_in_case(): void
    {
        Member::factory()->create(['email' => 'sara@example.com']);

        // The lowercase check fires before the unique index (BR-17).
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('members_email_lowercase_check');

        $this->insertMember(['email' => 'SARA@example.com']);
    }

    public function test_the_unique_index_rejects_a_duplicate_lowercase_email(): void
    {
        Member::factory()->create(['email' => 'sara@example.com']);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->expectExceptionMessage('members_email_lower_unique');

        $this->insertMember(['email' => 'sara@example.com']);
    }

    public function test_the_database_rejects_any_other_status(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('members_status_check');

        $this->insertMember(['status' => 'frozen']);
    }

    public function test_the_database_rejects_an_uppercase_email(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('members_email_lowercase_check');

        $this->insertMember(['email' => 'Sara@example.com']);
    }

    public function test_the_database_rejects_an_empty_name(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('members_name_length_check');

        $this->insertMember(['name' => '']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function insertMember(array $overrides): void
    {
        DB::table('members')->insert([
            'name' => 'Direct Insert',
            'email' => 'direct@example.com',
            'status' => 'active',
            ...$overrides,
        ]);
    }
}
