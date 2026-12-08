<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListPlansRequest;
use App\Http\Requests\StorePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Http\Resources\PlanResource;
use App\Models\Plan;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanController extends Controller
{
    public function index(ListPlansRequest $request): AnonymousResourceCollection
    {
        $plans = Plan::query()
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('id')
            // The page size is fixed, so it is not read from the request.
            ->paginate(15)
            // The links keep the filter.
            ->appends($request->validated());

        return PlanResource::collection($plans);
    }

    public function store(StorePlanRequest $request): PlanResource
    {
        $plan = new Plan($request->safe()->only(['name', 'description', 'price', 'billing_interval_months']));
        $plan->status = 'active';

        $this->writeInTransaction(fn () => tap($plan)->save());

        return new PlanResource($plan);
    }

    public function show(Plan $plan): PlanResource
    {
        return new PlanResource($plan);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): PlanResource
    {
        $plan = $this->writeInTransaction(function () use ($request, $plan): Plan {
            // Read again under a lock, so a supplied value is compared with the current row.
            $locked = Plan::query()->lockForUpdate()->findOrFail($plan->id);

            $locked->fill($request->safe()->only(['name', 'description', 'price', 'billing_interval_months']))->save();

            return $locked->refresh();
        });

        return new PlanResource($plan);
    }

    /**
     * Run the write in a transaction, reporting a name taken since validation as a validation error.
     *
     * @param  Closure(): Plan  $write
     */
    private function writeInTransaction(Closure $write): Plan
    {
        try {
            return DB::transaction($write);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => __('validation.unique', ['attribute' => 'name']),
            ]);
        }
    }
}
