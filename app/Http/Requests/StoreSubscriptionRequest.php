<?php

namespace App\Http\Requests;

use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Rules\SafeText;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // bail keeps an invalid value away from the database query.
            'member_id' => ['bail', new SafeText, 'required', 'integer:strict', $this->activeRecord(Member::class)],
            'plan_id' => ['bail', new SafeText, 'required', 'integer:strict', $this->activeRecord(Plan::class)],
            'start_date' => [
                'bail',
                new SafeText,
                'required',
                'string',
                'date_format:Y-m-d',
                // PostgreSQL has no year 0.
                'after_or_equal:0001-01-01',
                'before_or_equal:'.Subscription::today()->toDateString(),
            ],
            'status' => ['missing'],
            'price' => ['missing'],
            'currency' => ['missing'],
            'billing_interval_months' => ['missing'],
        ];
    }

    /**
     * Trim ASCII spaces only, so control characters at the ends are rejected.
     * The TrimStrings middleware is turned off for subscription routes in bootstrap/app.php.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('start_date'))) {
            $trimmed = trim($this->input('start_date'), ' ');

            $this->merge(['start_date' => $trimmed === '' ? null : $trimmed]);
        }

        // Form data has only strings, so digit strings become integers. JSON must send integers itself.
        if ($this->isJson()) {
            return;
        }

        foreach (['member_id', 'plan_id'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && preg_match('/^[0-9]+\z/', $value)) {
                $this->merge([$field => (int) $value]);
            }
        }
    }

    /**
     * @param  class-string<Member|Plan>  $model
     */
    private function activeRecord(string $model): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($model): void {
            if (! $model::query()->whereKey($value)->where('status', 'active')->exists()) {
                $fail(__('validation.exists', ['attribute' => str_replace('_', ' ', $attribute)]));
            }
        };
    }
}
