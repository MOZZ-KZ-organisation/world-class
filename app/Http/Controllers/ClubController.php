<?php

namespace App\Http\Controllers;

use App\Http\Requests\JoinClubRequest;
use App\Http\Resources\ClubResource;
use App\Models\Club;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClubController extends Controller
{
    public function index()
    {
        return ClubResource::collection(Club::all());
    }

    public function join(JoinClubRequest $request)
    {
        $userId = auth()->id();
        DB::table('club_user')->updateOrInsert(
            ['user_id' => $userId],
            [
                'club_id' => $request->club_id,
                'full_name' => $request->full_name,
                'phone'     => $request->phone,
            ]
        );
        return response()->json(['message' => 'Вы успешно присоединились к клубу']);
    }
}