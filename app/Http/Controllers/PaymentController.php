<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Debt;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Subscription $subscription): PaymentResource
    {
        $payment = DB::transaction(function () use ($request, $subscription): Payment {
            Member::query()->lockForUpdate()->findOrFail($subscription->member_id);

            // Every unpaid debt of the member, across all subscriptions, oldest first.
            $debts = Debt::query()
                ->where('member_id', $subscription->member_id)
                ->where('status', 'unpaid')
                ->orderBy('due_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $amount = $request->validated('amount');
            $owed = $debts->sum('amount_owed');

            if ($amount > $owed) {
                throw ValidationException::withMessages([
                    'amount' => "The amount field must not be greater than the unpaid total of {$owed}.",
                ]);
            }

            $payment = Payment::create(['subscription_id' => $subscription->id, 'amount' => $amount]);
            $left = $amount;

            foreach ($debts as $debt) {
                if ($left === 0) {
                    break;
                }

                $applied = min($left, $debt->amount_owed);
                $left -= $applied;

                $debt->amount_owed -= $applied;
                $debt->status = $debt->amount_owed === 0 ? 'paid' : 'unpaid';
                $debt->save();

                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'debt_id' => $debt->id,
                    'amount_cents' => $applied,
                ]);
            }

            // Clearing everything lifts the block, but the periods it covered are never billed.
            if ($amount === $owed) {
                // Through the base query, so updated_at does not change: nothing the API returns does.
                Subscription::query()
                    ->where('member_id', $subscription->member_id)
                    ->toBase()
                    ->update(['billable_from' => Subscription::billableFromNow()->toDateString()]);
            }

            return $payment;
        });

        return new PaymentResource($payment);
    }
}
