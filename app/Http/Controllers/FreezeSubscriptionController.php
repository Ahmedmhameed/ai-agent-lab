<?php

namespace App\Http\Controllers;

use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class FreezeSubscriptionController extends Controller
{
    public function __invoke(Subscription $subscription): SubscriptionResource
    {
        $subscription = DB::transaction(function () use ($subscription): Subscription {
            $locked = $subscription->lockWithMember();

            if ($locked->status !== 'active') {
                // An explicit response, so debug mode adds nothing to the body.
                abort(response()->json(['message' => 'Only an active subscription can be frozen.'], 409));
            }

            $locked->status = 'frozen';
            $locked->save();

            return $locked;
        });

        return new SubscriptionResource($subscription);
    }
}
