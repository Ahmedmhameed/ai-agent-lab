<?php

namespace App\Http\Requests;

use App\Models\Plan;
use App\Rules\SafeText;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StorePlanRequest extends FormRequest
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
            'name' => ['bail', new SafeText, 'required', 'string', 'max:120', $this->uniqueName(...)],
            'description' => [new SafeText, 'nullable', 'string', 'max:1000'],
            'price' => ['bail', 'required', 'integer:strict', 'between:1,10000000'],
            'billing_interval_months' => ['bail', 'required', 'integer:strict', 'between:1,12'],
            'status' => ['missing'],
            'currency' => ['missing'],
        ];
    }

    /**
     * Trim ASCII spaces only, so control characters at the ends are rejected.
     * The TrimStrings middleware is turned off for plan routes in bootstrap/app.php.
     */
    protected function prepareForValidation(): void
    {
        foreach (['name', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed = trim($this->input($field), ' ');

                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }

        // Form data has only strings, so digit strings become integers. JSON must send integers itself.
        if ($this->isJson()) {
            return;
        }

        foreach (['price', 'billing_interval_months'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && preg_match('/^[0-9]+\z/', $value)) {
                $this->merge([$field => (int) $value]);
            }
        }
    }

    /**
     * Plan names are unique ignoring case. PostgreSQL lowercases both sides, as the unique index does.
     */
    private function uniqueName(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = Plan::query()
            ->whereRaw('lower(name) = lower(?)', [$value])
            ->when($this->route('plan'), fn ($query, Plan $plan) => $query->whereKeyNot($plan->id))
            ->exists();

        if ($taken) {
            $fail(__('validation.unique', ['attribute' => $attribute]));
        }
    }
}
