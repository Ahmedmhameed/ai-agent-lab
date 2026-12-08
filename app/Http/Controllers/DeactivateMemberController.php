<?php

namespace App\Http\Controllers;

use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

class DeactivateMemberController extends Controller
{
    public function __invoke(Member $member): MemberResource
    {
        $member = DB::transaction(function () use ($member): Member {
            $locked = Member::query()->lockForUpdate()->findOrFail($member->id);

            // Saving an already inactive member writes nothing, so updated_at is kept.
            $locked->status = 'inactive';
            $locked->save();

            return $locked;
        });

        return new MemberResource($member);
    }
}
