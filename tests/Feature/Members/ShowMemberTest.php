<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ShowMemberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[TestWith(['active'])]
    #[TestWith(['inactive'])]
    public function test_it_shows_a_member(string $status): void
    {
        $member = Member::factory()->create(['phone' => '0770 000 0000', 'status' => $status]);

        $this->getJson("/api/members/{$member->id}")
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => '0770 000 0000',
                'status' => $status,
                'created_at' => $member->created_at->toJSON(),
                'updated_at' => $member->updated_at->toJSON(),
            ]]);
    }
}
