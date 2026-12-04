<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SafetyViolation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        return redirect()->route('dashboard');
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $employee = $user?->employee;

        $attendance = $employee
            ? Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', today())
                ->first()
            : null;

        $metrics = [];
        if (in_array($user?->role, ['admin', 'hr'], true)) {
            $metrics = [
                'employees' => Employee::query()->count(),
                'attendance_today' => Attendance::query()->whereDate('attendance_date', today())->count(),
                'open_violations' => SafetyViolation::query()->where('status', 'open')->count(),
            ];
        } elseif ($user?->role === 'supervisor') {
            $metrics = [
                'attendance_today' => Attendance::query()->whereDate('attendance_date', today())->count(),
                'open_violations' => SafetyViolation::query()->where('status', 'open')->count(),
            ];
        }

        return view('dashboard.index', [
            'user' => $user,
            'employee' => $employee,
            'attendance' => $attendance,
            'metrics' => $metrics,
        ]);
    }
}
