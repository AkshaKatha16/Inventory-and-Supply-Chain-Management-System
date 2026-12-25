<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\FulfillmentTask;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Feature 18: attendance, task completion rates and activity logs for the administrator.
 *
 * Definitions used on the page:
 *  - attendance rate  = (present + late) / recorded days
 *  - completion rate  = completed tasks / (assigned tasks - cancelled tasks)
 */
class AdminActivityService
{
    public const PERIODS = [7, 30, 90];

    /**
     * @param  array{days?: int|string|null, search?: string|null, action?: string|null, user_id?: int|string|null}  $filters
     * @return array<string, mixed>
     */
    public function getOverview(array $filters = []): array
    {
        $days = (int) ($filters['days'] ?? 30);
        $days = in_array($days, self::PERIODS, true) ? $days : 30;
        $from = Carbon::today()->subDays($days - 1);

        $staff = User::query()
            ->whereIn('role', $this->trackedRoles())
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $attendance = Attendance::query()
            ->whereDate('work_date', '>=', $from)
            ->get()
            ->groupBy('user_id');

        $tasks = FulfillmentTask::query()
            ->whereNotNull('assigned_to')
            ->where('created_at', '>=', $from)
            ->get()
            ->groupBy('assigned_to');

        $attendanceRows = [];
        $taskRows = [];
        $totals = ['present' => 0, 'late' => 0, 'absent' => 0, 'assigned' => 0, 'completed' => 0, 'cancelled' => 0];

        foreach ($staff as $user) {
            $records = $attendance->get($user->id, collect());
            $present = $records->where('status', Attendance::STATUS_PRESENT)->count();
            $late = $records->where('status', Attendance::STATUS_LATE)->count();
            $absent = $records->where('status', Attendance::STATUS_ABSENT)->count();
            $recorded = $present + $late + $absent;

            $attendanceRows[] = [
                'name' => $user->name,
                'role' => $user->role->label(),
                'present' => $present,
                'late' => $late,
                'absent' => $absent,
                'rate' => $recorded > 0 ? round((($present + $late) / $recorded) * 100, 1) : null,
            ];

            $userTasks = $tasks->get($user->id, collect());
            $assigned = $userTasks->count();
            $completed = $userTasks->where('status', FulfillmentTask::STATUS_COMPLETED)->count();
            $cancelled = $userTasks->where('status', FulfillmentTask::STATUS_CANCELLED)->count();
            $countable = $assigned - $cancelled;

            if ($assigned > 0) {
                $taskRows[] = [
                    'name' => $user->name,
                    'assigned' => $assigned,
                    'completed' => $completed,
                    'open' => $userTasks->whereIn('status', [FulfillmentTask::STATUS_PENDING, FulfillmentTask::STATUS_IN_PROGRESS])->count(),
                    'cancelled' => $cancelled,
                    'rate' => $countable > 0 ? round(($completed / $countable) * 100, 1) : null,
                ];
            }

            $totals['present'] += $present;
            $totals['late'] += $late;
            $totals['absent'] += $absent;
            $totals['assigned'] += $assigned;
            $totals['completed'] += $completed;
            $totals['cancelled'] += $cancelled;
        }

        $recordedTotal = $totals['present'] + $totals['late'] + $totals['absent'];
        $countableTasks = $totals['assigned'] - $totals['cancelled'];

        return [
            'days' => $days,
            'from' => $from->toDateString(),
            'attendance' => $attendanceRows,
            'tasks' => $taskRows,
            'summary' => [
                'attendance_rate' => $recordedTotal > 0 ? round((($totals['present'] + $totals['late']) / $recordedTotal) * 100, 1) : null,
                'absences' => $totals['absent'],
                'late' => $totals['late'],
                'completion_rate' => $countableTasks > 0 ? round(($totals['completed'] / $countableTasks) * 100, 1) : null,
                'tasks_assigned' => $totals['assigned'],
            ],
            'logs' => $this->getLogs($filters),
            'staff' => $staff->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->all(),
            'actions' => ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action')->all(),
        ];
    }

    /**
     * @param  array{search?: string|null, action?: string|null, user_id?: int|string|null}  $filters
     */
    public function getLogs(array $filters = []): Collection
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $action = trim((string) ($filters['action'] ?? ''));
        $userId = (int) ($filters['user_id'] ?? 0);

        return ActivityLog::query()
            ->with('user')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('description', 'like', "%{$search}%")
                ->orWhere('action', 'like', "%{$search}%")))
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($userId > 0, fn ($q) => $q->where('user_id', $userId))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    /**
     * Record or correct one person's attendance for one day (one row per user and day).
     *
     * @param  array{user_id: int|string, work_date: string, status: string, check_in?: string|null, check_out?: string|null}  $data
     */
    public function recordAttendance(array $data, User $actor, ?string $ipAddress = null): Attendance
    {
        $target = User::query()->findOrFail((int) $data['user_id']);

        if (! in_array($target->role, $this->trackedRoles(), true)) {
            throw ValidationException::withMessages(['user_id' => 'Attendance is only tracked for warehouse staff, logistics coordinators and managers.']);
        }

        $date = Carbon::parse($data['work_date'])->startOfDay();
        $checkIn = ! empty($data['check_in']) ? $date->copy()->setTimeFromTimeString($data['check_in']) : null;
        $checkOut = ! empty($data['check_out']) ? $date->copy()->setTimeFromTimeString($data['check_out']) : null;

        if ($checkIn !== null && $checkOut !== null && $checkOut->lessThanOrEqualTo($checkIn)) {
            throw ValidationException::withMessages(['check_out' => 'Check-out must be after check-in.']);
        }

        if ($data['status'] === Attendance::STATUS_ABSENT) {
            $checkIn = $checkOut = null;
        }

        $attendance = Attendance::query()->updateOrCreate(
            ['user_id' => $target->id, 'work_date' => $date->toDateString()],
            ['status' => $data['status'], 'check_in' => $checkIn, 'check_out' => $checkOut]
        );

        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'attendance.recorded',
            'description' => "Recorded {$data['status']} for {$target->name} on {$date->toDateString()}.",
            'subject_type' => Attendance::class,
            'subject_id' => $attendance->id,
            'ip_address' => $ipAddress,
        ]);

        return $attendance;
    }

    /**
     * @return array<int, UserRole>
     */
    private function trackedRoles(): array
    {
        return [UserRole::WarehouseStaff, UserRole::LogisticsCoordinator, UserRole::WarehouseManager];
    }
}
