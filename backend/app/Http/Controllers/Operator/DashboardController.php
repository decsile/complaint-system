<?php

namespace App\Http\Controllers\Operator;

use App\Models\Complaint;
use App\Enums\ComplaintStatus;

class DashboardController
{
    public function index()
    {
        $today = now()->startOfDay();
        $month = now()->startOfMonth();

        return view('operator.dashboard', [
            'todayCount' => Complaint::where('created_at', '>=', $today)->count(),
            'monthCount' => Complaint::where('created_at', '>=', $month)->count(),
            'inProgressCount' => Complaint::where('status', ComplaintStatus::IN_PROGRESS)->count(),
            'newCount' => Complaint::where('status', ComplaintStatus::NEW)->count(),
        ]);
    }
}
