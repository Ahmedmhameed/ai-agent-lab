<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RejectUndecodableJson
{
    /**
     * Accept no body, form data, or a JSON object. Laravel would read most other bodies as empty input,
     * and an update would succeed without changing anything.
     *
     * The fields are those that an invalid UTF-8 error may name. Any other is reported as the body.
     */
    public function handle(Request $request, Closure $next, string ...$fields): Response
    {
        // PHP consumes a multipart body before it can be read, so Laravel would read this as empty JSON.
        // This is checked before the empty body, because that is how such a request arrives.
        // PHP also ends the media type at a comma or a space when it decides to consume the body.
        if ($this->mediaType($request, ';, ') === 'multipart/form-data' && $request->isJson()) {
            throw ValidationException::withMessages(['body' => 'The request body must be JSON or form data.']);
        }

        $content = $request->getContent();

        if ($content === '') {
            return $next($request);
        }

        // Laravel reads any type that mentions JSON as JSON, even a form type, so this is checked first.
        if (! $request->isJson()) {
            if ($this->isForm($request)) {
                return $next($request);
            }

            throw ValidationException::withMessages(['body' => 'The request body must be JSON or form data.']);
        }

        $decoded = json_decode($content);

        // An empty array is what Laravel's HTTP clients send for no input.
        if (is_object($decoded) || $decoded === []) {
            return $next($request);
        }

        throw ValidationException::withMessages(
            json_last_error() === JSON_ERROR_NONE
                ? ['body' => 'The request body must be a JSON object.']
                : $this->errors($content, $fields),
        );
    }

    private function isForm(Request $request): bool
    {
        return in_array($this->mediaType($request), ['application/x-www-form-urlencoded', 'multipart/form-data'], true);
    }

    /**
     * Media type names are case-insensitive, and parameters such as the boundary are not part of the name.
     * The name ends at the first of the given characters.
     */
    private function mediaType(Request $request, string $ends = ';'): string
    {
        $header = trim((string) $request->header('Content-Type'));

        return Str::lower(trim(substr($header, 0, strcspn($header, $ends))));
    }

    /**
     * Name the fields that hold invalid UTF-8, when that is what can be told apart.
     *
     * @param  array<int, string>  $fields
     * @return array<string, string>
     */
    private function errors(string $content, array $fields): array
    {
        $substituted = (array) json_decode($content, true, flags: JSON_INVALID_UTF8_SUBSTITUTE);
        $ignored = (array) json_decode($content, true, flags: JSON_INVALID_UTF8_IGNORE);
        $errors = [];

        // The two results differ only where there were invalid bytes.
        foreach ($fields as $field) {
            if (array_key_exists($field, $substituted) && $substituted[$field] !== ($ignored[$field] ?? null)) {
                // These fields must not be sent at all, whatever they hold.
                $errors[$field] = in_array($field, ['status', 'currency'], true)
                    ? __('validation.missing', ['attribute' => $field])
                    : "The {$field} field must be valid UTF-8.";
            }
        }

        return $errors ?: ['body' => 'The request body must be valid JSON.'];
    }
}
