<?php

namespace App\Http\Requests;

class UpdateMemberRequest extends StoreMemberRequest
{
    /**
     * Apply the create rules to the supplied fields only.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_map(fn (array $rules) => ['sometimes', ...$rules], parent::rules());
    }
}
