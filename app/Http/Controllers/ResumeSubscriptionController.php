<?php

namespace App\Http\Controllers;

use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class ResumeSubscriptionController extends Controller
{
    public function __invoke(Subscription $subscription): SubscriptionResource
    {
        $subscription = DB::transaction(function () use ($subscription): Subscription {
            $locked = $subscription->lockWithMember();

            if ($locked->status !== 'frozen') {
                // An explicit response, so debug mode adds nothing to the body.
                abort(response()->json(['message' => 'Only a frozen subscription can be resumed.'], 409));
            }

            $locked->status = 'active';
            // The frozen time is never billed.
            $locked->billable_from = Subscription::billableFromNow();
            $locked->save();

            return $locked;
        });

        return new SubscriptionResource($subscription);
    }
}
