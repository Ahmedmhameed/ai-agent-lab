<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ListMembersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_lists_active_and_inactive_members_ordered_by_id(): void
    {
        $first = Member::factory()->create(['name' => 'Zed']);
        $second = Member::factory()->inactive()->create(['name' => 'Amal']);
        $third = Member::factory()->create(['name' => 'Mona']);

        // Rewriting a row moves it physically, so an unordered query would not return it first.
        $first->update(['phone' => '0770']);

        $response = $this->getJson('/api/members')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'name', 'email', 'phone', 'status', 'created_at', 'updated_at']],
                'links',
                'meta',
            ]);

        $this->assertSame([$first->id, $second->id, $third->id], $response->json('data.*.id'));
        $this->assertSame(['active', 'inactive', 'active'], $response->json('data.*.status'));
    }

    #[TestWith([''])]
    #[TestWith(['&per_page=5'])]
    #[TestWith(['&per_page=100'])]
    public function test_it_pages_15_members_at_a_time(string $query): void
    {
        $ids = Member::factory()->count(16)->create()->pluck('id')->all();

        $firstPage = $this->getJson("/api/members?page=1{$query}")->assertOk();
        $secondPage = $this->getJson("/api/members?page=2{$query}")->assertOk();

        $this->assertSame(array_slice($ids, 0, 15), $firstPage->json('data.*.id'));
        $this->assertSame(array_slice($ids, 15), $secondPage->json('data.*.id'));
        $firstPage->assertJsonPath('meta.per_page', 15)->assertJsonPath('meta.total', 16);
    }
}
