<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Shift;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Workstation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftScheduleService
{
    /**
     * Shift schedule for one week with workstation assignments.
     *
     * @param  array{week?: string|null, search?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function getWeeklySchedule(?int $warehouseId, array $filters = []): array
    {
        $anchor = $this->parseDate($filters['week'] ?? null) ?? Carbon::today();
        $weekStart = $anchor->copy()->startOfWeek(Carbon::SATURDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $shifts = Shift::query()
            ->with(['user', 'workstation', 'warehouse'])
            ->when($warehouseId !== null, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->whereDate('shift_date', '>=', $weekStart->toDateString())
            ->whereDate('shift_date', '<=', $weekEnd->toDateString())
            ->orderBy('shift_date')
            ->orderBy('starts_at')
            ->get();

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));

        $rows = $shifts
            ->map(fn (Shift $shift): array => $this->formatShift($shift))
            ->filter(function (array $row) use ($search): bool {
                if ($search === '') {
                    return true;
                }

                return str_contains(
                    mb_strtolower($row['staff_name'].' '.$row['workstation'].' '.$row['role']),
                    $search
                );
            })
            ->values()
            ->all();

        return [
            'week_start' => $weekStart->toDateString(),
            'week_end' => $weekEnd->toDateString(),
            'week_label' => $weekStart->format('d M').' – '.$weekEnd->format('d M Y'),
            'previous_week' => $weekStart->copy()->subWeek()->toDateString(),
            'next_week' => $weekStart->copy()->addWeek()->toDateString(),
            'shifts' => $rows,
            'summary' => [
                'total_shifts' => $shifts->count(),
                'staff_scheduled' => $shifts->pluck('user_id')->unique()->count(),
                'unassigned' => $shifts->whereNull('workstation_id')->count(),
                'total_hours' => round($shifts->sum(fn (Shift $shift): float => $this->hours($shift)), 1),
            ],
        ];
    }

    /**
     * Staff who can be scheduled in the manager's warehouse.
     *
     * @return array<int, array{id: int, name: string, role: string}>
     */
    public function getSchedulableStaff(?int $warehouseId): array
    {
        return User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->whereIn('role', [UserRole::WarehouseStaff->value, UserRole::LogisticsCoordinator->value])
            ->when($warehouseId !== null, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->label(),
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, name: string, code: string, warehouse: string}>
     */
    public function getWorkstations(?int $warehouseId): array
    {
        return Workstation::query()
            ->with('warehouse')
            ->when($warehouseId !== null, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->orderBy('code')
            ->get()
            ->map(fn (Workstation $station): array => [
                'id' => $station->id,
                'name' => $station->name,
                'code' => $station->code,
                'warehouse' => $station->warehouse?->name ?? '—',
            ])
            ->all();
    }

    /**
     * Create a shift for a staff member, optionally assigned to a workstation.
     *
     * @param  array{user_id: int|string, workstation_id?: int|string|null, shift_date: string, start_time: string, end_time: string}  $data
     *
     * @throws ValidationException
     */
    public function createShift(?int $warehouseId, array $data, User $actor, ?string $ipAddress = null): Shift
    {
        $staff = User::query()->findOrFail((int) $data['user_id']);
        $targetWarehouseId = $warehouseId ?? $staff->warehouse_id;

        if ($targetWarehouseId === null) {
            throw ValidationException::withMessages(['user_id' => 'This staff member is not assigned to a warehouse.']);
        }

        if ($warehouseId !== null && (int) $staff->warehouse_id !== $warehouseId) {
            abort(403, 'You can only schedule staff from your own warehouse.');
        }

        if (! in_array($staff->role, [UserRole::WarehouseStaff, UserRole::LogisticsCoordinator], true)) {
            throw ValidationException::withMessages(['user_id' => 'Only warehouse staff or logistics coordinators can be scheduled.']);
        }

        [$startsAt, $endsAt] = $this->window($data);
        $workstationId = $this->resolveWorkstation($data['workstation_id'] ?? null, (int) $targetWarehouseId);

        return DB::transaction(function () use ($staff, $targetWarehouseId, $workstationId, $data, $startsAt, $endsAt, $actor, $ipAddress): Shift {
            $this->lockForScheduling((int) $staff->id, $workstationId);
            $this->assertNoConflicts((int) $staff->id, $workstationId, $startsAt, $endsAt);

            $shift = Shift::query()->create([
                'user_id' => $staff->id,
                'warehouse_id' => $targetWarehouseId,
                'workstation_id' => $workstationId,
                'shift_date' => $data['shift_date'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            $this->log($actor, 'shift.created', sprintf(
                'Scheduled %s on %s from %s to %s.',
                $staff->name,
                $shift->shift_date->toDateString(),
                $startsAt->format('H:i'),
                $endsAt->format('H:i')
            ), $shift, $ipAddress);

            return $shift->fresh(['user', 'workstation']);
        });
    }

    /**
     * Change the time or workstation assignment of an existing shift.
     *
     * @param  array{workstation_id?: int|string|null, shift_date: string, start_time: string, end_time: string}  $data
     *
     * @throws ValidationException
     */
    public function updateShift(?int $warehouseId, Shift $shift, array $data, User $actor, ?string $ipAddress = null): Shift
    {
        $this->assertShiftInScope($warehouseId, $shift);

        [$startsAt, $endsAt] = $this->window($data);
        $workstationId = $this->resolveWorkstation($data['workstation_id'] ?? null, (int) $shift->warehouse_id);

        return DB::transaction(function () use ($shift, $workstationId, $data, $startsAt, $endsAt, $actor, $ipAddress): Shift {
            $this->lockForScheduling((int) $shift->user_id, $workstationId);
            $this->assertNoConflicts((int) $shift->user_id, $workstationId, $startsAt, $endsAt, $shift->id);

            $shift->fill([
                'workstation_id' => $workstationId,
                'shift_date' => $data['shift_date'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ])->save();

            $this->log($actor, 'shift.updated', sprintf(
                'Updated shift #%d for %s.',
                $shift->id,
                $shift->user?->name ?? 'staff'
            ), $shift, $ipAddress);

            return $shift->fresh(['user', 'workstation']);
        });
    }

    public function deleteShift(?int $warehouseId, Shift $shift, User $actor, ?string $ipAddress = null): void
    {
        $this->assertShiftInScope($warehouseId, $shift);

        DB::transaction(function () use ($shift, $actor, $ipAddress): void {
            $this->log($actor, 'shift.deleted', sprintf(
                'Removed shift #%d for %s on %s.',
                $shift->id,
                $shift->user?->name ?? 'staff',
                $shift->shift_date->toDateString()
            ), $shift, $ipAddress);

            $shift->delete();
        });
    }

    /**
     * Serialize concurrent scheduling for the same staff member and workstation so the
     * overlap checks below cannot be raced into a double booking.
     */
    private function lockForScheduling(int $userId, ?int $workstationId): void
    {
        User::query()->whereKey($userId)->lockForUpdate()->first();

        if ($workstationId !== null) {
            Workstation::query()->whereKey($workstationId)->lockForUpdate()->first();
        }
    }

    private function assertShiftInScope(?int $warehouseId, Shift $shift): void
    {
        if ($warehouseId !== null && (int) $shift->warehouse_id !== $warehouseId) {
            abort(403, 'You are not authorized to modify a shift from another warehouse.');
        }
    }

    private function resolveWorkstation(int|string|null $workstationId, int $warehouseId): ?int
    {
        if ($workstationId === null || $workstationId === '') {
            return null;
        }

        $station = Workstation::query()->findOrFail((int) $workstationId);

        if ((int) $station->warehouse_id !== $warehouseId) {
            throw ValidationException::withMessages(['workstation_id' => 'The workstation does not belong to this warehouse.']);
        }

        return $station->id;
    }

    /**
     * @param  array{shift_date: string, start_time: string, end_time: string}  $data
     * @return array{0: Carbon, 1: Carbon}
     */
    private function window(array $data): array
    {
        $date = Carbon::parse($data['shift_date'])->toDateString();

        $startsAt = Carbon::parse($date.' '.$data['start_time']);
        $endsAt = Carbon::parse($date.' '.$data['end_time']);

        // An end time earlier than the start time means an overnight shift ending the next day.
        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            $endsAt->addDay();
        }

        return [$startsAt, $endsAt];
    }

    /**
     * @throws ValidationException
     */
    private function assertNoConflicts(int $userId, ?int $workstationId, Carbon $startsAt, Carbon $endsAt, ?int $ignoreShiftId = null): void
    {
        $overlap = fn ($query) => $query
            ->when($ignoreShiftId !== null, fn ($q) => $q->where('id', '!=', $ignoreShiftId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);

        if ($overlap(Shift::query()->where('user_id', $userId))->exists()) {
            throw ValidationException::withMessages(['start_time' => 'This staff member already has a shift that overlaps this time.']);
        }

        if ($workstationId !== null && $overlap(Shift::query()->where('workstation_id', $workstationId))->exists()) {
            throw ValidationException::withMessages(['workstation_id' => 'This workstation is already assigned for an overlapping time.']);
        }
    }

    private function hours(Shift $shift): float
    {
        return max(0, $shift->starts_at->diffInMinutes($shift->ends_at, false)) / 60;
    }

    private function parseDate(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function log(User $actor, string $action, string $description, Shift $shift, ?string $ipAddress): void
    {
        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => Shift::class,
            'subject_id' => $shift->id,
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatShift(Shift $shift): array
    {
        return [
            'id' => $shift->id,
            'user_id' => $shift->user_id,
            'staff_name' => $shift->user?->name ?? '—',
            'role' => $shift->user?->role->label() ?? '—',
            'shift_date' => $shift->shift_date->toDateString(),
            'day_label' => $shift->shift_date->format('D, d M'),
            'start_time' => $shift->starts_at->format('H:i'),
            'end_time' => $shift->ends_at->format('H:i'),
            'hours' => round($this->hours($shift), 1),
            'workstation_id' => $shift->workstation_id,
            'workstation' => $shift->workstation ? $shift->workstation->code.' — '.$shift->workstation->name : 'Unassigned',
            'warehouse' => $shift->warehouse?->name ?? '—',
        ];
    }
}
