<?php

namespace Tests\Feature\Members;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ControlCharactersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    #[DataProvider('controlCharacterValues')]
    public function test_create_rejects_control_characters(string $field, string $value): void
    {
        $this->postJson('/api/members', [
            'name' => 'Sara Ali',
            'email' => 'sara@example.com',
            'phone' => '0770',
            $field => $value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('members', 0);
    }

    #[DataProvider('controlCharacterValues')]
    public function test_update_rejects_control_characters(string $field, string $value): void
    {
        $member = Member::factory()->create(['phone' => '0770']);
        $before = DB::table('members')->get()->toJson();

        $this->patchJson("/api/members/{$member->id}", [$field => $value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame($before, DB::table('members')->get()->toJson());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function controlCharacterValues(): array
    {
        $valid = ['name' => 'Sara Ali', 'email' => 'sara@example.com', 'phone' => '0770 000'];
        $cases = [];

        foreach ($valid as $field => $value) {
            foreach (['null byte' => "\0", 'newline' => "\n", 'tab' => "\t"] as $label => $character) {
                $cases["{$field}, {$label} inside"] = [$field, substr_replace($value, $character, 2, 0)];
                $cases["{$field}, {$label} at the start"] = [$field, $character.$value];
                $cases["{$field}, {$label} at the end"] = [$field, $value.$character];
                $cases["{$field}, {$label} alone"] = [$field, $character];
            }

            // The upper limits of the rejected range.
            $cases["{$field}, unit separator inside"] = [$field, substr_replace($value, "\x1F", 2, 0)];
            $cases["{$field}, delete inside"] = [$field, substr_replace($value, "\x7F", 2, 0)];
        }

        return $cases;
    }

    public function test_surrounding_spaces_are_still_trimmed(): void
    {
        $this->postJson('/api/members', [
            'name' => '  Sara Ali  ',
            'email' => ' Sara@Example.com ',
            'phone' => '   ',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sara Ali')
            ->assertJsonPath('data.email', 'sara@example.com')
            ->assertJsonPath('data.phone', null);
    }

    public function test_surrounding_spaces_are_trimmed_on_update(): void
    {
        $member = Member::factory()->create(['phone' => '0770']);

        $this->patchJson("/api/members/{$member->id}", [
            'name' => '  Sara Ali  ',
            'email' => ' Sara@Example.com ',
            'phone' => ' 0999 ',
        ])->assertOk();

        $member->refresh();

        $this->assertSame(['Sara Ali', 'sara@example.com', '0999'], [$member->name, $member->email, $member->phone]);
    }
}
