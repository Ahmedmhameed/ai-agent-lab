<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeactivateMemberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_deactivates_an_active_member_and_keeps_the_record(): void
    {
        $this->freezeSecond();
        $member = Member::factory()->create();

        $this->travel(1)->hours();

        $this->postJson("/api/members/{$member->id}/deactivate")
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => null,
                'status' => 'inactive',
                'created_at' => $member->created_at->toJSON(),
                'updated_at' => now()->toJSON(),
            ]]);

        $this->assertDatabaseCount('members', 1);
        $this->assertDatabaseHas('members', ['id' => $member->id, 'status' => 'inactive']);
    }

    public function test_deactivating_again_changes_nothing(): void
    {
        $this->freezeSecond();
        $member = Member::factory()->create();

        $first = $this->postJson("/api/members/{$member->id}/deactivate")->assertOk();
        $before = (array) DB::table('members')->find($member->id);

        $this->travel(1)->hours();

        $this->postJson("/api/members/{$member->id}/deactivate")
            ->assertOk()
            ->assertExactJson($first->json());

        $this->assertSame($before, (array) DB::table('members')->find($member->id));
    }
}
