<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::guard('sanctum')->user();
        $query = Notification::latest('created_at');

        if ($user && $user->club_id) {
            $query->where(function ($q) use ($user) {
                $q->where('club_id', $user->club_id)->orWhereNull('club_id');
            });
        } else {
            $query->whereNull('club_id');
        }

        $notifications = $query->get();
        return NotificationResource::collection($notifications);
    }
}