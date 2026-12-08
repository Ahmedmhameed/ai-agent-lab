<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        // The page size is fixed, so it is not read from the request.
        return MemberResource::collection(Member::query()->orderBy('id')->paginate(15));
    }

    public function store(StoreMemberRequest $request): MemberResource
    {
        $member = new Member($request->safe()->only(['name', 'email', 'phone']));
        $member->status = 'active';

        $this->writeInTransaction(fn () => tap($member)->save());

        return new MemberResource($member);
    }

    public function show(Member $member): MemberResource
    {
        return new MemberResource($member);
    }

    public function update(UpdateMemberRequest $request, Member $member): MemberResource
    {
        $member = $this->writeInTransaction(function () use ($request, $member): Member {
            // Read again under a lock, so a supplied value is compared with the current row.
            $locked = Member::query()->lockForUpdate()->findOrFail($member->id);

            $locked->fill($request->safe()->only(['name', 'email', 'phone']))->save();

            return $locked->refresh();
        });

        return new MemberResource($member);
    }

    /**
     * Run the write in a transaction, reporting an email taken since validation as a validation error.
     *
     * @param  Closure(): Member  $write
     */
    private function writeInTransaction(Closure $write): Member
    {
        try {
            return DB::transaction($write);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => __('validation.unique', ['attribute' => 'email']),
            ]);
        }
    }
}
