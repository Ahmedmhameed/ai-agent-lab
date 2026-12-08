<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MemberNotFoundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[DataProvider('unknownMemberRequests')]
    public function test_an_unknown_member_is_not_found(string $method, string $uri): void
    {
        Member::factory()->create();
        $before = DB::table('members')->get()->toJson();

        $this->json($method, $uri, ['name' => 'New Name'])
            ->assertNotFound()
            ->assertJsonStructure(['message']);

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unknownMemberRequests(): array
    {
        $ids = [
            'unused id' => '999999999999999999',
            'non-numeric id' => 'abc',
            'id too large for the database' => '99999999999999999999',
        ];
        $cases = [];

        foreach ($ids as $label => $id) {
            $cases["show, {$label}"] = ['GET', "/api/members/{$id}"];
            $cases["update, {$label}"] = ['PATCH', "/api/members/{$id}"];
            $cases["deactivate, {$label}"] = ['POST', "/api/members/{$id}/deactivate"];
        }

        return $cases;
    }
}
