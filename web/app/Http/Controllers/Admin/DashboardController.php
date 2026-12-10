<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Motorbike;
use App\Models\NotificationLog;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /** Panel de administración con las cifras principales. */
    public function index(): View
    {
        return view('admin.dashboard', [
            'totalMotorbikes' => Motorbike::count(),
            'brokenMotorbikes' => Motorbike::where('is_broken', true)->count(),
            'upcomingReservations' => Reservation::upcoming()->count(),
            'totalUsers' => User::where('role', 'user')->count(),
            'blockedUsers' => User::where('is_blocked', true)->count(),
            'notifications' => NotificationLog::count(),
        ]);
    }
}
