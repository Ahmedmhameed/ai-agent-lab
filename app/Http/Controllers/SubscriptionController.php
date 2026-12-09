<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Member;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        // The page size is fixed, so it is not read from the request.
        return SubscriptionResource::collection(Subscription::query()->orderBy('id')->paginate(15));
    }

    public function show(Subscription $subscription): SubscriptionResource
    {
        return new SubscriptionResource($subscription);
    }

    public function store(StoreSubscriptionRequest $request): SubscriptionResource
    {
        try {
            $subscription = DB::transaction(function () use ($request): Subscription {
                // The member is locked first, as in every subscription write.
                $member = Member::query()->lockForUpdate()->findOrFail($request->validated('member_id'));
                $plan = Plan::query()->lockForUpdate()->findOrFail($request->validated('plan_id'));

                // Either may have been deactivated since validation.
                foreach (['member_id' => $member, 'plan_id' => $plan] as $field => $record) {
                    if ($record->status !== 'active') {
                        throw ValidationException::withMessages([
                            $field => __('validation.exists', ['attribute' => str_replace('_', ' ', $field)]),
                        ]);
                    }
                }

                if (Subscription::query()->where('member_id', $member->id)->where('status', '!=', 'cancelled')->exists()) {
                    $this->abortWithCurrentSubscription();
                }

                $subscription = Subscription::create([
                    'member_id' => $member->id,
                    'plan_id' => $plan->id,
                    'start_date' => $request->validated('start_date'),
                    'price' => $plan->price,
                    'billing_interval_months' => $plan->billing_interval_months,
                    'status' => 'active',
                    'billable_from' => Subscription::billableFromNow(),
                ]);

                // The first period is owed from the start, whatever else the member owes.
                $subscription->addDebtForPeriod(0);

                return $subscription;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Only a subscription added since the check is a conflict. Any other violation is a server error.
            if ($exception->index !== 'subscriptions_one_current_per_member') {
                throw $exception;
            }

            $this->abortWithCurrentSubscription();
        }

        return new SubscriptionResource($subscription);
    }

    private function abortWithCurrentSubscription(): never
    {
        // An explicit response, so debug mode adds nothing to the body.
        abort(response()->json(['message' => 'The member already has an active or frozen subscription.'], 409));
    }
}
