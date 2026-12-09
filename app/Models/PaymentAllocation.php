<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * How much of one payment went to one debt. It is never changed after it is written.
 */
#[Fillable(['payment_id', 'debt_id', 'amount_cents'])]
class PaymentAllocation extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
        ];
    }
}
