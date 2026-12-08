<?php

namespace App\Http\Controllers\Manager;

use App\Http\Requests\Manager\StoreShiftRequest;
use App\Http\Requests\Manager\UpdateShiftRequest;
use App\Models\Shift;
use App\Services\ShiftScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends ManagerController
{
    public function __construct(
        private readonly ShiftScheduleService $shiftScheduleService
    ) {}

    /**
     * Display the weekly shift schedule and workstation assignments.
     */
    public function index(Request $request): View
    {
        $warehouseId = $this->managerWarehouseId($request);

        $schedule = $this->shiftScheduleService->getWeeklySchedule(
            $warehouseId,
            $request->only(['week', 'search'])
        );
        $staff = $this->shiftScheduleService->getSchedulableStaff($warehouseId);
        $workstations = $this->shiftScheduleService->getWorkstations($warehouseId);

        return view('manager.schedules', compact('schedule', 'staff', 'workstations'));
    }

    public function store(StoreShiftRequest $request): RedirectResponse
    {
        $shift = $this->shiftScheduleService->createShift(
            $this->managerWarehouseId($request),
            $request->validated(),
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('manager.schedules', ['week' => $shift->shift_date->toDateString()])
            ->with('success', "Shift scheduled for {$shift->user->name}.");
    }

    public function update(UpdateShiftRequest $request, Shift $shift): RedirectResponse
    {
        $updated = $this->shiftScheduleService->updateShift(
            $this->managerWarehouseId($request),
            $shift,
            $request->validated(),
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('manager.schedules', ['week' => $updated->shift_date->toDateString()])
            ->with('success', "Shift for {$updated->user->name} updated.");
    }

    public function destroy(Request $request, Shift $shift): RedirectResponse
    {
        $date = $shift->shift_date->toDateString();

        $this->shiftScheduleService->deleteShift(
            $this->managerWarehouseId($request),
            $shift,
            $request->user(),
            $request->ip()
        );

        return redirect()
            ->route('manager.schedules', ['week' => $date])
            ->with('success', 'Shift removed.');
    }
}
