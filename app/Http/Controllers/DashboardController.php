<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Consultation;
use App\Models\LabTest;
use App\Models\Appointment;
use Carbon\Carbon;
use App\Models\Inventory;
use App\Models\InventoryLog;
use App\Models\ChatHistory;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Exclude archived consultations in all queries
        $todayConsultationsCount = Consultation::whereDate('created_at', Carbon::today())
            ->where('archive', false)
            ->count();

        // Calculate percentage for Today's Consultations vs same day last month
        $lastMonthSameDay = Carbon::today()->subMonth();
        $lastMonthConsultationsCount = Consultation::whereDate('created_at', $lastMonthSameDay)
            ->where('archive', false)
            ->count();

        $consultationsPercentage = 0;
        if ($lastMonthConsultationsCount > 0) {
            $consultationsPercentage = (($todayConsultationsCount - $lastMonthConsultationsCount) / $lastMonthConsultationsCount) * 100;
        } else if ($todayConsultationsCount > 0) {
            $consultationsPercentage = 100; 
        }

        $pendingLabTestsCount = LabTest::where('status', 'pending')->count();

        // Calculate percentage for Pending Lab Tests vs total pending tests created last month
        $lastMonthPendingTests = LabTest::where('status', 'pending')
                                       ->whereBetween('created_at', [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()])
                                       ->count();

        $pendingLabTestsPercentage = 0;
        if ($lastMonthPendingTests > 0) {
            $pendingLabTestsPercentage = (($pendingLabTestsCount - $lastMonthPendingTests) / $lastMonthPendingTests) * 100;
        } else if ($pendingLabTestsCount > 0) {
            $pendingLabTestsPercentage = 100; 
        }

        $lowStockCount = Inventory::where('category', '!=', 'Equipment')
            ->whereColumn('quantity', '<', 'reorder_level')
            ->count();

        // ✅ New: Confirmed appointments for today
        $todayConfirmedAppointmentsCount = Appointment::whereDate('appointment_date', Carbon::today())
            ->where('status', 'confirmed')
            ->count();

        $genderDistribution = Consultation::join('users', 'consultations.user_id', '=', 'users.id')
            ->where('consultations.archive', false)
            ->select('users.sex', DB::raw('COUNT(DISTINCT consultations.user_id) as total'))
            ->groupBy('users.sex')
            ->get();

        $genders = $genderDistribution->pluck('sex');
        $counts = $genderDistribution->pluck('total');

        $consultationsPerDay = Consultation::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count')
            )
            ->where('created_at', '>=', Carbon::today()->subDays(6))
            ->where('archive', false)
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $labels = [];
        $data = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $labels[] = $date;
            $data[$date] = 0;
        }

        foreach ($consultationsPerDay as $item) {
            $data[$item->date] = $item->count;
        }

        $recentConsultations = Consultation::where('archive', false)
            ->orderBy('created_at', 'desc')
            ->take(4)
            ->with('user') 
            ->get();

        $recentLabTests = LabTest::where('archive', false)
            ->orderBy('created_at', 'desc')
            ->take(3)
            ->get();

        $recentInventoryLogs = InventoryLog::orderBy('created_at', 'desc')
            ->take(3)
            ->get();

        $chat_histories = ChatHistory::orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('admin.dashboard', compact(
            'todayConsultationsCount',
            'pendingLabTestsCount',
            'lowStockCount',
            'labels',
            'data',
            'genders',
            'counts',
            'recentConsultations',
            'recentLabTests',
            'recentInventoryLogs',
            'chat_histories', 
            'consultationsPercentage',
            'pendingLabTestsPercentage',
            'todayConfirmedAppointmentsCount'
        ));
    }
}
