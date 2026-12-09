<?php

namespace App\Http\Requests;

use App\Rules\SafeText;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     * The upper limit, the total owed, is checked under the lock in PaymentController.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['bail', new SafeText, 'required', 'integer:strict', 'min:1'],
        ];
    }

    /**
     * Form data has only strings, so digit strings become integers. JSON must send integers itself.
     */
    protected function prepareForValidation(): void
    {
        if ($this->isJson()) {
            return;
        }

        $value = $this->input('amount');

        if (is_string($value) && preg_match('/^[0-9]+\z/', $value)) {
            $this->merge(['amount' => (int) $value]);
        }
    }
}
