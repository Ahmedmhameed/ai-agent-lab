<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UpdatePlanTest extends TestCase
{
    use RefreshDatabase;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        $this->plan = Plan::factory()->create([
            'name' => 'Monthly',
            'description' => 'Hot desk',
            'price' => 5000,
            'billing_interval_months' => 1,
        ]);
    }

    #[TestWith(['name', 'Monthly Plus'])]
    #[TestWith(['description', 'Private office'])]
    #[TestWith(['price', 7500])]
    #[TestWith(['billing_interval_months', 6])]
    public function test_a_partial_update_changes_only_the_supplied_field(string $field, string|int $value): void
    {
        $before = (array) DB::table('plans')->sole();
        $this->travel(1)->minutes();

        $this->patchJson("/api/plans/{$this->plan->id}", [$field => $value])
            ->assertOk()
            ->assertJsonPath("data.{$field}", $value)
            ->assertJsonPath('data.currency', 'USD');

        $after = (array) DB::table('plans')->sole();

        $this->assertSame($value, $after[$field]);
        $this->assertNotSame($before['updated_at'], $after['updated_at']);
        unset($before[$field], $before['updated_at'], $after[$field], $after['updated_at']);
        $this->assertSame($before, $after);
    }

    public function test_it_accepts_the_plans_own_name_in_another_case(): void
    {
        $this->patchJson("/api/plans/{$this->plan->id}", ['name' => 'MONTHLY'])
            ->assertOk()
            ->assertJsonPath('data.name', 'MONTHLY');
    }

    #[TestWith([null])]
    #[TestWith(['   '])]
    public function test_null_or_blank_clears_the_description(?string $description): void
    {
        $this->patchJson("/api/plans/{$this->plan->id}", ['description' => $description])
            ->assertOk()
            ->assertJsonPath('data.description', null);

        $this->assertNull($this->plan->refresh()->description);
    }

    public function test_an_inactive_plan_can_be_updated_and_stays_inactive(): void
    {
        $this->plan->forceFill(['status' => 'inactive'])->save();

        $this->patchJson("/api/plans/{$this->plan->id}", ['price' => 100])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.price', 100);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_invalid_input_leaves_the_plan_unchanged(array $input, string $field): void
    {
        $before = DB::table('plans')->get()->toJson();

        $this->patchJson("/api/plans/{$this->plan->id}", ['name' => 'Changed', ...$input])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame($before, DB::table('plans')->get()->toJson());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidInput(): array
    {
        return CreatePlanTest::invalidInput();
    }

    #[TestWith(['{"price":500.0}', 'price'])]
    #[TestWith(['{"price":"500"}', 'price'])]
    #[TestWith(['{"billing_interval_months":1.0}', 'billing_interval_months'])]
    #[TestWith(['{"billing_interval_months":"1"}', 'billing_interval_months'])]
    public function test_a_json_number_must_be_an_integer(string $body, string $field): void
    {
        $before = DB::table('plans')->get()->toJson();

        $this->call('PATCH', "/api/plans/{$this->plan->id}", server: ['CONTENT_TYPE' => 'application/json'], content: $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame($before, DB::table('plans')->get()->toJson());
    }

    public function test_form_data_accepts_digit_strings(): void
    {
        $this->call('PATCH', "/api/plans/{$this->plan->id}", ['price' => '700'], server: [
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'HTTP_ACCEPT' => 'application/json',
        ])->assertOk()->assertJsonPath('data.price', 700);
    }

    public function test_it_rejects_the_name_of_another_inactive_plan_in_any_case(): void
    {
        Plan::factory()->inactive()->create(['name' => 'Yearly']);
        $before = DB::table('plans')->orderBy('id')->get()->toJson();

        $this->patchJson("/api/plans/{$this->plan->id}", ['name' => 'YEARLY'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertSame($before, DB::table('plans')->orderBy('id')->get()->toJson());
    }

    public function test_a_name_taken_between_validation_and_write_is_a_validation_error(): void
    {
        Plan::updating(function (): void {
            DB::table('plans')->insert([
                'name' => 'YEARLY',
                'price' => 1,
                'billing_interval_months' => 1,
                'status' => 'active',
            ]);
        });

        $this->patchJson("/api/plans/{$this->plan->id}", ['name' => 'Yearly'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertSame('Monthly', $this->plan->refresh()->name);
    }
}
