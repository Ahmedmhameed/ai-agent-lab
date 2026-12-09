<?php

namespace App\Http\Controllers;

use App\Http\Resources\DebtResource;
use App\Models\Debt;
use App\Models\Member;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MemberDebtController extends Controller
{
    public function index(Member $member): AnonymousResourceCollection
    {
        // The page size is fixed, so it is not read from the request.
        return DebtResource::collection(
            Debt::query()->where('member_id', $member->id)->orderBy('id')->paginate(15),
        );
    }
}
