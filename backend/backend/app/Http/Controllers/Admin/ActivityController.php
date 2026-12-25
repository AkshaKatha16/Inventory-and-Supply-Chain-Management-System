<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordAttendanceRequest;
use App\Services\AdminActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __construct(private readonly AdminActivityService $activityService) {}

    public function index(Request $request): View
    {
        $overview = $this->activityService->getOverview($request->only(['days', 'search', 'action', 'user_id']));

        return view('admin.activity', compact('overview'));
    }

    public function storeAttendance(RecordAttendanceRequest $request): RedirectResponse
    {
        $attendance = $this->activityService->recordAttendance($request->validated(), $request->user(), $request->ip());

        return redirect()->route('admin.activity')
            ->with('success', "Attendance saved ({$attendance->status}) for {$attendance->work_date->toDateString()}.");
    }
}
