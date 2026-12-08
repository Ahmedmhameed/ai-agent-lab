<?php

namespace Tests\Feature\Plans;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CreatePlanTest extends TestCase
{
    use RefreshDatabase;

    private const INPUT = ['name' => 'Monthly', 'price' => 5000, 'billing_interval_months' => 1];

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_creates_an_active_plan(): void
    {
        $response = $this->postJson('/api/plans', [...self::INPUT, 'description' => 'Hot desk']);

        $plan = Plan::sole();

        $response->assertCreated()->assertExactJson(['data' => [
            'id' => $plan->id,
            'name' => 'Monthly',
            'description' => 'Hot desk',
            'price' => 5000,
            'currency' => 'USD',
            'billing_interval_months' => 1,
            'status' => 'active',
            'created_at' => $plan->created_at->toJSON(),
            'updated_at' => $plan->updated_at->toJSON(),
        ]]);
        $this->assertSame('active', $plan->status);
        $this->assertSame(5000, $response->json('data.price'));
        $this->assertSame(1, $response->json('data.billing_interval_months'));
    }

    public function test_description_is_optional_and_stored_as_null(): void
    {
        $this->postJson('/api/plans', self::INPUT)
            ->assertCreated()
            ->assertJsonPath('data.description', null);

        $this->assertDatabaseHas('plans', ['name' => 'Monthly', 'description' => null]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('validBoundaries')]
    public function test_it_accepts_values_at_the_limits(array $input): void
    {
        $this->postJson('/api/plans', [...self::INPUT, ...$input])->assertCreated();

        $this->assertDatabaseCount('plans', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function validBoundaries(): array
    {
        return [
            'name of 1 character' => [['name' => 'a']],
            'name of 120 characters' => [['name' => str_repeat('é', 120)]],
            'description of 1000 characters' => [['description' => str_repeat('é', 1000)]],
            'price of 1' => [['price' => 1]],
            'price of 10,000,000' => [['price' => 10_000_000]],
            'interval of 1' => [['billing_interval_months' => 1]],
            'interval of 12' => [['billing_interval_months' => 12]],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInput')]
    public function test_it_rejects_invalid_input(array $input, string $field): void
    {
        $this->postJson('/api/plans', [...self::INPUT, ...$input])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('plans', 0);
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
            'name that is a number' => [['name' => 5], 'name'],
            'description of 1001 characters' => [['description' => str_repeat('a', 1001)], 'description'],
            'null price' => [['price' => null], 'price'],
            'price of 0' => [['price' => 0], 'price'],
            'negative price' => [['price' => -1], 'price'],
            'price of 10,000,001' => [['price' => 10_000_001], 'price'],
            'fractional price' => [['price' => 500.5], 'price'],
            'price as a string' => [['price' => '500'], 'price'],
            'price as a boolean' => [['price' => true], 'price'],
            'price as an array' => [['price' => [500]], 'price'],
            'null interval' => [['billing_interval_months' => null], 'billing_interval_months'],
            'interval of 0' => [['billing_interval_months' => 0], 'billing_interval_months'],
            'interval of 13' => [['billing_interval_months' => 13], 'billing_interval_months'],
            'fractional interval' => [['billing_interval_months' => 1.5], 'billing_interval_months'],
            'interval as a string' => [['billing_interval_months' => '1'], 'billing_interval_months'],
            'status active' => [['status' => 'active'], 'status'],
            'status empty' => [['status' => ''], 'status'],
            'status null' => [['status' => null], 'status'],
            'currency USD' => [['currency' => 'USD'], 'currency'],
            'currency empty' => [['currency' => ''], 'currency'],
            'currency null' => [['currency' => null], 'currency'],
        ];
    }

    public function test_name_price_and_interval_are_required(): void
    {
        $this->postJson('/api/plans', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price', 'billing_interval_months']);

        $this->assertDatabaseCount('plans', 0);
    }

    /**
     * The body is written out, because json_encode would send 500.0 as 500.
     */
    #[TestWith(['500.0', '1', 'price'])]
    #[TestWith(['"500"', '1', 'price'])]
    #[TestWith(['500', '1.0', 'billing_interval_months'])]
    #[TestWith(['500', '"1"', 'billing_interval_months'])]
    public function test_a_json_number_must_be_an_integer(string $price, string $interval, string $field): void
    {
        $body = "{\"name\":\"Monthly\",\"price\":{$price},\"billing_interval_months\":{$interval}}";

        $this->call('POST', '/api/plans', server: ['CONTENT_TYPE' => 'application/json'], content: $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('plans', 0);
    }

    #[TestWith(['application/x-www-form-urlencoded'])]
    #[TestWith(['multipart/form-data; boundary=x'])]
    public function test_form_data_accepts_digit_strings(string $contentType): void
    {
        $this->sendForm($contentType, ['price' => '500', 'billing_interval_months' => '012'])
            ->assertCreated()
            ->assertJsonPath('data.price', 500)
            ->assertJsonPath('data.billing_interval_months', 12);
    }

    #[TestWith(['+5'])]
    #[TestWith(['5.0'])]
    #[TestWith([' 5'])]
    #[TestWith(['5 '])]
    #[TestWith(["5\n"])]
    #[TestWith(['-5'])]
    #[TestWith(['five'])]
    #[TestWith(['99999999999999999999'])]
    public function test_form_data_rejects_other_number_strings(string $price): void
    {
        $this->sendForm('application/x-www-form-urlencoded', ['price' => $price])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price');

        $this->assertDatabaseCount('plans', 0);
    }

    #[TestWith(['Monthly', 'MONTHLY'])]
    #[TestWith(['Éco', 'éco'])]
    #[TestWith(['Monthly', '  monthly  '])]
    public function test_it_rejects_a_name_already_used_in_any_letter_case(string $existing, string $name): void
    {
        Plan::factory()->create(['name' => $existing]);

        $this->postJson('/api/plans', [...self::INPUT, 'name' => $name])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('plans', 1);
    }

    public function test_it_rejects_the_name_of_an_inactive_plan(): void
    {
        Plan::factory()->inactive()->create(['name' => 'Monthly']);

        $this->postJson('/api/plans', [...self::INPUT, 'name' => 'monthly'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('plans', 1);
    }

    public function test_a_name_taken_between_validation_and_write_is_a_validation_error(): void
    {
        Plan::creating(function (Plan $plan): void {
            DB::table('plans')->insert([
                'name' => mb_strtoupper($plan->name),
                'price' => 1,
                'billing_interval_months' => 1,
                'status' => 'active',
            ]);
        });

        $this->postJson('/api/plans', self::INPUT)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseMissing('plans', ['name' => 'Monthly']);
    }

    /**
     * @param  array<string, string>  $input
     */
    private function sendForm(string $contentType, array $input): TestResponse
    {
        return $this->call('POST', '/api/plans', [
            'name' => 'Monthly',
            'price' => '500',
            'billing_interval_months' => '1',
            ...$input,
        ], server: ['CONTENT_TYPE' => $contentType, 'HTTP_ACCEPT' => 'application/json']);
    }
}
