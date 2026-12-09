<?php

namespace App\Models;

use Database\Factories\DebtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['member_id', 'subscription_id', 'amount', 'amount_owed', 'due_date', 'period_start', 'period_end', 'status'])]
class Debt extends Model
{
    /** @use HasFactory<DebtFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'amount_owed' => 'integer',
            'due_date' => 'immutable_date',
            'period_start' => 'immutable_date',
            'period_end' => 'immutable_date',
        ];
    }
}
