<?php

namespace App\Http\Controllers;

use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class CancelSubscriptionController extends Controller
{
    public function __invoke(Subscription $subscription): SubscriptionResource
    {
        $subscription = DB::transaction(function () use ($subscription): Subscription {
            $locked = $subscription->lockWithMember();

            // Saving an already cancelled subscription writes nothing, so updated_at is kept.
            $locked->status = 'cancelled';
            $locked->save();

            return $locked;
        });

        return new SubscriptionResource($subscription);
    }
}
