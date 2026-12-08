<?php

namespace App\Http\Requests;

use App\Models\Member;
use App\Rules\SafeText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreMemberRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [new SafeText, 'required', 'string', 'max:120'],
            // max comes before the email checks, which reject long values too, so that it reports them.
            // The RFC check wrongly rejects legal 63-character domain labels after the first one,
            // so an address that passes the filter check is accepted too.
            'email' => ['bail', new SafeText, 'required', 'string', 'max:254', Rule::anyOf(['email:rfc', 'email:filter_unicode']), Rule::unique(Member::class, 'email')->ignore($this->route('member'))],
            'phone' => [new SafeText, 'nullable', 'string', 'max:30'],
            'status' => ['missing'],
        ];
    }

    /**
     * Trim ASCII spaces only, so control characters at the ends are rejected, and lowercase the email.
     * The TrimStrings middleware is turned off for member routes in bootstrap/app.php.
     */
    protected function prepareForValidation(): void
    {
        foreach (['name', 'email', 'phone'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed = trim($this->input($field), ' ');

                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }

        // Lowercasing invalid UTF-8 would replace the bad bytes and let the value pass.
        if (is_string($this->input('email')) && mb_check_encoding($this->input('email'), 'UTF-8')) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }
}
