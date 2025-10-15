<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Appointment;
use Illuminate\Support\Facades\Auth;

class UserDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Get only confirmed appointments for this user (include status too)
        $appointments = Appointment::where('user_id', $user->id)
            ->get([
                'id',
                'appointment_date',
                'appointment_time',
                'type',
                'notes',
                'status'
            ]);

        $confirmedCount = $appointments->where('status', 'confirmed')->count();
$pendingCount = $appointments->where('status', 'pending')->count();

        return view('user.dashboard', compact('appointments'));
    }
}
