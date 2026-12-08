<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeText implements ValidationRule
{
    /**
     * Run even for blank values, which would otherwise let a lone newline or null byte through.
     */
    public bool $implicit = true;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (! mb_check_encoding($value, 'UTF-8')) {
            $fail('The :attribute field must be valid UTF-8.');
        } elseif (preg_match('/[\x00-\x1F\x7F]/', $value)) {
            $fail('The :attribute field must not contain control characters.');
        }
    }
}
