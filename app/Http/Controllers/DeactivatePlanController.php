<?php

namespace App\Http\Controllers;

use App\Http\Resources\PlanResource;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;

class DeactivatePlanController extends Controller
{
    public function __invoke(Plan $plan): PlanResource
    {
        $plan = DB::transaction(function () use ($plan): Plan {
            $locked = Plan::query()->lockForUpdate()->findOrFail($plan->id);

            // Saving an already inactive plan writes nothing, so updated_at is kept.
            $locked->status = 'inactive';
            $locked->save();

            return $locked;
        });

        return new PlanResource($plan);
    }
}
